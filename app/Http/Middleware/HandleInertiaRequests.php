<?php

namespace App\Http\Middleware;

use App\Hr\Ceas;
use App\Hr\Reguli;
use App\Http\Prezentare;
use App\Models\Angajat;
use App\Models\Sarcina;
use App\Models\Setare;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * Общие данные всех экранов. Замыкания считаются при отрисовке,
     * то есть уже после AlegeActor; на анкете кандидата actor пустой.
     */
    public function share(Request $request): array
    {
        $actor = fn (): ?Angajat => $request->attributes->get('actor');

        return [
            ...parent::share($request),
            'firma' => fn () => app(Reguli::class)->firma('nume'),
            'azi' => fn () => app(Ceas::class)->azi()->toDateString(),
            'demo' => fn () => (bool) Setare::find('data_demo')?->valoare,
            'actor' => fn () => $actor() ? [
                'id' => $actor()->id,
                'nume' => $actor()->numeComplet(),
                'rol' => $actor()->rol,
                'rol_nume' => Prezentare::ROLURI[$actor()->rol],
                'sarcini' => Sarcina::deschise()->pentru($actor())->count(),
            ] : null,
            'persoane' => fn () => $actor() ? Angajat::where('stare', 'activ')->orderByRaw(Prezentare::ORDINE_ROLURI)->orderBy('prenume')->get()
                ->map(fn (Angajat $a) => ['id' => $a->id, 'nume' => $a->numeComplet(), 'rol' => Prezentare::ROLURI[$a->rol]]) : [],
        ];
    }
}
