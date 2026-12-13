<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Plecare extends ModelHr
{
    protected $table = 'plecari';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['data_cerere' => 'immutable_date', 'ultima_zi' => 'immutable_date', 'zile_nefolosite' => 'float', 'compensatie' => 'float'];
    }

    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }
}
