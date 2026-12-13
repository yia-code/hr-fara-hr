<?php

namespace Tests\Feature;

use App\Models\Angajare;
use App\Models\Angajat;
use App\Models\Document;
use App\Models\Mesaj;
use App\Models\Sarcina;
use Illuminate\Testing\TestResponse;

class AngajareTest extends ProcesTestCase
{
    private function angajeaza(array $d = [], string $cine = 'Victor'): TestResponse
    {
        return $this->ca($cine)->post('/angajari', ['prenume' => 'Ana', 'nume' => 'Sandu', 'functie' => 'programator',
            'salariu' => 18000, 'data_angajare' => '2027-01-11', 'proba_luni' => 3, ...$d]);
    }

    private function completeaza(array $d = [], ?string $token = null): TestResponse
    {
        // 2 * 7 + 9 * 3 = 41, контрольная цифра 1.
        return $this->post('/ancheta/'.($token ?? Angajare::firstOrFail()->token), ['idnp' => '2000000000901',
            'adresa' => 'mun. Chișinău, str. Test 5', 'telefon' => '+373 600 11 222', 'iban' => 'MD24 AG00 0225 1000 1310 4168', ...$d]);
    }

    public function test_de_la_text_la_salariat_activ(): void
    {
        $draft = $this->ca('Victor')->postJson('/angajari/citeste', ['text' => 'Angajăm pe Ana Sandu, programator, 18 000 lei, din 11 ianuarie, probă 3 luni'])
            ->assertOk()->assertJson(['sursa' => 'local', 'lipsesc' => []])->json('date');
        $this->assertSame(0, Angajare::count()); // чтение ничего не сохраняет

        $this->angajeaza($draft)->assertSessionHasNoErrors();
        $dosar = Angajare::firstOrFail();
        $this->assertSame('2027-04-10', $dosar->angajat->sfarsit_proba->toDateString());
        $this->assertSame(3, $dosar->angajat->echipamente()->count());
        $this->assertStringContainsString($dosar->token, Mesaj::latest('id')->first()->corp);

        $this->completeaza()->assertSessionHasNoErrors();
        $this->assertSame('semnare', $dosar->refresh()->stare);
        $this->assertSame('MD24AG000225100013104168', $dosar->angajat->refresh()->iban);
        $this->assertSame(['contract', 'irm19'], Document::where('subiect_type', 'angajare')->orderBy('id')->pluck('tip')->all());

        $this->gata('Semnează contractul', 'Victor')->assertSessionHasNoErrors();
        $this->assertSame('semnat', $dosar->refresh()->stare);
        $this->assertNotNull(Document::where('tip', 'contract')->first()->semnat_la);
        // 14 декабря + 3 рабочих дня; 11 января + 10 рабочих дней.
        $this->assertSame('2026-12-17', $this->sarcina('Semnează ordinul de angajare')->termen->toDateString());
        $this->assertSame('2027-01-25', $this->sarcina('Depune IRM19')->termen->toDateString());
        $this->gata('Pregătește echipamentul', 'Andrei')->assertSessionHasNoErrors();
        $this->assertSame(0, $dosar->angajat->echipamente()->whereNull('predat_la')->count());

        $this->panaLa('2027-01-10');
        $this->assertSame('candidat', $dosar->angajat->refresh()->stare);
        $this->panaLa('2027-01-11');
        $this->assertSame('activ', $dosar->angajat->refresh()->stare);
        $this->assertTrue(Mesaj::where('subiect', 'Bine ai venit!')->exists());
        $this->assertJurnal('AUTOMAT', 'A activat salariatul');

        // За 14 дней до конца испытательного срока, один раз.
        $this->panaLa('2027-03-26');
        $this->assertSame(0, Sarcina::where('actiune', 'evalueaza_proba')->count());
        $this->panaLa('2027-03-30');
        $this->assertSame(1, Sarcina::where('actiune', 'evalueaza_proba')->count());
    }

    public function test_fara_contract_semnat_nu_se_activeaza(): void
    {
        $this->angajeaza(['data_angajare' => '2026-12-16']);
        $this->panaLa('2026-12-18');
        $this->assertSame('candidat', $this->om('Ana')->stare);
        $this->assertSame(1, Mesaj::where('subiect', 'like', 'Contract nesemnat%')->count());

        // Подписали с опозданием: активируется сразу.
        $this->completeaza();
        $this->gata('Semnează contractul', 'Victor');
        $this->assertSame('activ', $this->om('Ana')->stare);
    }

    public function test_ancheta_refuza_date_gresite(): void
    {
        $this->angajeaza();
        $this->completeaza(['idnp' => '2000000000902'])->assertSessionHasErrors('idnp');
        $this->completeaza(['iban' => 'MD24AG000225100013104169'])->assertSessionHasErrors('iban');
        $this->completeaza(['idnp' => $this->om('Ion')->idnp])->assertSessionHasErrors('idnp');
        $this->completeaza(token: 'gresit')->assertNotFound();
        $this->assertSame('ancheta', Angajare::first()->stare);

        $this->completeaza()->assertSessionHasNoErrors();
        $this->completeaza()->assertSessionHasErrors('regula'); // вторая отправка
    }

    public function test_cine_si_cand_poate_angaja(): void
    {
        $this->angajeaza(cine: 'Ion')->assertSessionHasErrors('regula');
        $this->angajeaza(['data_angajare' => '2026-12-13'])->assertSessionHasErrors('data_angajare');
        $this->angajeaza(['proba_luni' => 7])->assertSessionHasErrors('proba_luni');
        $this->ca('Ion')->postJson('/angajari/citeste', ['text' => 'x'])->assertForbidden();
        $this->assertSame(0, Angajat::where('stare', 'candidat')->count());
    }

    public function test_contractul_il_semneaza_doar_directorul(): void
    {
        $this->angajeaza();
        $this->completeaza();
        $this->gata('Semnează contractul', 'Maria')->assertSessionHasErrors('regula');
        $this->assertSame('semnare', Angajare::first()->stare);
    }
}
