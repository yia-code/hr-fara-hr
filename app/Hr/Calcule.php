<?php

namespace App\Hr;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Сроки, остатки отпуска и деньги. Только обычная арифметика, без ИИ. */
final class Calcule
{
    public function __construct(private Reguli $reguli, private Calendar $calendar) {}

    /** Последний день испытательного срока (включительно), не больше нормы. */
    public function sfarsitProba(CarbonImmutable $angajare, int $luni, bool $necalificat = false): CarbonImmutable
    {
        if ($luni < 1) {
            throw new InvalidArgumentException('Perioada de probă trebuie să fie de cel puțin o lună.');
        }
        $sfarsit = $angajare->addMonthsNoOverflow(min($luni, (int) $this->reguli->norma('proba_luni_max')))->subDay();
        if ($necalificat) {
            $limita = $angajare->addDays((int) $this->reguli->norma('proba_necalificat_zile') - 1);
            $sfarsit = $sfarsit->min($limita);
        }

        return $sfarsit;
    }

    public function termenOrdinAngajare(CarbonImmutable $semnareContract): CarbonImmutable
    {
        return $this->calendar->adaugaZileLucratoare($semnareContract, (int) $this->reguli->norma('ordin_angajare_zile'));
    }

    /** Срок подачи IRM19 после приёма, изменения или ухода. */
    public function termenIrm19(CarbonImmutable $eveniment): CarbonImmutable
    {
        return $this->calendar->adaugaZileLucratoare($eveniment, (int) $this->reguli->norma('irm19_zile'));
    }

    /**
     * Срок выплаты отпускных, если стороны не договорились о другой дате.
     * Выпал на выходной или праздник: платим в предыдущий рабочий день, не позже.
     */
    public function termenIndemnizatie(CarbonImmutable $inceputConcediu): CarbonImmutable
    {
        $termen = $inceputConcediu->subDays((int) $this->reguli->norma('indemnizatie_zile_inainte'));
        while (! $this->calendar->esteLucratoare($termen)) {
            $termen = $termen->subDay();
        }

        return $termen;
    }

    /** Отсчёт со следующего дня после заявления: 14 декабря -> 28 декабря. */
    public function ultimaZi(CarbonImmutable $cerere, bool $conducere = false): CarbonImmutable
    {
        return $conducere
            ? $cerere->addMonthsNoOverflow((int) $this->reguli->norma('preaviz_conducere_luni'))
            : $cerere->addDays((int) $this->reguli->norma('preaviz_zile'));
    }

    /** Последний день, когда заявление об уходе ещё можно отозвать. */
    public function retragerePanaLa(CarbonImmutable $cerere): CarbonImmutable
    {
        return $cerere->addDays((int) $this->reguli->norma('retragere_cerere_zile'));
    }

    /** С этой даты отпуск за первый год положен без разрешения фирмы. */
    public function primulConcediuDin(CarbonImmutable $angajare): CarbonImmutable
    {
        return $angajare->addMonthsNoOverflow((int) $this->reguli->norma('concediu_prim_an_luni'));
    }

    /**
     * Остаток на дату: полная норма за каждый начатый рабочий год (от даты приёма)
     * минус всё использованное. Может быть отрицательным.
     */
    public function soldConcediu(CarbonImmutable $angajare, int $zileFolosite, CarbonImmutable $laData): int
    {
        if ($laData->lt($angajare)) {
            return 0;
        }
        $aniInceputi = (int) $angajare->diff($laData)->format('%y') + 1;

        return $aniInceputi * (int) $this->reguli->norma('concediu_zile_an') - $zileFolosite;
    }

    /**
     * Неиспользованные дни при уходе: за неполный год пропорционально месяцам.
     * Отрицательный результат = отпуск взят авансом.
     */
    public function zileNefolosite(CarbonImmutable $angajare, CarbonImmutable $ultimaZi, int $zileFolosite): float
    {
        return round($this->luniLucrate($angajare, $ultimaZi) * $this->reguli->norma('concediu_zile_an') / 12 - $zileFolosite, 2);
    }

    /** Отработанные месяцы по последний день включительно; неполный месяц от 15 дней считается целым. */
    public function luniLucrate(CarbonImmutable $angajare, CarbonImmutable $ultimaZi): int
    {
        if ($ultimaZi->lt($angajare)) {
            throw new InvalidArgumentException('Ultima zi este înaintea angajării.');
        }
        $lucrat = $angajare->diff($ultimaZi->addDay());
        $luni = (int) $lucrat->format('%y') * 12 + (int) $lucrat->format('%m');

        return (int) $lucrat->format('%d') >= $this->reguli->norma('rotunjire_luna_zile') ? $luni + 1 : $luni;
    }

    /** Ориентировочная компенсация в леях; точную сумму подтверждает бухгалтер. */
    public function compensatie(float $zile, float $salariuLunar): float
    {
        return round(max(0, $zile) * $salariuLunar / $this->reguli->norma('zile_medii_luna'), 2);
    }
}
