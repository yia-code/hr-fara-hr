<?php

namespace Database\Seeders;

use App\Hr\Procese\ProcesConcediu;
use App\Models\Angajat;
use App\Models\Departament;
use App\Models\Setare;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/** Вымышленная фирма. Демо начинается в понедельник 14 декабря 2026. */
class DatabaseSeeder extends Seeder
{
    private int $nr = 0;

    public function run(ProcesConcediu $concedii): void
    {
        Setare::create(['cheie' => 'data_demo', 'valoare' => '2026-12-14']);

        $dev = Departament::create(['nume' => 'Dezvoltare', 'prezenta_minima' => 2]);
        $vanzari = Departament::create(['nume' => 'Vânzări', 'prezenta_minima' => 1]);
        $admin = Departament::create(['nume' => 'Administrație', 'prezenta_minima' => 1]);

        $director = $this->angajat('Victor', 'Munteanu', 'director', 'director', null, 45000, '2018-03-01', 190, ['conducere' => true]);
        $elena = $this->angajat('Elena', 'Ciobanu', 'șefă departament dezvoltare', 'sef', $dev, 32000, '2019-09-02', 180);
        $this->angajat('Sergiu', 'Lupu', 'șef departament vânzări', 'sef', $vanzari, 28000, '2020-02-10', 170);
        $this->angajat('Maria', 'Lungu', 'contabil-șef', 'contabil', $admin, 24000, '2019-01-14', 205, ['conducere' => true]);
        $this->angajat('Andrei', 'Popa', 'administrator IT', 'it', $admin, 22000, '2021-06-07', 140);
        $this->angajat('Ion', 'Rusu', 'programator', 'salariat', $dev, 26000, '2023-04-03', 90);
        $daria = $this->angajat('Daria', 'Moraru', 'programatoare', 'salariat', $dev, 25000, '2022-11-01', 110);
        $vlad = $this->angajat('Vlad', 'Cebotari', 'programator', 'salariat', $dev, 23000, '2024-05-13', 60);
        $this->angajat('Olga', 'Rotaru', 'manager de vânzări', 'salariat', $vanzari, 18000, '2025-10-01', 18);

        // Два одобренных отпуска: третий программист на те же даты даёт конфликт.
        foreach ([[$daria, '2026-12-21', '2026-12-31'], [$vlad, '2026-12-22', '2026-12-28']] as [$cine, $de, $pana]) {
            $c = $concedii->solicita($cine, 'anual', CarbonImmutable::parse($de), CarbonImmutable::parse($pana));
            $concedii->decide($c, $elena, true);
        }
    }

    private function angajat(string $prenume, string $nume, string $functie, string $rol, ?Departament $d, int $salariu, string $din, int $folosite, array $extra = []): Angajat
    {
        $nr = ++$this->nr;
        $a = Angajat::create([
            'prenume' => $prenume, 'nume' => $nume, 'functie' => $functie, 'rol' => $rol, 'stare' => 'activ',
            'departament_id' => $d?->id, 'salariu' => $salariu, 'data_angajare' => $din, 'zile_folosite_anterior' => $folosite,
            'idnp' => $this->idnp($nr), 'iban' => $this->iban($nr), 'telefon' => sprintf('+373 600 00 %03d', $nr),
            'adresa' => "mun. Chișinău, str. Exemplu {$nr}",
            'email' => strtolower(Str::ascii("{$prenume}.{$nume}")).'@example.com',
            ...$extra,
        ]);
        $a->echipamente()->createMany([
            ['denumire' => 'Laptop', 'serie' => sprintf('LT-%03d', $nr), 'predat_la' => $din],
            ['denumire' => 'Cartelă de acces', 'serie' => sprintf('CA-%03d', $nr), 'predat_la' => $din],
        ]);

        return $a;
    }

    /** Номер вида 20000000000NX с верной контрольной цифрой. */
    private function idnp(int $nr): string
    {
        $baza = '2'.str_pad((string) $nr, 11, '0', STR_PAD_LEFT);
        $suma = 0;
        for ($i = 0; $i < 12; $i++) {
            $suma += (int) $baza[$i] * [7, 3, 1][$i % 3];
        }

        return $baza.$suma % 10;
    }

    /** Счёт в несуществующем банке XX с верными контрольными цифрами. */
    private function iban(int $nr): string
    {
        $cont = 'XX'.str_pad((string) $nr, 18, '0', STR_PAD_LEFT);
        $rest = 0;
        foreach (str_split($cont.'MD00') as $c) {
            $rest = ctype_digit($c) ? ($rest * 10 + (int) $c) % 97 : ($rest * 100 + ord($c) - 55) % 97;
        }

        return sprintf('MD%02d', 98 - $rest).$cont;
    }
}
