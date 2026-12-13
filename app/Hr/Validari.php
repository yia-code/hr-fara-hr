<?php

namespace App\Hr;

/** Проверки возвращают текст ошибки для экрана или null, если всё в порядке. */
final class Validari
{
    /**
     * 13 цифр, последняя контрольная: веса 7-3-1 по первым двенадцати, сумма mod 10.
     * Формула сверена с опубликованным примером IDNO 1008600038413; что у IDNP
     * она та же, официальным источником не подтверждено.
     */
    public static function idnp(string $idnp): ?string
    {
        $idnp = self::faraSpatii($idnp);
        if (! preg_match('/^\d{13}$/D', $idnp)) {
            return 'IDNP trebuie să aibă exact 13 cifre.';
        }
        $suma = 0;
        for ($i = 0; $i < 12; $i++) {
            $suma += (int) $idnp[$i] * [7, 3, 1][$i % 3];
        }

        return $suma % 10 === (int) $idnp[12] ? null : 'IDNP greșit: cifra de control nu corespunde.';
    }

    /** IBAN MD: 24 знака, контроль mod 97 (ISO 13616). */
    public static function iban(string $iban): ?string
    {
        $iban = self::normalizeazaIban($iban);
        if (! preg_match('/^MD\d{2}[A-Z0-9]{20}$/D', $iban)) {
            return 'IBAN trebuie să înceapă cu MD și să aibă 24 de caractere.';
        }
        $rest = 0;
        foreach (str_split(substr($iban, 4).substr($iban, 0, 4)) as $c) {
            $rest = ctype_digit($c)
                ? ($rest * 10 + (int) $c) % 97
                : ($rest * 100 + ord($c) - 55) % 97;
        }

        return $rest === 1 ? null : 'IBAN greșit: cifrele de control nu corespund.';
    }

    public static function normalizeazaIban(string $iban): string
    {
        return strtoupper(self::faraSpatii($iban));
    }

    public static function faraSpatii(string $text): string
    {
        return preg_replace('/\s+/u', '', $text) ?? '';
    }
}
