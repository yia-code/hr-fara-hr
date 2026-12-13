<?php

namespace Tests\Unit;

use App\Hr\Calcule;
use App\Hr\Calendar;
use App\Hr\Reguli;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class CalculeTest extends TestCase
{
    private function calcule(array $modificari = []): Calcule
    {
        $reguli = new Reguli(require __DIR__.'/../../config/hr.php', $modificari);

        return new Calcule($reguli, new Calendar($reguli));
    }

    private function zi(string $zi): CarbonImmutable
    {
        return CarbonImmutable::parse($zi);
    }

    public function test_ultima_zi(): void
    {
        $this->assertSame('2026-12-28', $this->calcule()->ultimaZi($this->zi('2026-12-14'))->toDateString());
        $this->assertSame('2027-01-14', $this->calcule()->ultimaZi($this->zi('2026-12-14'), true)->toDateString());
        $this->assertSame('2027-02-28', $this->calcule()->ultimaZi($this->zi('2027-01-31'), true)->toDateString());
        $this->assertSame('2026-12-21', $this->calcule()->retragerePanaLa($this->zi('2026-12-14'))->toDateString());
    }

    public function test_perioada_de_proba(): void
    {
        $c = $this->calcule();
        $this->assertSame('2027-04-10', $c->sfarsitProba($this->zi('2027-01-11'), 3)->toDateString());
        $this->assertSame('2027-07-10', $c->sfarsitProba($this->zi('2027-01-11'), 12)->toDateString()); // не больше 6 месяцев
        $this->assertSame('2027-02-09', $c->sfarsitProba($this->zi('2027-01-11'), 3, true)->toDateString()); // 30 дней
    }

    public function test_termene(): void
    {
        $c = $this->calcule();
        $this->assertSame('2027-01-25', $c->termenIrm19($this->zi('2027-01-11'))->toDateString());
        $this->assertSame('2026-12-29', $c->termenOrdinAngajare($this->zi('2026-12-23'))->toDateString());
        $this->assertSame('2026-12-18', $c->termenIndemnizatie($this->zi('2026-12-21'))->toDateString());
        $this->assertSame('2026-12-31', $c->termenIndemnizatie($this->zi('2027-01-04'))->toDateString(), '1 ianuarie e sărbătoare');
        $this->assertSame('2027-03-05', $c->termenIndemnizatie($this->zi('2027-03-10'))->toDateString(), '7 martie e duminică, 6 sâmbătă');
        $this->assertSame('2027-07-11', $c->primulConcediuDin($this->zi('2027-01-11'))->toDateString());
    }

    public function test_sold_pe_an_de_munca(): void
    {
        $c = $this->calcule();
        $this->assertSame(28, $c->soldConcediu($this->zi('2025-03-10'), 0, $this->zi('2026-03-09')));
        $this->assertSame(56, $c->soldConcediu($this->zi('2025-03-10'), 0, $this->zi('2026-03-10')));
        $this->assertSame(-2, $c->soldConcediu($this->zi('2025-03-10'), 30, $this->zi('2025-12-01')));
        $this->assertSame(0, $c->soldConcediu($this->zi('2027-01-11'), 0, $this->zi('2026-12-12')));
    }

    public function test_compensatie_la_plecare(): void
    {
        $c = $this->calcule();
        // Ровно год: 28 дней, использовано 8.
        $this->assertSame(20.0, $c->zileNefolosite($this->zi('2025-12-29'), $this->zi('2026-12-28'), 8));
        // 6 месяцев и 14 дней = 6 месяцев; 15 дней = 7.
        $this->assertSame(14.0, $c->zileNefolosite($this->zi('2026-01-01'), $this->zi('2026-07-14'), 0));
        $this->assertSame(16.33, $c->zileNefolosite($this->zi('2026-01-01'), $this->zi('2026-07-15'), 0));
        $this->assertSame(10000.0, $c->compensatie(20, 14700));
        $this->assertSame(0.0, $c->compensatie(-3, 14700));
    }

    public function test_normele_se_schimba_din_setari(): void
    {
        $this->assertSame(22, $this->calcule(['concediu_zile_an' => 22])->soldConcediu($this->zi('2026-01-05'), 0, $this->zi('2026-12-12')));
        $this->expectException(InvalidArgumentException::class);
        $this->calcule(['concediu_zile_an' => 0]);
    }
}
