<?php

use App\Http\Controllers\DemoController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\VerificationController;

/*
|--------------------------------------------------------------------------
| Routes d'authentification
|--------------------------------------------------------------------------
*/

// Routes accessibles aux invités
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);
    
    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);   

    Route::get('/verify-code', [VerificationController::class, 'showVerifyCodeForm'])->name('verify.code');
    Route::post('/verify-code', [VerificationController::class, 'verifyCode']);
    Route::post('/resend-code', [VerificationController::class, 'resendCode'])->name('resend.code');
});

Route::get('/test-auth', function () {
    session(['test_key' => 'Session fonctionne']);

    return response()->json([
        'test_key' => session('test_key'),
        'user' => session('user'),
    ]);
});

// Routes protégées pour les utilisateurs connectés
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/home', function () {
        return view('pages.dashboard');
    })->name('home');

});


Route::get('demo', [DemoController::class, 'index'])->name('demo');
Route::post('/users', [UserController::class, 'store']);
Route::get('/users/{id}', [UserController::class, 'show']);
Route::put('/users/{id}', [UserController::class, 'update']);
Route::delete('/users/{id}', [UserController::class, 'destroy']);
Route::get('/users', [UserController::class, 'allUsers']);
Route::post('/users/search', [UserController::class, 'search']);


