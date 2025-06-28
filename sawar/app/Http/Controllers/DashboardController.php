<?php

namespace App\Http\Controllers;

/**
 * Class DashboardController
 *
 * Gère l'affichage du tableau de bord utilisateur.
 *
 * @package App\Http\Controllers
 */
class DashboardController extends Controller
{
    /**
     * Affiche la page du tableau de bord.
     *
     * @return \Illuminate\View\View Vue Blade `pages.dashboard`
     */
    public function index()
    {    
        return view('pages.dashboard', );
    }
}