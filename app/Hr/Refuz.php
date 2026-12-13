<?php

namespace App\Hr;

use Illuminate\Validation\ValidationException;

/** Отказ по правилам: текст попадает на экран как ошибка формы. */
final class Refuz
{
    public static function daca(bool $conditie, string $mesaj, string $camp = 'regula'): void
    {
        if ($conditie) {
            throw ValidationException::withMessages([$camp => $mesaj]);
        }
    }
}
