<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

/**
 * Class Abonnement
 *
 * Modèle Firestore pour la collection **abonnements**.  
 * Fournit une méthode utilitaire pour récupérer un abonnement
 * accompagné de la date de son dernier paiement.
 *
 * @package App\Models
 */
class Abonnement extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'abonnements';

    /**
     * Retourne l’abonnement et la date de son dernier paiement.
     *
     * @param  string $abonnementId  ID du document abonnement.
     * @return array|null            Tableau associatif :
     *                               - **(array)** données de l’abonnement
     *                               - **date** (timestamp|null) date du dernier paiement
     *                               Retourne *null* si l’abonnement n’existe pas
     *                               ou en cas d’erreur Firestore.
     */
    public static function getAbonnementAvecDernierPaiement(string $abonnementId)
    {
        self::initFirestore();

        try {
            // Récupération de l’abonnement
            $aboSnap = self::$firestore
                ->collection(static::$collection)
                ->document($abonnementId)
                ->snapshot();

            if (!$aboSnap->exists()) {
                return null;
            }

            $abonnement = $aboSnap->data();

            // Récupération du dernier paiement lié
            $liens = self::$firestore
                ->collection('abonnement_paiement')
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
