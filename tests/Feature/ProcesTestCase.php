<?php

namespace Tests\Feature;

use App\Hr\Ceas;
use App\Models\Angajat;
use App\Models\Concediu;
use App\Models\Jurnal;
use App\Models\Sarcina;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Демо-фирма, «сегодня» понедельник 14 декабря 2026. */
abstract class ProcesTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['services.anthropic.key' => null]); // тесты никогда не ходят в сеть
    }

    protected function om(string $prenume): Angajat
    {
        return Angajat::where('prenume', $prenume)->firstOrFail();
    }

    protected function ca(string $prenume): static
    {
        return $this->withSession(['actor_id' => $this->om($prenume)->id]);
    }

    protected function panaLa(string $data): void
    {
        for ($i = 0; app(Ceas::class)->azi()->toDateString() < $data; $i++) {
            $this->assertLessThan(400, $i);
            $this->post('/ziua-urmatoare')->assertRedirect();
        }
    }

    protected function sarcina(string $titlu): Sarcina
    {
        return Sarcina::where('titlu', 'like', "{$titlu}%")->deschise()->latest('id')->firstOrFail();
    }

    protected function gata(string $titlu, string $cine, array $date = []): TestResponse
    {
        return $this->ca($cine)->post("/sarcini/{$this->sarcina($titlu)->id}/gata", $date);
    }

    protected function cere(string $cine, string $de, string $pana, string $tip = 'anual'): TestResponse
    {
        return $this->ca($cine)->post('/concedii', ['tip' => $tip, 'inceput' => $de, 'sfarsit' => $pana]);
    }

    protected function ultimulConcediu(string $cine): Concediu
    {
        return $this->om($cine)->concedii()->latest('id')->firstOrFail();
    }

    protected function assertJurnal(string $executant, string $inceput): void
    {
        $this->assertTrue(
            Jurnal::where('executant', $executant)->where('descriere', 'like', "{$inceput}%")->exists(),
            "Lipsește din jurnal: {$executant} {$inceput}",
        );
    }
}
