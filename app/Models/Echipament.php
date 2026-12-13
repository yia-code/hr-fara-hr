<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Echipament extends ModelHr
{
    protected $table = 'echipamente';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['predat_la' => 'immutable_date', 'returnat_la' => 'immutable_date'];
    }

    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }
}
