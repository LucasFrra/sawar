<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UserController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\FichierController;
use App\Http\Controllers\ProjetController;


Route::prefix('utilisateurs')->controller(UtilisateurController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'index'); 
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'destroy');
    Route::post('/search/{field}', 'search');
});

Route::prefix('organisations')->controller(OrganisationController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'destroy');
    Route::post('/search/{field}', 'search');
});
Route::prefix('projets')->controller(ProjetController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'destroy');
    Route::post('/search/{field}', 'search');
});

Route::prefix('fichiers')->controller(FichierController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::delete('{id}', 'destroy');
    Route::post('/search/{field}', 'search');
});

Route::get('/roles', [RoleController::class, 'index']);

Route::get('demo', [DemoController::class, 'index'])->name('demo');

Route::get('/', [HomeController::class, 'index'])->name('home');

