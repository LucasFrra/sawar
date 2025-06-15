<?php

namespace App\Models;

class FichierUtilisateur extends FirestoreModel
{
    protected static $collection = 'fichier_utilisateur';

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
