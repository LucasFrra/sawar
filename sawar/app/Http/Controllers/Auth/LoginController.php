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
            'password' => 'required|string|min:8'
        ]);
    
        if (Auth::attempt(['email' => $request->email, 'password' => $request->password])) {
            $user = Auth::user();
    
            // Vérifier si l'utilisateur est déjà vérifié
            if (!$user->is_verified) {
                // Rediriger vers la page de saisie du code
                return redirect()->route('verify.login.code', ['email' => $user->email]);
            }
    
            return redirect()->route('dashboard'); // Redirige vers le tableau de bord après connexion réussie
        }
    
        return back()->withErrors(['email' => 'Identifiants incorrects']);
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
