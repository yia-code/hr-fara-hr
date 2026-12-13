<?php

namespace App\Http\Controllers;

use App\Hr\Calcule;
use App\Hr\Ceas;
use App\Hr\Procese\ProcesPlecare;
use App\Hr\Reguli;
use App\Http\Prezentare;
use App\Models\Angajat;
use App\Models\Plecare;
use App\Models\Sarcina;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PlecareController extends Controller
{
    public function index(Request $request, Ceas $ceas, Calcule $calcule): Response
    {
        $actor = $this->actor($request);
        $azi = $ceas->azi();
        $toate = in_array($actor->rol, ['director', 'contabil', 'it'], true);

        $dosare = Plecare::with('angajat')->latest('id')
            ->whereHas('angajat', fn ($q) => match (true) {
                $toate => $q,
                $actor->rol === 'sef' => $q->where('departament_id', $actor->departament_id)->orWhere('angajati.id', $actor->id),
                default => $q->whereKey($actor->id),
            })->get();
        $inCurs = Plecare::where('stare', 'in_curs')->pluck('angajat_id');
        $poatePleca = Angajat::where('stare', 'activ')->whereNotIn('id', $inCurs)
            ->when($actor->rol !== 'director', fn ($q) => $q->whereKey($actor->id))
            ->orderBy('prenume')->get();

        return Inertia::render('Plecari', [
            'poatePleca' => $poatePleca->map(fn (Angajat $a) => [
                'id' => $a->id, 'nume' => $a->numeComplet(), 'functie' => $a->functie,
                'ultima_zi' => Prezentare::data($calcule->ultimaZi($azi, $a->conducere)), 'conducere' => $a->conducere,
            ]),
            'dosare' => $dosare->map(function (Plecare $p) use ($actor, $azi, $calcule) {
                $limita = $calcule->retragerePanaLa($p->data_cerere);
                $vede = Prezentare::poateVedeaActe($actor, $p->angajat_id);

                return [
                    'id' => $p->id,
                    'nume' => $p->angajat->numeComplet(),
                    'functie' => $p->angajat->functie,
                    'stare' => $p->stare,
                    'data_cerere' => Prezentare::data($p->data_cerere),
                    'ultima_zi' => Prezentare::data($p->ultima_zi),
                    'retragere_pana' => Prezentare::data($limita),
                    'zile_nefolosite' => $vede ? $p->zile_nefolosite : null,
                    'compensatie' => $vede ? $p->compensatie : null,
                    'calcul' => $vede ? $this->calcul($p, $calcule) : null,
                    'suma_confirmata' => Sarcina::where(['subiect_type' => 'plecare', 'subiect_id' => $p->id, 'actiune' => 'confirma_suma'])->whereNotNull('facuta_la')->exists(),
                    'poateRetrage' => $p->stare === 'in_curs' && $azi->lte($limita) && ($actor->id === $p->angajat_id || $actor->rol === 'director'),
                    ...Prezentare::dosar($p, $azi, $actor),
                ];
            }),
        ]);
    }

    /** Откуда взялись дни: остаток на «Oameni» включает весь текущий год авансом, здесь только отработанные месяцы. */
    private function calcul(Plecare $p, Calcule $calcule): string
    {
        $luni = $calcule->luniLucrate($p->angajat->data_angajare, $p->ultima_zi);
        $peAn = app(Reguli::class)->norma('concediu_zile_an');
        $folosite = (int) round($luni * $peAn / 12 - $p->zile_nefolosite);

        return "{$luni} luni lucrate × {$peAn} / 12 − {$folosite} zile folosite";
    }

    public function store(Request $request, ProcesPlecare $proces): RedirectResponse
    {
        $d = $request->validate(['angajat_id' => 'required|integer', 'data_cerere' => 'required|date_format:Y-m-d']);
        $p = $proces->inregistreaza(Angajat::findOrFail($d['angajat_id']), CarbonImmutable::parse($d['data_cerere']), $this->actor($request));
        Inertia::flash('succes', "Cererea de demisie a fost înregistrată. Ultima zi de muncă: {$p->ultima_zi->format('d.m.Y')}.");

        return back();
    }

    public function retragere(Request $request, Plecare $plecare, ProcesPlecare $proces): RedirectResponse
    {
        $proces->retrage($plecare, $this->actor($request));
        Inertia::flash('succes', 'Cererea de demisie a fost retrasă.');

        return back();
    }
}
