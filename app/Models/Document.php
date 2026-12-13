<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends ModelHr
{
    protected $table = 'documente';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['semnat_la' => 'immutable_datetime', 'anulat_la' => 'immutable_datetime'];
    }

    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }
}
