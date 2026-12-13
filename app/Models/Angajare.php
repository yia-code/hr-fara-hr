<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Angajare extends ModelHr
{
    protected $table = 'angajari';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['ancheta_la' => 'immutable_datetime', 'semnat_la' => 'immutable_datetime'];
    }

    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }
}
