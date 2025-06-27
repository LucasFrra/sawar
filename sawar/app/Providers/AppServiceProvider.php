<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Fournisseur de services principal de l'application.
 * Permet d'enregistrer et de démarrer des services personnalisés.
 */
class AppServiceProvider extends ServiceProvider
{
    /**
     * Enregistre les services de l'application.
     *
     * @return void
     */
    public function register(): void
    {
        // Enregistrement de services ou bindings personnalisés
    }

    /**
     * Lance les services de l'application au démarrage.
     *
     * @return void
     */
    public function boot(): void
    {
        // Initialisation des services ou logiques au boot de l'app
    }
}
