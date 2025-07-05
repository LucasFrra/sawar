<?php

use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\FichierUtilisateurController;
use App\Http\Controllers\ProjetUtilisateurController;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\CheckRememberedUser;
use App\Http\Middleware\CheckSubscriptionValidity;
use App\Http\Middleware\MustBeChefChantier;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RoleController;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;

use App\Http\Controllers\UtilisateurController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PlanTarifController;
use App\Http\Controllers\OrganisationController;
use App\Http\Controllers\FichierController;
use App\Http\Controllers\ProjetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\VerificationController;
use App\Http\Controllers\AbonnementController;
use App\Http\Controllers\DownloadController;
use App\Http\Controllers\PaiementController;

Route::get('/download', [DownloadController::class, 'download']);

Route::get('/plan-et-tarif', [PlanTarifController::class, 'index'])->name('plan-tarif');

Route::prefix('api/utilisateurs')->controller(UtilisateurController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'getCurrentCompanyUsers');
    Route::get('/current-subscription', 'getCurrentSubscription');
    Route::get('/project/{id}', 'getProjectUsers');
    Route::get('/current-infos', 'getCurrentInfos');
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'deleteAccount')->name('account.delete');
    Route::delete('/', 'deleteAccounts')->name('accounts.delete');
    Route::post('/search/{field}', 'search');
    Route::put('{id}/password', [UtilisateurController::class, 'updatePassword'])->name('user.updatePassword');
    Route::post('/send-password-setup-link', [UtilisateurController::class, 'sendPasswordSetupLink'])
    ->name('password.setup.send');
});

Route::prefix('organisations')->controller(OrganisationController::class)->group(function () {
    Route::post('/', 'store');
    Route::get('/', 'index');
    Route::get('{id}', 'show');
    Route::put('{id}', 'update');
    Route::delete('{id}', 'destroy');
    Route::post('/search/{field}', 'search');
});

Route::prefix('api/projets')->controller(ProjetController::class)->group(function () {
    Route::post('/', 'storeProject');
    Route::get('/', 'getAllCurrentProjects');
    Route::get('/active', 'getCurrentProjects');
    Route::get('{id}', 'showProject');
    Route::put('{id}', 'updateProjet');
    Route::delete('{id}', 'destroyProject');
    Route::delete('{id}/user/{user}', 'removeUser');
    Route::post('/search/{field}', 'search');
    Route::post('/user/{id}', 'addUser');
    Route::post('{id}/manager/{newManagerId}', 'updateManager');
    Route::post('{id}/close', 'closeProject');
});

Route::prefix('api/paiement')->controller(PaiementController::class)->group(function () {
    Route::get('/', 'showPayment')->name('paiement');
});

Route::middleware([Authenticate::class, CheckRememberedUser::class])
    ->prefix('api/fichiers')
    ->controller(FichierController::class)
    ->group(function () {
        Route::post('/{id}', 'upload');
        Route::get('/list/{projectId}', 'listFiles');
        Route::get('{id}', 'show');
        Route::delete('{id}', 'destroy');
        Route::put('/{id}', 'update');
        Route::post('/search/{field}', 'search');

        // Route::post('/upload', 'upload')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
});

Route::get('api/roles', [RoleController::class, 'index']);

Route::prefix('contact')->controller(ContactController::class)->group(function () {
    Route::get('/', 'show')->name('contact.show');
    Route::post('/', 'sendEmail')->name('contact.send');
});

Route::get('/abonnements', [HomeController::class, 'getAbonnements']);
Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

// Routes accessibles aux invités
Route::middleware([RedirectIfAuthenticated::class])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    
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
Route::middleware([Authenticate::class, CheckRememberedUser::class, CheckSubscriptionValidity::class])->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('projets', [ProjetController::class, 'index'])->name('projets');
    Route::get('projets/{id}', [ProjetController::class, 'projectIndex'])->name('projet');
    
    Route::get('fichier/{id}/droits', [FichierController::class, 'fileIndex'])
    ->middleware(\App\Http\Middleware\MustBeChefChantier::class) // 👈 ton middleware ici
    ->name('droits');

    Route::get('utilisateurs', [UtilisateurController::class, 'index'])->name('utilisateurs');

    Route::post('/users', [UtilisateurController::class, 'store']);
    Route::get('/users/{id}', [UtilisateurController::class, 'show']);
    Route::put('/users/{id}', [UtilisateurController::class, 'update']);
    Route::delete('/users/{id}', [UtilisateurController::class, 'destroy']);
    Route::get('/users', [UtilisateurController::class, 'allUsers']);
    Route::post('/users/search', [UtilisateurController::class, 'search']);

    Route::prefix('mon-compte')->controller(UtilisateurController::class)->group(function () {
        Route::get('/', 'showMonCompte')->name('mon-compte');
        Route::get('/abonnement', [AbonnementController::class, 'showAbonnement'])->name('mon-compte.abonnement');
    });

    Route::post('/create-user', [UtilisateurController::class, 'createUser'])->name('utilisateur.create');

    Route::prefix('fichierUtilisateur')->group(function () {
        Route::post('/addRight', [FichierUtilisateurController::class, 'addRight']);
        Route::post('/removeRight', [FichierUtilisateurController::class, 'removeRight']);
    });

    Route::post('/projet-utilisateur', [ProjetUtilisateurController::class, 'store'])
        ->name('projet.utilisateur.store');
});

Route::post('/update-password', [LoginController::class, 'updatePassword'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('/subscribe', [AbonnementController::class, 'subscribe']);
Route::post('/unsubscribe', [PaiementController::class, 'unsubscribe']);

Route::prefix('paiement')->controller(PaiementController::class)->group(function () {
    Route::post('/subscribe', 'subscribe');
    Route::get('/cancel', [PaiementController::class, 'cancel']);
    Route::get('/success', [PaiementController::class, 'success']);
});

Route::prefix('password')->group(function () {
    Route::get('/setup', [UtilisateurController::class, 'showPasswordSetup'])
        ->name('password.setup');
    Route::post('/setup', [UtilisateurController::class, 'handlePasswordSetup'])
        ->name('password.setup.post');
});

Route::post('/stripe/webhook', [PaiementController::class, 'webhook'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);

Route::post('/siret-check', [RegisterController::class, 'checkSiret'])->name('siret.check');



