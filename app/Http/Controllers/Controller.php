<?php

namespace App\Http\Controllers;

use App\Models\Angajat;
use Illuminate\Http\Request;

abstract class Controller
{
    /** От чьего имени работает человек, см. AlegeActor. */
    protected function actor(Request $request): Angajat
    {
        return $request->attributes->get('actor');
    }
}
