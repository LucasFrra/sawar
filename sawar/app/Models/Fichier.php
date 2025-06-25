<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

/**
 * Class Fichier
 *
 * Modèle Firestore pour la collection **fichiers**.  
 * Fournit une méthode pour récupérer les utilisateurs ayant des droits sur un fichier donné,
 * ainsi que des infos associées comme le projet.
 *
 * @package App\Models
 */
class Fichier extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'fichiers';

    /**
     * Récupère les utilisateurs ayant des droits sur un fichier donné,
     * avec les infos du fichier et du projet lié.
     *
     * @param string $fichierId ID du fichier concerné
     * @return array Résultat contenant :
     *  - **fichier_id** : ID du fichier
     *  - **fichier_nom** : Nom du fichier (si présent)
     *  - **projet_id** : ID du projet lié (si présent)
     *  - **projet_nom** : Nom du projet (si présent)
     *  - **users** : liste d'utilisateurs avec :
     *      - id, nom, prénom, email, droits (liste ou tableau)
     */
    public static function getUtilisateursAvecDroits(string $fichierId): array
    {
        self::initFirestore();
        $firestore = self::$firestore;

        try {
            // Récupérer les infos du fichier
            $fichierSnap = $firestore->collection('fichiers')->document($fichierId)->snapshot();
            if (!$fichierSnap->exists()) return [];

            $fichierData = $fichierSnap->data();
            $nomFichier = $fichierData['nom'] ?? null;
            $projetId = $fichierData['projet'] ?? null;

            // Récupérer le nom du projet lié (s'il existe)
            $nomProjet = null;
            if ($projetId) {
                $projetSnap = $firestore->collection('projets')->document($projetId)->snapshot();
                if ($projetSnap->exists()) {
                    $nomProjet = $projetSnap->data()['nom'] ?? null;
                }
            }

            // Récupération des utilisateurs liés au fichier
            $liens = $firestore->collection('fichier_utilisateur')
                ->where('fichier', '=', $fichierId)
                ->documents();

            $resultats = [
                'fichier_id' => $fichierId,
                'fichier_nom' => $nomFichier,
                'projet_nom' => $nomProjet,
                'projet_id' => $projetId,
            ];

            foreach ($liens as $doc) {
                if (!$doc->exists()) continue;

                $data = $doc->data();
                $userId = $data['utilisateur'];

                $userSnap = $firestore->collection('utilisateurs')->document($userId)->snapshot();
                if (!$userSnap->exists()) continue;

                $utilisateur = $userSnap->data();

                $resultats['users'][] = [
                    'id' => $userId,
                    'nom' => $utilisateur['nom'] ?? '',
                    'prenom' => $utilisateur['prenom'] ?? '',
                    'email' => $utilisateur['email'] ?? '',
                    'droits' => $data['droit'] ?? [],
                ];
            }

            return $resultats;
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (getUtilisateursAvecDroits) : " . $e->getMessage());
            return [];
        }
    }
}
