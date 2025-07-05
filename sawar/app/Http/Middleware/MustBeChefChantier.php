<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Middleware « MustBeChefChantier ».
 *
 * Bloque l’accès (HTTP 403) si l’utilisateur connecté n’a pas
 * le rôle **chef de chantier**.
 *
 * @package App\Http\Middleware
 */
class MustBeChefChantier
{
    /**
     * Intercepte la requête.
     *
     * @param Request             $request Requête entrante
     * @param \Closure(Request): mixed $next    Callback vers le middleware suivant
     * @return mixed                       Réponse HTTP ou suite du pipeline
     */
    public function handle(Request $request, Closure $next)
    {
        // Rôle stocké en session (adapté à ta structure)
        $user = session('user');                 // ex. ['role' => 'chef de chantier', …]
        $role = $user['role'] ?? null;

        // Si pas « chef de chantier » ➜ 403
        if (mb_strtolower($role ?? '') !== 'chef de chantier') {
            abort(403, 'Accès réservé aux chargés d’affaire.');
        }

        return $next($request);
    }
}
