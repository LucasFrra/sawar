<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\JsonResponse;

class RoleController extends Controller
{
    /**
     * Récupère tous les rôles depuis Firestore.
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
