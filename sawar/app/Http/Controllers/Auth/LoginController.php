<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use App\Models\Utilisateur;

class LoginController extends Controller
{
    /**
     * Affiche le formulaire de connexion.
     */
    public function showLoginForm()
    {
        return view('pages.auth.login');
    }

    /**
     * Gère la connexion d’un utilisateur.
     */
    public function login(Request $request)
    {
        Log::info('Tentative de connexion : ', ['email' => $request->email]);

        $validated = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        $user = $this->attempt($validated, $request->has('remember'));


        if (!$user) {
            Log::warning('Échec de connexion pour : ' . $request->email);
            return $this->sendErrorResponse($request, 'Email ou mot de passe incorrect.');
        }

        session(['user' => $user]);

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect' => route('dashboard')
            ]);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Tente d’authentifier un utilisateur via ses credentials.
     */
    public function attempt(array $credentials, bool $remember = false)
    {
        $user = Utilisateur::getUserFullDataByEmail($credentials['email']);

        if (!is_array($user) || empty($user) || !isset($user['email'])) {
            Log::warning("Utilisateur introuvable ou données invalides : " . $credentials['email']);
            return false;
        }

        if (!$user || !isset($user['mot_de_passe'])) {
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
     * Retourne les erreurs de login.
     */
    private function sendErrorResponse(Request $request, $message)
    {
        if ($request->ajax()) {
            return response()->json(['success' => false, 'message' => $message], 422);
        }

        return back()->withErrors(['error' => $message])->withInput();
    }

    /**
     * Retourne l’utilisateur connecté (session ou remember_token).
     */
    public function getAuthenticatedUser()
    {
        if (session()->has('user_id')) {
            return Utilisateur::find(session('id'));
        }

        if ($rememberToken = Cookie::get('remember_token')) {
            $users = Utilisateur::where('remember_token', '=', $rememberToken)->getResults();
            return is_array($users) && !empty($users) ? reset($users) : null;
        }

        return null;
    }

    /**
     * Déconnecte l’utilisateur.
     */
    public function logout()
    {
        Log::info('Déconnexion de l\'utilisateur.');

        session()->flush();
        Cookie::queue(Cookie::forget('remember_token'));
        return redirect()->route('login');
    }

    /**
     * Met à jour le mot de passe de l’utilisateur.
     */
    public function updatePassword(Request $request)
    {
        $userId = session('id');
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

    public function deleteAccounts(Request $request)
    {
        $ids = $request->input('ids');

        if (!is_array($ids) || empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Aucun ID fourni.'], 400);
        }

        $deletedCount = Utilisateur::deleteWhereIn($ids);

        if ($deletedCount === 0) {
            return response()->json(['success' => false, 'message' => 'Aucune suppression effectuée.'], 404);
        }

        return response()->json(['success' => true, 'message' => "$deletedCount comptes supprimés avec succès."]);
    }


}
