<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use App\Models\Utilisateur;

class UtilisateurController extends BaseController
{
    protected string $model = Utilisateur::class;

    public function getCurrentSubscription() {
        $userId = session('user_id');

        $subscription = Subscription::where('user_id','==', $userId)->first();

        if(!$subscription) {
            return response()->json(['success' => false, 'message' => 'Aucun abonnement trouvé.'], 400);
        }

        return response()->json($subscription);
    }
}
