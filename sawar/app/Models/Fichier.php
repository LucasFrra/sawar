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
     * Récupère la liste complète des utilisateurs d’un projet
     * et leurs éventuels droits sur un fichier donné.
     *
     * @param string $fichierId  ID du fichier concerné
     * @return array             Infos fichier + projet + liste des users
     */
    public static function getUtilisateursAvecDroits(string $fichierId): array
    {
        self::initFirestore();
        $fs = self::$firestore;

        try {
            /* ---------- 1. Récup infos fichier + projet ---------- */
            $fichierSnap = $fs->collection('fichiers')->document($fichierId)->snapshot();
            if (!$fichierSnap->exists()) return [];

            $fichierData = $fichierSnap->data();
            $projetId    = $fichierData['projet'] ?? null;
            $nomFichier  = $fichierData['nom']    ?? null;

            $nomProjet = null;
            if ($projetId) {
                $projetSnap = $fs->collection('projets')->document($projetId)->snapshot();
                if ($projetSnap->exists()) {
                    $nomProjet = $projetSnap->data()['nom'] ?? null;
                }
            }

            /* ---------- 2. Droits existants sur le fichier ---------- */
            $droitsFichier = [];
            $liensFichier  = $fs->collection('fichier_utilisateur')
                                ->where('fichier', '=', $fichierId)
                                ->documents();

            foreach ($liensFichier as $doc) {
                if (!$doc->exists()) continue;
                $data             = $doc->data();
                $droitsFichier[$data['utilisateur']] = $data['droit'] ?? [];
            }

            /* ---------- 3. Tous les users membres du projet ---------- */
            // ⚠️ adapte le nom de la collection si besoin !
            $membresProjet = $fs->collection('projet_utilisateur')
                                ->where('projet', '=', $projetId)
                                ->documents();

            $idsMembres = [];
            foreach ($membresProjet as $doc) {
                if ($doc->exists()) {
                    $idsMembres[] = $doc->data()['utilisateur'];
                }
            }

            /* ---------- 4. Fusion des IDs (droits fichier + membres projet) ---------- */
            $allUserIds = array_unique(array_merge(array_keys($droitsFichier), $idsMembres));

            /* ---------- 5. Récup infos utilisateur + construction résultat ---------- */
            $resultats = [
                'fichier_id'  => $fichierId,
                'fichier_nom' => $nomFichier,
                'projet_id'   => $projetId,
                'projet_nom'  => $nomProjet,
                'users'       => [],
            ];

            foreach ($allUserIds as $uid) {
                $userSnap = $fs->collection('utilisateurs')->document($uid)->snapshot();
                if (!$userSnap->exists()) continue;

                $u = $userSnap->data();

                $resultats['users'][] = [
                    'id'     => $uid,
                    'nom'    => $u['nom']    ?? '',
                    'prenom' => $u['prenom'] ?? '',
                    'email'  => $u['email']  ?? '',
                    'droits' => $droitsFichier[$uid] ?? [], // vide si aucun droit
                ];
            }

            return $resultats;

        } catch (\Exception $e) {
            Log::error("Erreur Firestore (getUtilisateursAvecDroits) : ".$e->getMessage());
            return [];
        }
    }

}
