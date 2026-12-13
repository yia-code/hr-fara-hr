<?php

namespace App\Hr\Procese;

use App\Hr\Acte;
use App\Hr\Calcule;
use App\Hr\Ceas;
use App\Hr\Refuz;
use App\Hr\Reguli;
use App\Hr\Validari;
use App\Models\Angajare;
use App\Models\Angajat;
use App\Models\Sarcina;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Приём: ancheta -> semnare -> semnat -> activ. */
final class ProcesAngajare
{
    public function __construct(
        private Reguli $reguli,
        private Calcule $calcule,
        private Ceas $ceas,
        private Acte $acte,
        private Registru $registru,
    ) {}

    /** @param  array  $d  prenume, nume, functie, salariu, data_angajare + необязательные поля */
    public function creeaza(array $d, Angajat $actor): Angajare
    {
        Refuz::daca($actor->rol !== 'director' || $actor->stare !== 'activ', 'Doar directorul poate angaja.');
        $start = CarbonImmutable::parse($d['data_angajare'])->startOfDay();
        Refuz::daca($start->lt($this->ceas->azi()), 'Data angajării nu poate fi în trecut.', 'data_angajare');
        $necalificat = (bool) ($d['necalificat'] ?? false);
        $luni = (int) ($d['proba_luni'] ?? 0);
        Refuz::daca($luni > $this->reguli->norma('proba_luni_max'),
            "Perioada de probă nu poate depăși {$this->reguli->norma('proba_luni_max')} luni ({$this->reguli->articol('proba_luni_max')}).", 'proba_luni');

        return DB::transaction(function () use ($d, $actor, $start, $necalificat, $luni) {
            $angajat = Angajat::create([
                'prenume' => $d['prenume'], 'nume' => $d['nume'], 'functie' => $d['functie'],
                'departament_id' => $d['departament_id'] ?? null, 'email' => $d['email'] ?? null,
                'salariu' => $d['salariu'], 'rol' => 'salariat', 'stare' => 'candidat', 'necalificat' => $necalificat,
                'data_angajare' => $start,
                'sfarsit_proba' => $luni > 0 ? $this->calcule->sfarsitProba($start, $luni, $necalificat) : null,
            ]);
            $dosar = Angajare::create([
                'angajat_id' => $angajat->id, 'token' => Str::random(48), 'stare' => 'ancheta',
                'text_original' => $d['text_original'] ?? null, 'sursa_analiza' => $d['sursa_analiza'] ?? 'formular',
                'proba_luni' => $luni ?: null,
            ]);
            $this->registru->om($dosar, $actor, "A confirmat datele de angajare pentru {$angajat->numeComplet()}");
            if ($angajat->sfarsit_proba) {
                $this->registru->automat($dosar, "A calculat sfârșitul probei: {$angajat->sfarsit_proba->format('d.m.Y')}");
            }

            $lista = $this->echipament($angajat->functie);
            foreach ($lista as $denumire) {
                $angajat->echipamente()->create(['denumire' => $denumire]);
            }
            $this->registru->automat($dosar, 'A pregătit lista de echipamente: '.implode(', ', $lista));

            $this->registru->mesaj($angajat, 'Completează ancheta de angajare',
                "Bună, {$angajat->prenume}! Completează datele pentru contract: ".url("/ancheta/{$dosar->token}"));
            $this->registru->automat($dosar, 'A trimis candidatului linkul către anchetă');

            return $dosar;
        });
    }

    /** @param  array  $d  idnp, adresa, telefon, iban */
    public function completeazaAncheta(Angajare $dosar, array $d): void
    {
        Refuz::daca($dosar->stare !== 'ancheta', 'Ancheta a fost deja trimisă.');
        $idnp = Validari::faraSpatii($d['idnp']);
        $iban = Validari::normalizeazaIban($d['iban']);
        foreach (['idnp' => Validari::idnp($idnp), 'iban' => Validari::iban($iban)] as $camp => $eroare) {
            Refuz::daca($eroare !== null, (string) $eroare, $camp);
        }
        $angajat = $dosar->angajat;
        Refuz::daca(Angajat::where('idnp', $idnp)->whereKeyNot($angajat->id)->exists(),
            'Acest IDNP nu poate fi folosit. Contactează firma.', 'idnp');

        DB::transaction(function () use ($dosar, $angajat, $d, $idnp, $iban) {
            $angajat->update(['idnp' => $idnp, 'iban' => $iban, 'adresa' => $d['adresa'], 'telefon' => $d['telefon']]);
            $dosar->update(['stare' => 'semnare', 'ancheta_la' => $this->ceas->acum()]);
            $this->registru->om($dosar, $angajat, 'A completat ancheta');
            $this->registru->automat($dosar, 'A verificat IDNP și IBAN după cifrele de control');

            $azi = $this->ceas->azi();
            $contract = $this->registru->document($dosar, $angajat, 'contract', $this->acte->contract($angajat, $azi));
            $this->registru->document($dosar, $angajat, 'irm19',
                $this->acte->irm19($angajat, $azi, 'angajare', $angajat->data_angajare));
            $this->registru->automat($dosar, 'A pregătit contractul și datele pentru IRM19');
            $this->registru->sarcina($dosar, 'director', "Semnează contractul cu {$angajat->numeComplet()} (ambele părți)",
                $angajat->data_angajare->subDay()->max($azi), ['actiune' => 'semneaza_contract', 'document_id' => $contract->id]);
        });
    }

    /** Вызывается из ProcesSarcini, когда директор подтвердил подписи обеих сторон. */
    public function contractSemnat(Angajare $dosar): void
    {
        Refuz::daca($dosar->stare !== 'semnare', 'Contractul nu așteaptă semnarea.');
        $angajat = $dosar->angajat;
        $azi = $this->ceas->azi();
        $dosar->update(['stare' => 'semnat', 'semnat_la' => $this->ceas->acum()]);

        // Срок ознакомления идёт от подписания, поэтому приказ готовится только сейчас.
        if ($this->reguli->firma('ordin_angajare_folosit')) {
            $ordin = $this->registru->document($dosar, $angajat, 'ordin_angajare', $this->acte->ordinAngajare($angajat, $azi));
            $this->registru->automat($dosar, 'A pregătit ordinul de angajare');
            $this->registru->sarcina($dosar, 'director', "Semnează ordinul de angajare și adu-l la cunoștință: {$angajat->numeComplet()}",
                $this->calcule->termenOrdinAngajare($azi),
                ['actiune' => 'semneaza_document', 'document_id' => $ordin->id, 'temei' => $this->reguli->articol('ordin_angajare_zile')]);
        }
        $this->registru->sarcina($dosar, $this->registru->rolSauDirector('contabil'), "Depune IRM19: angajare {$angajat->numeComplet()}",
            $this->calcule->termenIrm19($angajat->data_angajare), ['temei' => $this->reguli->articol('irm19_zile')]);
        $this->registru->sarcina($dosar, $this->registru->rolSauDirector('it'), "Pregătește echipamentul: {$angajat->numeComplet()}",
            $angajat->data_angajare->max($azi), ['actiune' => 'preda_echipament']);
        $this->registru->automat($dosar, 'A creat sarcinile cu termene');

        $this->activeazaDacaEsteCazul($dosar);
    }

    public function zilnic(): void
    {
        $azi = $this->ceas->azi();
        $dosare = Angajare::with('angajat')->whereIn('stare', ['ancheta', 'semnare', 'semnat'])
            ->whereHas('angajat', fn ($q) => $q->whereDate('data_angajare', '<=', $azi))->get();
        foreach ($dosare as $dosar) {
            if ($dosar->stare === 'semnat') {
                $this->activeazaDacaEsteCazul($dosar);

                continue;
            }
            $director = $this->registru->director();
            if ($director && $this->registru->mesaj($director, "Contract nesemnat: {$dosar->angajat->numeComplet()}",
                "Prima zi era {$dosar->angajat->data_angajare->format('d.m.Y')}, dar contractul nu este semnat. Salariatul nu a fost activat.",
                "nesemnat:{$dosar->id}")) {
                $this->registru->automat($dosar, 'Nu a activat salariatul: contractul nu este semnat. A anunțat directorul');
            }
        }
        $this->amintesteProba($azi);
    }

    private function amintesteProba(CarbonImmutable $azi): void
    {
        $limita = $azi->addDays((int) $this->reguli->firma('proba_avertizare_zile'));
        $dosare = Angajare::with('angajat')->where('stare', 'activ')->whereHas('angajat', fn ($q) => $q
            ->where('stare', 'activ')->whereNull('data_incetare')
            ->whereDate('sfarsit_proba', '>=', $azi)->whereDate('sfarsit_proba', '<=', $limita))->get();
        foreach ($dosare as $dosar) {
            $sef = $this->registru->sefPentru($dosar->angajat);
            $exista = Sarcina::where(['subiect_type' => $dosar->getMorphClass(), 'subiect_id' => $dosar->id, 'actiune' => 'evalueaza_proba'])->exists();
            if ($sef && ! $exista) {
                $this->registru->sarcina($dosar, $sef, "Evaluează perioada de probă: {$dosar->angajat->numeComplet()}",
                    $dosar->angajat->sfarsit_proba, ['actiune' => 'evalueaza_proba', 'temei' => $this->reguli->articol('proba_luni_max')]);
                $this->registru->automat($dosar, 'A amintit șefului că se termină perioada de probă');
            }
        }
    }

    private function activeazaDacaEsteCazul(Angajare $dosar): void
    {
        $angajat = $dosar->angajat;
        if ($angajat->data_angajare->gt($this->ceas->azi())) {
            return;
        }
        $angajat->update(['stare' => 'activ']);
        $dosar->update(['stare' => 'activ']);
        $this->registru->mesaj($angajat, 'Bine ai venit!',
            "Bună, {$angajat->prenume}! Bine ai venit la {$this->reguli->firma('nume')}.", "bun_venit:{$dosar->id}");
        $this->registru->automat($dosar, "A activat salariatul {$angajat->numeComplet()} și a trimis mesajul de bun venit");
    }

    /** @return list<string> */
    private function echipament(string $functie): array
    {
        $liste = config('hr.echipamente');
        foreach ($liste as $cheie => $lista) {
            if ($cheie !== 'implicit' && str_contains(mb_strtolower($functie), $cheie)) {
                return $lista;
            }
        }

        return $liste['implicit'];
    }
}
