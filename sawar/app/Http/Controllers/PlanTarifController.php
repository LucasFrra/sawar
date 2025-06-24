<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Abonnement;

class PlanTarifController extends Controller
{
    public function index()
    {
        $abonnements = Abonnement::all();

        $abonnements = Abonnement::where('periode','=', 'mensuel')->getResults();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return view('pages.plan-tarif', compact('abonnements'));
    }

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
