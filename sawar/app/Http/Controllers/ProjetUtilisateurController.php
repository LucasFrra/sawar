<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Projet;
use App\Models\ProjetUtilisateur;
use App\Models\Utilisateur;
use App\Models\Role;

/**
 * Contrôleur pour l’association des utilisateurs à un projet.
 *
 * Gère l’ajout d’un utilisateur à un projet avec vérification :
 * - existence du projet et de l’utilisateur
 * - appartenance à la même organisation
 * - autorisation à ajouter un utilisateur (manager ou rôle spécifique)
 */
class ProjetUtilisateurController extends BaseController
{
    /**
     * Modèle principal utilisé par ce contrôleur.
     *
     * @var string
     */
    protected string $model = ProjetUtilisateur::class;

    /**
     * Ajoute un utilisateur à un projet (si autorisé).
     *
     * @param  Request $request Requête contenant :
     *                          - projet_id       (string) ID du projet
     *                          - utilisateur_id  (string) ID de l'utilisateur à ajouter
     * @return \Illuminate\Http\JsonResponse
     *         201 → utilisateur ajouté
     *         404 → projet ou utilisateur introuvable
     *         403 → non autorisé
     *         409 → utilisateur déjà dans le projet
     */
    public function store(Request $request)
    {
        $user = session('user');
        $data = $request->validate([
            'projet_id' => 'required',
            'utilisateur_id' => 'required',
        ]);

        // Check if the project ID is valid
        $projet = Projet::find($data['projet_id']);
        if (!$projet) {
            return response()->json(['error' => 'Project not found'], 404);
        }

        // Check if the user to add is valid
        $utilisateur = Utilisateur::find($data['utilisateur_id']);
        if (!$utilisateur) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Check if the user belongs to the company of the project
        if ($utilisateur['organisation'] != $projet['organisation']) {
            return response()->json(['error' => 'User does not belong to the project\'s company'], 403);
        }

        // Check if the user is already in the project
        $existingUser = ProjetUtilisateur::where('projet', '==', $data['projet_id'])
            ->where('utilisateur', '==', $data['utilisateur_id'])
            ->first();
        if ($existingUser) {
            return response()->json(['error' => 'User already exists in the project'], 409);
        }

        // Check if the user is allowed to add users
        $user = Utilisateur::find($user['id']);
        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        if (!$this->IsAllowedToAddUsers($user, $data['projet_id'])) {
            return response()->json(
                ['error' => 'Unauthorized: You must be a project manager or higher to add users'], 403);
        }

        $projetUtilisateurData = [
            'projet' => $data['projet_id'],
            'utilisateur' => $data['utilisateur_id'],
        ];
        $projetUtilisateur = ProjetUtilisateur::create($projetUtilisateurData);

        return response()->json(
            ['message' => 'User added to project successfully',
                'data' => $projetUtilisateur], 201);
    }

    /**
     * Vérifie si un utilisateur est autorisé à ajouter d'autres utilisateurs
     * à un projet donné (manager, chef de chantier, ou chargé d'affaires).
     *
     * @param  array  $user      Données de l'utilisateur connecté
     * @param  string $projectId ID du projet
     * @return bool   true si autorisé, false sinon
     */
    private function IsAllowedToAddUsers($user, $projectId)
    {
        $roleCA = Role::where('intitule', '=','chargé daffaire')->first();
        $roleCC = Role::where('intitule', '==','chef de chantier')->first();

        if (
            $user['role'] == $roleCA['id'] ||
            $user['role'] == $roleCC['id'] ||
            $this->IsManager($user['id'], $projectId)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Vérifie si un utilisateur est le manager du projet.
     *
     * @param  string $userId    ID de l’utilisateur
     * @param  string $projectId ID du projet
     * @return bool   true si manager du projet
     */
    private function IsManager($userId, $projectId)
    {
        $project = Projet::find($projectId);
        return $project ? $project['manager'] == $userId : false;
    }
}
