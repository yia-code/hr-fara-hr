<?php

use App\Http\Controllers\AngajareController;
use App\Http\Controllers\AziController;
use App\Http\Controllers\ConcediuController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\OameniController;
use App\Http\Controllers\PlecareController;
use App\Http\Controllers\ReguliController;
use App\Http\Controllers\SarcinaController;
use App\Http\Middleware\AlegeActor;
use Illuminate\Support\Facades\Route;

// Анкета кандидата: личная ссылка, без роли.
Route::middleware('throttle:20,1')->group(function () {
    Route::get('/ancheta/{token}', [AngajareController::class, 'ancheta']);
    Route::post('/ancheta/{token}', [AngajareController::class, 'completeaza']);
});

Route::middleware(AlegeActor::class)->group(function () {
    Route::redirect('/', '/azi');
    Route::get('/azi', AziController::class);
    Route::get('/angajari', [AngajareController::class, 'index']);
    Route::get('/concedii', [ConcediuController::class, 'index']);
    Route::get('/plecari', [PlecareController::class, 'index']);
    Route::get('/oameni', [OameniController::class, 'index']);
    Route::get('/mesaje', [OameniController::class, 'mesaje']);
    Route::get('/reguli', [ReguliController::class, 'index']);
    Route::get('/documente/{document}', [DocumentController::class, 'show']);

    Route::post('/rol', [DemoController::class, 'rol']);
    Route::post('/ziua-urmatoare', [DemoController::class, 'ziuaUrmatoare']);
    Route::post('/reguli', [ReguliController::class, 'update']);
    Route::post('/angajari', [AngajareController::class, 'store']);
    Route::post('/concedii', [ConcediuController::class, 'store']);
    Route::post('/concedii/calculeaza', [ConcediuController::class, 'calculeaza']);
    Route::get('/concedii/{concediu}/analiza', [ConcediuController::class, 'analiza']);
    Route::post('/concedii/{concediu}/decizie', [ConcediuController::class, 'decizie']);
    Route::post('/plecari', [PlecareController::class, 'store']);
    Route::post('/plecari/{plecare}/retragere', [PlecareController::class, 'retragere']);
    Route::post('/sarcini/{sarcina}/gata', [SarcinaController::class, 'gata']);

    // Эти два запроса могут уходить в платный API.
    Route::middleware('throttle:20,1')->group(function () {
        Route::post('/angajari/citeste', [AngajareController::class, 'citeste']);
        Route::post('/concedii/citeste', [ConcediuController::class, 'citeste']);
    });
});
