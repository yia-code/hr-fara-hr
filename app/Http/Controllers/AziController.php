<?php

namespace App\Http\Controllers;

use App\Hr\Ceas;
use App\Http\Prezentare;
use App\Models\Angajare;
use App\Models\Concediu;
use App\Models\Jurnal;
use App\Models\Plecare;
use App\Models\Sarcina;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** «Azi»: что нужно сделать мне и что приложение уже сделало само. */
class AziController extends Controller
{
    public function __invoke(Request $request, Ceas $ceas): Response
    {
        $actor = $this->actor($request);
        $azi = $ceas->azi();
        $director = $actor->rol === 'director';
        $arata = fn ($sarcini) => $sarcini->map(fn (Sarcina $s) => Prezentare::sarcina($s, $azi))->values();
        $deschise = fn () => Sarcina::with(['angajat', 'subiect'])->deschise()->orderBy('termen')->orderBy('id');

        $jurnal = Jurnal::with('subiect.angajat')->latest('id')->limit(30)
            ->when(! $director, fn (Builder $q) => $q->whereHasMorph('subiect', ['angajare', 'concediu', 'plecare'],
                fn (Builder $q) => $q->where('angajat_id', $actor->id)));

        return Inertia::render('Azi', [
            'sarcini' => $arata($deschise()->pentru($actor)->get()),
            'altele' => $director ? $arata($deschise()->where(fn (Builder $q) => $q->where('rol', '!=', 'director')
                ->orWhere(fn (Builder $q) => $q->whereNotNull('angajat_id')->where('angajat_id', '!=', $actor->id)))->get()) : [],
            'jurnal' => $jurnal->get()->map(Prezentare::jurnal(...)),
            'rezumat' => $director ? [
                'intarziate' => Sarcina::deschise()->whereDate('termen', '<', $azi)->count(),
                'concedii' => Concediu::where('stare', 'in_asteptare')->count(),
                'angajari' => Angajare::where('stare', '!=', 'activ')->count(),
                'plecari' => Plecare::where('stare', 'in_curs')->count(),
            ] : null,
        ]);
    }
}
