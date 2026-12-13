<?php

namespace App\Hr\Procese;

use App\Hr\Acte;
use App\Hr\Calcule;
use App\Hr\Calendar;
use App\Hr\Ceas;
use App\Hr\Refuz;
use App\Hr\Reguli;
use App\Models\Angajat;
use App\Models\Concediu;
use App\Models\Plecare;
use App\Models\Sarcina;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Отпуск: in_asteptare -> aprobat / respins / anulat. */
final class ProcesConcediu
{
    public const TIPURI = ['anual', 'medical', 'neplatit'];

    public function __construct(
        private Reguli $reguli,
        private Calcule $calcule,
        private Calendar $calendar,
        private Ceas $ceas,
        private Acte $acte,
        private Registru $registru,
    ) {}

    /**
     * Готовый вывод для сотрудника и руководителя. Ничего не записывает.
     *
     * @return array{total: int, sarbatori: array<string, string>, zile: int, disponibil: ?int, erori: list<string>,
     *   avertismente: list<string>, conflict: bool, colegi: list<array>, prezenti: ?int, prezenta_minima: ?int,
     *   auto: bool, recomandare: string}
     */
    public function analizeaza(Angajat $a, string $tip, CarbonImmutable $inceput, CarbonImmutable $sfarsit, ?Concediu $fara = null): array
    {
        $this->verificaInterval($inceput, $sfarsit);

        return $this->evalueaza($a, $tip, $inceput, $sfarsit, $this->context($a, $fara));
    }

    /**
     * До трёх ближайших периодов той же длины без ошибок и конфликта.
     *
     * @return list<array{inceput: string, sfarsit: string, zile: int}>
     */
    public function alternative(Angajat $a, string $tip, CarbonImmutable $inceput, CarbonImmutable $sfarsit, ?Concediu $fara = null): array
    {
        $this->verificaInterval($inceput, $sfarsit);
        $ctx = $this->context($a, $fara);
        $gasite = [];
        for ($pas = 1; $pas <= 45; $pas++) {
            foreach ([$pas, -$pas] as $d) {
                [$i, $s] = [$inceput->addDays($d), $sfarsit->addDays($d)];
                $r = $this->evalueaza($a, $tip, $i, $s, $ctx);
                if ($r['erori'] === [] && ! $r['conflict']) {
                    $gasite[] = ['inceput' => $i->toDateString(), 'sfarsit' => $s->toDateString(), 'zile' => $r['zile']];
                }
                if (count($gasite) === 3) {
                    return $gasite;
                }
            }
        }

        return $gasite;
    }

    public function solicita(Angajat $a, string $tip, CarbonImmutable $inceput, CarbonImmutable $sfarsit, ?string $text = null, string $sursa = 'formular'): Concediu
    {
        return DB::transaction(function () use ($a, $tip, $inceput, $sfarsit, $text, $sursa) {
            $r = $this->analizeaza($a, $tip, $inceput, $sfarsit);
            Refuz::daca($r['erori'] !== [], implode(' ', $r['erori']));

            $c = Concediu::create([
                'angajat_id' => $a->id, 'tip' => $tip, 'inceput' => $inceput, 'sfarsit' => $sfarsit, 'zile' => $r['zile'],
                'stare' => 'in_asteptare', 'text_original' => $text, 'sursa_analiza' => $sursa,
            ]);
            $this->registru->om($c, $a, "A cerut concediu {$this->perioada($c)}");
            $this->registru->automat($c, "A calculat {$r['zile']} zile din {$r['total']} (sărbători: ".count($r['sarbatori']).')');

            if ($tip === 'medical') {
                // Больничный не согласовывают, его регистрируют.
                $this->registru->automat($c, 'A înregistrat concediul medical');
                $this->aproba($c, null);
                $this->registru->sarcina($c, $this->registru->rolSauDirector('contabil', $a),
                    "Primește certificatul medical: {$a->numeComplet()}", $sfarsit->max($this->ceas->azi()));
                $this->semnaleazaSuprapunere($c);
            } elseif ($r['auto']) {
                $this->registru->automat($c, 'A aprobat: concediu scurt, fără conflicte');
                $this->aproba($c, null);
            } else {
                $this->trimiteLaSef($c, $r['recomandare']);
            }

            return $c->refresh();
        });
    }

    public function poateDecide(Concediu $c, Angajat $actor): bool
    {
        return $actor->stare === 'activ'
            && ($actor->rol === 'director' || $this->registru->sefPentru($c->angajat)?->id === $actor->id);
    }

    public function decide(Concediu $c, Angajat $actor, bool $aprobat, ?string $motiv = null): void
    {
        Refuz::daca(! $this->poateDecide($c, $actor), 'Nu poți decide această cerere.');
        DB::transaction(function () use ($c, $actor, $aprobat, $motiv) {
            $c->refresh();
            Refuz::daca($c->stare !== 'in_asteptare', 'Cererea a fost deja decisă.');
            if ($aprobat) {
                // Остаток мог измениться, пока заявка ждала.
                $r = $this->analizeaza($c->angajat, $c->tip, $c->inceput, $c->sfarsit, $c);
                Refuz::daca($r['erori'] !== [], implode(' ', $r['erori']));
            } else {
                Refuz::daca(blank($motiv), 'Scrie motivul refuzului.', 'motiv');
            }
            $this->registru->sarciniDeschise($c)->where('actiune', 'decide_concediu')->update(['facuta_la' => $this->ceas->acum()]);
            $this->registru->om($c, $actor, $aprobat ? 'A aprobat concediul' : "A respins concediul: {$motiv}");
            if ($aprobat) {
                $this->aproba($c, $actor);

                return;
            }
            $c->update(['stare' => 'respins', 'decis_de' => $actor->id, 'decis_la' => $this->ceas->acum(), 'motiv' => $motiv]);
            $this->registru->mesaj($c->angajat, 'Concediul a fost respins', "{$this->perioada($c)}. Motiv: {$motiv}");
        });
    }

    /** Сотрудник уходит: отпуска после последнего дня отменяются, начатые раньше укорачиваются. */
    /** Отпуска после последнего дня отменяются или сокращаются; прежнее состояние запоминается для отзыва заявления. */
    public function ajusteazaLaPlecare(Angajat $a, CarbonImmutable $ultimaZi, Plecare $p): void
    {
        $afectate = $a->concedii()->whereIn('stare', ['in_asteptare', 'aprobat'])->whereIn('tip', ['anual', 'neplatit'])
            ->whereDate('sfarsit', '>', $ultimaZi)->get();
        foreach ($afectate as $c) {
            $vechi = $this->perioada($c);
            $c->update(['plecare_id' => $p->id, 'inainte_plecare' => [
                'stare' => $c->stare, 'sfarsit' => $c->sfarsit->toDateString(), 'zile' => $c->zile, 'platit' => $this->platit($c),
            ]]);
            $this->registru->anuleaza($c);
            if ($c->stare === 'in_asteptare' || $c->inceput->gt($ultimaZi)) {
                $c->update(['stare' => 'anulat', 'motiv' => 'Salariatul pleacă']);
                $this->registru->automat($c, "A anulat concediul {$vechi}: ultima zi este {$ultimaZi->format('d.m.Y')}");

                continue;
            }
            $c->update(['sfarsit' => $ultimaZi, 'zile' => $this->calendar->zileConcediu($c->inceput, $ultimaZi)['zile']]);
            $this->registru->automat($c, "A scurtat concediul {$vechi} până la {$ultimaZi->format('d.m.Y')}");
            $this->emiteOrdin($c);
            $this->registru->sarcina($c, $this->registru->rolSauDirector('contabil', $a),
                "Verifică indemnizația: concediul {$a->numeComplet()} s-a scurtat la {$c->zile} zile", $ultimaZi);
        }
    }

    /** Заявление об увольнении отозвано: отпуска возвращаются в прежнее состояние. */
    public function restabilesteDupaRetragere(Plecare $p): int
    {
        $concedii = Concediu::with('angajat')->where('plecare_id', $p->id)->get();
        foreach ($concedii as $c) {
            $v = $c->inainte_plecare;
            $this->registru->anuleaza($c);
            $c->update(['stare' => $v['stare'], 'sfarsit' => $v['sfarsit'], 'zile' => $v['zile'], 'motiv' => null, 'plecare_id' => null, 'inainte_plecare' => null]);
            $this->registru->automat($c, "A restabilit concediul {$this->perioada($c)}: demisia a fost retrasă");
            if ($v['stare'] === 'in_asteptare') {
                $this->trimiteLaSef($c, 'Cerere restabilită după retragerea demisiei.');

                continue;
            }
            $this->emiteOrdin($c);
            if ($c->tip === 'anual') {
                $this->registru->sarcina($c, $this->registru->rolSauDirector('contabil', $c->angajat), $v['platit']
                    ? "Verifică indemnizația: concediul {$c->angajat->numeComplet()} a fost restabilit la {$c->zile} zile"
                    : "Plătește indemnizația de concediu: {$c->angajat->numeComplet()}",
                    $this->calcule->termenIndemnizatie($c->inceput)->max($this->ceas->azi()),
                    ['temei' => $this->reguli->articol('indemnizatie_zile_inainte')]);
            }
        }

        return $concedii->count();
    }

    public function zilnic(): void
    {
        foreach (Concediu::with('angajat')->where('stare', 'in_asteptare')->whereNull('escaladat_la')->get() as $c) {
            $this->escaladeazaDacaEsteCazul($c);
        }
    }

    private function trimiteLaSef(Concediu $c, string $recomandare): void
    {
        $sef = $this->registru->sefPentru($c->angajat);
        Refuz::daca($sef === null, 'Nu există un director activ care să decidă.');
        $this->registru->sarcina($c, $sef, "Decide concediul: {$c->angajat->numeComplet()}, {$this->perioada($c)}",
            $this->ceas->azi()->addDays((int) $this->reguli->firma('escaladare_zile')), ['actiune' => 'decide_concediu']);
        $this->registru->mesaj($sef, "Cerere de concediu: {$c->angajat->numeComplet()}", "{$this->perioada($c)}. {$recomandare}");
        $this->registru->automat($c, "A trimis cererea la {$sef->numeComplet()}");
        $this->escaladeazaDacaEsteCazul($c);
    }

    /** Руководитель молчит или сам в отпуске: решает директор. */
    private function escaladeazaDacaEsteCazul(Concediu $c): void
    {
        $sef = $this->registru->sefPentru($c->angajat);
        $director = $this->registru->director();
        if ($c->escaladat_la || ! $sef || ! $director || $sef->id === $director->id) {
            return;
        }
        $azi = $this->ceas->azi();
        $zile = (int) $this->reguli->firma('escaladare_zile');
        $absent = $sef->concedii()->where('stare', 'aprobat')->whereDate('inceput', '<=', $azi)->whereDate('sfarsit', '>=', $azi)->exists();
        if (! $absent && $c->created_at->toImmutable()->startOfDay()->addDays($zile)->gt($azi)) {
            return;
        }
        $motiv = $absent ? "{$sef->numeComplet()} este în concediu" : "{$sef->numeComplet()} nu a răspuns {$zile} zile";
        $c->update(['escaladat_la' => $this->ceas->acum()]);
        $this->registru->sarciniDeschise($c)->where('actiune', 'decide_concediu')->update(['angajat_id' => $director->id, 'rol' => 'director']);
        $this->registru->mesaj($director, "Cerere de concediu de decis: {$c->angajat->numeComplet()}", "{$this->perioada($c)}. {$motiv}.");
        $this->registru->automat($c, "A trimis cererea directorului: {$motiv}");
    }

    private function aproba(Concediu $c, ?Angajat $actor): void
    {
        $c->update(['stare' => 'aprobat', 'auto_aprobat' => $actor === null, 'decis_de' => $actor?->id, 'decis_la' => $this->ceas->acum()]);
        if ($c->tip === 'medical') {
            // Основание больничного: больничный лист, а не приказ.
            $this->registru->mesaj($c->angajat, 'Concediul medical a fost înregistrat', "{$this->perioada($c)}. Adu certificatul medical la contabilitate.");

            return;
        }
        $this->emiteOrdin($c);
        if ($c->tip === 'anual') {
            $this->registru->sarcina($c, $this->registru->rolSauDirector('contabil', $c->angajat),
                "Plătește indemnizația de concediu: {$c->angajat->numeComplet()}",
                $this->calcule->termenIndemnizatie($c->inceput)->max($this->ceas->azi()),
                ['temei' => $this->reguli->articol('indemnizatie_zile_inainte')]);
        }
        $this->registru->mesaj($c->angajat, 'Concediul a fost aprobat', "{$this->perioada($c)}, {$c->zile} zile.");
    }

    private function platit(Concediu $c): bool
    {
        return Sarcina::where(['subiect_type' => $c->getMorphClass(), 'subiect_id' => $c->id])
            ->where('titlu', 'like', 'Plătește indemnizația%')->whereNotNull('facuta_la')->exists();
    }

    private function emiteOrdin(Concediu $c): void
    {
        $doc = $this->registru->document($c, $c->angajat, 'ordin_concediu', $this->acte->ordinConcediu($c, $this->ceas->azi()));
        $this->registru->sarcina($c, 'director', "Semnează ordinul de concediu: {$c->angajat->numeComplet()}",
            $c->inceput->max($this->ceas->azi()), ['actiune' => 'semneaza_document', 'document_id' => $doc->id]);
        $this->registru->automat($c, 'A pregătit ordinul de concediu și sarcina de semnare');
    }

    private function semnaleazaSuprapunere(Concediu $medical): void
    {
        $anual = $medical->angajat->concedii()->where('tip', 'anual')->where('stare', 'aprobat')
            ->whereDate('inceput', '<=', $medical->sfarsit)->whereDate('sfarsit', '>=', $medical->inceput)->first();
        if ($anual) {
            $this->registru->sarcina($medical, 'director',
                "Reprogramează concediul anual {$this->perioada($anual)}: se suprapune cu cel medical ({$medical->angajat->numeComplet()})",
                $this->ceas->azi()->addDay());
        }
    }

    private function verificaInterval(CarbonImmutable $inceput, CarbonImmutable $sfarsit): void
    {
        Refuz::daca($sfarsit->lt($inceput), 'Sfârșitul concediului este înaintea începutului.', 'sfarsit');
        Refuz::daca($inceput->diffInDays($sfarsit) > 366, 'Perioada este prea lungă.', 'sfarsit');
    }

    /** Всё из базы читается один раз, чтобы перебор дат не делал лишних запросов. */
    private function context(Angajat $a, ?Concediu $fara): array
    {
        $active = ['in_asteptare', 'aprobat'];
        $echipa = $a->departament_id
            ? Angajat::where('departament_id', $a->departament_id)->where('stare', 'activ')->whereKeyNot($a->id)->get()
            : collect();

        return [
            'proprii' => $a->concedii()->whereIn('stare', $active)->when($fara, fn ($q) => $q->whereKeyNot($fara->id))->get(),
            'colegi' => Concediu::with('angajat')->whereIn('stare', $active)->whereIn('angajat_id', $echipa->pluck('id'))->get(),
            'echipa' => $echipa,
        ];
    }

    private function evalueaza(Angajat $a, string $tip, CarbonImmutable $inceput, CarbonImmutable $sfarsit, array $ctx): array
    {
        $calcul = $this->calendar->zileConcediu($inceput, $sfarsit);
        $erori = $avertismente = [];
        $seSuprapune = fn (Concediu $c) => $c->inceput->lte($sfarsit) && $c->sfarsit->gte($inceput);

        if ($a->stare !== 'activ') {
            $erori[] = 'Doar salariații activi pot cere concediu.';
        }
        if ($tip !== 'medical' && $inceput->lt($this->ceas->azi())) {
            $erori[] = 'Concediul nu poate începe în trecut.';
        }
        if ($a->data_incetare && $sfarsit->gt($a->data_incetare)) {
            $erori[] = "Ultima zi de muncă este {$a->data_incetare->format('d.m.Y')}.";
        }
        // Больничный может лечь поверх ежегодного, но не поверх другого больничного.
        if ($ctx['proprii']->filter($seSuprapune)->contains(fn (Concediu $c) => $tip !== 'medical' || $c->tip === 'medical')) {
            $erori[] = 'Ai deja un concediu în această perioadă.';
        }

        $disponibil = null;
        $preaDevreme = false;
        if ($tip === 'anual') {
            $anuale = $ctx['proprii']->where('tip', 'anual');
            $disponibil = $this->disponibil($a, $anuale, $inceput);
            if ($calcul['zile'] === 0) {
                $erori[] = 'În această perioadă sunt doar zile de sărbătoare.';
            }
            if ($calcul['zile'] > $disponibil) {
                $erori[] = "Nu ajung zile: cerute {$calcul['zile']}, disponibile {$disponibil}.";
            }
            $preaDevreme = $inceput->lt($this->calcule->primulConcediuDin($a->data_angajare));
            if ($preaDevreme) {
                $avertismente[] = "Lucrează mai puțin de {$this->reguli->norma('concediu_prim_an_luni')} luni: e nevoie de acordul firmei ({$this->reguli->articol('concediu_prim_an_luni')}).";
            }
            $parte = (int) $this->reguli->norma('concediu_parte_minima');
            if ($calcul['total'] < $parte && ! $this->areParteLunga($a, $anuale, $inceput, $parte)) {
                $avertismente[] = "În acest an de muncă încă nu are o parte de cel puțin {$parte} zile ({$this->reguli->articol('concediu_parte_minima')}).";
            }
        }
        if ($tip === 'neplatit' && $calcul['total'] > $this->reguli->norma('neplatit_zile_max')) {
            $erori[] = "Concediul neplătit poate avea cel mult {$this->reguli->norma('neplatit_zile_max')} zile.";
        }

        $colegi = $ctx['colegi']->filter($seSuprapune);
        [$prezenti, $minim] = $this->prezenta($a, $inceput, $sfarsit, $ctx['echipa'], $colegi->where('stare', 'aprobat'));
        $conflict = $tip !== 'medical' && $prezenti !== null && $prezenti < $minim;
        if ($conflict) {
            $avertismente[] = "În departament rămân {$prezenti}, minimum este {$minim}.";
        }
        $inAsteptare = $colegi->where('stare', 'in_asteptare');
        if ($inAsteptare->isNotEmpty()) {
            $avertismente[] = 'Au cerut aceeași perioadă: '.$inAsteptare->map(fn (Concediu $c) => $c->angajat->numeComplet())->unique()->implode(', ').'.';
        }

        return [
            ...$calcul,
            'disponibil' => $disponibil,
            'erori' => $erori,
            'avertismente' => $avertismente,
            'conflict' => $conflict,
            'colegi' => $colegi->map(fn (Concediu $c) => [
                'nume' => $c->angajat->numeComplet(), 'inceput' => $c->inceput->toDateString(),
                'sfarsit' => $c->sfarsit->toDateString(), 'stare' => $c->stare,
            ])->values()->all(),
            'prezenti' => $prezenti,
            'prezenta_minima' => $minim,
            'auto' => $erori === [] && $tip === 'anual' && $this->reguli->firma('auto_aprobare_activa')
                && $calcul['zile'] <= $this->reguli->firma('auto_aprobare_zile_max')
                && ! $conflict && ! $preaDevreme && $inAsteptare->isEmpty(),
            'recomandare' => match (true) {
                $erori !== [] => 'Nu se poate aproba.',
                $conflict => 'Conflict în departament: alege alte date sau decide excepția.',
                $avertismente !== [] => 'Se poate aproba, dar verifică avertismentele.',
                default => 'Se poate aproba: zile suficiente, fără conflicte.',
            },
        ];
    }

    /**
     * Сколько дней можно взять с этой даты, не забрав дни у уже запланированных отпусков:
     * проверяется сама дата и начало каждого более позднего отпуска.
     */
    private function disponibil(Angajat $a, Collection $anuale, CarbonImmutable $inceput): int
    {
        $puncte = [$inceput];
        foreach ($anuale as $c) {
            if ($c->inceput->gt($inceput)) {
                $puncte[] = $c->inceput;
            }
        }

        return min(array_map(fn (CarbonImmutable $punct) => $this->calcule->soldConcediu(
            $a->data_angajare,
            $a->zile_folosite_anterior + (int) $anuale->filter(fn (Concediu $c) => $c->inceput->lte($punct))->sum('zile'),
            $punct,
        ), $puncte));
    }

    private function areParteLunga(Angajat $a, Collection $anuale, CarbonImmutable $data, int $parte): bool
    {
        $ani = (int) $a->data_angajare->diff($data)->format('%y');
        $anDe = $a->data_angajare->addYearsNoOverflow($ani);
        $anPana = $a->data_angajare->addYearsNoOverflow($ani + 1);

        return $anuale->contains(fn (Concediu $c) => $c->stare === 'aprobat' && $c->inceput->gte($anDe) && $c->inceput->lt($anPana)
            && $c->inceput->diffInDays($c->sfarsit) + 1 >= $parte);
    }

    /** @return array{?int, ?int} сколько коллег останется в худший рабочий день и минимум отдела */
    private function prezenta(Angajat $a, CarbonImmutable $inceput, CarbonImmutable $sfarsit, Collection $echipa, Collection $aprobate): array
    {
        if (! $a->departament_id) {
            return [null, null];
        }
        $prezenti = null;
        for ($zi = $inceput; $zi->lte($sfarsit); $zi = $zi->addDay()) {
            if (! $this->calendar->esteLucratoare($zi)) {
                continue;
            }
            $absenti = $aprobate->filter(fn (Concediu $c) => $c->inceput->lte($zi) && $c->sfarsit->gte($zi))->pluck('angajat_id');
            $lucreaza = $echipa->filter(fn (Angajat $e) => ! $absenti->contains($e->id)
                && (! $e->data_incetare || $e->data_incetare->gte($zi)))->count();
            $prezenti = min($prezenti ?? $lucreaza, $lucreaza);
        }

        return [$prezenti, $a->departament->prezenta_minima];
    }

    private function perioada(Concediu $c): string
    {
        return "{$c->inceput->format('d.m.Y')} - {$c->sfarsit->format('d.m.Y')}";
    }
}
