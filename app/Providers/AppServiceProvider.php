<?php

namespace App\Providers;

use Anthropic\Client;
use App\Hr\Analiza\Analiza;
use App\Hr\Analiza\AnalizorClaude;
use App\Hr\Analiza\AnalizorLocal;
use App\Hr\Ceas;
use App\Hr\Reguli;
use App\Models\Angajare;
use App\Models\Concediu;
use App\Models\Plecare;
use App\Models\Setare;
use GuzzleHttp\Client as GuzzleClient;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // scoped: правки из setari перечитываются на каждый запрос.
        $this->app->scoped(Reguli::class, fn () => new Reguli(
            config('hr'),
            Setare::all()->pluck('valoare', 'cheie')->all(),
        ));

        $this->app->bind(Client::class, fn () => new Client(
            apiKey: config('services.anthropic.key'),
            requestOptions: [
                'transporter' => new GuzzleClient(['timeout' => config('services.anthropic.timeout')]),
                'maxRetries' => 1,
            ],
        ));

        $this->app->bind(Analiza::class, fn ($app) => new Analiza(
            $app->make(AnalizorLocal::class),
            config('services.anthropic.key')
                ? new AnalizorClaude($app->make(Client::class), config('services.anthropic.model'))
                : null,
            $app->make(Ceas::class),
            $app->make(Reguli::class),
        ));
    }

    public function boot(): void
    {
        Relation::morphMap([
            'angajare' => Angajare::class,
            'concediu' => Concediu::class,
            'plecare' => Plecare::class,
        ]);

        // Изменённая настройка действует сразу, даже внутри того же запроса.
        Setare::saved(fn () => $this->app->forgetInstance(Reguli::class));
        Setare::deleted(fn () => $this->app->forgetInstance(Reguli::class));
    }
}
