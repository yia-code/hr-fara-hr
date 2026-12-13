<?php

namespace App\Http;

use App\Models\Angajat;
use App\Models\Concediu;
use App\Models\Document;
use App\Models\Jurnal;
use App\Models\Sarcina;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

/** Как модели выглядят на экранах. Личные данные отдаются только тем, кому они нужны. */
final class Prezentare
{
    public const ROLURI = ['director' => 'Director', 'sef' => 'Șef de departament', 'contabil' => 'Contabil', 'it' => 'IT', 'salariat' => 'Salariat'];

    public const ORDINE_ROLURI = "case rol when 'director' then 1 when 'sef' then 2 when 'contabil' then 3 when 'it' then 4 else 5 end";

    public static function data(?CarbonInterface $d): ?string
    {
        return $d?->toDateString();
    }

    /** Директор и бухгалтер видят всё; остальные свои документы и те, что даны им задачей. */
    public static function poateVedeaActe(Angajat $actor, int $angajatId): bool
    {
        return in_array($actor->rol, ['director', 'contabil'], true) || $actor->id === $angajatId;
    }

    public static function sarcina(Sarcina $s, CarbonImmutable $azi): array
    {
        return [
            'id' => $s->id,
            'titlu' => $s->titlu,
            'termen' => self::data($s->termen),
            'intarziata' => $s->esteDeschisa() && $s->termen?->lt($azi),
            'temei' => $s->temei,
            'actiune' => $s->actiune,
            'facuta' => $s->facuta_la !== null,
            'anulata' => $s->anulata_la !== null,
            'document_id' => $s->document_id,
            'responsabil' => $s->angajat?->numeComplet() ?? self::ROLURI[$s->rol] ?? $s->rol,
            'subiect_type' => $s->subiect_type,
            'subiect_id' => $s->subiect_id,
            'suma' => $s->actiune === 'confirma_suma' ? $s->subiect?->compensatie : null,
        ];
    }

    public static function document(Document $d): array
    {
        return ['id' => $d->id, 'titlu' => $d->titlu, 'semnat' => $d->semnat_la !== null, 'anulat' => $d->anulat_la !== null];
    }

    public static function concediu(Concediu $c): array
    {
        return [
            'id' => $c->id,
            'angajat_id' => $c->angajat_id,
            'nume' => $c->angajat->numeComplet(),
            'tip' => $c->tip,
            'inceput' => self::data($c->inceput),
            'sfarsit' => self::data($c->sfarsit),
            'zile' => $c->zile,
            'stare' => $c->stare,
            'auto' => $c->auto_aprobat,
            'motiv' => $c->motiv,
            'escaladat' => $c->escaladat_la !== null,
            'text' => $c->text_original,
            'sursa' => $c->sursa_analiza,
        ];
    }

    public static function jurnal(Jurnal $j): array
    {
        return [
            'id' => $j->id,
            'executant' => $j->executant,
            'actor' => $j->actor,
            'descriere' => $j->descriere,
            'cand' => $j->created_at->format('Y-m-d H:i'),
            'despre' => self::despre($j->subiect),
        ];
    }

    /** «Concediu · Ion Rusu» */
    public static function despre(?Model $subiect): ?string
    {
        if (! $subiect) {
            return null;
        }
        $tip = ['angajare' => 'Angajare', 'concediu' => 'Concediu', 'plecare' => 'Plecare'][$subiect->getMorphClass()] ?? '';

        return "{$tip} · {$subiect->angajat->numeComplet()}";
    }

    /** Документы и задачи одного дела. */
    public static function dosar(Model $subiect, CarbonImmutable $azi, Angajat $actor): array
    {
        $filtru = ['subiect_type' => $subiect->getMorphClass(), 'subiect_id' => $subiect->getKey()];

        return [
            'documente' => self::poateVedeaActe($actor, $subiect->angajat_id)
                ? Document::where($filtru)->orderBy('id')->get()->map(self::document(...))->all() : [],
            'sarcini' => Sarcina::with('angajat')->where($filtru)->whereNull('anulata_la')->orderBy('termen')->orderBy('id')->get()
                ->map(fn (Sarcina $s) => self::sarcina($s, $azi))->all(),
        ];
    }
}
