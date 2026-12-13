<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Concediu extends ModelHr
{
    protected $table = 'concedii';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['inceput' => 'immutable_date', 'sfarsit' => 'immutable_date', 'auto_aprobat' => 'boolean', 'decis_la' => 'immutable_datetime', 'escaladat_la' => 'immutable_datetime', 'inainte_plecare' => 'array'];
    }

    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }
}
