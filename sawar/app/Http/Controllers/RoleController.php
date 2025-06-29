<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use App\Models\Role;

/**
 * Contrôleur pour la gestion des rôles utilisateur.
 *
 * Permet la récupération de la liste des rôles depuis Firestore.
 */
class RoleController extends Controller
{
    /**
     * Récupère tous les rôles disponibles dans Firestore.
     * 
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $roles = Role::all();
            return response()->json(['success' => true, 'data' => $roles], 200);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Erreur lors de la récupération des rôles.'], 500);
        }
    }
}
