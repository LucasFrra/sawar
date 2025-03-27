<?php

namespace App\Models;

use Google\Cloud\Firestore\FirestoreClient;
use Illuminate\Support\Facades\Log;

abstract class FirestoreModel
{
    protected static $collection;
    protected static $firestore;
    protected static $query;

    /**
     * Initialise Firestore si ce n'est pas encore fait.
     */
    protected static function initFirestore()
    {
        if (!isset(self::$firestore)) {
            try {
                $firebaseCredentials = config('firebase.credentials');
                $projectId = config('firebase.project_id');

                if (!file_exists($firebaseCredentials)) {
                    throw new \Exception("Le fichier de credentials Firebase est introuvable.");
                }

                self::$firestore = new FirestoreClient([
                    'projectId' => $projectId,
                    'keyFilePath' => $firebaseCredentials,
                ]);
            } catch (\Exception $e) {
                abort(500, "Erreur Firebase: " . $e->getMessage());
            }
        }
    }

    /**
     * Crée un nouveau document.
     */
    public static function create(array $data)
    {
        self::initFirestore();
        try {
            Log::info('Création de document Firestore :', $data);
            $docRef = self::$firestore->collection(static::$collection)->add($data);
            Log::info('Document ajouté avec ID : ' . $docRef->id());
            return $docRef->id();
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Create) : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère un document par ID.
     */
    public static function find(string $id)
    {
        self::initFirestore();
        $doc = self::$firestore->collection(static::$collection)->document($id)->snapshot();
        return $doc->exists() ? array_merge(['id' => $id], $doc->data()) : null;
    }

    /**
     * Met à jour un document.
     */
    public static function update(string $id, array $data)
    {
        self::initFirestore();
        try {
            self::$firestore->collection(static::$collection)->document($id)->set($data, ['merge' => true]);
            return true;
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Update) : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprime un document.
     */
    public static function delete(string $id)
    {
        self::initFirestore();
        try {
            self::$firestore->collection(static::$collection)->document($id)->delete();
            return true;
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Delete) : " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupère tous les documents d'une collection.
     */
    public static function all()
    {
        self::initFirestore();
        $documents = self::$firestore->collection(static::$collection)->documents();
        $results = [];

        foreach ($documents as $doc) {
            if ($doc->exists()) {
                $results[] = array_merge(['id' => $doc->id()], $doc->data());
            }
        }

        return $results;
    }

    /**
     * Construit une requête conditionnelle (équivalent where d'Eloquent).
     */
    public static function where(string $field, string $operator, $value)
    {
        self::initFirestore();

        if (!isset(self::$query)) {
            self::$query = self::$firestore->collection(static::$collection);
        }

        self::$query = self::$query->where($field, $operator, $value);
        return new static(); // Permet le chaînage des requêtes
    }

    /**
     * Récupère un seul document correspondant à la requête.
     */
    public static function first()
    {
        self::initFirestore();
        return self::executeQuery(self::$query ?? self::$firestore->collection(static::$collection), 1);
    }

    /**
     * Récupère tous les résultats de la requête en cours.
     */
    public static function getResults()
    {
        self::initFirestore();
        return self::executeQuery(self::$query ?? self::$firestore->collection(static::$collection));
    }

    /**
     * Paginate les résultats d'une requête.
     */
    public static function paginate(int $limit, string $lastDocId = null)
    {
        self::initFirestore();

        $query = self::$query ?? self::$firestore->collection(static::$collection);
        $query = $query->limit($limit);

        if ($lastDocId) {
            $lastDocSnapshot = self::$firestore->collection(static::$collection)->document($lastDocId)->snapshot();
            if ($lastDocSnapshot->exists()) {
                $query = $query->startAfter($lastDocSnapshot);
            }
        }

        return self::executeQuery($query);
    }

    /**
     * Exécute une requête Firestore et retourne les résultats.
     */
    protected static function executeQuery($query, int $limit = null)
    {
        if ($limit) {
            $query = $query->limit($limit);
        }

        $documents = $query->documents();
        $results = [];

        foreach ($documents as $doc) {
            if ($doc->exists()) {
                $results[] = array_merge(['id' => $doc->id()], $doc->data());
            }
        }

        // Réinitialiser la requête après exécution
        self::$query = null;

        return $limit === 1 ? ($results[0] ?? null) : $results;
    }
}
