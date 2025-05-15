<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

class Projet extends FirestoreModel
{
    protected static $collection = 'projets';

    /**
     * Récupère la liste des projets liés à un utilisateur donné.
     *
     * @param string $userId ID de l'utilisateur
     * @return array Liste des projets (nom, description, date, etc.)
     */
    public static function getActiveProjectsForUser(string $userId)
    {
        self::initFirestore();

        try {
            $result = [];

            // Récupère les liens projet_utilisateur où utilisateur == $userId
            $links = self::$firestore->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->documents();

            foreach ($links as $link) {
                if (!$link->exists()) continue;

                $projetId = $link['projet'];
                $projetSnap = self::$firestore->collection('projets')
                ->document($projetId)->snapshot();

                if ($projetSnap->exists() && ($projetSnap['est_actif'] ?? false)) {
                    $data = $projetSnap->data();

                    $fichiers = self::$firestore->collection('fichiers')
                        ->where('projet', '=', $projetId)
                        ->documents();
                    $countFiles = $fichiers->size();

                    // Comptage utilisateurs
                    $users = self::$firestore->collection('projet_utilisateur')
                        ->where('projet', '=', $projetId)
                        ->documents();
                    $countUsers = $users->size();

                    $result[] = [
                        'id' => $projetId,
                        'nom' => $data['nom'],
                        'description' => $data['description'],
                        'est_actif' => $data['est_actif'],
                        'date' => $data['date_creation'],
                        'count_files' => $countFiles,
                        'count_users' => $countUsers,
                        'url_logo' => $data['url_logo'],
                        'is_manager' => $data['manager'] === $userId
                    ];
                }
            }

            return $result;

        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Projets utilisateur) : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère la liste des projets liés à un utilisateur donné.
     *
     * @param string $userId ID de l'utilisateur
     * @return array Liste des projets (nom, description, date, etc.)
     */
    public static function getProjectsForUser(string $userId)
    {
        self::initFirestore();

        try {
            $result = [];

            // Récupère les liens projet_utilisateur où utilisateur == $userId
            $links = self::$firestore->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->documents();

            foreach ($links as $link) {
                if (!$link->exists()) continue;

                $projetId = $link['projet'];
                $projetSnap = self::$firestore->collection('projets')->document($projetId)->snapshot();

                if ($projetSnap->exists()) {
                    $data = $projetSnap->data();

                    $fichiers = self::$firestore->collection('fichiers')
                        ->where('projet', '=', $projetId)
                        ->documents();
                    $countFiles = $fichiers->size();

                    // Comptage utilisateurs
                    $users = self::$firestore->collection('projet_utilisateur')
                        ->where('projet', '=', $projetId)
                        ->documents();
                    $countUsers = $users->size();

                    $result[] = [
                        'id' => $projetId,
                        'nom' => $data['nom'],
                        'description' => $data['description'],
                        'est_actif' => $data['est_actif'],
                        'date' => $data['date_creation'],
                        'count_files' => $countFiles,
                        'count_users' => $countUsers,
                        'url_logo' => $data['url_logo'],
                        'manager' => $data['manager']
                    ];
                }
            }

            return $result;

        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Projets utilisateur) : " . $e->getMessage());
            return [];
        }
    }

     /**
     * Récupère un projet spécifique lié à un utilisateur donné.
     *
     * @param string $userId ID de l'utilisateur
     * @param string $projectId ID du projet
     * @return array|null Détails du projet ou null si non trouvé
     */
    public static function getProjectsForUserById(string $userId, string $projectId)
    {
        self::initFirestore();

        try {
            // Cherche si le lien utilisateur-projet existe
            $link = self::$firestore->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->where('projet', '=', $projectId)
                ->documents();

            if ($link->isEmpty()) {
                return null;
            }

            // Récupère le projet
            $projet = self::$firestore->collection('projets')->document($projectId)->snapshot();

            if (!$projet->exists()) {
                return null;
            }

            $data = $projet->data();

            // Récupère le nombre de fichiers liés au projet
            $files = self::$firestore->collection('fichiers')
                ->where('projet', '=', $projectId)
                ->documents();
            $fileCount = $files->size();

            // Récupère le nombre d'utilisateurs liés au projet
            $users = self::$firestore->collection('projet_utilisateur')
                ->where('projet', '=', $projectId)
                ->documents();
            $userCount = $users->size();

            return [
                'id' => $projectId,
                'nom' => $data['nom'],
                'description' => $data['description'],
                'est_actif' => $data['est_actif'],
                'date' => $data['date_creation'],
                'count_files' => $fileCount,
                'count_users' => $userCount,
                'url_logo' => $data['url_logo'],
                'is_manager' => $data['manager'] === $userId,
                'manager' => $data['manager']
            ];

        } catch (\Exception $e) {
            Log::error("Erreur Firestore (getProjectsForUserById) : " . $e->getMessage());
            return null;
        }
    }
}
