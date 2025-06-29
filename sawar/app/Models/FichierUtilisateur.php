<?php

namespace App\Models;

/**
 * Class FichierUtilisateur
 *
 * Modèle Firestore pour la collection **fichier_utilisateur**.  
 * Gère les liens entre fichiers et utilisateurs avec leurs droits d’accès.
 *
 * @package App\Models
 */
class FichierUtilisateur extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'fichier_utilisateur';

    /**
     * Met à jour les droits d’un utilisateur sur un fichier.
     * Crée le lien si aucun document correspondant n’existe.
     *
     * @param string $fichierId ID du fichier concerné
     * @param string $userId ID de l’utilisateur
     * @param array $droits Liste des droits (lecture, écriture, etc.)
     * @return bool True si la mise à jour ou la création a réussi
     */
    public static function mettreAJourDroits(string $fichierId, string $userId, array $droits)
    {
        self::initFirestore();

        $collection = self::$firestore->collection(self::$collection);

        // On cherche le document correspondant fichier + utilisateur
        $query = $collection
            ->where('fichier', '=', $fichierId)
            ->where('utilisateur', '=', $userId)
            ->limit(1)
            ->documents();

        foreach ($query as $doc) {
            if ($doc->exists()) {
                // Met à jour uniquement le champ 'droit'
                $doc->reference()->update([
                    ['path' => 'droit', 'value' => $droits]
                ]);
                return true;
            }
        }

        // Si aucun doc trouvé, on peut en créer un nouveau
        $collection->add([
            'fichier' => $fichierId,
            'utilisateur' => $userId,
            'droit' => $droits
        ]);

        return true;
    }
}
