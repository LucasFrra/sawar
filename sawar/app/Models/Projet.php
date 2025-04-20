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

                    $fichiers = self::$firestore->collection('fichier_utilisateur')
                        ->where('utilisateur', '=', $userId)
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

}
