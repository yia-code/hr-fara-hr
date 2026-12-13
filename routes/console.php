<?php

use App\Hr\Procese\Automatizari;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('hr:zilnic', function (Automatizari $automatizari) {
    $automatizari->ruleaza();
    $this->info('Automatizările zilei au rulat.');
})->purpose('Activări, amintiri, escaladări și închideri după date');

Schedule::command('hr:zilnic')->dailyAt('07:00');
