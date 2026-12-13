<?php

namespace App\Http\Controllers;

use App\Hr\Procese\ProcesSarcini;
use App\Models\Plecare;
use App\Models\Sarcina;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SarcinaController extends Controller
{
    public function gata(Request $request, Sarcina $sarcina, ProcesSarcini $proces): RedirectResponse
    {
        $d = $request->validate(['suma' => 'nullable|numeric|min:0|max:100000000']);
        $proces->finalizeaza($sarcina, $this->actor($request), isset($d['suma']) ? (float) $d['suma'] : null);
        $subiect = $sarcina->subiect->refresh();
        Inertia::flash('succes', $subiect instanceof Plecare && $subiect->stare === 'inchisa'
            ? "Gata. Toate sarcinile sunt făcute: dosarul {$subiect->angajat->numeComplet()} a fost închis."
            : "Gata: {$sarcina->titlu}");

        return back();
    }
}
