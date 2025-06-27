<?php

namespace App\Http\Controllers;

use App\Models\Organisation;

/**
 * Contrôleur pour la gestion des organisations.
 */
class OrganisationController extends BaseController
{
    /**
     * Modèle utilisé par le contrôleur.
     *
     * @var string
     */
    protected string $model = Organisation::class;
}
