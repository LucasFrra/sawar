<?php

namespace App\Models;

/**
 * Class Organisation
 *
 * Modèle Firestore pour la collection **organisations**.  
 * Représente une entité organisationnelle (entreprise, structure, etc.).
 *
 * @package App\Models
 */
class Organisation extends FirestoreModel
{
    /** @var string Nom de la collection Firestore */
    protected static $collection = 'organisations';
}
