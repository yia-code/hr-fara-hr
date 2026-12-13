<?php

namespace Tests\Unit;

use App\Hr\Calendar;
use App\Hr\Reguli;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CalendarTest extends TestCase
{
    private function calendar(array $modificari = []): Calendar
    {
        return new Calendar(new Reguli(require __DIR__.'/../../config/hr.php', $modificari));
    }

    private function zi(string $zi): CarbonImmutable
    {
        return CarbonImmutable::parse($zi);
    }

    /** Известные даты православной Пасхи. */
    #[DataProvider('pasti')]
    public function test_paste(int $an, string $asteptat): void
    {
        $this->assertSame($asteptat, $this->calendar()->paste($an)->toDateString());
    }

    public static function pasti(): array
    {
        return [[2021, '2021-05-02'], [2022, '2022-04-24'], [2023, '2023-04-16'], [2024, '2024-05-05'],
            [2025, '2025-04-20'], [2026, '2026-04-12'], [2027, '2027-05-02']];
    }

    public function test_sarbatori_2026(): void
    {
        $this->assertSame([
            '2026-01-01', '2026-01-07', '2026-01-08', '2026-03-08', '2026-04-12', '2026-04-13', '2026-04-20',
            '2026-05-01', '2026-05-09', '2026-06-01', '2026-08-27', '2026-08-31', '2026-10-14', '2026-12-25',
        ], array_keys($this->calendar()->sarbatori(2026)));
    }

    public function test_hramul_se_schimba_din_setari(): void
    {
        $this->assertNull($this->calendar(['hram' => null])->sarbatoare($this->zi('2026-10-14')));
        $this->assertNotNull($this->calendar(['hram' => '05-22'])->sarbatoare($this->zi('2026-05-22')));
    }

    public function test_exemplul_din_plan_21_30_decembrie(): void
    {
        $rezultat = $this->calendar()->zileConcediu($this->zi('2026-12-21'), $this->zi('2026-12-30'));
        $this->assertSame(10, $rezultat['total']);
        $this->assertSame(9, $rezultat['zile']);
        $this->assertSame(['2026-12-25'], array_keys($rezultat['sarbatori']));
    }

    public function test_concediu_peste_anul_nou(): void
    {
        // 28.12-10.01 = 14 дней, минус 1, 7 и 8 января.
        $this->assertSame(11, $this->calendar()->zileConcediu($this->zi('2026-12-28'), $this->zi('2027-01-10'))['zile']);
    }

    public function test_o_singura_zi(): void
    {
        $this->assertSame(1, $this->calendar()->zileConcediu($this->zi('2026-12-21'), $this->zi('2026-12-21'))['zile']);
        $this->assertSame(0, $this->calendar()->zileConcediu($this->zi('2026-12-25'), $this->zi('2026-12-25'))['zile']);
    }

    public function test_interval_inversat_este_refuzat(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->calendar()->zileConcediu($this->zi('2026-12-30'), $this->zi('2026-12-21'));
    }

    public function test_zile_lucratoare_sar_weekendul_si_sarbatorile(): void
    {
        // Чт 24.12 + 1: 25-е праздник, 26-27 выходные.
        $this->assertSame('2026-12-28', $this->calendar()->adaugaZileLucratoare($this->zi('2026-12-24'), 1)->toDateString());
    }
}
