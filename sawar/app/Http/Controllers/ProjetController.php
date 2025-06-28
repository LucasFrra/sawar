<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\Projet;
use App\Models\ProjetUtilisateur;
use App\Models\Utilisateur;
use App\Models\Role;

/**
 * Contrôleur pour la gestion des projets utilisateurs (Firestore).
 */
class ProjetController extends BaseController
{
    /**
     * Modèle principal utilisé par le contrôleur.
     *
     * @var string
     */
    protected string $model = Projet::class;

    /**
     * Affiche la page principale des projets.
     *
     * @return \Illuminate\View\View Vue Blade avec :
     *         - role (string) rôle de l’utilisateur connecté
     */
    public function index()
    {
        return view('pages.projects.index', ["role" => session('user')['role']]);
    }

    /**
     * Affiche les détails d’un projet.
     * 
     * @param  string $id ID du projet
     * @return \Illuminate\View\View Vue avec :
     *         - data       (array) données du projet
     *         - is_manager (bool)  true si l'utilisateur est le manager
     */
    public function projectIndex($id)
    {
        $userId = session('user_id');
        $data = Projet::getProjectsForUserById($userId, $id);
        Log::info("Données du projet récupérées : ", $data);
        return view('pages.projects.project', ["data" => $data, "is_manager" => $data['manager'] === $userId]);
    }

    /**
     * Récupère les projets actifs de l’utilisateur connecté.
     * 
     * @return \Illuminate\Http\JsonResponse Liste des projets (array)
     */
    public function getCurrentProjects()
    {
        $userId = session('user_id');
        $projects = Projet::getActiveProjectsForUser($userId);
        return response()->json($projects);
    }

    /**
     * Récupère tous les projets liés à l’utilisateur connecté.
     * 
     * @return \Illuminate\Http\JsonResponse Liste des projets (array)
     */
    public function getAllCurrentProjects()
    {
        $userId = session('user_id');
        $projects = Projet::getProjectsForUser($userId);
        return response()->json($projects);
    }

    /**
     * Crée un nouveau projet (Firestore) avec logo (Firebase Storage).
     * 
     * @param  Request $request Requête contenant :
     *                          - nom         (string) nom du projet
     *                          - description (string)
     *                          - manager     (string) ID du responsable
     *                          - url_logo    (file|null) image (optionnelle)
     * @return \Illuminate\Http\JsonResponse JSON avec succès et ID du projet
     */
    public function storeProject(Request $request)
    {
        $userId = session('user_id');

        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Utilisateur non authentifié.'], 401);
        }

        $request->validate([
            'nom' => 'required|string',
            'description' => 'required|string',
            'url_logo' => 'nullable|file|image|max:2048',
            'manager' => 'required|string'
        ]);

        try {
            // Upload du logo dans Firebase Storage
            $logoUrl = '';
            if ($request->hasFile('url_logo')) {
                $file = $request->file('url_logo');
                $path = $file->store('logos', 'firebase'); // utilise disk firebase
                $logoUrl = Storage::disk('firebase')->url($path);
            }

            $data = [
                'nom' => $request->nom,
                'description' => $request->description,
                'est_actif' => true,
                'date_creation' => now()->toDateTimeString(),
                'url_logo' => $logoUrl,
                'organisation' => session('user')['organisation']['id'],
                'manager' => $request->manager,
                'upload_id' => Str::uuid()->toString()
            ];

            $projectId = Projet::create($data);

            ProjetUtilisateur::create([
                'utilisateur' => $request->manager,
                'projet' => $projectId
            ]);

            if ($userId != $request->manager) {
                ProjetUtilisateur::create([
                    'utilisateur' => $userId,
                    'projet' => $projectId
                ]);
            }

            $count_projects = Utilisateur::countUserProjects(session('user_id'));

            return response()->json(['success' => true, 'message' => 'Projet créé', 'count_projects' => $count_projects]);

        } catch (\Exception $e) {
            Log::error('Erreur création projet : ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de la création.'], 500);
        }
    }

    /**
     * Met à jour un projet Firestore.
     * 
     * @param  Request $request Champs à modifier :
     *                          - nom         (string)
     *                          - description (string)
     *                          - manager     (string)
     *                          - url_logo    (url|null)
     * @param  string  $id      ID du projet
     * @return \Illuminate\Http\JsonResponse JSON succès/erreur
     */
    public function updateProjet(Request $request, string $id)
    {
        // return response()->json(['test' => $request]);
        $request->validate([
            'nom' => 'required|string',
            'description' => 'required|string',
            'manager' => 'required|string',
            'url_logo' => 'nullable|url'
        ]);

        try {
            $projet = Projet::find($id);

            if (!$projet) {
                return response()->json(['message' => 'Projet introuvable'], 404);
            }

            $data = $request->except(['_token', '_method']);

            Log::info("Mise à jour du projet ID: $id", $data);

            $success = Projet::update($id, $data);

            if (!$success) {
                Log::error("Échec de la mise à jour du projet ID: $id");
                return response()->json(['message' => 'Erreur lors de la mise à jour'], 500);
            }

            return response()->json(['message' => 'Projet mis à jour avec succès']);

        } catch (\Exception $e) {
            Log::error("Exception lors de la mise à jour du projet ID: $id — " . $e->getMessage());
            return response()->json(['message' => 'Erreur serveur'], 500);
        }
    }

    /**
     * Récupère les données d’un projet si l’utilisateur y a accès.
     * 
     * @param  string $id ID du projet
     * @return \Illuminate\Http\JsonResponse JSON avec les données ou 404
     */
    public function showProject($id)
    {
        $userId = session('user_id');
        $resource = $this->model::getProjectsForUserById($userId, $id);

        if (!$resource) {
            return response()->json(['message' => class_basename($this->model) . ' introuvable'], 404);
        }

        return response()->json($resource);
    }

    /**
     * Supprime un projet et ses dépendances :
     * fichiers liés, accès utilisateurs, liens projet-utilisateur.
     * 
     * @param  string $id ID du projet
     * @return \Illuminate\Http\JsonResponse JSON succès/erreur
     */
    public function destroyProject($id)
    {
        try {
            // Vérifie que le projet existe
            $project = Projet::find($id);
            if (!$project) {
                return response()->json(['success' => false, 'message' => 'Projet introuvable'], 404);
            }

            // Supprime tous les fichiers liés au projet
            $fichiers = \App\Models\Fichier::where('projet', '=', $id)->getResults();
            foreach ($fichiers as $fichier) {
                // Supprime les accès liés au fichier
                \App\Models\FichierUtilisateur::where('fichier', '=', $fichier['id'])->getResults();
                foreach (\App\Models\FichierUtilisateur::getResults() as $access) {
                    \App\Models\FichierUtilisateur::delete($access['id']);
                }

                // Supprime le fichier
                \App\Models\Fichier::delete($fichier['id']);
            }

            // Supprime tous les liens projet-utilisateur
            $liens = ProjetUtilisateur::where('projet', '=', $id)->getResults();
            foreach ($liens as $lien) {
                ProjetUtilisateur::delete($lien['id']);
            }

            // Supprime le projet
            Projet::delete($id);

            $count_projects = Utilisateur::countUserProjects(session('user_id'));


            return response()->json(['success' => true, 'message' => 'Projet supprimé avec succès.', 'count_projects' => $count_projects]);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la suppression du projet : ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur serveur.'], 500);
        }
    }

    /**
     * Ajoute un utilisateur à un projet (Firestore).
     * 
     * @param  Request $request Requête contenant :
     *                          - user (string) ID utilisateur à ajouter
     * @param  string  $projectId ID du projet
     * @return \Illuminate\Http\JsonResponse JSON avec message de confirmation
     */
    public function addUser(Request $request, $projectId)
    {
        try {
            ProjetUtilisateur::create([
                'utilisateur' => $request->user,
                'projet' => $projectId
            ]);

            return response()->json(['success' => true, 'message' => 'Utilisateur ajouté au projet', 'id' => $projectId]);
        } catch (\Exception $e) {
            Log::error('Erreur ajout utilisateur à un projet : ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de l\'ajout.'], 500);
        }
    }

    /**
     * Change le manager d’un projet si l’utilisateur est « chef de chantier » 
     * et appartient à la même organisation.
     * 
     * @param  Request $request
     * @param  string  $projetId      ID du projet
     * @param  string  $newManagerId  ID du nouveau manager
     * @return \Illuminate\Http\JsonResponse JSON succès/erreur
     */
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
