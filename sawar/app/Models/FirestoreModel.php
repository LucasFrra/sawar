<?php

namespace App\Models;

use Google\Cloud\Firestore\FirestoreClient;
use Illuminate\Support\Facades\Log;

abstract class FirestoreModel
{
    protected static $collection;
    protected static $firestore;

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
    
            Log::info('Utilisateur ajouté avec ID : ' . $docRef->id());
    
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
        $documents = self::$firestore->collection(static::$collection)
            ->where($field, $operator, $value)
            ->documents();

        $results = [];

        foreach ($documents as $doc) {
            if ($doc->exists()) {
                $results[] = array_merge(['id' => $doc->id()], $doc->data());
            }
        }

        return $results;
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

}
