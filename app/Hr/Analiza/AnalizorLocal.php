<?php

namespace App\Hr\Analiza;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** Встроенный разбор румынского текста: работает без ключа и без сети. Чего не понял, оставляет null. */
final class AnalizorLocal
{
    private const LUNI = ['ianuarie' => 1, 'februarie' => 2, 'martie' => 3, 'aprilie' => 4, 'mai' => 5, 'iunie' => 6, 'iulie' => 7,
        'august' => 8, 'septembrie' => 9, 'octombrie' => 10, 'noiembrie' => 11, 'decembrie' => 12];

    /** @return array{tip: string, inceput: ?string, sfarsit: ?string} */
    public function concediu(string $text, CarbonImmutable $azi): array
    {
        $t = $this->simplifica($text);
        $tip = match (true) {
            (bool) preg_match('/\b(medical|boala|bolnav|spital)/', $t) => 'medical',
            (bool) preg_match('/\b(neplatit|fara plata|cont propriu)/', $t) => 'neplatit',
            default => 'anual',
        };
        [$inceput, $sfarsit] = $this->perioada($t, $azi, $tip === 'medical');

        return ['tip' => $tip, 'inceput' => $inceput?->toDateString(), 'sfarsit' => $sfarsit?->toDateString()];
    }

    /**
     * @param  list<string>  $departamente
     * @return array<string, mixed>
     */
    public function angajare(string $text, CarbonImmutable $azi, array $departamente): array
    {
        $t = $this->simplifica($text);
        $prenume = $nume = $functie = $salariu = $proba = $email = null;

        if (preg_match('/(?i:angaj\w*)\s+(?i:pe\s+)?(\p{Lu}[\p{L}\-]+)\s+(\p{Lu}[\p{L}\-]+)/u', $text, $m)) {
            [$prenume, $nume] = [$m[1], $m[2]];
        }
        if (preg_match('/(\d[\d .]*)\s*(?:de\s+)?(?:lei|mdl)\b/', $t, $m)) {
            $salariu = (int) preg_replace('/\D/', '', $m[1]);
        }
        if (preg_match('/\bprob\w*\D{0,15}(\d{1,2})\s*lun/', $t, $m) || preg_match('/(\d{1,2})\s*lun\w*\s+(?:de\s+)?prob/', $t, $m)) {
            $proba = (int) $m[1];
        }
        if (preg_match('/[\w.+\-]+@[\w\-]+(?:\.[\w\-]+)+/', $text, $m)) {
            $email = $m[0];
        }
        if (preg_match('/\b(?:ca|func[țţt]ia(?:\s+de)?)\s+(\p{L}[\p{L}\- ]*?)(?=\s*[,.;]|\s+(?:cu|din|de la|în|in)\b|$)/iu', $text, $m)) {
            $functie = $m[1];
        } else {
            // «..., programator, 18 000 lei, ...»: первая часть после имени из одних букв.
            foreach (array_slice(preg_split('/[,;]/u', $text), 1) as $parte) {
                $parte = trim($parte, " .\n\r\t");
                if (preg_match('/^\p{L}[\p{L}\- ]+$/u', $parte) && ! preg_match('/^(din|de la|prob|fara|departament)/', $this->simplifica($parte))) {
                    $functie = $parte;
                    break;
                }
            }
        }
        // «programator în Dezvoltare»: отдел отдельным полем, должность с большой буквы.
        if ($functie !== null) {
            $functie = trim(preg_replace('/\s+(?:în|in|la)\s+(?:departamentul\s+)?\p{L}+$/iu', '', $functie));
            $functie = mb_strtoupper(mb_substr($functie, 0, 1)).mb_substr($functie, 1);
        }
        $departament = null;
        foreach ($departamente as $d) {
            if (str_contains($t, $this->simplifica($d))) {
                $departament = $d;
                break;
            }
        }

        return [
            'prenume' => $prenume, 'nume' => $nume, 'functie' => $functie, 'departament' => $departament, 'email' => $email,
            'salariu' => $salariu, 'data_angajare' => ($this->date($t, $azi)[0] ?? null)?->toDateString(), 'proba_luni' => $proba,
        ];
    }

    /** @return array{?CarbonImmutable, ?CarbonImmutable} */
    private function perioada(string $t, CarbonImmutable $azi, bool $trecutPermis): array
    {
        $luna = implode('|', array_keys(self::LUNI));
        // «21-30 decembrie», «de la 21 pana la 30 decembrie», «28 decembrie - 5 ianuarie 2027»
        if (preg_match("/\b(\d{1,2})(?:\s+({$luna}))?(?:\s+(\d{4}))?\s*(?:-|pana\s+(?:la|pe|in)|la|si)\s*(?:data de\s+)?(\d{1,2})\s+({$luna})\b(?:\s+(\d{4}))?/", $t, $m)) {
            $lunaSfarsit = self::LUNI[$m[5]];
            $inceput = $this->data((int) $m[1], $m[2] !== '' ? self::LUNI[$m[2]] : $lunaSfarsit, (int) ($m[3] ?: ($m[2] === '' ? ($m[6] ?? 0) : 0)), $azi, $trecutPermis);

            return [$inceput, $this->sfarsitDupa($inceput, (int) $m[4], $lunaSfarsit, (int) ($m[6] ?? 0))];
        }

        $date = $this->date($t, $azi, $trecutPermis);
        if (count($date) >= 2) {
            return [$date[0], $date[1]];
        }
        $inceput = $date[0] ?? null;
        if ($inceput && preg_match('/\b(\d{1,3})\s+(?:de\s+)?zile?\b/', $t, $m) && (int) $m[1] > 0) {
            return [$inceput, $inceput->addDays((int) $m[1] - 1)];
        }

        return [$inceput, $inceput];
    }

    /** @return list<CarbonImmutable> даты в порядке появления в тексте */
    private function date(string $t, CarbonImmutable $azi, bool $trecutPermis = false): array
    {
        $luna = implode('|', array_keys(self::LUNI));
        preg_match_all("/\b(\d{4})-(\d{2})-(\d{2})\b|\b(\d{1,2})\s+({$luna})\b(?:\s+(\d{4}))?|\b(\d{1,2})[.\/](\d{1,2})(?:[.\/](\d{4}))?\b|\b(poimaine|maine|azi|astazi)\b/", $t, $toate, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $rezultat = [];
        foreach ($toate as $m) {
            $d = match (true) {
                $m[1] !== null => $this->data((int) $m[3], (int) $m[2], (int) $m[1], $azi, $trecutPermis),
                $m[4] !== null => $this->data((int) $m[4], self::LUNI[$m[5]], (int) $m[6], $azi, $trecutPermis),
                $m[7] !== null => $this->data((int) $m[7], (int) $m[8], (int) $m[9], $azi, $trecutPermis),
                default => $azi->addDays(['azi' => 0, 'astazi' => 0, 'maine' => 1, 'poimaine' => 2][$m[10]]),
            };
            if ($d) {
                $rezultat[] = $d;
            }
        }

        return $rezultat;
    }

    /** Год не указан: ближайшая такая дата, не раньше сегодня (для больничного до 30 дней назад). */
    private function data(int $zi, int $luna, int $an, CarbonImmutable $azi, bool $trecutPermis): ?CarbonImmutable
    {
        $d = $this->creeaza($zi, $luna, $an ?: $azi->year);
        if ($an || ! $d) {
            return $d;
        }
        $limita = $trecutPermis ? $azi->subDays(30) : $azi;
        $anterior = $trecutPermis ? $this->creeaza($zi, $luna, $azi->year - 1) : null;
        if ($anterior?->gte($limita)) {
            return $anterior;
        }

        return $d->lt($limita) ? $this->creeaza($zi, $luna, $azi->year + 1) : $d;
    }

    private function sfarsitDupa(?CarbonImmutable $inceput, int $zi, int $luna, int $an): ?CarbonImmutable
    {
        if (! $inceput) {
            return null;
        }
        $d = $this->creeaza($zi, $luna, $an ?: $inceput->year);

        return ! $an && $d?->lt($inceput) && $luna !== $inceput->month ? $this->creeaza($zi, $luna, $inceput->year + 1) : $d;
    }

    private function creeaza(int $zi, int $luna, int $an): ?CarbonImmutable
    {
        return checkdate($luna, $zi, $an) ? CarbonImmutable::create($an, $luna, $zi) : null;
    }

    private function simplifica(string $text): string
    {
        return strtolower(Str::ascii(str_replace(['–', '—'], '-', $text)));
    }
}
