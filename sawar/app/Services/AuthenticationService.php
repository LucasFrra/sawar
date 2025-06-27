<?php

namespace App\Services;

use App\Models\Utilisateur;
use Carbon\Carbon;
use DateTime;

/**
 * Service gérant la génération et la vérification de tokens d'authentification temporaires.
 */
class AuthenticationService
{
    /**
     * Utilisateur concerné par l'opération.
     *
     * @var array
     */
    private $user;

    /**
     * Initialise le service avec un utilisateur donné.
     *
     * @param array $user Données utilisateur
     */
    public function __construct($user)
    {
        $this->user = $user;
    }

    /**
     * Génère un token unique de connexion temporaire, le stocke en base, et retourne ce token.
     *
     * @return string Le token généré
     */
    public function createToken(): string
    {
        $token = bin2hex(random_bytes(20));

        Utilisateur::update($this->user['id'], [
            'authentication_token' => $token,
            'authentication_token_generated_at' => now()
        ]);

        return $token;
    }

    /**
     * Vérifie si un token est valide pour l'utilisateur (même valeur et moins d'1h).
     *
     * @param string $token Jeton à valider
     * @return bool Vrai si le token est valide, sinon faux
     */
    public function checkToken(string $token): bool
    {
        if ($this->user['authentication_token'] !== $token) {
            return false;
        }

        $timestamp = $this->user['authentication_token_generated_at'];
        $carbonTimeInstance = Carbon::instance(new DateTime($timestamp));

        if ($carbonTimeInstance->isBefore(now()->subHour())) {
            return false;
        }

        return true;
    }
}
