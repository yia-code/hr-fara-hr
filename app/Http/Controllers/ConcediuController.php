<?php

namespace App\Http\Controllers;

use App\Hr\Analiza\Analiza;
use App\Hr\Calendar;
use App\Hr\Ceas;
use App\Hr\Procese\ProcesConcediu;
use App\Http\Prezentare;
use App\Models\Angajat;
use App\Models\Concediu;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ConcediuController extends Controller
{
    private const ZILE_CALENDAR = 42;

    public function index(Request $request, Ceas $ceas, Calendar $calendar, ProcesConcediu $proces): Response
    {
        $actor = $this->actor($request);
        $azi = $ceas->azi();
        $pana = $azi->addDays(self::ZILE_CALENDAR - 1);

        // Календарь: всю фирму видят директор, бухгалтер и IT, остальные свой отдел.
        $echipa = Angajat::where('stare', 'activ')
            ->when(! in_array($actor->rol, ['director', 'contabil', 'it'], true), fn ($q) => $actor->departament_id
                ? $q->where('departament_id', $actor->departament_id) : $q->whereKey($actor->id))
            ->orderByRaw(Prezentare::ORDINE_ROLURI)->orderBy('prenume')->get();
        $concedii = Concediu::with('angajat')->whereIn('angajat_id', $echipa->pluck('id'))->whereIn('stare', ['aprobat', 'in_asteptare'])
            ->whereDate('inceput', '<=', $pana)->whereDate('sfarsit', '>=', $azi)->get();

        $zile = [];
        for ($zi = $azi; $zi->lte($pana); $zi = $zi->addDay()) {
            $zile[] = ['data' => $zi->toDateString(), 'zi' => $zi->day, 'luna' => $zi->month, 'saptamana' => $zi->dayOfWeekIso,
                'libera' => ! $calendar->esteLucratoare($zi), 'sarbatoare' => $calendar->sarbatoare($zi)];
        }

        return Inertia::render('Concedii', [
            'sold' => $actor->soldConcediu($azi),
            'proprii' => $actor->concedii()->with('angajat')->latest('id')->limit(20)->get()->map(Prezentare::concediu(...)),
            'deDecis' => Concediu::with('angajat')->where('stare', 'in_asteptare')->where('angajat_id', '!=', $actor->id)->oldest('inceput')->get()
                ->filter(fn (Concediu $c) => $proces->poateDecide($c, $actor))->map(Prezentare::concediu(...))->values(),
            'calendar' => [
                'zile' => $zile,
                'randuri' => $echipa->map(fn (Angajat $a) => [
                    'id' => $a->id,
                    'nume' => $a->numeComplet(),
                    'concedii' => $concedii->where('angajat_id', $a->id)->map(fn (Concediu $c) => [
                        'inceput' => Prezentare::data($c->inceput), 'sfarsit' => Prezentare::data($c->sfarsit), 'tip' => $c->tip, 'stare' => $c->stare,
                    ])->values(),
                ]),
            ],
        ]);
    }

    /** Текст -> черновик формы, без сохранения. */
    public function citeste(Request $request, Analiza $analiza): JsonResponse
    {
        return response()->json($analiza->concediu($request->validate(['text' => 'required|string|max:2000'])['text']));
    }

    /** Предварительный расчёт до отправки заявки. */
    public function calculeaza(Request $request, ProcesConcediu $proces): JsonResponse
    {
        [$tip, $inceput, $sfarsit] = $this->perioada($request);
        $rezultat = $proces->analizeaza($this->actor($request), $tip, $inceput, $sfarsit);

        return response()->json([
            ...$rezultat,
            'alternative' => $rezultat['conflict'] ? $proces->alternative($this->actor($request), $tip, $inceput, $sfarsit) : [],
        ]);
    }

    public function store(Request $request, ProcesConcediu $proces): RedirectResponse
    {
        [$tip, $inceput, $sfarsit] = $this->perioada($request);
        $d = $request->validate(['text_original' => 'nullable|string|max:2000', 'sursa_analiza' => 'nullable|in:claude,local,formular']);
        $c = $proces->solicita($this->actor($request), $tip, $inceput, $sfarsit, $d['text_original'] ?? null, $d['sursa_analiza'] ?? 'formular');
        Inertia::flash('succes', match (true) {
            $c->tip === 'medical' => 'Concediul medical a fost înregistrat. Adu certificatul la contabilitate.',
            $c->stare === 'aprobat' => "Aprobat automat: {$c->zile} zile, fără conflicte.",
            default => 'Cererea a fost trimisă spre decizie.',
        });

        return back();
    }

    /** Готовый вывод для руководителя и другие подходящие даты. */
    public function analiza(Request $request, Concediu $concediu, ProcesConcediu $proces): JsonResponse
    {
        abort_unless($proces->poateDecide($concediu, $this->actor($request)), 403);
        $argumente = [$concediu->angajat, $concediu->tip, $concediu->inceput, $concediu->sfarsit, $concediu];
        $rezultat = $proces->analizeaza(...$argumente);

        return response()->json([...$rezultat, 'alternative' => $rezultat['conflict'] ? $proces->alternative(...$argumente) : []]);
    }

    public function decizie(Request $request, Concediu $concediu, ProcesConcediu $proces): RedirectResponse
    {
        $d = $request->validate(['aprobat' => 'required|boolean', 'motiv' => 'nullable|string|max:255']);
        $proces->decide($concediu, $this->actor($request), (bool) $d['aprobat'], $d['motiv'] ?? null);
        Inertia::flash('succes', $d['aprobat'] ? 'Concediul a fost aprobat. Ordinul și plata sunt în sarcini.' : 'Cererea a fost respinsă.');

        return back();
    }

    /** @return array{string, CarbonImmutable, CarbonImmutable} */
    private function perioada(Request $request): array
    {
        $d = $request->validate([
            'tip' => ['required', Rule::in(ProcesConcediu::TIPURI)],
            'inceput' => 'required|date_format:Y-m-d',
            'sfarsit' => 'required|date_format:Y-m-d',
        ]);

        return [$d['tip'], CarbonImmutable::parse($d['inceput']), CarbonImmutable::parse($d['sfarsit'])];
    }
}
