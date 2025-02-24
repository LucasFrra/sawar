<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Authenticate
{
    /**
     * Gérer la redirection pour les utilisateurs non authentifiés.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        \Log::info('Middleware Authenticate : utilisateur dans la session', session('user'));
        if (!session()->has('user')) {
            return redirect()->route('login');
        }

        return $next($request);
    }
    
}

