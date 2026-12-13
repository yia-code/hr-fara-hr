<?php

namespace App\Hr;

use InvalidArgumentException;

/** Нормы и настройки фирмы: значения из config/hr.php плюс правки из таблицы setari. */
final class Reguli
{
    /**
     * @param  array  $config  содержимое config/hr.php
     * @param  array<string, mixed>  $modificari  ключ => новое значение
     */
    public function __construct(private array $config, array $modificari = [])
    {
        foreach ($modificari as $cheie => $valoare) {
            if (isset($this->config['norme'][$cheie])) {
                if (! is_numeric($valoare) || $valoare <= 0) {
                    throw new InvalidArgumentException("Valoare greșită pentru norma „{$cheie}”.");
                }
                $this->config['norme'][$cheie]['valoare'] = $valoare + 0;
            } elseif (array_key_exists($cheie, $this->config['firma'])) {
                $this->config['firma'][$cheie] = $valoare;
            } else {
                throw new InvalidArgumentException("Regulă necunoscută: {$cheie}.");
            }
        }
    }

    public function norma(string $cheie): int|float
    {
        return $this->config['norme'][$cheie]['valoare']
            ?? throw new InvalidArgumentException("Normă necunoscută: {$cheie}.");
    }

    /** Ссылка на норму для документов и задач, например «art. 85». */
    public function articol(string $cheie): string
    {
        return $this->config['norme'][$cheie]['articol']
            ?? throw new InvalidArgumentException("Normă necunoscută: {$cheie}.");
    }

    public function firma(string $cheie): mixed
    {
        if (! array_key_exists($cheie, $this->config['firma'])) {
            throw new InvalidArgumentException("Setare necunoscută: {$cheie}.");
        }

        return $this->config['firma'][$cheie];
    }

    public function norme(): array
    {
        return $this->config['norme'];
    }

    /** @return array<string, string> ll-zz => denumire */
    public function sarbatoriFixe(): array
    {
        $zile = $this->config['sarbatori_fixe'];
        if ($hram = $this->config['firma']['hram']) {
            $zile[$hram] ??= 'Hramul localității';
        }

        return $zile;
    }
}
