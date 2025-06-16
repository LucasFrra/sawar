<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

class Fichier extends FirestoreModel
{
    protected static $collection = 'fichiers';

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
