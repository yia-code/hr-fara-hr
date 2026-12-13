<?php

namespace App\Hr;

use App\Models\Angajat;
use App\Models\Concediu;
use App\Models\Plecare;
use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Готовит документы (HTML для печати). Подписывает всегда человек. */
final class Acte
{
    public const TITLURI = [
        'contract' => 'Contract individual de muncă',
        'irm19' => 'Date pentru IRM19',
        'ordin_angajare' => 'Ordin de angajare',
        'ordin_concediu' => 'Ordin de acordare a concediului',
        'ordin_incetare' => 'Ordin de încetare a contractului',
        'adeverinta' => 'Adeverință de muncă',
        'lista_predare' => 'Listă de predare',
    ];

    public function __construct(private Reguli $reguli, private Calcule $calcule) {}

    public function contract(Angajat $a, CarbonImmutable $data): string
    {
        $this->cereDatePersonale($a);

        return $this->randeaza('contract', $a, $data);
    }

    /** @param  string  $eveniment  angajare sau încetare */
    public function irm19(Angajat $a, CarbonImmutable $data, string $eveniment, CarbonImmutable $dataEveniment): string
    {
        $this->cereDatePersonale($a);

        return $this->randeaza('irm19', $a, $data, [
            'eveniment' => $eveniment,
            'dataEveniment' => $dataEveniment,
            'termen' => $this->calcule->termenIrm19($dataEveniment),
        ]);
    }

    public function ordinAngajare(Angajat $a, CarbonImmutable $data): string
    {
        return $this->randeaza('ordin_angajare', $a, $data, [
            'termen' => $this->calcule->termenOrdinAngajare($data),
        ]);
    }

    public function ordinConcediu(Concediu $c, CarbonImmutable $data): string
    {
        return $this->randeaza('ordin_concediu', $c->angajat, $data, [
            'concediu' => $c,
            'termenPlata' => $c->tip === 'anual' ? $this->calcule->termenIndemnizatie($c->inceput) : null,
        ]);
    }

    public function ordinIncetare(Plecare $p, CarbonImmutable $data): string
    {
        return $this->randeaza('ordin_incetare', $p->angajat, $data, ['plecare' => $p]);
    }

    public function adeverinta(Plecare $p, CarbonImmutable $data): string
    {
        return $this->randeaza('adeverinta', $p->angajat, $data, ['plecare' => $p]);
    }

    public function listaPredare(Plecare $p, CarbonImmutable $data): string
    {
        return $this->randeaza('lista_predare', $p->angajat, $data, [
            'plecare' => $p,
            'echipamente' => $p->angajat->echipamente()->whereNull('returnat_la')->get(),
        ]);
    }

    private function randeaza(string $tip, Angajat $a, CarbonImmutable $data, array $extra = []): string
    {
        return view("acte.{$tip}", [
            'titlu' => self::TITLURI[$tip],
            'a' => $a,
            'data' => $data,
            'r' => $this->reguli,
            ...$extra,
        ])->render();
    }

    private function cereDatePersonale(Angajat $a): void
    {
        foreach (['idnp' => 'IDNP', 'adresa' => 'adresa', 'iban' => 'IBAN'] as $camp => $nume) {
            if (blank($a->$camp)) {
                throw new InvalidArgumentException("Lipsește {$nume}: candidatul nu a completat ancheta.");
            }
        }
    }
}
