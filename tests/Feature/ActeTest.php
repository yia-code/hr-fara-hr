<?php

namespace Tests\Feature;

use App\Hr\Acte;
use App\Hr\Reguli;
use App\Models\Angajat;
use App\Models\Plecare;
use App\Models\Setare;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class ActeTest extends TestCase
{
    use RefreshDatabase;

    private function angajat(array $date = []): Angajat
    {
        return Angajat::create([
            'prenume' => 'Ana', 'nume' => 'Exemplu', 'functie' => 'programator', 'stare' => 'activ',
            'idnp' => '2000000000015', 'adresa' => 'mun. Chișinău, str. Test 2', 'iban' => 'MD24AG000225100013104168',
            'salariu' => 18000, 'data_angajare' => '2027-01-11', 'sfarsit_proba' => '2027-04-10', ...$date,
        ]);
    }

    public function test_acte_la_angajare(): void
    {
        $acte = app(Acte::class);
        $a = $this->angajat();
        $azi = CarbonImmutable::parse('2026-12-23');

        $contract = $acte->contract($a, $azi);
        foreach (['Ana Exemplu', '2000000000015', '18 000 lei', '11.01.2027', '10.04.2027', 'MD24AG000225100013104168'] as $text) {
            $this->assertStringContainsString($text, $contract);
        }
        $this->assertStringContainsString('25.01.2027', $acte->irm19($a, $azi, 'angajare', $a->data_angajare));
        $this->assertStringContainsString('29.12.2026', $acte->ordinAngajare($a, $azi));
    }

    public function test_contract_fara_ancheta_este_refuzat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(Acte::class)->contract($this->angajat(['idnp' => null]), CarbonImmutable::today());
    }

    public function test_datele_din_ancheta_nu_pot_introduce_html(): void
    {
        $html = app(Acte::class)->contract($this->angajat(['adresa' => '<script>x</script>']), CarbonImmutable::today());
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_concediu_si_sold(): void
    {
        $a = $this->angajat(['data_angajare' => '2026-01-12', 'zile_folosite_anterior' => 5]);
        $comun = ['inceput' => '2026-12-21', 'sfarsit' => '2026-12-30', 'zile' => 9];
        $c = $a->concedii()->create([...$comun, 'stare' => 'aprobat']);
        $a->concedii()->create([...$comun, 'tip' => 'medical', 'stare' => 'aprobat']);
        $a->concedii()->create([...$comun, 'stare' => 'respins']);

        $this->assertSame(14, $a->soldConcediu(CarbonImmutable::parse('2026-12-12')));
        $ordin = app(Acte::class)->ordinConcediu($c->fresh(), CarbonImmutable::parse('2026-12-14'));
        $this->assertStringContainsString('9 zile', $ordin);
        $this->assertStringContainsString('18.12.2026', $ordin);
    }

    public function test_acte_la_plecare(): void
    {
        $a = $this->angajat(['data_angajare' => '2025-12-29']);
        $a->echipamente()->create(['denumire' => 'Laptop', 'serie' => 'LT-7', 'predat_la' => '2025-12-29']);
        $a->echipamente()->create(['denumire' => 'Telefon', 'returnat_la' => '2026-06-01']);
        $p = Plecare::create(['angajat_id' => $a->id, 'data_cerere' => '2026-12-14', 'ultima_zi' => '2026-12-28', 'zile_nefolosite' => 20, 'compensatie' => 12244.9]);
        $azi = CarbonImmutable::parse('2026-12-14');

        $this->assertStringContainsString('12 244,90 lei', app(Acte::class)->ordinIncetare($p, $azi));
        $this->assertStringContainsString('28.12.2026', app(Acte::class)->adeverinta($p, $azi));
        $lista = app(Acte::class)->listaPredare($p, $azi);
        $this->assertStringContainsString('LT-7', $lista);
        $this->assertStringNotContainsString('Telefon', $lista);
    }

    public function test_setarile_din_baza_schimba_normele(): void
    {
        Setare::create(['cheie' => 'preaviz_zile', 'valoare' => 20]);
        $this->assertSame(20, app(Reguli::class)->norma('preaviz_zile'));
    }
}
