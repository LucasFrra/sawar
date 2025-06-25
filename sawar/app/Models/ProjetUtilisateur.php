<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Class ProjetUtilisateur
 *
 * Modèle Firestore pour la collection **projet_utilisateur**.  
 * Gère les relations entre utilisateurs et projets.
 *
 * @package App\Models
 */
class ProjetUtilisateur extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'projet_utilisateur';
}
