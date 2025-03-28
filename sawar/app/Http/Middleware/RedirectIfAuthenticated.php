<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next)
    {
        if (session()->has('user_id')) {
            return redirect()->route('dashboard'); // Rediriger vers la page demo si connecté
        }

        return $next($request);
    }
}
