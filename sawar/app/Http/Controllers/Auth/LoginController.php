<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use App\Models\Utilisateur;

/**
 * Gère l'authentification des utilisateurs (login, logout, mot de passe).
 *
 * Ce contrôleur ne modifie aucune donnée métier : il se contente
 * d'orchestrer la connexion et la déconnexion, d'initialiser la
 * session et de gérer le cookie « remember ».
 */
class LoginController extends Controller
{
    /**
     * Affiche le formulaire de connexion.
     *
     * @return \Illuminate\View\View Vue du formulaire de login
     */
    public function showLoginForm()
    {
        return view('pages.auth.login');
    }

    /**
     * Traite la tentative de connexion d'un utilisateur.
     *
     * @param Request $request Requête HTTP contenant les identifiants
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function login(Request $request)
    {
        Log::info('Tentative de connexion : ', ['email' => $request->email]);

        $validated = $request->validate([
            'email'   => 'required|email',
            'password'=> 'required|string',
        ]);

        $user = $this->attempt($validated, $request->has('remember'));

        if (!$user) {
            Log::warning('Échec de connexion pour : ' . $request->email);
            return $this->sendErrorResponse($request, 'Email ou mot de passe incorrect.');
        }

        session(['user' => $user]);

        $redirectUrl = '';
        if(session('user')['role'] === "chargé daffaire" && session('user')['abonnement'] === "null") {
            $redirectUrl = route('home');
        }
        else {
            $redirectUrl = route('dashboard');
        }

        if ($request->ajax()) {
            return response()->json([
                'success'  => true,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Tente d'authentifier un utilisateur via ses identifiants.
     *
     * @param array $credentials [email, password]
     * @param bool  $remember    Flag « Se souvenir de moi »
     * @return array|false       Données utilisateur si succès, sinon false
     */
    public function attempt(array $credentials, bool $remember = false)
    {
        $user = Utilisateur::getUserFullDataByEmail($credentials['email']);

        if (empty($user) || !isset($user['email'])) {
            Log::warning("Utilisateur introuvable ou données invalides : " . $credentials['email']);
            return false;
        }

        if (!isset($user['mot_de_passe'])) {
            Log::warning("Champ 'mot_de_passe' manquant pour : " . $credentials['email']);
            return false;
        }

        if (!Hash::check($credentials['password'], $user['mot_de_passe'])) {
            Log::warning("Mot de passe incorrect pour : " . $credentials['email']);
            return false;
        }

        session(['user_id' => $user['id'], 'user' => $user]);
        Log::info("session: ".json_encode(session('user')));

        if ($remember) {
            $rememberToken = Str::random(60);
            Utilisateur::update($user['id'], ['remember_token' => $rememberToken]);
            Cookie::queue('remember_token', $rememberToken, 60 * 24 * 7); // 7 jours
        }

        return $user;
    }

    /**
     * Formate et renvoie une réponse d'erreur de login.
     *
     * @param Request $request  Requête HTTP (pour savoir si AJAX)
     * @param string  $message  Message d'erreur à retourner
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    private function sendErrorResponse(Request $request, $message)
    {
        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->withErrors(['error' => $message])->withInput();
    }

    /**
     * Récupère l'utilisateur actuellement authentifié (session ou cookie remember).
     *
     * @return array|null Données utilisateur ou null si non authentifié
     */
    public function getAuthenticatedUser()
    {
        if (session()->has('user_id')) {
            return Utilisateur::find(session('id'));
        }

        if ($rememberToken = Cookie::get('remember_token')) {
            $users = Utilisateur::where('remember_token', '=', $rememberToken)->getResults();
            return !empty($users) ? reset($users) : null;
        }

        return null;
    }

    /**
     * Déconnecte l'utilisateur et purge la session/cookie.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function logout()
    {
        Log::info('Déconnexion de l\'utilisateur.');

        session()->flush();
        Cookie::queue(Cookie::forget('remember_token'));
        return redirect()->route('login');
    }

    /**
     * Met à jour le mot de passe de l'utilisateur connecté.
     *
     * @param Request $request Requête contenant les champs current_password & new_password
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePassword(Request $request)
    {
        $userId = session('id');
        $user   = Utilisateur::find($userId);

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Utilisateur introuvable.'], 404);
        }

        $request->validate([
            'current_password' => 'required|string',
            'new_password'     => 'required|string|min:8|confirmed',
        ]);

        if (!Hash::check($request->input('current_password'), $user['mot_de_passe'])) {
            return response()->json(['success' => false, 'message' => 'Mot de passe actuel incorrect.'], 422);
        }

        $updated = Utilisateur::update($userId, [
            'mot_de_passe' => Hash::make($request->input('new_password')),
        ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Erreur lors de la mise à jour.'], 500);
        }

        return response()->json(['success' => true, 'message' => 'Mot de passe mis à jour avec succès.']);
    }
}
