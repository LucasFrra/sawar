<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HomeController;

Route::post('/users', [UserController::class, 'store']);
Route::get('/users/{id}', [UserController::class, 'show']);
Route::put('/users/{id}', [UserController::class, 'update']);
Route::delete('/users/{id}', [UserController::class, 'destroy']);
Route::get('/users', [UserController::class, 'allUsers']);
Route::post('/users/search', [UserController::class, 'search']);


Route::get('demo', [DemoController::class, 'index'])->name('demo');

Route::get('/', [HomeController::class, 'index'])->name('home');

