<?php

namespace App\Hr\Procese;

use App\Hr\Acte;
use App\Hr\Calcule;
use App\Hr\Ceas;
use App\Hr\Refuz;
use App\Hr\Reguli;
use App\Models\Angajat;
use App\Models\Plecare;
use App\Models\Sarcina;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Уход по заявлению: in_curs -> retrasa / inchisa. Увольнение по инициативе фирмы не автоматизируется. */
final class ProcesPlecare
{
    public function __construct(
        private Reguli $reguli,
        private Calcule $calcule,
        private Ceas $ceas,
        private Acte $acte,
        private Registru $registru,
        private ProcesConcediu $concedii,
    ) {}

    public function inregistreaza(Angajat $a, CarbonImmutable $cerere, Angajat $actor): Plecare
    {
        Refuz::daca($actor->id !== $a->id && $actor->rol !== 'director', 'Doar salariatul sau directorul poate înregistra demisia.');
        Refuz::daca($a->stare !== 'activ', 'Salariatul nu este activ.');
        Refuz::daca($cerere->gt($this->ceas->azi()), 'Data cererii nu poate fi în viitor.', 'data_cerere');
        Refuz::daca($cerere->lt($a->data_angajare), 'Data cererii este înaintea angajării.', 'data_cerere');
        $ultimaZi = $this->calcule->ultimaZi($cerere, $a->conducere);
        Refuz::daca($ultimaZi->lt($this->ceas->azi()), 'Preavizul pentru această dată a expirat deja.', 'data_cerere');

        return DB::transaction(function () use ($a, $cerere, $actor, $ultimaZi) {
            Refuz::daca(Plecare::where('angajat_id', $a->id)->where('stare', 'in_curs')->exists(), 'Există deja o cerere de demisie în curs.');
            $p = Plecare::create(['angajat_id' => $a->id, 'data_cerere' => $cerere, 'ultima_zi' => $ultimaZi, 'stare' => 'in_curs', 'zile_nefolosite' => 0, 'compensatie' => 0]);
            $this->concedii->ajusteazaLaPlecare($a, $ultimaZi, $p);
            $a->update(['data_incetare' => $ultimaZi]);

            // Считаем после отмены отпусков: отменённые дни остаются неиспользованными.
            $zile = $this->calcule->zileNefolosite($a->data_angajare, $ultimaZi, $a->zileConcediuFolosite());
            $p->update(['zile_nefolosite' => $zile, 'compensatie' => $this->calcule->compensatie($zile, $a->salariu)]);
            $this->registru->om($p, $actor, "A înregistrat cererea de demisie: {$a->numeComplet()}");
            $this->registru->automat($p, "A calculat ultima zi: {$ultimaZi->format('d.m.Y')}, concediu nefolosit: {$zile} zile");
            $this->pregateste($p, $a);
            $this->registru->mesaj($a, 'Cererea de demisie a fost înregistrată',
                "Ultima zi de muncă: {$ultimaZi->format('d.m.Y')}. O poți retrage până la {$this->calcule->retragerePanaLa($cerere)->format('d.m.Y')}.");

            return $p;
        });
    }

    public function retrage(Plecare $p, Angajat $actor): void
    {
        Refuz::daca($actor->id !== $p->angajat_id && $actor->rol !== 'director', 'Doar salariatul sau directorul poate retrage cererea.');
        Refuz::daca($p->stare !== 'in_curs', 'Cererea nu mai este în curs.');
        $limita = $this->calcule->retragerePanaLa($p->data_cerere);
        Refuz::daca($this->ceas->azi()->gt($limita),
            "Cererea se putea retrage până la {$limita->format('d.m.Y')} ({$this->reguli->articol('retragere_cerere_zile')}).");

        DB::transaction(function () use ($p, $actor) {
            $p->update(['stare' => 'retrasa']);
            $p->angajat->update(['data_incetare' => null]);
            $this->registru->anuleaza($p);
            $this->registru->om($p, $actor, 'A retras cererea de demisie');
            $this->registru->automat($p, 'A anulat documentele și sarcinile plecării');
            $restabilite = $this->concedii->restabilesteDupaRetragere($p);
            $this->registru->mesaj($p->angajat, 'Cererea de demisie a fost retrasă', $restabilite
                ? 'Concediile anulate sau scurtate din cauza plecării au fost restabilite.'
                : 'Continui să lucrezi ca până acum.');
        });
    }

    /** @return list<string> что мешает закрыть дело */
    public function blocaje(Plecare $p): array
    {
        return $this->registru->sarciniDeschise($p)->orderBy('termen')->pluck('titlu')->all();
    }

    public function incearcaInchidere(Plecare $p): bool
    {
        if ($p->stare !== 'in_curs' || $this->ceas->azi()->lt($p->ultima_zi) || $this->blocaje($p) !== []) {
            return false;
        }
        $p->update(['stare' => 'inchisa']);
        $this->registru->automat($p, "A închis dosarul: {$p->angajat->numeComplet()}");

        return true;
    }

    public function zilnic(): void
    {
        $azi = $this->ceas->azi();
        $plecati = Plecare::with('angajat')->whereIn('stare', ['in_curs', 'inchisa'])->whereDate('ultima_zi', '<', $azi)
            ->whereHas('angajat', fn ($q) => $q->where('stare', 'activ')->whereNotNull('data_incetare'))->get();
        foreach ($plecati as $p) {
            $p->angajat->update(['stare' => 'plecat']);
            // Личные задачи ушедшего переходят директору.
            Sarcina::where('angajat_id', $p->angajat_id)->deschise()->update(['angajat_id' => null, 'rol' => 'director']);
            $this->registru->automat($p, "A trecut salariatul la plecați: {$p->angajat->numeComplet()}");
        }

        foreach (Plecare::with('angajat')->where('stare', 'in_curs')->whereDate('ultima_zi', '<=', $azi)->get() as $p) {
            $director = $this->registru->director();
            if ($this->incearcaInchidere($p) || ! $azi->gt($p->ultima_zi) || ! $director) {
                continue;
            }
            if ($this->registru->mesaj($director, "Dosar neînchis: {$p->angajat->numeComplet()}",
                'A rămas de făcut: '.implode('; ', $this->blocaje($p)).'.', "neinchis:{$p->id}")) {
                $this->registru->automat($p, 'Nu a închis dosarul și a anunțat directorul ce lipsește');
            }
        }
    }

    /** Документы и задачи со сроками. */
    private function pregateste(Plecare $p, Angajat $a): void
    {
        $azi = $this->ceas->azi();
        $r = $this->registru;
        $nume = $a->numeComplet();
        $ultimaZi = $p->ultima_zi;

        $ordin = $r->document($p, $a, 'ordin_incetare', $this->acte->ordinIncetare($p, $azi));
        $adeverinta = $r->document($p, $a, 'adeverinta', $this->acte->adeverinta($p, $azi));
        $lista = $r->document($p, $a, 'lista_predare', $this->acte->listaPredare($p, $azi));
        $areDate = $a->idnp && $a->adresa && $a->iban;
        if ($areDate) {
            $r->document($p, $a, 'irm19', $this->acte->irm19($a, $azi, 'încetare', $ultimaZi));
        }
        $r->automat($p, 'A pregătit ordinul, adeverința și lista de predare'
            .($areDate ? ', datele pentru IRM19' : '. Datele pentru IRM19 lipsesc: salariatul nu are IDNP, adresă sau IBAN'));

        $contabil = $r->rolSauDirector('contabil', $a);
        $it = $r->rolSauDirector('it', $a);
        $r->sarcina($p, 'director', "Semnează ordinul de încetare: {$nume}", $ultimaZi,
            ['actiune' => 'semneaza_document', 'document_id' => $ordin->id, 'temei' => $this->reguli->articol('preaviz_zile')]);
        $r->sarcina($p, 'director', "Semnează adeverința: {$nume}", $ultimaZi, ['actiune' => 'semneaza_document', 'document_id' => $adeverinta->id]);
        $r->sarcina($p, $r->sefPentru($a) ?? 'director', "Preia lucrările: {$nume}", $ultimaZi);
        if ($a->echipamente()->whereNull('returnat_la')->exists()) {
            $r->sarcina($p, $it, "Primește echipamentul: {$nume}", $ultimaZi, ['actiune' => 'primeste_echipament', 'document_id' => $lista->id]);
        }
        $r->sarcina($p, $it, "Închide accesele: {$nume}", $ultimaZi);
        $r->sarcina($p, $contabil, "Confirmă suma compensației: {$nume}", $ultimaZi, ['actiune' => 'confirma_suma']);
        $r->sarcina($p, $contabil, "Achită deplin: {$nume}", $ultimaZi, ['actiune' => 'achita', 'temei' => 'art. 143']);
        $r->sarcina($p, $contabil, "Depune IRM19: încetare {$nume}", $this->calcule->termenIrm19($ultimaZi),
            ['temei' => $this->reguli->articol('irm19_zile')]);
        $r->automat($p, 'A împărțit sarcinile cu termene');
    }
}
