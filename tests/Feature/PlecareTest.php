<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Mesaj;
use App\Models\Plecare;
use App\Models\Sarcina;
use Illuminate\Testing\TestResponse;

class PlecareTest extends ProcesTestCase
{
    private function pleaca(string $cine, string $data = '2026-12-14', ?string $actor = null): TestResponse
    {
        return $this->ca($actor ?? $cine)->post('/plecari', ['angajat_id' => $this->om($cine)->id, 'data_cerere' => $data]);
    }

    public function test_de_la_cerere_la_dosar_inchis(): void
    {
        $this->pleaca('Vlad')->assertSessionHasNoErrors();
        $p = Plecare::firstOrFail();
        $this->assertSame('2026-12-28', $p->ultima_zi->toDateString());
        // С 13.05.2024: 31 месяц и 16 дней = 32 месяца; 32 * 28 / 12 = 74,67; использовано 60 + 6.
        $this->assertSame(8.67, $p->zile_nefolosite);
        $this->assertSame(round(8.67 * 23000 / 29.4, 2), $p->compensatie);
        $this->assertSame(['ordin_incetare', 'adeverinta', 'lista_predare', 'irm19'],
            Document::where('subiect_type', 'plecare')->orderBy('id')->pluck('tip')->all());
        $this->assertSame(8, Sarcina::where('subiect_type', 'plecare')->count());

        $this->gata('Achită deplin', 'Maria')->assertSessionHasErrors('regula'); // сначала сумма
        $this->gata('Confirmă suma', 'Maria', ['suma' => 7000.5])->assertSessionHasNoErrors();
        $this->assertSame(7000.5, $p->refresh()->compensatie);
        $this->assertJurnal('OM', 'A corectat compensația');

        $this->panaLa('2026-12-28');
        $this->assertSame('activ', $this->om('Vlad')->stare); // последний день ещё рабочий
        foreach (['Semnează ordinul de încetare' => 'Victor', 'Semnează adeverința' => 'Victor', 'Preia lucrările' => 'Elena',
            'Primește echipamentul' => 'Andrei', 'Închide accesele' => 'Andrei', 'Achită deplin' => 'Maria'] as $titlu => $cine) {
            $this->gata($titlu, $cine)->assertSessionHasNoErrors();
        }
        $this->assertSame(0, $this->om('Vlad')->echipamente()->whereNull('returnat_la')->count());

        $this->panaLa('2026-12-30');
        $this->assertSame('plecat', $this->om('Vlad')->stare);
        $this->assertSame('in_curs', $p->refresh()->stare);
        $mesaj = Mesaj::where('subiect', 'like', 'Dosar neînchis%')->get();
        $this->assertCount(1, $mesaj);
        $this->assertStringContainsString('Depune IRM19', $mesaj[0]->corp);
        $this->assertStringNotContainsString('Închide accesele', $mesaj[0]->corp);

        $this->gata('Depune IRM19', 'Maria')->assertSessionHasNoErrors();
        $this->assertSame('inchisa', $p->refresh()->stare);
        $this->assertJurnal('AUTOMAT', 'A închis dosarul');
    }

    public function test_concediile_dupa_plecare_se_anuleaza_sau_se_scurteaza(): void
    {
        $this->cere('Daria', '2027-02-01', '2027-02-14');
        $this->pleaca('Daria'); // последний день 28.12, а отпуск 21-31.12 уже одобрен
        [$scurtat, $anulat] = $this->om('Daria')->concedii()->orderBy('id')->get()->all();
        $this->assertSame('2026-12-28', $scurtat->sfarsit->toDateString());
        $this->assertSame(7, $scurtat->zile); // 8 дней минус 25 декабря
        $this->assertSame('anulat', $anulat->stare);
        $this->assertSame(0, Sarcina::where(['subiect_type' => 'concediu', 'subiect_id' => $anulat->id])->deschise()->count());

        $acte = Document::where(['subiect_type' => 'concediu', 'subiect_id' => $scurtat->id])->orderBy('id')->get();
        $this->assertCount(2, $acte);
        $this->assertNotNull($acte[0]->anulat_la);
        $this->assertNull($acte[1]->anulat_la);
        $this->assertStringContainsString('28.12.2026', $acte[1]->continut);
    }

    public function test_retragerea_restabileste_concediile(): void
    {
        $this->cere('Daria', '2027-02-01', '2027-02-14'); // в ожидании
        $inainte = $this->om('Daria')->zileConcediuFolosite();
        $this->pleaca('Daria');
        $p = Plecare::first();
        // Отменённые дни остаются неиспользованными: 21–31.12 (10 дней) сократился до 21–28.12 (7 дней).
        $this->assertSame($inainte - 3, $this->om('Daria')->zileConcediuFolosite());

        $this->ca('Daria')->post("/plecari/{$p->id}/retragere")->assertSessionHasNoErrors();
        [$dec, $feb] = $this->om('Daria')->concedii()->orderBy('id')->get()->all();
        $this->assertSame(['aprobat', '2026-12-31', 10, null], [$dec->stare, $dec->sfarsit->toDateString(), $dec->zile, $dec->plecare_id]);
        $this->assertSame(['in_asteptare', '2027-02-14', null], [$feb->stare, $feb->sfarsit->toDateString(), $feb->motiv]);

        // Новый приказ на полный период, оплата и решение снова в задачах.
        $ordin = Document::where(['subiect_type' => 'concediu', 'subiect_id' => $dec->id])->whereNull('anulat_la')->sole();
        $this->assertStringContainsString('31.12.2026', $ordin->continut);
        $this->assertNotNull($this->sarcina('Plătește indemnizația de concediu: Daria'));
        $this->assertNotNull($this->sarcina('Decide concediul: Daria'));
        $this->assertSame($inainte, $this->om('Daria')->zileConcediuFolosite());
        $this->assertDatabaseHas('mesaje', ['corp' => 'Concediile anulate sau scurtate din cauza plecării au fost restabilite.']);
    }

    public function test_retragere_in_7_zile(): void
    {
        $this->pleaca('Ion');
        $this->panaLa('2026-12-21');
        $p = Plecare::first();
        $this->ca('Daria')->post("/plecari/{$p->id}/retragere")->assertSessionHasErrors('regula');
        $this->ca('Ion')->post("/plecari/{$p->id}/retragere")->assertSessionHasNoErrors();
        $this->assertSame('retrasa', $p->refresh()->stare);
        $this->assertNull($this->om('Ion')->data_incetare);
        $this->assertSame(0, Sarcina::where('subiect_type', 'plecare')->deschise()->count());
        $this->panaLa('2026-12-30');
        $this->assertSame('activ', $this->om('Ion')->stare);
    }

    public function test_retragere_tarzie_este_refuzata(): void
    {
        $this->pleaca('Ion');
        $this->panaLa('2026-12-22');
        $this->ca('Ion')->post('/plecari/'.Plecare::first()->id.'/retragere')->assertSessionHasErrors('regula');
    }

    public function test_conducerea_are_preaviz_de_o_luna_si_nu_isi_face_singura_plata(): void
    {
        $this->pleaca('Maria');
        $this->assertSame('2027-01-14', Plecare::first()->ultima_zi->toDateString());
        $this->assertSame('director', $this->sarcina('Achită deplin')->rol); // второго бухгалтера нет
    }

    public function test_cine_si_cand_poate_inregistra(): void
    {
        $this->pleaca('Ion', actor: 'Daria')->assertSessionHasErrors('regula');
        $this->pleaca('Ion', '2026-12-15')->assertSessionHasErrors('data_cerere');
        $this->pleaca('Ion', '2026-11-01')->assertSessionHasErrors('data_cerere');
        $this->pleaca('Ion', '2026-12-10', 'Victor')->assertSessionHasNoErrors();
        $this->pleaca('Ion')->assertSessionHasErrors('regula'); // вторая заявка
        $this->assertSame(1, Plecare::count());
    }
}
