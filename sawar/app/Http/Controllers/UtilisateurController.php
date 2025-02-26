<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use Illuminate\Http\Request;

class UtilisateurController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->only(['nom', 'prenom', 'email']);
        $data['created_at'] = now();

        $id = Utilisateur::create($data);

        return response()->json(['id' => $id, 'message' => 'Utilisateur créé !']);
    }

    public function show($id)
    {
        $Utilisateur = Utilisateur::find($id);

        if (!$Utilisateur) {
            return response()->json(['message' => 'Utilisateur introuvable'], 404);
        }

        return response()->json($Utilisateur);
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['name', 'email']);

        if (Utilisateur::update($id, $data)) {
            return response()->json(['message' => 'Utilisateur mis à jour']);
        }

        return response()->json(['message' => 'Échec de la mise à jour'], 500);
    }

    public function destroy($id)
    {
        if (Utilisateur::delete($id)) {
            return response()->json(['message' => 'Utilisateur supprimé']);
        }

        return response()->json(['message' => 'Échec de la suppression'], 500);
    }

    public function allUtilisateurs()
    {
        return response()->json(Utilisateur::all());
    }

    public function search(Request $request)
    {
        $Utilisateurs = Utilisateur::where('email', '==', $request->input('email'));
        return response()->json($Utilisateurs);
    }
}
