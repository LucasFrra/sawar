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
                    $result[] = [
                        'nom' => $data['nom'],
                        'description' => $data['description'],
                        'est_actif' => $data['est_actif']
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
