<?php

namespace App\Http\Controllers;

use App\Hr\Ceas;
use App\Hr\Procese\Automatizari;
use App\Models\Angajat;
use App\Models\Jurnal;
use App\Models\Mesaj;
use App\Models\Setare;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class DemoController extends Controller
{
    public function rol(Request $request): RedirectResponse
    {
        $d = $request->validate(['angajat_id' => ['required', 'integer', Rule::exists('angajati', 'id')->where('stare', 'activ')]]);
        $request->session()->put('actor_id', $d['angajat_id']);

        // Angajări видит только директор: другая роль на этом экране получила бы 403.
        $deUnde = parse_url(url()->previous(), PHP_URL_PATH);
        if ($deUnde === '/angajari' && Angajat::find($d['angajat_id'])->rol !== 'director') {
            return redirect('/azi');
        }

        return back();
    }

    /** Кнопка для видео: сдвинуть демо-дату и выполнить автоматику этого дня. */
    public function ziuaUrmatoare(Ceas $ceas, Automatizari $automatizari): RedirectResponse
    {
        abort_unless((bool) Setare::find('data_demo')?->valoare, 403, 'Disponibil doar în demo.');
        [$jurnal, $mesaje] = [Jurnal::max('id') ?? 0, Mesaj::max('id') ?? 0];
        $azi = DB::transaction(function () use ($ceas, $automatizari) {
            $azi = $ceas->ziuaUrmatoare();
            $automatizari->ruleaza();

            return $azi;
        });
        $actiuni = Jurnal::where('id', '>', $jurnal)->count();
        $noi = Mesaj::where('id', '>', $mesaje)->count();
        $facute = array_filter([
            $actiuni ? 'a făcut singură '.self::numar($actiuni, 'acțiune', 'acțiuni') : null,
            $noi ? 'a trimis '.self::numar($noi, 'mesaj', 'mesaje') : null,
        ]);
        Inertia::flash('succes', "Azi este {$azi->format('d.m.Y')}. ".($facute ? 'Aplicația '.implode(' și ', $facute).'.' : 'Nimic de făcut azi.'));

        return back();
    }

    /** 1 mesaj, 2 mesaje, 20 de mesaje. */
    private static function numar(int $n, string $unu, string $multe): string
    {
        return match (true) {
            $n === 1 => "1 {$unu}",
            $n % 100 === 0 || $n % 100 >= 20 => "{$n} de {$multe}",
            default => "{$n} {$multe}",
        };
    }
}
