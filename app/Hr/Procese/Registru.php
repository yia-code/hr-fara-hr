<?php

namespace App\Hr\Procese;

use App\Hr\Acte;
use App\Hr\Ceas;
use App\Models\Angajat;
use App\Models\Document;
use App\Models\Jurnal;
use App\Models\Mesaj;
use App\Models\Sarcina;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Общий след всех процессов: журнал AUTOMAT/OM, письма, задачи, документы, исполнители. */
final class Registru
{
    public function __construct(private Ceas $ceas) {}

    public function automat(Model $subiect, string $descriere): void
    {
        $this->jurnal($subiect, 'AUTOMAT', null, $descriere);
    }

    public function om(Model $subiect, Angajat $actor, string $descriere): void
    {
        $this->jurnal($subiect, 'OM', $actor->numeComplet(), $descriere);
    }

    /** Имитация письма. С ключом письмо создаётся один раз; возвращает true, если оно новое. */
    public function mesaj(Angajat $catre, string $subiect, string $corp, ?string $cheie = null): bool
    {
        if ($cheie !== null && Mesaj::where('cheie', $cheie)->exists()) {
            return false;
        }
        Mesaj::create([
            'angajat_id' => $catre->id,
            'catre' => $catre->email ?? $catre->numeComplet(),
            'subiect' => $subiect,
            'corp' => $corp,
            'cheie' => $cheie,
        ]);

        return true;
    }

    /**
     * @param  Angajat|string  $pentru  конкретный человек или роль
     * @param  array  $extra  actiune, temei, document_id
     */
    public function sarcina(Model $subiect, Angajat|string $pentru, string $titlu, CarbonImmutable $termen, array $extra = []): Sarcina
    {
        return Sarcina::create([
            ...$this->cheiSubiect($subiect),
            'rol' => $pentru instanceof Angajat ? $pentru->rol : $pentru,
            'angajat_id' => $pentru instanceof Angajat ? $pentru->id : null,
            'titlu' => $titlu,
            'termen' => $termen,
            ...$extra,
        ]);
    }

    public function document(Model $subiect, Angajat $angajat, string $tip, string $html): Document
    {
        return Document::create([
            ...$this->cheiSubiect($subiect),
            'angajat_id' => $angajat->id,
            'tip' => $tip,
            'titlu' => Acte::TITLURI[$tip],
            'continut' => $html,
        ]);
    }

    public function sarciniDeschise(Model $subiect): Builder
    {
        return Sarcina::where($this->cheiSubiect($subiect))->deschise();
    }

    /** Закрывает задачи и документы отменённого дела. */
    public function anuleaza(Model $subiect): void
    {
        $this->sarciniDeschise($subiect)->update(['anulata_la' => $this->ceas->acum()]);
        Document::where($this->cheiSubiect($subiect))->whereNull('anulat_la')->update(['anulat_la' => $this->ceas->acum()]);
    }

    public function director(): ?Angajat
    {
        return Angajat::where('rol', 'director')->where('stare', 'activ')->orderBy('id')->first();
    }

    /** Кто решает за сотрудника: руководитель отдела, а для него самого директор. */
    public function sefPentru(Angajat $angajat): ?Angajat
    {
        $sef = $angajat->departament_id && $angajat->rol !== 'director'
            ? Angajat::where('departament_id', $angajat->departament_id)->where('rol', 'sef')
                ->where('stare', 'activ')->whereKeyNot($angajat->id)->orderBy('id')->first()
            : null;

        return $sef ?? $this->director();
    }

    /** Роль, если в ней есть кто-то кроме уходящего; иначе задачу получает директор. */
    public function rolSauDirector(string $rol, ?Angajat $exceptie = null): string
    {
        $exista = Angajat::where('rol', $rol)->where('stare', 'activ')
            ->when($exceptie, fn ($q) => $q->whereKeyNot($exceptie->id))->exists();

        return $exista ? $rol : 'director';
    }

    /** @return array{subiect_type: string, subiect_id: mixed} */
    private function cheiSubiect(Model $subiect): array
    {
        return ['subiect_type' => $subiect->getMorphClass(), 'subiect_id' => $subiect->getKey()];
    }

    private function jurnal(Model $subiect, string $executant, ?string $actor, string $descriere): void
    {
        Jurnal::create([
            ...$this->cheiSubiect($subiect),
            'executant' => $executant,
            'actor' => $actor,
            'descriere' => $descriere,
        ]);
    }
}
