<?php

namespace App\Http\Controllers;

use App\Hr\Calendar;
use App\Hr\Ceas;
use App\Hr\Reguli;
use App\Hr\Validari;
use App\Models\Setare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class ReguliController extends Controller
{
    /** Настройки фирмы, которые меняются на экране; data_demo меняет только кнопка «следующий день». */
    private const FIRMA = [
        'nume' => 'required|string|max:120',
        'idno' => 'required|string|size:13',
        'adresa' => 'required|string|max:200',
        'hram' => ['nullable', 'regex:/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/'],
        'ordin_angajare_folosit' => 'required|boolean',
        'auto_aprobare_activa' => 'required|boolean',
        'auto_aprobare_zile_max' => 'required|integer|min:1|max:14',
        'escaladare_zile' => 'required|integer|min:1|max:14',
        'proba_avertizare_zile' => 'required|integer|min:1|max:60',
    ];

    public function index(Request $request, Reguli $reguli, Calendar $calendar, Ceas $ceas): Response
    {
        // С декабря полезнее видеть праздники следующего года.
        $an = $ceas->azi()->addMonth()->year;
        $implicit = config('hr');

        return Inertia::render('Reguli', [
            'poateEdita' => $this->actor($request)->rol === 'director',
            'norme' => collect($reguli->norme())->map(fn ($n, $cheie) => [
                'cheie' => $cheie, ...$n, 'implicit' => $implicit['norme'][$cheie]['valoare'],
            ])->values(),
            'setari' => collect(array_keys(self::FIRMA))->mapWithKeys(fn ($cheie) => [$cheie => $reguli->firma($cheie)]),
            'setariImplicite' => collect(array_keys(self::FIRMA))->mapWithKeys(fn ($cheie) => [$cheie => $implicit['firma'][$cheie]]),
            'an' => $an,
            'sarbatori' => collect($calendar->sarbatori($an))->map(fn ($nume, $zi) => ['data' => $zi, 'nume' => $nume])->values(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($this->actor($request)->rol === 'director', 403);
        $config = config('hr');
        $reguliNorme = [];
        foreach ($config['norme'] as $cheie => $norma) {
            $reguliNorme["norme.{$cheie}"] = 'required|numeric|gt:0|max:1000';
        }
        $reguliFirma = collect(self::FIRMA)->mapWithKeys(fn ($r, $cheie) => ["firma.{$cheie}" => $r])->all();
        $d = $request->validate([...$reguliNorme, ...$reguliFirma]);
        if ($eroare = Validari::idnp($d['firma']['idno'])) {
            return back()->withErrors(['firma.idno' => str_replace('IDNP', 'IDNO', $eroare)]);
        }

        $valori = [...array_map(fn ($v) => $v + 0, $d['norme']), ...$d['firma']];
        foreach (['ordin_angajare_folosit', 'auto_aprobare_activa'] as $cheie) {
            $valori[$cheie] = (bool) $valori[$cheie];
        }
        foreach (['auto_aprobare_zile_max', 'escaladare_zile', 'proba_avertizare_zile'] as $cheie) {
            $valori[$cheie] = (int) $valori[$cheie];
        }
        try {
            new Reguli($config, $valori);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['regula' => $e->getMessage()]);
        }

        DB::transaction(function () use ($valori, $config) {
            foreach ($valori as $cheie => $valoare) {
                $implicit = $config['norme'][$cheie]['valoare'] ?? $config['firma'][$cheie];
                // В базе храним только отличия от файла правил.
                if ($valoare == $implicit) {
                    Setare::whereKey($cheie)->delete();
                } else {
                    Setare::updateOrCreate(['cheie' => $cheie], ['valoare' => $valoare]);
                }
            }
        });
        Inertia::flash('succes', 'Regulile au fost salvate.');

        return back();
    }
}
