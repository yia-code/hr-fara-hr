<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\MorphTo;

class Jurnal extends ModelHr
{
    protected $table = 'jurnal';

    protected $guarded = ['id'];

    public function subiect(): MorphTo
    {
        return $this->morphTo();
    }
}
