<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Mesaj extends ModelHr
{
    protected $table = 'mesaje';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [];
    }

    public function angajat(): BelongsTo
    {
        return $this->belongsTo(Angajat::class);
    }
}
