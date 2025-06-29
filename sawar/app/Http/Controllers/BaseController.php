<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * Class BaseController
 *
 * Contrôleur générique CRUD.  
 * Le contrôleur enfant doit renseigner la propriété **$model**
 * avec la classe (Eloquent ou FirestoreModel) cible.
 */
abstract class BaseController extends Controller
{
    /**
     * Classe du modèle ciblé.
     *
     * @var class-string
     */
    protected string $model;

    /**
     * Crée une ressource.
     *
     * @param  Request $request Requête contenant les données du modèle
     * @return JsonResponse     ID de la ressource créée + message
     */
    public function store(Request $request)
    {
        $data = $request->all();
        $data['created_at'] = now();

        $resource = $this->model::create($data);

        // $resource peut être une instance (Eloquent) ou un ID (Firestore)
        $id = is_object($resource) ? $resource->id : $resource;

        return response()->json([
            'id'      => $id,
            'message' => class_basename($this->model) . ' créé !',
        ]);
    }

    /**
     * Affiche une ressource par son ID.
     *
     * @param  int|string $id Identifiant primaire
     * @return JsonResponse   Ressource ou 404
     */
    public function show($id)
    {
        $resource = $this->model::find($id);

        if (!$resource) {
            return response()->json([
                'message' => class_basename($this->model) . ' introuvable',
            ], 404);
        }

        return response()->json($resource);
    }

    /**
     * Met à jour une ressource.
     *
     * @param  Request     $request Requête contenant les champs à modifier
     * @param  int|string  $id      Identifiant primaire
     * @return JsonResponse         Message de confirmation ou 404
     */
    public function update(Request $request, $id)
    {
        $resource = $this->model::find($id);

        if (!$resource) {
            return response()->json([
                'message' => class_basename($this->model) . ' introuvable',
            ], 404);
        }

        $resource->update($request->all());

        return response()->json([
            'message' => class_basename($this->model) . ' mis à jour',
        ]);
    }

    /**
     * Supprime une ressource.
     *
     * @param  int|string $id Identifiant primaire
     * @return JsonResponse   Message de confirmation ou erreur
     */
    public function destroy($id)
    {
        $found = $this->model::find($id);

        if (!$found) {
            return response()->json([
                'message' => class_basename($this->model) . ' introuvable',
            ], 404);
        }

        $success = $this->model::delete($id);

        if (!$success) {
            return response()->json(['message' => 'Erreur lors de la suppression'], 500);
        }

        return response()->json([
            'message' => class_basename($this->model) . ' supprimé',
        ]);
    }

    /**
     * Retourne toutes les ressources de la collection.
     *
     * @return JsonResponse Liste complète
     */
    public function index()
    {
        return response()->json($this->model::all());
    }

    /**
     * Recherche simple (LIKE %value%) sur un champ donné.
     *
     * @param  Request $request Requête avec le terme recherché
     * @param  string  $field   Champ à filtrer
     * @return JsonResponse     Résultats filtrés
     */
    public function search(Request $request, $field)
    {
        $value = $request->input($field);
        $resources = $this->model::where($field, 'like', "%$value%")->get();

        return response()->json($resources);
    }
}
