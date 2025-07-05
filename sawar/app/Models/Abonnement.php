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
     * Détails d’un abonnement + dernier paiement + date d’expiration.
     *
     * @param  string $abonnementId
     * @return array|null [
     *   ...données de l’abo,
     *   'dateDernierPaiement' => ?Timestamp,
     *   'expire_le'           => ?Timestamp
     * ]
     */
    public static function getAbonnementInfos(string $abonnementId): ?array
    {
        if ($abonnementId === '') return null;
        self::initFirestore();

        try {
            /* Abonnement */
            $aboSnap = self::$firestore
                ->collection(static::$collection)
                ->document($abonnementId)
                ->snapshot();

            if (!$aboSnap->exists()) return null;
            $aboData = $aboSnap->data();

            /* Dernier paiement */
            $payDocs = self::$firestore
                ->collection('paiements')
                ->where('organisation_id', '=', session('user.organisation.id'))
                ->orderBy('paid_at', 'DESC')
                ->limit(1)
                ->documents();

            $dateDernierPaiement = null;
            $dateExpiration = null;

            if (!$payDocs->isEmpty()) {
                $p = $payDocs->rows()[0]->data();
                $subscriptionId = $p['subscription_id'];
                \Stripe\Stripe::setApiKey(config('services.stripe.secret'));
                $subscription = \Stripe\Subscription::retrieve($subscriptionId);
                $dateExpiration = $subscription->current_period_end ?? null;
                $dateDernierPaiement = $p['paid_at'] ?? null;
            }

            return array_merge($aboData, [
                'depuis_le'           => $dateDernierPaiement,
                'expire_le'           => $dateExpiration,
            ]);

        } catch (\Throwable $e) {
            Log::error('Firestore (getAbonnementInfos) : ' . $e->getMessage());
            return null;
        }
    }
}
