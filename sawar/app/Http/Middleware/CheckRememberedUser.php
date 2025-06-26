<?php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use App\Models\Utilisateur;

class CheckRememberedUser
{
    public function handle(Request $request, Closure $next)
    {
        if (!session()->has('user_id') && Cookie::has('remember_token')) {
            $user = Utilisateur::where('remember_token', '==', Cookie::get('remember_token'))->first();

            if ($user) {
                session(['user_id' => $user['id'], 'user' => $user]);
            }
        }

        return $next($request);
    }
}
