<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class BaseController extends Controller
{
    protected string $model; // Doit être défini dans le contrôleur enfant

    /**
     * Création d'un document
     */
    public function store(Request $request)
    {
        $data = $request->all();
        $data['created_at'] = now();

        $resource = $this->model::create($data);

        return response()->json(['id' => $resource->id, 'message' => class_basename($this->model) . ' créé !']);
    }

    /**
     * Afficher un document par ID
     */
    public function show($id)
    {
        $resource = $this->model::find($id);

        if (!$resource) {
            return response()->json(['message' => class_basename($this->model) . ' introuvable'], 404);
        }

        return response()->json($resource);
    }

    /**
     * Mise à jour d'un document
     */
    public function update(Request $request, $id)
    {
        $resource = $this->model::find($id);

        if (!$resource) {
            return response()->json(['message' => class_basename($this->model) . ' introuvable'], 404);
        }

        $resource->update($request->all());

        return response()->json(['message' => class_basename($this->model) . ' mis à jour']);
    }

    /**
     * Suppression d'un document
     */
    public function destroy($id)
    {
        $resource = $this->model::find($id);

        if (!$resource) {
            return response()->json(['message' => class_basename($this->model) . ' introuvable'], 404);
        }

        $resource->delete();

        return response()->json(['message' => class_basename($this->model) . ' supprimé']);
    }

    /**
     * Récupérer toutes les documents
     */
    public function index()
    {
        return response()->json($this->model::all());
    }

    /**
     * Recherche basique par champ spécifique
     */
    public function search(Request $request, $field)
    {
        $value = $request->input($field);
        $resources = $this->model::where($field, 'like', "%$value%")->get();

        return response()->json($resources);
    }
}
