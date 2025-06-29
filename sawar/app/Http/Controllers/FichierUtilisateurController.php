<?php

namespace App\Http\Controllers;

use App\Models\Fichier;
use App\Models\FichierUtilisateur;
use App\Models\Projet;
use App\Models\ProjetUtilisateur;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Contrôleur pour la gestion des droits d'accès des fichiers pour les utilisateurs.
 */
class FichierUtilisateurController extends BaseController
{
    protected string $model = FichierUtilisateur::class;

    /**
     * Ajoute un droit à un utilisateur pour un fichier donné.
     *
     * @param Request $request Données contenant utilisateurId, fichierId, droit
     * @return \Illuminate\Http\JsonResponse
     */
    public function addRight(Request $request)
    {
        $user = session('user');
        $data = $this->validateRequest($request);

        $fichier = Fichier::find($data['fichierId']);
        if (!$fichier) {
            return response()->json(['error' => 'File not found'], 404);
        }

        if (!$this->checkIfProjectManager($user['id'], $fichier['projet'])) {
            return response()->json(['error' => 'Unauthorized: You must be a project manager to modify rights'], 404);
        }

        $targetUser = Utilisateur::find($data['utilisateurId']);
        if (!$targetUser) {
            return response()->json(['error' => 'User not found'], 404);
        }

        if (!$this->checkUserBelongsToProject($targetUser, $fichier['projet'])) {
            return response()->json(['error' => 'User does not belong to the project'], 404);
        }

        if (in_array('delete', $data['droit']) && !$this->checkIfProjectManager($data['utilisateurId'], $fichier['projet'])) {
            return response()->json(['error' => 'Unauthorized: Only project managers can have delete permission'], 403);
        }

        $existingRecord = FichierUtilisateur::where('fichier', '==', $data['fichierId'])
            ->where('utilisateur', '==', $data['utilisateurId'])
            ->first();

        if ($existingRecord) {
            $updatedDroit = $existingRecord['droit'] | $data['droit'];
            FichierUtilisateur::update($existingRecord['id'], ['droit' => $updatedDroit]);
        } else {
            FichierUtilisateur::create([
                'fichier' => $data['fichierId'],
                'utilisateur' => $data['utilisateurId'],
                'droit' => $data['droit'],
            ]);
        }

        return response()->json(['message' => 'Right added successfully']);
    }

    /**
     * Supprime un droit à un utilisateur pour un fichier donné.
     *
     * @param Request $request Données contenant utilisateurId, fichierId, droit
     * @return \Illuminate\Http\JsonResponse
     */
    public function removeRight(Request $request)
    {
        $user = session('user');
        $data = $this->validateRequest($request);

        $fichier = Fichier::find($data['fichierId']);
        if (!$fichier) {
            return response()->json(['error' => 'File not found'], 404);
        }

        if (!$this->checkIfProjectManager($user['id'], $fichier['projet'])) {
            return response()->json(['error' => 'Unauthorized: You must be a project manager to modify rights'], 404);
        }

        $targetUser = Utilisateur::find($data['utilisateurId']);
        if (!$targetUser) {
            return response()->json(['error' => 'User not found'], 404);
        }

        if (!$this->checkUserBelongsToProject($targetUser, $fichier['projet'])) {
            return response()->json(['error' => 'User does not belong to the project'], 404);
        }

        $existingRecord = FichierUtilisateur::where('fichier', '==', $data['fichierId'])
            ->where('utilisateur', '==', $data['utilisateurId'])
            ->first();

        if ($existingRecord) {
            $existingDroit = (int) $existingRecord['droit'];
            $droitToRemove = (int) $data['droit'];

            if (($existingDroit & $droitToRemove) === 0) {
                return response()->json(['error' => 'The specified right is not present'], 400);
            }

            $updatedDroit = $existingDroit & ~$droitToRemove;

            if ($updatedDroit == 0) {
                FichierUtilisateur::delete($existingRecord['id']);
            } else {
                FichierUtilisateur::update($existingRecord['id'], ['droit' => $updatedDroit]);
            }

            return response()->json(['message' => 'Right removed successfully']);
        } else {
            return response()->json(['error' => 'No existing rights found for the user and file'], 404);
        }
    }

    /**
     * Valide la requête d'ajout/suppression de droit.
     *
     * @param Request $request
     * @return array Données validées
     */
    private function validateRequest(Request $request)
    {
        return $request->validate([
            'utilisateurId' => 'required|string',
            'fichierId' => 'required|string',
            'droit' => ['required', 'string', Rule::in(['update', 'create', 'read', 'delete'])],
        ]);
    }

    /**
     * Vérifie si l'utilisateur est chef de projet.
     *
     * @param string $userId
     * @param string $projectId
     * @return bool
     */
    private function checkIfProjectManager($userId, $projectId)
    {
        $project = Projet::find($projectId);
        return $project ? $project['manager'] == $userId : false;
    }

    /**
     * Vérifie si un utilisateur fait partie du projet.
     *
     * @param array $user
     * @param string $projectId
     * @return mixed
     */
    private function checkUserBelongsToProject($user, $projectId)
    {
        return ProjetUtilisateur::where('utilisateur', '==', $user['id'])
            ->where('projet', '==', $projectId)
            ->first();
    }
}
