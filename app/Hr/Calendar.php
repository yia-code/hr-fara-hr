<?php

namespace App\Hr;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Праздники Молдовы, рабочие и календарные дни. */
final class Calendar
{
    /** @var array<int, array<string, string>> */
    private array $cache = [];

    public function __construct(private Reguli $reguli) {}

    /** Православная Пасха (алгоритм Меёса), верно для 1900-2099. */
    public function paste(int $an): CarbonImmutable
    {
        if ($an < 1900 || $an > 2099) {
            throw new InvalidArgumentException("An în afara intervalului 1900-2099: {$an}.");
        }
        $d = (19 * ($an % 19) + 15) % 30;
        $e = (2 * ($an % 4) + 4 * ($an % 7) - $d + 34) % 7;
        $n = $d + $e + 114;

        // Юлианская дата + 13 дней = григорианская.
        return CarbonImmutable::create($an, intdiv($n, 31), $n % 31 + 1)->addDays(13);
    }

    /** @return array<string, string> aaaa-ll-zz => denumire, по порядку */
    public function sarbatori(int $an): array
    {
        if (isset($this->cache[$an])) {
            return $this->cache[$an];
        }
        $zile = [];
        foreach ($this->reguli->sarbatoriFixe() as $lz => $nume) {
            $zile["{$an}-{$lz}"] = $nume;
        }
        $paste = $this->paste($an);
        $zile[$paste->toDateString()] = 'Paștele';
        $zile[$paste->addDay()->toDateString()] = 'A doua zi de Paște';
        $zile[$paste->addDays(8)->toDateString()] = 'Paștele Blajinilor';
        ksort($zile);

        return $this->cache[$an] = $zile;
    }

    public function sarbatoare(CarbonImmutable $zi): ?string
    {
        return $this->sarbatori($zi->year)[$zi->toDateString()] ?? null;
    }

    public function esteLucratoare(CarbonImmutable $zi): bool
    {
        return ! $zi->isWeekend() && $this->sarbatoare($zi) === null;
    }

    /** N-й рабочий день после даты; сама дата не считается. */
    public function adaugaZileLucratoare(CarbonImmutable $data, int $zile): CarbonImmutable
    {
        $zi = $data->startOfDay();
        while ($zile > 0) {
            $zi = $zi->addDay();
            if ($this->esteLucratoare($zi)) {
                $zile--;
            }
        }

        return $zi;
    }

    /**
     * Дни отпуска, обе границы включены. Праздники не списываются, выходные списываются.
     *
     * @return array{total: int, sarbatori: array<string, string>, zile: int}
     */
    public function zileConcediu(CarbonImmutable $inceput, CarbonImmutable $sfarsit): array
    {
        if ($sfarsit->lt($inceput)) {
            throw new InvalidArgumentException('Sfârșitul concediului este înaintea începutului.');
        }
        $total = 0;
        $sarbatori = [];
        for ($zi = $inceput->startOfDay(); $zi->lte($sfarsit); $zi = $zi->addDay()) {
            $total++;
            if ($nume = $this->sarbatoare($zi)) {
                $sarbatori[$zi->toDateString()] = $nume;
            }
        }

        return ['total' => $total, 'sarbatori' => $sarbatori, 'zile' => $total - count($sarbatori)];
    }
}
