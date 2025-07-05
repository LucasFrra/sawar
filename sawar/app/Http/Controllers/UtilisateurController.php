<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Mail\UserCreationMail;
use App\Mail\PasswordSetupMail;
use App\Models\Role;
use App\Models\Utilisateur;
use App\Services\AuthenticationService;
use App\Models\Organisation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cookie;
use Google\Cloud\Storage\StorageClient;


/**
 * Contrôleur pour la gestion des utilisateurs.
 * Gère les actions comme la création, suppression, modification, et authentification des utilisateurs.
 */
class UtilisateurController extends BaseController
{
    /**
     * Modèle associé à ce contrôleur.
     * @var string
     */
    protected string $model = Utilisateur::class;

    /**
     * Affiche la vue de la liste des utilisateurs.
     * @return \Illuminate\View\View
     */
    public function index()
    {
        return view('pages.users.index', ['can_delete' => in_array(session('user.role'), ["chargé daffaire", "administrateur"])]);
    }

    /**
     * Récupère l’abonnement actuel de l’utilisateur connecté.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCurrentSubscription()
    {
        try {
            $userSession   = session('user', []);                // tableau ou []
            $subscriptionId = $userSession['abonnement'] ?? null; // null si absent
    

            if (!$subscriptionId) {
                return response()->json([]);
            }

            $subscription = Abonnement::getAbonnementInfos($subscriptionId);
            
            return response()->json($subscription);
        } catch (\Throwable $e) {
            Log::error("Erreur de récupération d'abonnement : " . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur serveur.'], 500);
        }
    }

    /**
     * Récupère les autres utilisateurs de la même organisation.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCurrentCompanyUsers(Request $request)
    {
        $userId = session('user_id');

        $getAllData = $request['all'] ?? false;
        $notOwn = $request['notOwn'] ?? false;
        $users = Utilisateur::getOtherUsersInSameOrganisation($userId, $getAllData, $notOwn);

        return response()->json($users);
    }

    /**
     * Récupère des infos pour la vue de tableau de bord utilisateur.
     * @return \Illuminate\Http\JsonResponse
     */
    public function getCurrentInfos()
    {

        $data = [
            "organisation_image" => session('user')['organisation']['url_logo'],
            "organisation_name" => session('user')['organisation']['nom'],
            "count_projects" => Utilisateur::countUserProjects(session('user_id')),
            "user_prenom" => session('user')['prenom'],
            "user_nom" => session('user')['nom'],
            "url_profile_picture" => session('user')['url_image'],
        ];
        return response()->json($data);

    }

    /**
     * Récupère les utilisateurs liés à un projet donné.
     * @param string $projectId ID du projet
     * @return \Illuminate\Http\JsonResponse
     */
    public function getProjectUsers($projectId)
    {
        $userId = session('user_id');

        $users = Utilisateur::getUsersByProject($projectId, $userId);

        return response()->json($users);
    }

    /**
     * Crée un nouvel utilisateur dans l'organisation de l'utilisateur connecté.
     * @param Request $request Données du nouvel utilisateur
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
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

    /**
     * Vérifie si un email est déjà utilisé.
     * @param string $email
     * @return bool
     */
    private function isEmailAlreadyUsed($email)
    {
        $userExists = Utilisateur::where('email', '==', $email)->first();
        if (!$userExists) {
            return false;
        }

        return true;
    }

    /**
     * Génère un mot de passe aléatoire.
     * @return string
     */
    private function generateRandomPassword()
    {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';

        for ($i = 0; $i < 15; $i++) {
            $randomString .= $characters[random_int(0, $charactersLength - 1)];
        }

        return $randomString;
    }

    /**
     * Promeut un utilisateur au rôle de chef de chantier via son email.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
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
     * Supprime définitivement un compte utilisateur.
     * @param string $userId ID de l'utilisateur
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAccount($userId)
    {
        try {
            // Suppression avec cascade
            $deleted = Utilisateur::deleteWithRelations($userId, session('user')['organisation']['id']);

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
     * Supprime plusieurs utilisateurs (batch).
     * @param Request $request Contient la liste des ID à supprimer
     * @return \Illuminate\Http\JsonResponse
     */
    public function deleteAccounts(Request $request)
    {
        $ids = $request->all();

        if (empty($ids)) {
            return response()->json(['success' => false, 'message' => 'Aucun ID fourni.'], 400);
        }

        try {
            $deletedCount = 0;

            foreach ($ids as $userId) {
                if (Utilisateur::deleteWithRelations($userId, session('user')['organisation']['id'])) {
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

    /**
     * Affiche la page "Mon Compte" pour l'utilisateur connecté.
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
     */
    public function showMonCompte()
    {
        $user = session('user');

        if (!$user) {
            return redirect('/login')->withErrors(['error' => 'Session expirée, veuillez vous reconnecter.']);
        }

        return view('pages.users.mon_compte', [
            'user' => [
                'id' => $user['id'],
                'prenom' => $user['prenom'],
                'nom' => $user['nom'],
                'email' => $user['email'],
                'url_image' => $user['url_image'],
                'nom_entreprise' => $user['organisation']['nom'] ?? '',
                'logo_entreprise' => $user['organisation']['url_logo'] ?? ''
            ]
        ]);
    }

    /**
     * Met à jour les infos d’un utilisateur + organisation
     * (upload logo & profil vers Firebase Storage).
     *
     * @param Request $request  Form-data (fields + fichiers)
     * @param string  $id       ID Firestore de l’utilisateur
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        $user = Utilisateur::find($id);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Utilisateur introuvable.'], 404);
        }

        $organisationId = $user['organisation'] ?? null;
        if (!$organisationId) {
            return response()->json(['success' => false, 'message' => 'Organisation introuvable.'], 404);
        }

        /** ───── Validation ───── */
        $request->validate([
            'prenom'         => 'required|string|max:255',
            'nom'            => 'required|string|max:255',
            'email'          => 'required|email',
            'nom_entreprise' => 'required|string|max:255',
            'logo'           => 'nullable|image|max:2048',
            'profil'         => 'nullable|image|max:2048',
        ]);

        /** ───── Préparation des données ───── */
        $userData = [
            'prenom' => $request->prenom,
            'nom'    => $request->nom,
            'email'  => $request->email,
        ];
        if ($request->filled('nouveau_mdp')) {
            $userData['mot_de_passe'] = Hash::make($request->nouveau_mdp);
        }

        $orgData = ['nom' => $request->nom_entreprise];

        /** ───── Upload images vers Firebase Storage ───── */
        $bucketPath = 'images';                   // dossier racine dans le bucket
        if ($request->hasFile('logo')) {
            $orgData['url_logo'] = $this->uploadToFirebase($request->file('logo'), $bucketPath);
        } elseif ($request->filled('current_logo')) {
            $orgData['url_logo'] = $request->current_logo;
        }

        try {
            if ($request->hasFile('profil')) {
                $userData['url_image'] = $this->uploadToFirebase($request->file('profil'), $bucketPath);
            } elseif ($request->filled('current_profil')) {
                $userData['url_image'] = $request->current_profil;
            }

            /** ───── Persistance ───── */
            Utilisateur::update($id, $userData);
            Organisation::update($organisationId, $orgData);

            // MAJ session
            session([
                'user' => array_merge(
                    Utilisateur::find($id),
                    ['organisation' => Organisation::find($organisationId)]
                )
            ]);

            return response()->json(['success' => true, 'message' => 'Profil mis à jour !']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erreur lors de la mise à jour.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Upload un fichier image vers Firebase Storage et renvoie son URL publique.
     *
     * @param \Illuminate\Http\UploadedFile $file
     * @param string                        $folder Dossier cible dans le bucket
     * @return string                       URL publique
     */
    private function uploadToFirebase($file, string $folder): string
    {
        // Init client
        $storage = new StorageClient([
            'projectId'   => config('firebase.project_id'),
            'keyFilePath' => config('firebase.credentials'),
        ]);
        $bucket = $storage->bucket(config('firebase.storage_bucket'));

        // Nom unique – on garde l’extension d’origine
        $filename  = $folder . '/' . Str::uuid() . '.' . $file->getClientOriginalExtension();

        // Upload + ACL publicRead
        $bucket->upload(
            file_get_contents($file->getRealPath()),
            [
                'name'          => $filename,
                'predefinedAcl' => 'publicRead',
                'metadata'      => ['contentType' => $file->getMimeType()],
            ]
        );

        return 'https://storage.googleapis.com/' . $bucket->name() . '/' . $filename;
    }

    /**
     * Met à jour le mot de passe d'un utilisateur.
     * @param Request $request
     * @param string $id ID de l'utilisateur
     * @return \Illuminate\Http\JsonResponse
     */
    public function updatePassword(Request $request, $id)
    {
        $user = Utilisateur::find($id);

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Utilisateur introuvable.'
            ], 404);
        }

        $request->validate([
            'ancien_mdp' => 'required',
            'nouveau_mdp' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/'
            ],
        ]);


        if (!Hash::check($request->input('ancien_mdp'), $user['mot_de_passe'])) {
            return response()->json([
                'success' => false,
                'message' => 'L’ancien mot de passe est incorrect.'
            ], 401);
        }

        if (Hash::check($request->input('nouveau_mdp'), $user['mot_de_passe'])) {
            return response()->json([
                'success' => false,
                'message' => 'Le nouveau mot de passe ne peut pas être identique à l’ancien.',
            ], 422);
        }


        // 🔁 Mise à jour via méthode custom
        Utilisateur::update($id, [
            'mot_de_passe' => Hash::make($request->input('nouveau_mdp')),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Mot de passe mis à jour avec succès.',
        ]);
    }

    /**
     * Crée un utilisateur avec un lien pour définir son mot de passe plus tard.
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendPasswordSetupLink(Request $request)
    {
        $userId = session('user_id');

        $user = Utilisateur::find($userId);

        if (!$user) {
            session()->forget('user_id');
            return redirect()->route('login');
        }

        $expireLe = $user['expire_le'] ?? null;

        $request->validate([
            'email' => 'required|email',
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'role' => 'required|string'
        ]);

        // Vérifie s’il existe déjà
        $existing = Utilisateur::getUserFullDataByEmail($request->email);
        if ($existing) {
            return response()->json(['success' => false, 'message' => 'Cet utilisateur existe déjà.'], 400);
        }

        $organisationId = session('user')['organisation']['id'] ?? null;
        if (!$organisationId) {
            return response()->json(['success' => false, 'message' => 'Organisation introuvable dans la session.'], 400);
        }

        $token = Str::uuid()->toString();
        $userData = [
            'prenom' => $request->prenom,
            'nom' => $request->nom,
            'email' => $request->email,
            'role' => $request->role,
            'organisation' => $organisationId,
            'expire_le' => $expireLe,
            'est_actif' => false,
            'est_verifie' => false,
            'mot_de_passe' => null,
            'abonnement' => session('user')['abonnement'],
            'password_reset_token' => $token,
            'created_at' => now()->toDateTimeString(),
            'url_image' => "https://storage.googleapis.com/sawar-grp14.firebasestorage.app/images/4cfafe45-8ee5-48f1-97fe-50d7ae4d1a73.png",
        ];

        $userId = Utilisateur::create($userData);
        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Erreur lors de la création de l’utilisateur.']);
        }

        $url = route('password.setup', []) . '?token=' . urlencode($token) . '&email=' . urlencode($request->email);

        try {
            Mail::to($request->email)->send(new PasswordSetupMail((object) $userData, $url));
        } catch (\Exception $e) {
            Log::error('Erreur mail setup mot de passe : ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur envoi mail.']);
        }

        return response()->json(['success' => true, 'message' => 'Utilisateur créé et mail envoyé.']);
    }

    /**
     * Affiche la vue pour définir un mot de passe via un lien spécial.
     * @param Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function showPasswordSetup(Request $request)
    {
        $email = $request->query('email');
        $token = $request->query('token');

        return view('pages.auth.password_setup', compact('token', 'email'));
    }

    /**
     * Gère la définition du mot de passe via un lien envoyé par mail.
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function handlePasswordSetup(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required',
            'password' => 'required|min:8|confirmed'
        ]);

        $user = Utilisateur::getUserFullDataByEmail($request->email);

        Utilisateur::update($user['id'], [
            'mot_de_passe' => bcrypt($request->password),
            'est_actif' => true,
            'est_verifie' => true,
            'password_reset_token' => null,
            'updated_at' => now()
        ]);

        return redirect()->route('login')->with('success', 'Mot de passe défini.');
    }
}
