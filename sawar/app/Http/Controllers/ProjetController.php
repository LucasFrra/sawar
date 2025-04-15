<?php

namespace App\Http\Controllers;

use App\Models\Projet;
use App\Models\Utilisateur;
use App\Models\Role;
use Illuminate\Http\Request;

class ProjetController extends BaseController
{
    protected string $model = Projet::class;

    public function updateManager(Request $request, $projetId, $newManagerId)
    {
        // Get the project
        $projet = Projet::find($projetId);
        if (!$projet) {
            return response()->json(['error' => 'Project not found'], 404);
        }

        // Get the user
        $newManager = Utilisateur::find($newManagerId);
        if (!$newManager) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Check if the user belongs to the same organisation as the project
        if ($projet['organisation'] !== $newManager['organisation']) {
            return response()->json(['error' => 'User does not belong to the same organisation'], 403);
        }

        // Check if the user is authorized to be a manager
        $role = Role::find($newManager['role']);
        if (!$role || strtolower($role['intitule']) !== 'chef de chantier') {
            return response()->json(['error' => 'User is not authorized to be manager (must be "chef de chantier")'], 403);
        }

        // Update the project manager
        Projet::update($projetId, ['manager' => $newManagerId]);

        return response()->json(['message' => 'Project manager updated successfully']);
    }

}
