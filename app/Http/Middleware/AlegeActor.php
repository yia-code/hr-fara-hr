<?php

namespace App\Http\Middleware;

use App\Hr\Procese\Registru;
use App\Models\Angajat;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Демо без паролей: роль выбирается списком и хранится в сессии, по умолчанию директор. */
class AlegeActor
{
    public function __construct(private Registru $registru) {}

    public function handle(Request $request, Closure $next): Response
    {
        $actor = Angajat::where('stare', 'activ')->find($request->session()->get('actor_id')) ?? $this->registru->director();
        abort_if($actor === null, 503, 'Nu există date demo. Rulează: php artisan migrate:fresh --seed');
        $request->attributes->set('actor', $actor);

        return $next($request);
    }
}
