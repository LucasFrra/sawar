<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TestController;
use App\Http\Controllers\UtilisateurController;

Route::prefix('utilisateurs')->controller(UtilisateurController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'allUtilisateurs');
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'destroy');
    Route::post('/search', 'search');
});

Route::get('/roles', [RoleController::class, 'index']);

Route::get('demo', [DemoController::class, 'index'])->name('demo');

