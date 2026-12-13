<?php

namespace Tests\Unit;

use App\Hr\Analiza\AnalizorLocal;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AnalizorLocalTest extends TestCase
{
    #[DataProvider('cereri')]
    public function test_concediu(string $text, string $tip, ?string $inceput, ?string $sfarsit): void
    {
        $this->assertSame(
            ['tip' => $tip, 'inceput' => $inceput, 'sfarsit' => $sfarsit],
            (new AnalizorLocal)->concediu($text, CarbonImmutable::parse('2026-12-14')),
        );
    }

    public static function cereri(): array
    {
        return [
            ['Vreau concediu 21-30 decembrie', 'anual', '2026-12-21', '2026-12-30'],
            ['Vreau concediu 21–30 decembrie', 'anual', '2026-12-21', '2026-12-30'],
            ['Concediu de la 21 până la 30 decembrie, vă rog', 'anual', '2026-12-21', '2026-12-30'],
            ['concediu 28 decembrie - 5 ianuarie', 'anual', '2026-12-28', '2027-01-05'],
            ['concediu 28 decembrie 2026 - 5 ianuarie 2027', 'anual', '2026-12-28', '2027-01-05'],
            ['Aș vrea liber de la 21.12 până la 30.12.2026', 'anual', '2026-12-21', '2026-12-30'],
            ['Vreau 3 zile din 11 ianuarie', 'anual', '2027-01-11', '2027-01-13'],
            ['Vreau liber mâine', 'anual', '2026-12-15', '2026-12-15'],
            ['Concediu pe 18 decembrie', 'anual', '2026-12-18', '2026-12-18'],
            ['Sunt bolnav, concediu medical 10-16 decembrie', 'medical', '2026-12-10', '2026-12-16'],
            ['Concediu neplătit 1-15 februarie', 'neplatit', '2027-02-01', '2027-02-15'],
            ['Concediu din cont propriu 3-5 martie', 'neplatit', '2027-03-03', '2027-03-05'],
            ['Vreau concediu', 'anual', null, null],
            ['Vreau concediu 31 februarie', 'anual', null, null],
        ];
    }

    public function test_angajare(): void
    {
        $citeste = fn (string $t) => (new AnalizorLocal)->angajare($t, CarbonImmutable::parse('2026-12-14'), ['Dezvoltare', 'Vânzări']);

        $this->assertSame([
            'prenume' => 'Ștefan', 'nume' => 'Țurcanu', 'functie' => 'Manager de vânzări', 'departament' => 'Vânzări', 'email' => 'stefan@example.com',
            'salariu' => 18000, 'data_angajare' => '2027-01-11', 'proba_luni' => 3,
        ], $citeste('Angajăm pe Ștefan Țurcanu, manager de vânzări, 18 000 lei, din 11 ianuarie, perioadă de probă 3 luni, stefan@example.com'));

        $d = $citeste('Angajez Ana Sandu ca programator cu salariul 20.000 lei din 01.02.2027');
        $this->assertSame(['Ana', 'Sandu', 'Programator', 20000, '2027-02-01', null],
            [$d['prenume'], $d['nume'], $d['functie'], $d['salariu'], $d['data_angajare'], $d['proba_luni']]);

        $this->assertSame(['Programator', 'Dezvoltare'], array_values(array_intersect_key($citeste('Angajăm pe Ana Sandu, programator în Dezvoltare, 18 000 lei'), array_flip(['functie', 'departament']))));

        $this->assertSame([], array_filter($citeste('Bună ziua')));
    }
}
