<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

/**
 * Class Projet
 *
 * Modèle Firestore pour la collection **projets**.  
 * Contient plusieurs helpers pour récupérer les projets liés à un utilisateur.
 *
 * @package App\Models
 */
class Projet extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'projets';

    /**
     * Récupère les projets actifs d’un utilisateur.
     *
     * @param  string $userId  ID de l’utilisateur
     * @return array           Liste de projets (actifs uniquement)
     */
    public static function getActiveProjectsForUser(string $userId): array
    {
        self::initFirestore();

        try {
            $result = [];

            // Liens user ↔ projet
            $links = self::$firestore->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->documents();

            foreach ($links as $link) {
                if (!$link->exists()) continue;

                $projetId  = $link['projet'];
                $projetSnap = self::$firestore
                    ->collection(static::$collection)
                    ->document($projetId)
                    ->snapshot();

                if ($projetSnap->exists() && ($projetSnap['est_actif'] ?? false)) {
                    $data = $projetSnap->data();

                    // Compte fichiers
                    $countFiles = self::$firestore->collection('fichiers')
                        ->where('projet', '=', $projetId)
                        ->documents()
                        ->size();

                    // Compte users
                    $countUsers = self::$firestore->collection('projet_utilisateur')
                        ->where('projet', '=', $projetId)
                        ->documents()
                        ->size();

                    $result[] = [
                        'id'          => $projetId,
                        'nom'         => $data['nom'],
                        'description' => $data['description'],
                        'est_actif'   => $data['est_actif'],
                        'date'        => $data['date_creation'],
                        'count_files' => $countFiles,
                        'count_users' => $countUsers,
                        'url_logo'    => $data['url_logo'],
                        'is_manager'  => $data['manager'] === $userId,
                    ];
                }
            }

            return $result;
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Projets actifs) : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupère tous les projets (actifs ou non) liés à un utilisateur.
     *
     * @param  string $userId  ID de l’utilisateur
     * @return array           Liste de projets
     */
    public static function getProjectsForUser(string $userId): array
    {
        self::initFirestore();

        try {
            $result = [];

            $links = self::$firestore->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->documents();

            foreach ($links as $link) {
                if (!$link->exists()) continue;

                $projetId  = $link['projet'];
                $projetSnap = self::$firestore
                    ->collection(static::$collection)
                    ->document($projetId)
                    ->snapshot();

                if ($projetSnap->exists()) {
                    $data = $projetSnap->data();

                    $countFiles = self::$firestore->collection('fichiers')
                        ->where('projet', '=', $projetId)
                        ->documents()
                        ->size();

                    $countUsers = self::$firestore->collection('projet_utilisateur')
                        ->where('projet', '=', $projetId)
                        ->documents()
                        ->size();

                    $result[] = [
                        'id'          => $projetId,
                        'nom'         => $data['nom'],
                        'description' => $data['description'],
                        'est_actif'   => $data['est_actif'],
                        'date'        => $data['date_creation'],
                        'count_files' => $countFiles,
                        'count_users' => $countUsers,
                        'url_logo'    => $data['url_logo'],
                        'manager'     => $data['manager'],
                        'is_manager'     => $data['manager'] == session('user_id'),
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
     * Récupère un projet précis s’il est bien associé à l’utilisateur.
     *
     * @param  string $userId    ID de l’utilisateur
     * @param  string $projectId ID du projet
     * @return array|null        Détails du projet ou null si non lié/inexistant
     */
    public static function getProjectsForUserById(string $userId, string $projectId): ?array
    {
        self::initFirestore();

        try {
            // Vérifie le lien user ↔ projet
            $link = self::$firestore->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->where('projet', '=', $projectId)
                ->documents();

            if ($link->isEmpty()) {
                return null;
            }

            // Charge le projet
            $projetSnap = self::$firestore
                ->collection(static::$collection)
                ->document($projectId)
                ->snapshot();

            if (!$projetSnap->exists()) {
                return null;
            }

            $data = $projetSnap->data();

            // Stats fichiers / users
            $fileCount = self::$firestore->collection('fichiers')
                ->where('projet', '=', $projectId)
                ->documents()
                ->size();

            $userCount = self::$firestore->collection('projet_utilisateur')
                ->where('projet', '=', $projectId)
                ->documents()
                ->size();

            return [
                'id'          => $projectId,
                'nom'         => $data['nom'],
                'description' => $data['description'],
                'est_actif'   => $data['est_actif'],
                'date'        => $data['date_creation'],
                'count_files' => $fileCount,
                'count_users' => $userCount,
                'url_logo'    => $data['url_logo'],
                'is_manager'  => $data['manager'] === $userId,
                'manager'     => $data['manager'],
            ];
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (getProjectsForUserById) : " . $e->getMessage());
            return null;
        }
    }
}
