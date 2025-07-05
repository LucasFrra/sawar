<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

/**
 * Class Utilisateur
 *
 * Modèle Firestore pour la collection **utilisateurs**.  
 * Contient plusieurs helpers pour récupérer ou manipuler les données
 * d’un utilisateur ainsi que ses relations (projets, rôles, fichiers, paiements).
 *
 * @package App\Models
 */
class Utilisateur extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'utilisateurs';

    /**
     * Récupère toutes les infos utiles pour un utilisateur à partir de son email.
     *
     * @param  string $email Email de l'utilisateur
     * @return array|null    Données formatées ou null si non trouvé/erreur
     */
    public static function getUserFullDataByEmail(string $email)
    {
        self::initFirestore();

        try {
            // Recherche utilisateur par email
            $users = self::$firestore->collection('utilisateurs')
                ->where('email', '=', $email)
                ->limit(1)
                ->documents();

            $userId = null;
            $user   = null;

            foreach ($users as $doc) {
                if ($doc->exists()) {
                    $userId = $doc->id();
                    $user   = $doc->data();
                    break;
                }
            }

            if (!$user) {
                return null;
            }

            // Rôle
            $roleSnap = self::$firestore->collection('roles')->document($user['role'])->snapshot();
            $role     = $roleSnap->exists() ? $roleSnap->data() : [];

            // Organisation
            $orgSnap = self::$firestore->collection('organisations')->document($user['organisation'])->snapshot();
            $organisation = $orgSnap->exists() ? $orgSnap->data() : [];

            return [
                'id'          => $userId,
                'nom'         => $user['nom'],
                'prenom'      => $user['prenom'],
                'email'       => $user['email'],
                'mot_de_passe'=> $user['mot_de_passe'],
                'url_image'   => $user['url_image'],
                'abonnement'  => $user['abonnement'],
                'role'        => $role['intitule'] ?? null,
                'organisation'=> [
                    'id'       => $user['organisation'],
                    'nom'      => $organisation['nom']   ?? null,
                    'siret'    => $organisation['siret'] ?? null,
                    'url_logo' => $organisation['url_logo'] ?? null,
                ],
            ];
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (User Full Data by Email) : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère les autres utilisateurs (optionnellement tous/actifs) de la même organisation.
     *
     * @param  string $currentUserId ID de l'utilisateur connecté
     * @param  bool   $all           True = inclut inactifs, False = seulement actifs
     * @param  bool   $notOwn           True = exclut l'utilisateur courant, False = inclut
     * @return array                 Liste d’utilisateurs
     */
    public static function getOtherUsersInSameOrganisation(string $currentUserId, bool $all = false, bool $notOwn = false): array
    {
        self::initFirestore();

        try {
            // Utilisateur courant
            $currentUserSnap = self::$firestore->collection('utilisateurs')->document($currentUserId)->snapshot();
            if (!$currentUserSnap->exists()) {
                return [];
            }

            $organisationId = $currentUserSnap['organisation'];

            // Utilisateurs même organisation
            $users = self::$firestore->collection('utilisateurs')
                ->where('organisation', '=', $organisationId);

            if (!$all) {
                $users = $users->where('est_actif', '=', true);
            }

            $users   = $users->documents();
            $result  = [];

            foreach ($users as $doc) {
                if($notOwn){
                    if (!$doc->exists() || $doc->id() === $currentUserId) {
                        continue;
                    }
                }

                $user = $doc->data();

                // Rôle
                $roleSnap = self::$firestore->collection('roles')->document($user['role'])->snapshot();
                $role     = $roleSnap->exists() ? $roleSnap->data() : [];

                $result[] = [
                    'id'          => $doc->id(),
                    'nom'         => $user['nom'],
                    'prenom'      => $user['prenom'],
                    'email'       => $user['email'],
                    'role'        => $role['intitule'] ?? null,
                    'url_image'   => $user['url_image'],
                    'est_verifie' => $user['est_verifie'],
                    'est_actif'   => $user['est_actif'],
                ];
            }

            return $result;
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Users in Organisation sauf moi) : " . $e->getMessage());
            return [];
        }
    }

    /**
     * Compte les projets actifs (est_actif = true) liés à un utilisateur.
     *
     * @param  string $userId  ID Firebase de l'utilisateur
     * @return int             Nombre de projets actifs
     */
    public static function countUserProjects(string $userId): int
    {
        self::initFirestore();
        $fs = self::$firestore;

        /* 1. Récupère tous les liens user ↔ projet */
        $links = $fs->collection('projet_utilisateur')
                    ->where('utilisateur', '=', $userId)
                    ->documents();

        $projetIds = [];
        foreach ($links as $link) {
            if ($link->exists()) {
                $projetIds[] = $link['projet'];
            }
        }
        if (!$projetIds) {
            return 0; // aucun projet lié
        }

        /* 2. Compte seulement ceux dont est_actif = true
        - Firestore limite les whereIn à 10 IDs, on découpe si besoin. */
        $chunks = array_chunk($projetIds, 10);
        $count  = 0;

        foreach ($chunks as $batch) {
            $actifs = $fs->collection('projets')
                        ->where(\Google\Cloud\Firestore\FieldPath::documentId(), 'in', $batch)
                        ->where('est_actif', '=', true)
                        ->documents();

            $count += $actifs->size();
        }

        return $count;
    }

    /**
     * Liste les utilisateurs (hors courant) associés à un projet.
     *
     * @param  string $projectId     ID du projet
     * @param  string $currentUserId ID de l'utilisateur connecté
     * @return array                 Liste des utilisateurs du projet
     */
    public static function getUsersByProject(string $projectId, string $currentUserId): array
    {
        self::initFirestore();

        try {
            $firestore = self::$firestore;
            $result    = [];

            // Liens projet ↔ utilisateur
            $liens = $firestore->collection('projet_utilisateur')
                ->where('projet', '=', $projectId)
                ->documents();

            foreach ($liens as $doc) {
                $uid = $doc['utilisateur'];

                $userSnap = $firestore->collection('utilisateurs')->document($uid)->snapshot();
                if (!$userSnap->exists()) {
                    continue;
                }

                $user = $userSnap->data();

                // Rôle
                $roleSnap = $firestore->collection('roles')->document($user['role'])->snapshot();
                $role     = $roleSnap->exists() ? $roleSnap->data() : [];

                $result[$uid] = [
                    'id'        => $uid,
                    'nom'       => $user['nom'],
                    'prenom'    => $user['prenom'],
                    'email'     => $user['email'],
                    'role'      => $role['intitule'] ?? null,
                    'url_image' => $user['url_image'],
                ];
            }

            return array_values($result);
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Users by project) : " . $e->getMessage());
            return [];
        }
    }

        /**
     * Supprime un utilisateur + toutes ses relations.
     *
     * - Si l’utilisateur est manager d’un projet, on le remplace par le
     *   premier membre de **l’organisation** (passée en param) ayant le rôle
     *   « Chargé d’Affaire ».
     *
     * @param string $userId          ID Firebase de l’utilisateur
     * @param string $organisationId  ID Firebase de l’organisation où chercher le remplaçant
     * @return bool                   true si tout s’est bien passé, false sinon
     */
    public static function deleteWithRelations(string $userId, string $organisationId): bool
    {
        self::initFirestore();
        $fs = self::$firestore;

        try {
            /* -------- 1. Qui sera le nouveau manager ? -------- */
            $newManagerId = null;
            $orgaMembers  = $fs->collection('utilisateurs')
                               ->where('organisation', '=', $organisationId)
                               ->where('est_actif',   '=', true)
                               ->documents();

            foreach ($orgaMembers as $memberSnap) {
                if ($memberSnap->id() === $userId) {
                    continue; // on skippe celui qu’on supprime
                }

                $roleSnap = $fs->collection('roles')
                               ->document($memberSnap['role'])
                               ->snapshot();

                if ($roleSnap->exists()
                    && mb_strtolower($roleSnap['intitule']) === 'chargé d\'affaire') {
                    $newManagerId = $memberSnap->id();
                    break; // premier trouvé, on sort
                }
            }

            /* -------- 2. Mise à jour des projets managés -------- */
            $managed = $fs->collection('projets')
                          ->where('manager', '=', $userId)
                          ->documents();

            foreach ($managed as $projSnap) {
                if (!$projSnap->exists()) {
                    continue;
                }

                $fs->collection('projets')
                   ->document($projSnap->id())
                   ->update([['path' => 'manager', 'value' => $newManagerId]]);
            }

            /* -------- 3. Suppression des relations -------- */
            // fichier_utilisateur
            $docsFichier = $fs->collection('fichier_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->documents();

            foreach ($docsFichier as $doc) {
                if ($doc->exists()) {
                    $doc->reference()->delete();
                }
            }

            // projet_utilisateur
            $docsProjet = $fs->collection('projet_utilisateur')
                ->where('utilisateur', '=', $userId)
                ->documents();

            foreach ($docsProjet as $doc) {
                if ($doc->exists()) {
                    $doc->reference()->delete();
                }
            }

            // paiements
            $docsPaiement = $fs->collection('paiements')
                ->where('utilisateur_id', '=', $userId)
                ->documents();

            foreach ($docsPaiement as $doc) {
                if ($doc->exists()) {
                    $doc->reference()->delete();
                }
            }


            /* -------- 4. Suppression du doc utilisateur -------- */
            return self::delete($userId);
        } catch (\Exception $e) {
            Log::error('Erreur Firestore (deleteWithRelations) : '.$e->getMessage());
            return false;
        }
    }

}
