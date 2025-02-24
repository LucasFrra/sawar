<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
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
        Log::info('Tentative de connexion : ', ['email' => $request->email]);

        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string|min:8'
        ]);

        // Vérifier si l'utilisateur existe
        $users = User::where('email', '=', $request->email);
        if (empty($users)) {
            Log::warning('Email incorrect : ' . $request->email);
            return $this->sendErrorResponse($request, 'Cet email est incorrect.');
        }

        $user = $users[0];

        // Vérifier si le mot de passe est valide
        if (!Hash::check($request->password, $user['mot_de_passe'])) {
            Log::warning('Mot de passe incorrect pour : ' . $request->email);
            return $this->sendErrorResponse($request, 'Le mot de passe est incorrect.');
        }

        session(['user' => $user]);

        Log::info('Connexion réussie pour : ' . $user['email']);

        if ($request->ajax()) {
            return response()->json(['success' => true, 'redirect' => route('demo')]);
        }

        return redirect()->route('demo');
    }
    
    // 🔥 Fonction pour gérer les erreurs proprement
    private function sendErrorResponse(Request $request, $message)
    {
        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }
    
        return back()->withErrors(['error' => $message])->withInput();
    }
    


    /**
     * Déconnexion de l'utilisateur
     */
    public function logout()
    {
        \Log::info('Déconnexion de l\'utilisateur.');

        session()->forget('user'); // Supprime l'utilisateur de la session
        return redirect()->route('login');
    }
    
}
