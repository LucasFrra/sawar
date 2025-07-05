<?php

namespace App\Models;

use Google\Cloud\Core\Exception\NotFoundException;
use Google\Cloud\Firestore\FieldPath;
use Google\Cloud\Storage\StorageClient;
use Illuminate\Support\Str;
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
     * Supprime un utilisateur + tout ce qu’il possède
     * (fichiers, dossiers Firebase Storage, liens Firestore, etc.).
     *
     * @param  string $userId         ID Firebase de l’utilisateur
     * @param  string $organisationId ID de l’organisation (utile pour le remplaçant)
     * @return bool                   true si tout a disparu, false sinon
     */
    public static function deleteWithRelations(string $userId, string $organisationId): bool
    {
        self::initFirestore();
        $fs = self::$firestore;

        try {
            /* ───────── Vérifs rôle ───────── */
            $userSnap = $fs->collection('utilisateurs')->document($userId)->snapshot();
            if (!$userSnap->exists()) return false;

            $user     = $userSnap->data();
            $roleSnap = $fs->collection('roles')->document($user['role'])->snapshot();
            $roleName = $roleSnap->exists() ? mb_strtolower($roleSnap['intitule']) : '';

            if (in_array($roleName, ['chargé d’affaire', 'administrateur'])) return false;

            /* ───────── Init Firebase Storage ───────── */
            $storage = new StorageClient([
                'projectId'   => config('firebase.project_id'),
                'keyFilePath' => config('firebase.credentials'),
            ]);
            $bucket = $storage->bucket(config('firebase.storage_bucket'));

            /* Helper interne pour delete “sans crash” */
            $del = function (string $path) use ($bucket) {
                $objectName = self::toObjectName($path, $bucket->name());
                $obj        = $bucket->object($objectName);
                if ($obj->exists()) {
                    $obj->delete();
                }
            };

            /* ───────── Avatar custom ───────── */
            $defaultAvatar = 'https://storage.googleapis.com/sawar-grp14.firebasestorage.app/images/4cfafe45-8ee5-48f1-97fe-50d7ae4d1a73.png';
            if (!empty($user['url_image']) && $user['url_image'] !== $defaultAvatar) {
                $del($user['url_image']);
            }

            /* ───────── Fichiers qu’il possède ───────── */
            $fileLinks = $fs->collection('fichier_utilisateur')
                            ->where('utilisateur', '=', $userId)
                            ->documents();

            foreach ($fileLinks as $link) {
                $link->reference()->delete();
            }

            /* ───────── Projets qu’il manage ───────── */
            $managed = $fs->collection('projets')
                        ->where('manager', '=', $userId)
                        ->documents();

            foreach ($managed as $projSnap) {
                if (!$projSnap->exists()) continue;

                $proj   = $projSnap->data();
                $projId = $projSnap->id();

                /* logo custom */
                $defaultLogo = 'https://storage.googleapis.com/sawar-grp14.firebasestorage.app/project_logos/d0e13af6-4448-4018-b290-0177a7bdb756.jpg';
                if (!empty($proj['url_logo']) && $proj['url_logo'] !== $defaultLogo) {
                    $del($proj['url_logo']);
                }

                /* dossier d’upload complet */
                if (!empty($proj['upload_id']) && !empty($proj['organisation'])) {
                    $orgSnap = $fs->collection('organisations')->document($proj['organisation'])->snapshot();
                    $orgSlug = $orgSnap->exists() ? Str::slug($orgSnap['nom']) : 'unknown';
                    $prefix  = "uploads/{$orgSlug}/{$proj['upload_id']}/";
                    foreach ($bucket->objects(['prefix' => $prefix]) as $obj) {
                        $obj->delete();
                    }
                }

                /* liens projet_utilisateur */
                $links = $fs->collection('projet_utilisateur')
                            ->where('projet', '=', $projId)
                            ->documents();
                foreach ($links as $l) {
                    if ($l->exists()) $l->reference()->delete();
                }

                /* suppression du projet */
                $projSnap->reference()->delete();
            }

            /* ───────── Autres collections liées ───────── */
            $collections = [
                ['collection' => 'projet_utilisateur',  'field' => 'utilisateur'],
                ['collection' => 'fichier_utilisateur', 'field' => 'utilisateur'],
                ['collection' => 'paiements',           'field' => 'utilisateur_id'],
            ];

            foreach ($collections as $c) {
                $docs = $fs->collection($c['collection'])
                        ->where($c['field'], '=', $userId)
                        ->documents();
                foreach ($docs as $doc) {
                    if ($doc->exists()) $doc->reference()->delete();
                }
            }

            /* ───────── Enfin, l’utilisateur ───────── */
            return self::delete($userId);

        } catch (\Throwable $e) {
            Log::error('Erreur Firestore (deleteWithRelations) : '.$e->getMessage());
            return false;
        }
    }

    /**
     * Transforme n’importe quel chemin (gs://… ou URL publique)  
     * en nom d’objet relatif pour Google Cloud Storage.
     *
     * @param  string $path       URL ou gs://uploads/…
     * @param  string $bucketName Nom du bucket
     * @return string             uploads/... (object name)
     */
    private static function toObjectName(string $path, string $bucketName): string
    {
        if (str_starts_with($path, 'gs://')) {
            return Str::after($path, "gs://{$bucketName}/");
        }

        if (str_starts_with($path, 'https://')) {
            // entre “…/o/” et “?” puis urldecode
            return urldecode(Str::between($path, '/o/', '?'));
        }

        return ltrim($path, '/'); // déjà un object name
    }
}
