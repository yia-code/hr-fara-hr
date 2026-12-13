<?php

namespace App\Models;

use App\Hr\Ceas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** created_at и updated_at идут по часам приложения, чтобы демо-дата была единой. */
abstract class ModelHr extends Model
{
    public function freshTimestamp(): Carbon
    {
        return Carbon::instance(app(Ceas::class)->acum());
    }
}
