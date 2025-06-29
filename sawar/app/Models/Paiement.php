<?php

namespace App\Models;

use Illuminate\Support\Facades\Log;

/**
 * Class Paiement
 *
 * Modèle Firestore pour la collection **paiements**.  
 * Permet de récupérer les paiements liés à un utilisateur.
 *
 * @package App\Models
 */
class Paiement extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'paiements';

    /**
 * Récupère tous les paiements effectués par un utilisateur donné.
 *
 * @param string $userId ID de l'utilisateur
 * @return array Liste des paiements
 */
public static function getPaiementsParUtilisateur(string $userId): array
{
    self::initFirestore();

    try {
        return self::where('utilisateur_id', '=', $userId)->getResults();
    } catch (\Exception $e) {
        Log::error("Erreur Firestore (getPaiementsParUtilisateur) : " . $e->getMessage());
        return [];
    }
}
}
