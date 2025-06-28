<?php

namespace App\Models;

use Google\Cloud\Firestore\FirestoreClient;
use Illuminate\Support\Facades\Log;

/**
 * Class FirestoreModel
 *
 * Modèle abstrait de base pour interagir avec Firestore.
 * Fournit une interface standard pour les opérations CRUD, requêtes conditionnelles et pagination.
 *
 * @package App\Models
 */
abstract class FirestoreModel
{
    /** @var string Nom de la collection Firestore ciblée */
    protected static $collection;

    /** @var FirestoreClient|null Instance du client Firestore */
    protected static $firestore;

    /** @var mixed Requête en cours (chaînage de where, etc.) */
    protected static $query;

    /**
     * Initialise la connexion Firestore à partir de la config Laravel.
     *
     * @return void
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
     * Crée un nouveau document dans Firestore.
     *
     * @param array $data Données du document
     * @return string|null ID du document créé ou null en cas d'erreur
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
     * Récupère un document par son ID.
     *
     * @param string $id ID du document
     * @return array|null Données du document ou null s'il n'existe pas
     */
    public static function find(string $id)
    {
        self::initFirestore();
        $doc = self::$firestore->collection(static::$collection)->document($id)->snapshot();
        return $doc->exists() ? array_merge(['id' => $id], $doc->data()) : null;
    }

    /**
     * Met à jour un document existant.
     *
     * @param string $id ID du document
     * @param array $data Données à mettre à jour
     * @return bool True si succès, false sinon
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
     * Supprime un document Firestore.
     *
     * @param string $id ID du document
     * @return bool True si succès, false sinon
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
     * Récupère tous les documents de la collection.
     *
     * @return array Liste des documents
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
     * Initialise une requête avec condition WHERE.
     *
     * @param string $field Nom du champ
     * @param string $operator Opérateur Firestore (ex: '=', '>=', etc.)
     * @param mixed $value Valeur du champ
     * @phpstan-return static Instance pour chaînage
     */
    public static function where(string $field, string $operator, $value)
    {
        self::initFirestore();

        if (!isset(self::$query)) {
            self::$query = self::$firestore->collection(static::$collection);
        }

        self::$query = self::$query->where($field, $operator, $value);
        return new static();
    }

    /**
     * Exécute la requête en cours et retourne un seul résultat.
     *
     * @return array|null Premier document correspondant ou null
     */
    public static function first()
    {
        self::initFirestore();
        return self::executeQuery(self::$query ?? self::$firestore->collection(static::$collection), 1);
    }

    /**
     * Exécute la requête en cours et retourne tous les résultats.
     *
     * @return array Résultats de la requête
     */
    public static function getResults()
    {
        self::initFirestore();
        return self::executeQuery(self::$query ?? self::$firestore->collection(static::$collection));
    }

    /**
     * Paginer les résultats d'une requête Firestore.
     *
     * @param int $limit Nombre de résultats par page
     * @param string|null $lastDocId ID du dernier doc pour la pagination (facultatif)
     * @return array Résultats paginés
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
     * Retourne la valeur maximale d'un champ.
     *
     * @param string $field Nom du champ
     * @return mixed|null Valeur max ou null
     */
    public static function max(string $field)
    {
        self::initFirestore();

        try {
            $query = self::$query ?? self::$firestore->collection(static::$collection);
            $query = $query->orderBy($field, 'DESC')->limit(1);

            $documents = $query->documents();
            self::$query = null;

            foreach ($documents as $doc) {
                if ($doc->exists()) {
                    return $doc[$field] ?? null;
                }
            }

            return null;
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Max) : " . $e->getMessage());
            return null;
        }
    }

    /**
     * Exécute une requête Firestore.
     *
     * @param mixed $query Instance de requête Firestore
     * @param int|null $limit Limite de résultats
     * @return array|array|null Résultats de la requête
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

        self::$query = null;

        return $limit === 1 ? ($results[0] ?? null) : $results;
    }

    /**
     * Met à jour un document existant ou en crée un nouveau si non trouvé.
     *
     * @param array $conditions Conditions à vérifier (ex: ['email' => 'test@mail.com'])
     * @param array $data Données à mettre à jour ou insérer
     * @return array|null Données du document après opération
     */
    public static function updateOrCreate(array $conditions, array $data)
    {
        self::initFirestore();

        try {
            $query = self::$firestore->collection(static::$collection);
            foreach ($conditions as $field => $value) {
                $query = $query->where($field, '=', $value);
            }

            $documents = $query->documents();

            foreach ($documents as $doc) {
                if ($doc->exists()) {
                    self::update($doc->id(), $data);
                    return array_merge(['id' => $doc->id()], $doc->data(), $data);
                }
            }

            $docId = self::create(array_merge($conditions, $data));
            return array_merge(['id' => $docId], $conditions, $data);
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (updateOrCreate) : " . $e->getMessage());
            return null;
        }
    }
}
