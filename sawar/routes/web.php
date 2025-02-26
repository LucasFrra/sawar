<?php

use App\Http\Middleware\Authenticate;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\CheckRememberedUser;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\VerificationController;
use Illuminate\Support\Facades\Route;


// Routes accessibles aux invités
Route::middleware([RedirectIfAuthenticated::class])->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);   

    Route::get('/verify-code', [VerificationController::class, 'showVerifyCodeForm'])->name('verify.code');
    Route::post('/verify-code', [VerificationController::class, 'verifyCode']);
    Route::post('/resend-code', [VerificationController::class, 'resendCode'])->name('resend.code');
});

// Test de session
Route::get('/test-auth', function () {
    session(['test_key' => 'Session fonctionne']);

    return response()->json([
        'test_key' => session('test_key'),
        'user' => session('user'),
    ]);
});

Route::get('/session-debug', function () {
    return response()->json([
        'session_user_id' => session('user_id'),
        'session_user' => session('user'),
    ]);
});


// Routes protégées
Route::middleware([Authenticate::class, CheckRememberedUser::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/home', function () {
        return view('pages.dashboard');
    })->name('home');

    Route::get('/demo', [DemoController::class, 'index'])->name('demo');
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{id}', [UserController::class, 'show']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
    Route::get('/users', [UserController::class, 'allUsers']);
    Route::post('/users/search', [UserController::class, 'search']);
});
