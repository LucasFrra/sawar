<?php

use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\FichierUtilisateurController;
use App\Http\Controllers\ProjetUtilisateurController;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\CheckRememberedUser;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\FichierController;
use App\Http\Controllers\ProjetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\PaiementController;

Route::get('/download/{fileName}', [DownloadController::class, 'download']);

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::prefix('utilisateurs')->controller(UtilisateurController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{email}', [LoginController::class, 'deleteAccount'])->name('account.delete');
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
    Route::post('{id}/manager/{newManagerId}', 'updateManager');
});

Route::middleware([Authenticate::class, CheckRememberedUser::class])
    ->prefix('fichiers')
    ->controller(FichierController::class)
    ->group(function () {
        Route::post('/', 'store');
        Route::get('/list/{projectId}', 'listFiles');
        Route::get('{id}', 'show');
        Route::delete('{id}', 'destroy');
        Route::put('/{id}', 'update');
        Route::post('/search/{field}', 'search');

        Route::post('/upload', 'upload')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
});

Route::get('/roles', [RoleController::class, 'index']);

Route::prefix('contact')->controller(ContactController::class)->group(function () {
    Route::get('/', 'show')->name('contact.show');
    Route::post('/', 'sendEmail')->name('contact.send');
});


Route::get('demo', [DemoController::class, 'index'])->name('demo');

// Routes accessibles aux invités
Route::middleware([RedirectIfAuthenticated::class])->group(function () {
    Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
    Route::post('/register', [RegisterController::class, 'register']);

    Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');

    Route::get('/verify-code', [VerificationController::class, 'showVerifyCodeForm'])->name('verify.code');
    Route::post('/verify-code', [VerificationController::class, 'verifyCode']);
    Route::post('/resend-code', [VerificationController::class, 'resendCode'])->name('resend.code');
});

// Routes protégées
Route::middleware([Authenticate::class, CheckRememberedUser::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/home', function () {
        return view('pages.dashboard');
    })->name('home');

    Route::get('/demo', [DemoController::class, 'index'])->name('demo');
    Route::post('/users', [UtilisateurController::class, 'store']);
    Route::get('/users/{id}', [UtilisateurController::class, 'show']);
    Route::put('/users/{id}', [UtilisateurController::class, 'update']);
    Route::delete('/users/{id}', [UtilisateurController::class, 'destroy']);
    Route::get('/users', [UtilisateurController::class, 'allUsers']);
    Route::post('/users/search', [UtilisateurController::class, 'search']);

    Route::post('/create-user', [UtilisateurController::class, 'createUser'])->name('utilisateur.create');

    Route::prefix('fichierUtilisateur')->group(function () {
        Route::post('/addRight', [FichierUtilisateurController::class, 'addRight']);
        Route::post('/removeRight', [FichierUtilisateurController::class, 'removeRight']);
    });

    Route::post('/projet-utilisateur', [ProjetUtilisateurController::class, 'store'])
        ->name('projet.utilisateur.store');
});

Route::post('/subscribe', [SubscriptionController::class, 'subscribe']);
Route::post('/unsubscribe', [SubscriptionController::class, 'unsubscribe']);
Route::get('/renew-subscriptions', [SubscriptionController::class, 'renewSubscriptions']);

Route::prefix('paiement')->controller(PaiementController::class)->group(function () {
    Route::post('/subscribe', 'subscribe')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
});

Route::post('/stripe/webhook', [PaiementController::class, 'webhook'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);




