<?php

namespace App\Models;

/**
 * Class AbonnementPaiement
 *
 * Modèle Firestore pour la collection **abonnement_paiement**.  
 * Utilisé pour gérer les paiements liés aux abonnements.
 *
 * @package App\Models
 */
class AbonnementPaiement extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'abonnement_paiement';
}
