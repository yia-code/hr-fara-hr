<?php

namespace Tests\Feature;

use App\Hr\Ceas;
use App\Models\Document;
use App\Models\Mesaj;
use App\Models\Sarcina;
use App\Models\Setare;

class ConcediuTest extends ProcesTestCase
{
    public function test_concediu_scurt_se_aproba_singur(): void
    {
        $azi = app(Ceas::class)->azi();
        $sold = $this->om('Olga')->soldConcediu($azi);
        $this->cere('Olga', '2026-12-17', '2026-12-18')->assertSessionHasNoErrors();
        $c = $this->ultimulConcediu('Olga');
        $this->assertSame(['aprobat', true, 2], [$c->stare, $c->auto_aprobat, $c->zile]);
        $this->assertSame($sold - 2, $this->om('Olga')->soldConcediu($azi));
        $this->assertSame('2026-12-14', $this->sarcina('Plătește indemnizația')->termen->toDateString());
        $this->assertSame('director', $this->sarcina('Semnează ordinul de concediu')->rol);
    }

    public function test_aprobarea_automata_se_poate_opri(): void
    {
        Setare::create(['cheie' => 'auto_aprobare_activa', 'valoare' => false]);
        $this->cere('Olga', '2026-12-17', '2026-12-18');
        $this->assertSame('in_asteptare', $this->ultimulConcediu('Olga')->stare);
    }

    public function test_conflictul_il_decide_omul(): void
    {
        $draft = $this->ca('Ion')->postJson('/concedii/citeste', ['text' => 'Vreau concediu 21-30 decembrie'])->assertOk()->json('date');
        $this->assertSame(['tip' => 'anual', 'inceput' => '2026-12-21', 'sfarsit' => '2026-12-30'], $draft);

        // Двое из четырёх уже в отпуске: останется одна Elena, а минимум 2.
        $calcul = $this->postJson('/concedii/calculeaza', $draft)->assertOk()
            ->assertJson(['zile' => 9, 'total' => 10, 'conflict' => true, 'prezenti' => 1, 'prezenta_minima' => 2, 'auto' => false])->json();
        $this->assertCount(3, $calcul['alternative']);

        $this->post('/concedii', $draft)->assertSessionHasNoErrors();
        $c = $this->ultimulConcediu('Ion');
        $this->assertSame('in_asteptare', $c->stare);
        $this->assertSame($this->om('Elena')->id, $this->sarcina('Decide concediul')->angajat_id);

        $this->ca('Sergiu')->getJson("/concedii/{$c->id}/analiza")->assertForbidden();
        $this->ca('Elena')->getJson("/concedii/{$c->id}/analiza")->assertOk()->assertJson(['conflict' => true, 'erori' => []]);
        $this->gata('Decide concediul', 'Elena')->assertSessionHasErrors('regula');

        $url = "/concedii/{$c->id}/decizie";
        $this->ca('Ion')->post($url, ['aprobat' => true])->assertSessionHasErrors('regula');
        $this->ca('Elena')->post($url, ['aprobat' => false])->assertSessionHasErrors('motiv');
        $this->assertSame('in_asteptare', $c->refresh()->stare);
        $this->ca('Elena')->post($url, ['aprobat' => false, 'motiv' => 'Alege ianuarie'])->assertSessionHasNoErrors();
        $this->assertSame('respins', $c->refresh()->stare);
        $this->ca('Elena')->post($url, ['aprobat' => true])->assertSessionHasErrors('regula');
        $this->assertSame(0, Sarcina::where('actiune', 'decide_concediu')->deschise()->count());
    }

    public function test_alternativele_chiar_sunt_libere(): void
    {
        $alternative = $this->ca('Ion')->postJson('/concedii/calculeaza', ['tip' => 'anual', 'inceput' => '2026-12-21', 'sfarsit' => '2026-12-30'])->json('alternative');
        $this->assertNotEmpty($alternative);
        foreach ($alternative as $alt) {
            $this->postJson('/concedii/calculeaza', ['tip' => 'anual', 'inceput' => $alt['inceput'], 'sfarsit' => $alt['sfarsit']])
                ->assertJson(['erori' => [], 'conflict' => false, 'zile' => $alt['zile']]);
        }
    }

    public function test_seful_tace_si_cererea_urca_la_director(): void
    {
        $this->cere('Ion', '2027-02-01', '2027-02-14');
        $this->panaLa('2026-12-15');
        $this->assertNull($this->ultimulConcediu('Ion')->escaladat_la);
        $this->panaLa('2026-12-17');
        $this->assertNotNull($this->ultimulConcediu('Ion')->escaladat_la);
        $this->assertSame($this->om('Victor')->id, $this->sarcina('Decide concediul')->angajat_id);
        $this->assertSame(1, Mesaj::where('subiect', 'like', 'Cerere de concediu de decis%')->count());

        $this->ca('Victor')->post('/concedii/'.$this->ultimulConcediu('Ion')->id.'/decizie', ['aprobat' => true])->assertSessionHasNoErrors();
        $this->assertSame('aprobat', $this->ultimulConcediu('Ion')->stare);
    }

    public function test_seful_in_concediu_cererea_urca_imediat(): void
    {
        $this->cere('Elena', '2026-12-14', '2026-12-18', 'medical');
        $this->cere('Ion', '2027-02-01', '2027-02-14');
        $this->assertNotNull($this->ultimulConcediu('Ion')->escaladat_la);
    }

    public function test_cererea_sefului_o_decide_directorul(): void
    {
        $this->cere('Elena', '2027-02-01', '2027-02-14');
        $c = $this->ultimulConcediu('Elena');
        $this->ca('Elena')->post("/concedii/{$c->id}/decizie", ['aprobat' => true])->assertSessionHasErrors('regula');
        $this->assertSame($this->om('Victor')->id, $this->sarcina('Decide concediul')->angajat_id);
    }

    public function test_refuzuri(): void
    {
        $this->cere('Ion', '2026-12-10', '2026-12-16')->assertSessionHasErrors('regula');             // в прошлом
        $this->cere('Ion', '2027-02-10', '2027-02-01')->assertSessionHasErrors('sfarsit');            // наоборот
        $this->cere('Ion', '2027-02-01', '2027-02-28')->assertSessionHasErrors('regula');             // 28 дней, есть 22
        $this->cere('Ion', '2026-12-25', '2026-12-25')->assertSessionHasErrors('regula');             // только праздник
        $this->cere('Daria', '2026-12-30', '2027-01-03')->assertSessionHasErrors('regula');           // поверх своего
        $this->cere('Ion', '2027-01-04', '2027-03-10', 'neplatit')->assertSessionHasErrors('regula'); // больше 60
        $this->cere('Ion', '2027-01-04', '2029-01-04', 'neplatit')->assertSessionHasErrors('sfarsit');
        $this->assertSame(0, $this->om('Ion')->concedii()->count());
    }

    public function test_zilele_planificate_nu_se_pot_lua_de_doua_ori(): void
    {
        // Остаток Ion 22; новый рабочий год с 3 апреля даёт ещё 28.
        $this->cere('Ion', '2027-02-01', '2027-02-20')->assertSessionHasNoErrors(); // 20
        $this->ca('Ion')->postJson('/concedii/calculeaza', ['tip' => 'anual', 'inceput' => '2027-01-18', 'sfarsit' => '2027-01-20'])
            ->assertJson(['disponibil' => 2, 'erori' => ['Nu ajung zile: cerute 3, disponibile 2.']]);
        $this->postJson('/concedii/calculeaza', ['tip' => 'anual', 'inceput' => '2027-04-05', 'sfarsit' => '2027-04-09'])
            ->assertJson(['disponibil' => 30, 'erori' => []]);
    }

    public function test_medicalul_se_inregistreaza_peste_cel_anual(): void
    {
        $this->cere('Daria', '2026-12-21', '2026-12-23', 'medical')->assertSessionHasNoErrors();
        $this->assertSame('aprobat', $this->ultimulConcediu('Daria')->stare);
        $this->assertNotNull($this->sarcina('Reprogramează concediul anual'));
        $this->assertNotNull($this->sarcina('Primește certificatul medical'));
        // Больничный не оформляют приказом и не оплачивают как отпуск.
        $medical = $this->ultimulConcediu('Daria');
        $this->assertSame(0, Sarcina::where(['subiect_type' => 'concediu', 'subiect_id' => $medical->id])
            ->where(fn ($q) => $q->where('titlu', 'like', 'Semnează ordinul%')->orWhere('titlu', 'like', 'Plătește%'))->count());
        $this->assertSame(0, Document::where(['subiect_type' => 'concediu', 'subiect_id' => $medical->id])->count());
        $this->assertDatabaseHas('mesaje', ['subiect' => 'Concediul medical a fost înregistrat']);
        $this->cere('Daria', '2026-12-23', '2026-12-24', 'medical')->assertSessionHasErrors('regula');
    }
}
