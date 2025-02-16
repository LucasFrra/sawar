<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->only(['nom', 'prenom', 'email']);
        $data['created_at'] = now();

        $id = User::create($data);

        return response()->json(['id' => $id, 'message' => 'Utilisateur créé !']);
    }

    public function show($id)
    {
        $user = User::find($id);

        if (!$user) {
            return response()->json(['message' => 'Utilisateur introuvable'], 404);
        }

        return response()->json($user);
    }

    public function update(Request $request, $id)
    {
        $data = $request->only(['name', 'email']);

        if (User::update($id, $data)) {
            return response()->json(['message' => 'Utilisateur mis à jour']);
        }

        return response()->json(['message' => 'Échec de la mise à jour'], 500);
    }

    public function destroy($id)
    {
        if (User::delete($id)) {
            return response()->json(['message' => 'Utilisateur supprimé']);
        }

        return response()->json(['message' => 'Échec de la suppression'], 500);
    }

    public function allUsers()
    {
        return response()->json(User::all());
    }

    public function search(Request $request)
    {
        $users = User::where('email', '==', $request->input('email'));
        return response()->json($users);
    }
}
