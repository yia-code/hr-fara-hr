<?php

namespace App\Hr;

use App\Models\Setare;
use Carbon\CarbonImmutable;

/** Единственный источник «сегодня»: настоящая дата или демо-дата из настроек. */
final class Ceas
{
    public function azi(): CarbonImmutable
    {
        $demo = Setare::find('data_demo')?->valoare;

        return $demo ? CarbonImmutable::parse($demo)->startOfDay() : CarbonImmutable::today();
    }

    public function acum(): CarbonImmutable
    {
        return $this->azi()->setTimeFrom(CarbonImmutable::now());
    }

    public function ziuaUrmatoare(): CarbonImmutable
    {
        $maine = $this->azi()->addDay();
        Setare::updateOrCreate(['cheie' => 'data_demo'], ['valoare' => $maine->toDateString()]);

        return $maine;
    }
}
