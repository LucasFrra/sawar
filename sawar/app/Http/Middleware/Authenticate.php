<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use App\Models\Utilisateur;

class Authenticate
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->routeIs('login')) {
            return $next($request);
        }

        // Vérifier si l'utilisateur est en session
        if (!session()->has('user_id')) {
            $rememberToken = Cookie::get('remember_token');

            if ($rememberToken) {
                $user = Utilisateur::where('remember_token', $rememberToken)->first();

                if ($user) {
                    session(['user_id' => $user->id, 'user' => $user]);
                }
            }
        }

        // Si toujours pas d'utilisateur, rediriger vers login
        if (!session()->has('user_id')) {
            return redirect()->route('login');
        }

        return $next($request);
    }
}
