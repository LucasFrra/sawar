<?php

namespace App\Models;

/**
 * Class Role
 *
 * Modèle Firestore pour la collection **roles**.  
 * Représente les rôles attribuables aux utilisateurs (admin, technicien, etc.).
 *
 * @package App\Models
 */
class Role extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'roles';
}
