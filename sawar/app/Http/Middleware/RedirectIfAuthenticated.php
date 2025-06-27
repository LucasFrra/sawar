<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Middleware pour rediriger un utilisateur authentifié.
 *
 * Si l'utilisateur est déjà connecté (session active),
 * il est redirigé vers le tableau de bord.
 */
class RedirectIfAuthenticated
{
    /**
     * Gère la redirection si l'utilisateur est déjà authentifié.
     *
     * @param Request $request Requête HTTP entrante
     * @param Closure(Request): (\Symfony\Component\HttpFoundation\Response) $next Callback pour poursuivre la requête
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handle(Request $request, Closure $next)
    {
        if (session()->has('user_id')) {
            return redirect()->route('dashboard');
        }

        return $next($request);
    }
}
