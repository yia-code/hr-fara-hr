<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Sarcina extends ModelHr
{
    protected $table = 'sarcini';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'termen' => 'immutable_date',
            'facuta_la' => 'immutable_datetime',
            'anulata_la' => 'immutable_datetime',
        ];
    }

    /** Конкретный исполнитель; null = любой сотрудник с ролью rol. */
    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    /** Дело, к которому относится задача: приём, отпуск или уход. */
    public function subiect(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeDeschise(Builder $q): void
    {
        $q->whereNull('facuta_la')->whereNull('anulata_la');
    }

    public function scopePentru(Builder $q, Angajat $actor): void
    {
        $q->where(fn (Builder $q) => $q
            ->where('angajat_id', $actor->id)
            ->orWhere(fn (Builder $q) => $q->whereNull('angajat_id')->where('rol', $actor->rol)));
    }

    public function esteDeschisa(): bool
    {
        return $this->facuta_la === null && $this->anulata_la === null;
    }

    public function poateFinaliza(Angajat $actor): bool
    {
        return $actor->rol === 'director'
            || ($this->angajat_id !== null ? $this->angajat_id === $actor->id : $this->rol === $actor->rol);
    }
}
