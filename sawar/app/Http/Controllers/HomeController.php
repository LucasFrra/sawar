<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Abonnement;

class HomeController extends Controller
{
    public function index()
    {
        $abonnements = Abonnement::all();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return view('pages.home', compact('abonnements'));
    }
}
