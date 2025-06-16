<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Mail\UserCreationMail;
use App\Models\Role;
use App\Models\Utilisateur;

use App\Services\AuthenticationService;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cookie;

class UtilisateurController extends BaseController
{
    protected string $model = Utilisateur::class;

    public function index()
    {    
        return view('pages.users.index', ["role" => session('user')['role']]);
    }

    public function getCurrentSubscription() {
        $subscriptionId = session('user')['abonnement'];

        $subscription = Abonnement::getAbonnementAvecDernierPaiement($subscriptionId);

        if(!$subscription) {
            return response()->json(['success' => false, 'message' => 'Aucun abonnement trouvé.'], 400);
        }

        return response()->json($subscription);
    }

    public function getCurrentCompanyUsers() {
        $userId = session('user_id');

        $users = Utilisateur::getOtherUsersInSameOrganisation($userId);

        return response()->json($users);
    }

    public function getCurrentInfos() {
        
        $data = [
            "organisation_image" => session('user')['organisation']['url_logo'],
            "organisation_name" => session('user')['organisation']['nom'],
            "count_projects" => Utilisateur::countUserProjects(session('user_id'))
        ];
        return response()->json($data);

    }    

    public function getProjectUsers($projectId) {
        $userId = session('user_id');

        $users = Utilisateur::getUsersByProject($projectId, $userId);

        return response()->json($users);
    }

    public function createUser(Request $request)
    {
        $user = session('user');

        $request->validate([
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'email' => 'required|email',
            'estChef' => 'required|bool',
        ]);

        if ($this->isEmailAlreadyUsed($request['email'])) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cet email est déjà utilisé.'
                ]);
            }
            return back()->withErrors(['email' => 'Cet email est déjà utilisé.']);
        }

        $role = Role::where('intitule', '==', 'chargé d’affaire')->first();

        if ($user['role'] != $role['id']) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Seul le chargé d\'affaire peut créer un compte.'
                ]);
            }
            return back()->withErrors(['Unauthorized' => 'Seul le chargé d\'affaire peut créer un compte.']);
        }

        $verificationCode = random_int(100000, 999999);

        if($request['estChef'])  {
            $role = Role::where('intitule', '==', 'chef de chantier')->first();
        } else {
            $role = Role::where('intitule', '==', 'technicien')->first();
        }

        try {
            $userData = [
                'prenom' => $request['prenom'],
                'nom' => $request['nom'],
                'email' => $request['email'],
                'mot_de_passe' => Hash::make($this->generateRandomPassword()),
                'role' => $role['id'],
                'nom_entreprise' => $user['nom_entreprise'],
                'logo_entreprise' => $user['logo_entreprise'],
                'url_image' => $user['url_image'],
                'is_verified' => false,
                'verification_code' => $verificationCode,
                'created_at' => now(),
            ];

            $userId = Utilisateur::create($userData);
            $newUser = Utilisateur::find($userId);

            $data = [
                'code' => $verificationCode,
                'validationLink' => route('verify.code', [
                    'email' => $newUser['email'],
                ]),
            ];

            Mail::to($request['email'])->send(new UserCreationMail($data));

        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la création de compte. Veuillez réessayer.'
                ]);
            }

            return back()->withErrors(['error' => 'Erreur lors de la création de compte.']);
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Un email avec les instructions a été envoyé à l\'adresse fournie.'
            ]);
        }

        return back()->with('success', 'Un email avec les instructions a été envoyé à l\'adresse fournie.');
    }

    private function isEmailAlreadyUsed($email): bool
    {
        $userExists = Utilisateur::where('email', '==', $email)->first();
        if (!$userExists) {
            return false;
        }

        return true;
    }

    private function generateRandomPassword() {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';

        for ($i = 0; $i < 15; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }

        return $randomString;
    }

    public function promouvoirChefDeChantier(Request $request)
    {
        $email = $request->input('email');

        if (!$email) {
            return response()->json(['error' => 'Email requis.'], 400);
        }

        // 1. Rechercher l'utilisateur via son email
        $utilisateur = Utilisateur::where('email', '=', $email)->first();
        if (!$utilisateur) {
            // 2. Retourner uniquement l’ID du rôle si l’utilisateur n’existe pas
            $roleChef = Role::where('intitule', '=', 'chef de chantier')->first();
            return response()->json([
                'rôle_id' => $roleChef['id'] ?? null,
            ], 404);
        }

        // 3. Récupération du rôle "chef de chantier"
        $roleChef = Role::where('intitule', '=', 'chef de chantier')->first();
        if (!$roleChef) {
            return response()->json(['error' => 'Rôle "chef de chantier" introuvable.'], 500);
        }

        // 4. Mise à jour du rôle dans Firestore
        $success = Utilisateur::update($utilisateur['id'], [
            'role' => $roleChef['id']
        ]);

        if (!$success) {
            return response()->json(['error' => 'Échec de la mise à jour du rôle.'], 500);
        }

        return response()->json([
            'message' => 'Utilisateur promu avec succès.',
            'utilisateur_id' => $utilisateur['id'],
            'nouveau_role' => $roleChef['id']
        ]);
    }

     /**
     * Supprimer définitivement le compte utilisateur connecté
     */
    public function deleteAccount($userId)
    {
        try {
            // Suppression avec cascade
            $deleted = Utilisateur::deleteWithRelations($userId);

            if (!$deleted) {
                return response()->json(['success' => false, 'message' => 'Erreur lors de la suppression.'], 500);
            }

            // Nettoyage session/cookie si c’est l'utilisateur connecté
            if (session('user_id') === $userId) {
                session()->flush();
                Cookie::queue(Cookie::forget('remember_token'));
            }

            return response()->json(['success' => true, 'message' => 'Compte supprimé avec succès.']);
        } catch (\Throwable $e) {
            Log::error("Erreur suppression utilisateur [$userId] : " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur serveur.'], 500);
        }
    }


    /**
     * Supprimer plusieurs comptes utilisateurs (batch)
     */
    public function deleteAccounts(Request $request)
    {
        $ids = $request->all();

        if (!is_array($ids) || empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Aucun ID fourni.'], 400);
        }

        try {
            $deletedCount = 0;

            foreach ($ids as $userId) {
                if (Utilisateur::deleteWithRelations($userId)) {
                    $deletedCount++;
                }
            }

            if ($deletedCount === 0) {
                return response()->json(['success' => false, 'message' => 'Aucune suppression effectuée.'], 404);
            }

            return response()->json([
                'success' => true,
                'message' => "$deletedCount comptes supprimés avec succès."
            ]);
        } catch (\Throwable $e) {
            Log::error("Erreur batch suppression comptes : " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur serveur.'], 500);
        }
    }
}
