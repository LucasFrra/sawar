<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Abonnement;

/**
 * Contrôleur de la page d'accueil et récupération des abonnements.
 */
class HomeController extends Controller
{
    /**
     * Affiche la page d'accueil avec les abonnements mensuels valides.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $abonnements = Abonnement::where('periode', '=', 'mensuel')->getResults();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return view('pages.home', compact('abonnements'));
    }

    /**
     * Récupère les abonnements filtrés selon la période et exclut les types invités ou gratuits.
     *
     * @param Request $request Requête contenant éventuellement le filtre 'periode'
     * @return \Illuminate\Http\JsonResponse
     */
    public function getAbonnements(Request $request)
    {
        $periode = $request->get('periode', 'mensuel');

        $abonnements = Abonnement::where('periode', '=', $periode)->getResults();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return response()->json(array_values($abonnements));
    }
}
