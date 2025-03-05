<?php

namespace App\Services;

use App\Models\Utilisateur;
use Carbon\Carbon;
use DateTime;

class AuthenticationService
{
    private $user;

    public function __construct($user)
    {
        $this->user = $user;
    }

    public function createToken(): string
    {
        $token = bin2hex(random_bytes(20));

        Utilisateur::update($this->user['id'], [
            'authentication_token' => $token,
            'authentication_token_generated_at' => now()
        ]);

        return $token;
    }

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

