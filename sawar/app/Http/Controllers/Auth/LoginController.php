<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Utilisateur;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cookie;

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

        // Validation des entrées
        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        // Tenter la connexion avec la méthode attempt()
        $user = $this->attempt($validated, $request->has('remember'));

        if (!$user) {
            Log::warning('Échec de connexion pour : ' . $request->email);
            return $this->sendErrorResponse($request, 'Email ou mot de passe incorrect.');
        }

        // Stocker l'utilisateur en session
        session(['user' => $user]);


        // Gérer le retour selon si la requête est AJAX ou non
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect' => route('demo')
            ]);
        }
    }


    // 🔥 Fonction pour gérer les erreurs proprement
    private function sendErrorResponse(Request $request, $message)
    {
        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->withErrors(['error' => $message])->withInput();
    }


    public function attempt(array $credentials, bool $remember = false)
    {
        // 🔥 Récupérer les utilisateurs correspondant à l'email
        $users = Utilisateur::where('email', '=', $credentials['email'])->getResults();

        if (!is_array($users) || empty($users)) {
            Log::warning("Aucun utilisateur trouvé avec l'email : " . $credentials['email']);
            return false;
        }

        // 🔥 Récupérer le premier utilisateur sous forme de tableau
        $user = reset($users);

        if (!isset($user['mot_de_passe'])) {
            Log::warning("Utilisateur trouvé, mais le champ 'mot_de_passe' est manquant !");
            return false;
        }

        // 🔥 Vérifier le mot de passe
        if (!Hash::check($credentials['password'], $user['mot_de_passe'])) {
            Log::warning("Mot de passe incorrect pour : " . ($user['email'] ?? 'email inconnu'));
            return false;
        }

        // 🔥 Stocker l'ID utilisateur dans la session
        session(['user_id' => $user['id'], 'user' => $user]);

        if ($remember) {
            $rememberToken = Str::random(60);
            $user['remember_token'] = $rememberToken; // Mise à jour de la variable locale

            // 🔥 Firestore ne supporte pas `update()`, on doit utiliser `User::update()`
            Utilisateur::update($user['id'], ['remember_token' => $rememberToken]);

            // 🔥 Stocker le token dans un cookie sécurisé (7 jours)
            Cookie::queue('remember_token', $rememberToken, 60 * 24 * 7);
        }

        return $user;
    }

    public function getAuthenticatedUser()
    {
        if (session()->has('user_id')) {
            return Utilisateur::find(session('user_id'));
        }

        if ($rememberToken = Cookie::get('remember_token')) {
            $users = Utilisateur::where('remember_token', '=', $rememberToken)->getResults(); // Firestore retourne un tableau

            if (is_array($users) && !empty($users)) {
                return reset($users); // Récupère le premier utilisateur trouvé
            }
        }

        return null;
    }




    /**
     * Déconnexion de l'utilisateur
     */
    public function logout()
    {
        \Log::info('Déconnexion de l\'utilisateur.');

        session()->flush(); // Supprime toutes les données de session
        Cookie::queue(Cookie::forget('remember_token')); // Supprime le remember_token
        return redirect()->route('login');
    }

    /**
     * Changement de mot de passe utilisateur
     */
    public function updatePassword(Request $request)
    {
        $userId = session('user_id');
        $user = Utilisateur::find($userId);

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Utilisateur introuvable.'], 404);
        }

        $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:8|confirmed'
        ]);

        if (!Hash::check($request->input('current_password'), $user['mot_de_passe'])) {
            return response()->json(['success' => false, 'message' => 'Mot de passe actuel incorrect.'], 422);
        }

        $updated = Utilisateur::update($userId, [
            'mot_de_passe' => Hash::make($request->input('new_password'))
        ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Erreur lors de la mise à jour.'], 500);
        }

        return response()->json(['success' => true, 'message' => 'Mot de passe mis à jour avec succès.']);
    }

    /**
     * Supprimer définitivement le compte utilisateur connecté
     */
    public function deleteAccount(Request $request)
    {
        $email = $request->input('email');
        $userId = session('user_id');

        if (!$email) {
            $user = Utilisateur::where('email', '=', $request->email)->first();

            if (!$user) {
                return response()->json(['success' => false, 'message' => 'Utilisateur non connecté.'], 401);
            }

            $userId = $user['id'];
        }



        $deleted = Utilisateur::delete($userId);

        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Erreur lors de la suppression.'], 500);
        }

        // Nettoyer session + cookie
        session()->flush();
        \Cookie::queue(\Cookie::forget('remember_token'));

        return response()->json(['success' => true, 'message' => 'Compte supprimé avec succès.']);
    }
}
