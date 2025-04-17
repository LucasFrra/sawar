<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Utilisateur;
use App\Models\Role;

class UtilisateurController extends BaseController
{
    protected string $model = Utilisateur::class;

    /**
     * Promotion d’un utilisateur en chef de chantier.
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
}
