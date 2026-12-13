<?php

namespace App\Http\Controllers;

use App\Hr\Analiza\Analiza;
use App\Hr\Ceas;
use App\Hr\Procese\ProcesAngajare;
use App\Hr\Reguli;
use App\Http\Prezentare;
use App\Models\Angajare;
use App\Models\Departament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AngajareController extends Controller
{
    public function index(Request $request, Ceas $ceas): Response
    {
        $actor = $this->actor($request);
        abort_unless($actor->rol === 'director', 403);
        $azi = $ceas->azi();

        return Inertia::render('Angajari', [
            'departamente' => Departament::orderBy('nume')->get(['id', 'nume']),
            'dosare' => Angajare::with('angajat.departament')->latest('id')->get()->map(fn (Angajare $d) => [
                'id' => $d->id,
                'stare' => $d->stare,
                'nume' => $d->angajat->numeComplet(),
                'functie' => $d->angajat->functie,
                'departament' => $d->angajat->departament?->nume,
                'salariu' => $d->angajat->salariu,
                'data_angajare' => Prezentare::data($d->angajat->data_angajare),
                'sfarsit_proba' => Prezentare::data($d->angajat->sfarsit_proba),
                'sursa' => $d->sursa_analiza,
                // В демо письмо никуда не уходит, поэтому ссылку на анкету показываем здесь.
                'link' => $d->stare === 'ancheta' ? url("/ancheta/{$d->token}") : null,
                ...Prezentare::dosar($d, $azi, $actor),
            ]),
        ]);
    }

    /** Текст -> черновик формы, без сохранения. */
    public function citeste(Request $request, Analiza $analiza): JsonResponse
    {
        abort_unless($this->actor($request)->rol === 'director', 403);

        return response()->json($analiza->angajare($request->validate(['text' => 'required|string|max:2000'])['text']));
    }

    public function store(Request $request, ProcesAngajare $proces): RedirectResponse
    {
        $dosar = $proces->creeaza($request->validate([
            'prenume' => 'required|string|max:100',
            'nume' => 'required|string|max:100',
            'functie' => 'required|string|max:100',
            'departament_id' => 'nullable|integer|exists:departamente,id',
            'email' => 'nullable|email|max:255',
            'salariu' => 'required|integer|min:1|max:10000000',
            'data_angajare' => 'required|date_format:Y-m-d',
            'proba_luni' => 'nullable|integer|min:0|max:24',
            'necalificat' => 'boolean',
            'text_original' => 'nullable|string|max:2000',
            'sursa_analiza' => 'nullable|in:claude,local,formular',
        ]), $this->actor($request));
        Inertia::flash('succes', "Dosarul pentru {$dosar->angajat->numeComplet()} a fost creat. Candidatul a primit linkul către anchetă.");

        return back();
    }

    /** Кандидат заходит по личной ссылке, без роли. */
    public function ancheta(string $token, Reguli $reguli): Response
    {
        $dosar = Angajare::with('angajat')->where('token', $token)->firstOrFail();

        return Inertia::render('Ancheta', [
            'token' => $token,
            'trimisa' => $dosar->stare !== 'ancheta',
            'prenume' => $dosar->angajat->prenume,
            'functie' => $dosar->angajat->functie,
            'data_angajare' => Prezentare::data($dosar->angajat->data_angajare),
            'firma' => $reguli->firma('nume'),
        ]);
    }

    public function completeaza(Request $request, string $token, ProcesAngajare $proces): RedirectResponse
    {
        $proces->completeazaAncheta(Angajare::where('token', $token)->firstOrFail(), $request->validate([
            'idnp' => 'required|string|max:30',
            'adresa' => 'required|string|max:255',
            'telefon' => ['required', 'string', 'max:30', 'regex:/^\+?[\d\s()\-]{6,}$/'],
            'iban' => 'required|string|max:50',
        ]));

        return back();
    }
}
