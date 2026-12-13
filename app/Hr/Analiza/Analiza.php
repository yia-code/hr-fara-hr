<?php

namespace App\Hr\Analiza;

use Anthropic\Core\Exceptions\AnthropicException;
use App\Hr\Ceas;
use App\Hr\Reguli;
use App\Models\Departament;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\Log;
use JsonException;
use UnexpectedValueException;

/**
 * Свободный текст -> черновик формы. Ничего не сохраняет: результат видит и подтверждает человек.
 * Если ключа нет или Claude не ответил, читает встроенный разбор; поле sursa говорит, кто прочитал.
 */
final class Analiza
{
    public function __construct(
        private AnalizorLocal $local,
        private ?AnalizorClaude $claude,
        private Ceas $ceas,
        private Reguli $reguli,
    ) {}

    /** @return array{sursa: string, date: array<string, mixed>, lipsesc: list<string>} */
    public function concediu(string $text): array
    {
        $azi = $this->ceas->azi();
        [$sursa, $d] = $this->citeste(
            fn (AnalizorClaude $c) => $c->concediu($text, $azi),
            fn () => $this->local->concediu($text, $azi),
        );

        return $this->rezultat($sursa, [
            'tip' => in_array($d['tip'] ?? null, ['anual', 'medical', 'neplatit'], true) ? $d['tip'] : 'anual',
            'inceput' => $this->data($d['inceput'] ?? null),
            'sfarsit' => $this->data($d['sfarsit'] ?? null),
        ], ['inceput', 'sfarsit']);
    }

    /** @return array{sursa: string, date: array<string, mixed>, lipsesc: list<string>} */
    public function angajare(string $text): array
    {
        $azi = $this->ceas->azi();
        $departamente = Departament::orderBy('nume')->pluck('id', 'nume');
        $nume = $departamente->keys()->all();
        [$sursa, $d] = $this->citeste(
            fn (AnalizorClaude $c) => $c->angajare($text, $azi, $nume),
            fn () => $this->local->angajare($text, $azi, $nume),
        );

        return $this->rezultat($sursa, [
            'prenume' => $this->text($d['prenume'] ?? null),
            'nume' => $this->text($d['nume'] ?? null),
            'functie' => $this->text($d['functie'] ?? null),
            'departament_id' => $departamente[$d['departament'] ?? ''] ?? null,
            'email' => filter_var($d['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null,
            'salariu' => $this->numar($d['salariu'] ?? null, 10_000_000),
            'data_angajare' => $this->data($d['data_angajare'] ?? null),
            'proba_luni' => $this->numar($d['proba_luni'] ?? null, (int) $this->reguli->norma('proba_luni_max')),
        ], ['prenume', 'nume', 'functie', 'salariu', 'data_angajare']);
    }

    private function citeste(Closure $claude, Closure $local): array
    {
        if ($this->claude) {
            try {
                return ['claude', $claude($this->claude)];
            } catch (AnthropicException|JsonException|UnexpectedValueException $e) {
                // Текст заявки в журнал не пишем: там личные данные.
                Log::warning('Claude nu a citit textul, folosesc analizorul local', ['eroare' => $e::class]);
            }
        }

        return ['local', $local()];
    }

    private function rezultat(string $sursa, array $date, array $obligatorii): array
    {
        return [
            'sursa' => $sursa,
            'date' => $date,
            'lipsesc' => array_values(array_filter($obligatorii, fn ($camp) => $date[$camp] === null)),
        ];
    }

    private function text(mixed $v): ?string
    {
        $v = is_string($v) ? trim($v) : '';

        return $v === '' ? null : mb_substr($v, 0, 100);
    }

    private function numar(mixed $v, int $max): ?int
    {
        return is_int($v) && $v > 0 && $v <= $max ? $v : null;
    }

    private function data(mixed $v): ?string
    {
        return is_string($v) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? CarbonImmutable::parse($v)->toDateString() : null;
    }
}
