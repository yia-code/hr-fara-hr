<?php

namespace App\Models;

use App\Hr\Calcule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Angajat extends ModelHr
{
    protected $table = 'angajati';

    protected $guarded = ['id'];

    protected $attributes = ['zile_folosite_anterior' => 0, 'conducere' => false, 'necalificat' => false];

    protected function casts(): array
    {
        return [
            'conducere' => 'boolean',
            'necalificat' => 'boolean',
            'data_angajare' => 'immutable_date',
            'sfarsit_proba' => 'immutable_date',
            'data_incetare' => 'immutable_date',
        ];
    }

    public function departament(): BelongsTo
    {
        return $this->belongsTo(Departament::class);
    }

    public function concedii(): HasMany
    {
        return $this->hasMany(Concediu::class);
    }

    public function echipamente(): HasMany
    {
        return $this->hasMany(Echipament::class);
    }

    public function documente(): HasMany
    {
        return $this->hasMany(Document::class);
    }

    public function numeComplet(): string
    {
        return "{$this->prenume} {$this->nume}";
    }

    /** Списывается только одобренный ежегодный отпуск: больничный и неоплачиваемый нет. */
    public function zileConcediuFolosite(): int
    {
        return $this->zile_folosite_anterior
            + (int) $this->concedii()->where('tip', 'anual')->where('stare', 'aprobat')->sum('zile');
    }

    public function soldConcediu(CarbonImmutable $laData): int
    {
        return app(Calcule::class)->soldConcediu($this->data_angajare, $this->zileConcediuFolosite(), $laData);
    }
}
