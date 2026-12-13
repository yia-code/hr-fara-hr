<?php

namespace App\Http\Controllers;

use App\Hr\Ceas;
use App\Http\Prezentare;
use App\Models\Angajat;
use App\Models\Concediu;
use App\Models\Document;
use App\Models\Mesaj;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OameniController extends Controller
{
    /** Карточки сотрудников. IDNP, IBAN и зарплату видят директор, бухгалтер и сам сотрудник. */
    public function index(Request $request, Ceas $ceas): Response
    {
        $actor = $this->actor($request);
        $azi = $ceas->azi();
        $oameni = Angajat::with(['departament', 'echipamente', 'concedii' => fn ($q) => $q->latest('inceput')])
            ->orderByRaw("case stare when 'activ' then 1 when 'candidat' then 2 else 3 end")->orderByRaw(Prezentare::ORDINE_ROLURI)->orderBy('prenume')->get();
        $documente = Document::whereIn('angajat_id', $oameni->pluck('id'))->whereNull('anulat_la')->orderBy('id')->get()->groupBy('angajat_id');

        return Inertia::render('Oameni', [
            'oameni' => $oameni->map(function (Angajat $a) use ($actor, $azi, $documente) {
                $vede = Prezentare::poateVedeaActe($actor, $a->id);

                return [
                    'id' => $a->id,
                    'nume' => $a->numeComplet(),
                    'functie' => $a->functie,
                    'departament' => $a->departament?->nume,
                    'rol' => Prezentare::ROLURI[$a->rol],
                    'stare' => $a->stare,
                    'data_angajare' => Prezentare::data($a->data_angajare),
                    'sfarsit_proba' => Prezentare::data($a->sfarsit_proba),
                    'data_incetare' => Prezentare::data($a->data_incetare),
                    'sold' => $a->stare === 'activ' ? $a->soldConcediu($azi) : null,
                    'personal' => $vede ? [
                        'idnp' => $a->idnp, 'iban' => $a->iban, 'salariu' => $a->salariu,
                        'email' => $a->email, 'telefon' => $a->telefon, 'adresa' => $a->adresa,
                    ] : null,
                    'echipamente' => $a->echipamente->map(fn ($e) => [
                        'denumire' => $e->denumire, 'serie' => $e->serie,
                        'predat_la' => Prezentare::data($e->predat_la), 'returnat_la' => Prezentare::data($e->returnat_la),
                    ]),
                    'concedii' => $a->concedii->take(5)->map(fn (Concediu $c) => Prezentare::concediu($c->setRelation('angajat', $a))),
                    'documente' => $vede ? ($documente[$a->id] ?? collect())->map(Prezentare::document(...))->values() : [],
                ];
            }),
        ]);
    }

    /** Письма в демо никуда не уходят: это их журнал. */
    public function mesaje(Request $request): Response
    {
        $actor = $this->actor($request);

        return Inertia::render('Mesaje', [
            'toate' => $actor->rol === 'director',
            'mesaje' => Mesaj::when($actor->rol !== 'director', fn ($q) => $q->where('angajat_id', $actor->id))
                ->latest('id')->limit(200)->get()->map(fn (Mesaj $m) => [
                    'id' => $m->id, 'catre' => $m->catre, 'subiect' => $m->subiect, 'corp' => $m->corp,
                    'cand' => $m->created_at->format('Y-m-d H:i'),
                ]),
        ]);
    }
}
