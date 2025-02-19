<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use App\Models\User;

class LoginController extends Controller
{
    /**
     * Afficher le formulaire de connexion
     */
    public function showLoginForm()
    {
        return view('pages.auth.login');
    }

    /**
     * Gérer la connexion d'un utilisateur
     */
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8',
        ]);

        $users = User::where('email', '=', $request->email);

        if (empty($users)) {
            return back()->withErrors(['email' => 'Identifiants invalides.']);
        }

        $user = $users[0];

        if (!Hash::check($request->password, $user['password'])) {
            return back()->withErrors(['email' => 'Identifiants invalides.']);
        }

        if (!$user['is_verified']) {
            return back()->withErrors(['email' => 'Veuillez vérifier votre email avant de vous connecter.']);
        }

        Auth::loginUsingId($user['id']);
        return redirect()->route('home');
    }

    /**
     * Déconnexion de l'utilisateur
     */
    public function logout()
    {
        Auth::logout();
        return redirect()->route('login');
    }
}
