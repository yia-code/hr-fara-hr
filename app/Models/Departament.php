<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Departament extends ModelHr
{
    protected $table = 'departamente';

    protected $guarded = ['id'];

    public function angajati(): HasMany
    {
        return $this->hasMany(Angajat::class);
    }
}
