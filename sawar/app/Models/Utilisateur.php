<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

class Utilisateur extends FirestoreModel
{
    protected static $collection = 'utilisateurs';

        /**
     * Récupère toutes les infos utiles pour un utilisateur à partir de son email.
     *
     * @param string $email Email de l'utilisateur
     * @return array|null Données formatées ou null si erreur ou utilisateur non trouvé
     */
    public static function getUserFullDataByEmail(string $email)
    {
        self::initFirestore();

        try {
            // --- Recherche utilisateur par email ---
            $users = self::$firestore->collection('utilisateurs')
                ->where('email', '=', $email)
                ->limit(1)
                ->documents();

            $userId = null;
            $user = null;

            foreach ($users as $doc) {
                if ($doc->exists()) {
                    $userId = $doc->id();
                    $user = $doc->data();
                    break;
                }
            }

            if (!$user) return null;

            $roleSnap = self::$firestore->collection('roles')->document($user['role'])->snapshot();
            $role = $roleSnap->exists() ? $roleSnap->data() : [];

            $orgSnap = self::$firestore->collection('organisations')->document($user['organisation'])->snapshot();
            $organisation = $orgSnap->exists() ? $orgSnap->data() : [];

            return [
                "id" => $userId,
                "nom" => $user['nom'],
                "prenom" => $user['prenom'],
                "email" => $user['email'],
                "mot_de_passe" => $user['mot_de_passe'],
                "url_image" => $user['url_image'],
                "abonnement" => $user['abonnement'],
                "role" => $role['intitule'] ?? null,
                "organisation" => [
                    "id" => $user['organisation'],
                    "nom" => $organisation['nom'] ?? null,
                    "siret" => $organisation['siret'] ?? null,
                    "url_logo" => $organisation['url_logo'] ?? null
                ]
            ];
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (User Full Data by Email) : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère les utilisateurs actifs d'une organisation, sauf l'utilisateur courant.
     *
     * @param string $currentUserId ID de l'utilisateur connecté
     * @return array
     */
    public static function getOtherUsersInSameOrganisation(string $currentUserId, bool $all = false)
    {
        self::initFirestore();

        try {
            // Récupère l'utilisateur courant
            $currentUserSnap = self::$firestore->collection('utilisateurs')->document($currentUserId)->snapshot();
            if (!$currentUserSnap->exists()) return [];

            $currentUser = $currentUserSnap->data();
            $organisationId = $currentUser['organisation'];

            // Récupère tous les utilisateurs de la même organisation (actifs)
            $users = self::$firestore->collection('utilisateurs')
                ->where('organisation', '=', $organisationId);

            if (!$all) {
                $users = $users->where('est_actif', '=', true);
            }
                
            $users = $users->documents();

            $result = [];

            foreach ($users as $doc) {
                if (!$doc->exists() || $doc->id() === $currentUserId) continue;

                $user = $doc->data();

                // Récupère le rôle de l'utilisateur
                $roleSnap = self::$firestore->collection('roles')->document($user['role'])->snapshot();
                $role = $roleSnap->exists() ? $roleSnap->data() : [];

                $result[] = [
                    "id" => $doc->id(),
                    "nom" => $user['nom'],
                    "prenom" => $user['prenom'],
                    "email" => $user['email'],
                    "role" => $role['intitule'] ?? null,
                    "url_image" => $user['url_image'],
                    "est_verifie" => $user['est_verifie']
                ];
            }

            return $result;

        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Users in Organisation sauf moi) : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compte les projets liés à un utilisateur dans Firestore.
     *
     * @param string $userId L'ID Firebase de l'utilisateur
     * @return int
     */
    public static function countUserProjects(string $userId): int
    {
        self::initFirestore();
        $collection = self::$firestore->collection('projet_utilisateur');
        
        return $collection->where('utilisateur', '=', $userId)->documents()->size();
    }

    /**
     * Liste les utilisateurs (hors utilisateur courant) associés à un projet donné.
     *
     * @param string $projectId ID du projet
     * @param string $currentUserId ID de l'utilisateur connecté
     * @return array Liste des utilisateurs du projet
     */
    public static function getUsersByProject(string $projectId, string $currentUserId): array
    {
        self::initFirestore();

        try {
            $firestore = self::$firestore;
            $result = [];

            // --- Récupère tous les liens utilisateur-projet pour ce projet ---
            $liens = $firestore->collection('projet_utilisateur')
                ->where('projet', '=', $projectId)
                ->documents();

            foreach ($liens as $doc) {
                $data = $doc->data();
                $uid = $data['utilisateur'];

                // Évite doublons
                if (isset($result[$uid])) continue;

                $userSnap = $firestore->collection('utilisateurs')->document($uid)->snapshot();
                if (!$userSnap->exists()) continue;

                $user = $userSnap->data();

                // Récupère le rôle de l'utilisateur
                $roleSnap = $firestore->collection('roles')->document($user['role'])->snapshot();
                $role = $roleSnap->exists() ? $roleSnap->data() : [];

                $result[$uid] = [
                    "id" => $uid,
                    "nom" => $user['nom'],
                    "prenom" => $user['prenom'],
                    "email" => $user['email'],
                    "role" => $role['intitule'] ?? null,
                    "url_image" => $user['url_image']
                ];
            }

            return array_values($result);
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Users by project) : " . $e->getMessage());
            return [];
        }
    }

    public static function deleteWithRelations(string $userId): bool
    {
        self::initFirestore();
        $firestore = self::$firestore;

        // 1. fichier_utilisateur
        $liensFichier = $firestore->collection('fichier_utilisateur')
            ->where('utilisateur', '=', $userId)
            ->documents();

        foreach ($liensFichier as $doc) {
            $doc->reference()->delete();
        }

        // 2. projet_utilisateur
        $liensProjet = $firestore->collection('projet_utilisateur')
            ->where('utilisateur', '=', $userId)
            ->documents();

        foreach ($liensProjet as $doc) {
            $doc->reference()->delete();
        }

        // 3. paiements
        $paiements = $firestore->collection('paiements')
            ->where('utilisateur_id', '=', $userId)
            ->documents();

        foreach ($paiements as $doc) {
            $doc->reference()->delete();
        }

        // 4. suppression du user
        return self::delete($userId);
    }

}
