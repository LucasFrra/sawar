<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

class Abonnement extends FirestoreModel
{
    protected static $collection = 'abonnements';

    /**
     * Récupère un abonnement avec la date de son dernier paiement.
     *
     * @param string $abonnementId ID de l'abonnement
     * @return array|null Abonnement + date ou null si non trouvé
     */
    public static function getAbonnementAvecDernierPaiement(string $abonnementId)
    {
        self::initFirestore();

        try {
            // Récupère l'abonnement
            $aboSnap = self::$firestore->collection('abonnements')->document($abonnementId)->snapshot();
            if (!$aboSnap->exists()) return null;

            $abonnement = $aboSnap->data();

            // Récupère le dernier paiement lié
            $liens = self::$firestore->collection('abonnement_paiement')
                ->where('abonnement', '=', $abonnementId)
                ->orderBy('date', 'DESC')
                ->limit(1)
                ->documents();

            $dateDernierPaiement = null;
            foreach ($liens as $lien) {
                if ($lien->exists()) {
                    $dateDernierPaiement = $lien['date'];
                    break;
                }
            }

            return array_merge($abonnement, ['date' => $dateDernierPaiement]);
        } catch (\Exception $e) {
            Log::error("Erreur Firestore (Abonnement + dernier paiement) : " . $e->getMessage());
            return null;
        }
    }

}
