<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setare extends Model
{
    protected $table = 'setari';

    protected $primaryKey = 'cheie';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = ['cheie', 'valoare'];

    protected function casts(): array
    {
        return ['valoare' => 'json'];
    }
}
