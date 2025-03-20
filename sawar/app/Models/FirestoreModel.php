<?php

namespace App\Models;

use Google\Cloud\Firestore\FirestoreClient;
use Illuminate\Support\Facades\Log;

abstract class FirestoreModel
{
    protected static $collection;
    protected static $firestore;
    protected static $query;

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
     * Crée un nouveau document
     */
    public static function create(array $data)
    {
        self::initFirestore();
    
        try {
            Log::info('Tentative d\'ajout dans Firestore :', $data);
    
            $docRef = self::$firestore->collection(static::$collection)->add($data);
    
            Log::info('Document ajouté avec ID : ' . $docRef->id());
    
            return $docRef->id();
        } catch (\Exception $e) {
            Log::error("Erreur Firestore : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Récupère un document par ID
     */
    public static function find(string $id)
    {
        self::initFirestore();
        $doc = self::$firestore->collection(static::$collection)->document($id)->snapshot();
        return $doc->exists() ? array_merge(['id' => $id], $doc->data()) : null;
    }

    /**
     * Met à jour un document
     */
    public static function update(string $id, array $data)
    {
        self::initFirestore();
        self::$firestore->collection(static::$collection)->document($id)->set($data, ['merge' => true]);
        return true;
    }

    /**
     * Supprime un document
     */
    public static function delete(string $id)
    {
        self::initFirestore();
        self::$firestore->collection(static::$collection)->document($id)->delete();
        return true;
    }

    /**
     * Récupère tous les documents d'une collection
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
     * Requête conditionnelle (équivalent where d'Eloquent)
     */
    public static function where(string $field, string $operator, $value)
    {
        self::initFirestore();

        // Vérifier si la requête Firestore est déjà construite
        if (!isset(self::$query)) {
            self::$query = self::$firestore->collection(static::$collection);
        }

        // Ajouter la condition WHERE
        self::$query = self::$query->where($field, $operator, $value);

        return new static(); // Retourne une instance de la classe pour le chaînage
    }

    public static function paginate(int $limit, string $lastDocId = null)
    {
        self::initFirestore();
        $query = self::$firestore->collection(static::$collection)->limit($limit);

        if ($lastDocId) {
            $lastDocSnapshot = self::$firestore->collection(static::$collection)->document($lastDocId)->snapshot();
            if ($lastDocSnapshot->exists()) {
                $query = $query->startAfter($lastDocSnapshot);
            }
        }

        $documents = $query->documents();
        $results = [];

        foreach ($documents as $doc) {
            if ($doc->exists()) {
                $results[] = array_merge(['id' => $doc->id()], $doc->data());
            }
        }

        return $results;
    }

    public static function getResults()
    {
        self::initFirestore();

        // Vérifier si une requête existe, sinon charger tous les documents
        $query = self::$query ?? self::$firestore->collection(static::$collection);
        
        $documents = $query->documents(); // Exécuter la requête
        $results = [];

        foreach ($documents as $doc) {
            if ($doc->exists()) {
                $results[] = array_merge(['id' => $doc->id()], $doc->data());
            }
        }

        // Réinitialiser la requête pour éviter qu'elle ne persiste
        self::$query = null;

        return $results;
    }

}
