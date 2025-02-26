<?php

use App\Http\Controllers\DemoController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TestController;
use App\Http\Controllers\UserController;

Route::post('/users', [UserController::class, 'store']);
Route::get('/users/{id}', [UserController::class, 'show']);
Route::put('/users/{id}', [UserController::class, 'update']);
Route::delete('/users/{id}', [UserController::class, 'destroy']);
Route::get('/users', [UserController::class, 'allUsers']);
Route::post('/users/search', [UserController::class, 'search']);

Route::get('/roles', [RoleController::class, 'index']);

Route::get('demo', [DemoController::class, 'index'])->name('demo');

