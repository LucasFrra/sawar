<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Abonnement;

/**
 * Gère l'affichage et la récupération des abonnements tarifaires.
 */
class PlanTarifController extends Controller
{
    /**
     * Affiche la vue avec les abonnements mensuels (hors invités et gratuits).
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $abonnements = Abonnement::where('periode', '=', 'mensuel')->getResults();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return view('pages.plan-tarif', compact('abonnements'));
    }

    /**
     * Retourne les abonnements filtrés selon la période en JSON.
     *
     * @param Request $request Requête contenant le paramètre 'periode' (ex : mensuel, annuel)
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
