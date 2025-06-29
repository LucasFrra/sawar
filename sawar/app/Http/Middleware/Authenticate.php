<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use App\Models\Utilisateur;

/**
 * Middleware d'authentification.
 *
 * - Si l'utilisateur est déjà authentifié (session ou cookie « remember_token »),
 *   la requête continue.
 * - Sinon, il redirige vers la page de connexion ou renvoie une réponse JSON 401
 *   lorsque la requête attend du JSON.
 */
class Authenticate
{
    /**
     * Intercepte la requête et vérifie l'authentification utilisateur.
     *
     * @param Request $request Requête HTTP entrante
     * @param Closure(Request): (\Symfony\Component\HttpFoundation\Response) $next Callback qui poursuit le traitement
     * @return \Symfony\Component\HttpFoundation\Response|\Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs('login')) {
            return $next($request);
        }

        // Vérifier si l'utilisateur est en session
        if (!session()->has('user_id')) {
            $rememberToken = Cookie::get('remember_token');

            if ($rememberToken) {
                $user = Utilisateur::where('remember_token', '=', $rememberToken)->first();

                if ($user) {
                    session(['user_id' => $user['id'], 'user' => $user]);
                }
            }
        }

        // Si toujours pas d'utilisateur, rediriger vers login
        if (!session()->has('user_id')) {
            if (
                $request->expectsJson() ||
                $request->isJson() ||
                $request->header('X-Requested-With') === 'XMLHttpRequest' ||
                str_contains($request->header('Accept'), 'application/json')
            ) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->route('login');
        }

        return $next($request);
    }
}
