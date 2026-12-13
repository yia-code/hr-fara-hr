<?php

/*
 * Все нормы Республики Молдова и настройки фирмы в одном месте.
 * Любое значение можно переопределить в таблице setari (экран Reguli).
 *
 * verificat: чем подтверждена норма (см. PLAN.txt, раздел 4).
 * null = НЕ подтверждена источником, на экране это видно.
 */

return [
    'norme' => [
        'concediu_zile_an' => ['valoare' => 28, 'unitate' => 'zile calendaristice', 'articol' => 'art. 113', 'verificat' => '2026', 'nume' => 'Concediu anual (fără sărbători)'],
        'concediu_prim_an_luni' => ['valoare' => 6, 'unitate' => 'luni', 'articol' => 'art. 115', 'verificat' => '2026', 'nume' => 'Primul concediu după'],
        'concediu_parte_minima' => ['valoare' => 14, 'unitate' => 'zile calendaristice', 'articol' => 'art. 115', 'verificat' => '2026', 'nume' => 'O parte a concediului de cel puțin'],
        'indemnizatie_zile_inainte' => ['valoare' => 3, 'unitate' => 'zile calendaristice', 'articol' => 'art. 117', 'verificat' => '2026', 'nume' => 'Plata indemnizației înainte de concediu'],
        'neplatit_zile_max' => ['valoare' => 60, 'unitate' => 'zile calendaristice', 'articol' => '', 'verificat' => null, 'nume' => 'Concediu neplătit, maximum'],
        'preaviz_zile' => ['valoare' => 14, 'unitate' => 'zile calendaristice', 'articol' => 'art. 85', 'verificat' => '2026', 'nume' => 'Preaviz la demisie'],
        'preaviz_conducere_luni' => ['valoare' => 1, 'unitate' => 'luni', 'articol' => 'art. 85', 'verificat' => '2026', 'nume' => 'Preaviz: conducător, adjuncți, contabil-șef'],
        'retragere_cerere_zile' => ['valoare' => 7, 'unitate' => 'zile calendaristice', 'articol' => 'art. 85', 'verificat' => '2024', 'nume' => 'Retragerea cererii de demisie'],
        'proba_luni_max' => ['valoare' => 6, 'unitate' => 'luni', 'articol' => 'art. 60', 'verificat' => '2026', 'nume' => 'Perioada de probă, maximum'],
        'proba_necalificat_zile' => ['valoare' => 30, 'unitate' => 'zile calendaristice', 'articol' => 'art. 60', 'verificat' => '2026', 'nume' => 'Probă pentru muncitori necalificați, maximum'],
        'ordin_angajare_zile' => ['valoare' => 3, 'unitate' => 'zile lucrătoare', 'articol' => 'art. 65', 'verificat' => 'Legea 188/2017', 'nume' => 'Aducerea la cunoștință a ordinului de angajare'],
        'irm19_zile' => ['valoare' => 10, 'unitate' => 'zile lucrătoare', 'articol' => 'ordinul CNAS 38-A', 'verificat' => '2025', 'nume' => 'Depunerea IRM19'],

        // Только для ориентировочной суммы: окончательную подтверждает бухгалтер.
        'zile_medii_luna' => ['valoare' => 29.4, 'unitate' => 'zile', 'articol' => 'HG 426/2004', 'verificat' => null, 'nume' => 'Zile calendaristice medii pe lună'],
        'rotunjire_luna_zile' => ['valoare' => 15, 'unitate' => 'zile', 'articol' => '', 'verificat' => null, 'nume' => 'Luna incompletă se socotește întreagă de la'],
    ],

    'firma' => [
        'nume' => 'Nistru Demo SRL',
        'idno' => '1000000000007',
        'adresa' => 'mun. Chișinău, str. Exemplu 1',
        'hram' => '10-14',              // ll-zz, храм города; null = нет
        'ordin_angajare_folosit' => true,
        'auto_aprobare_activa' => true,
        'auto_aprobare_zile_max' => 3,
        'escaladare_zile' => 2,
        'proba_avertizare_zile' => 14,  // за сколько дней напомнить о конце испытательного срока
        'data_demo' => null,            // aaaa-ll-zz: «сегодня» в демо; null = настоящая дата
    ],

    // Техника по должности; ключ ищется внутри названия должности.
    'echipamente' => [
        'programator' => ['Laptop', 'Monitor', 'Cartelă de acces'],
        'vânzări' => ['Laptop', 'Telefon de serviciu', 'Cartelă de acces'],
        'implicit' => ['Laptop', 'Cartelă de acces'],
    ],

    // ll-zz; пасхальные дни считает App\Hr\Calendar.
    'sarbatori_fixe' => [
        '01-01' => 'Anul Nou',
        '01-07' => 'Crăciunul (stil vechi)',
        '01-08' => 'Crăciunul (stil vechi)',
        '03-08' => 'Ziua internațională a femeii',
        '05-01' => 'Ziua internațională a solidarității oamenilor muncii',
        '05-09' => 'Ziua Victoriei și Ziua Europei',
        '06-01' => 'Ziua internațională a copilului',
        '08-27' => 'Ziua Independenței',
        '08-31' => 'Limba Română',
        '12-25' => 'Crăciunul (stil nou)',
    ],
];
