<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Utilisateur;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Illuminate\Support\Facades\Log;

class PaiementController extends Controller
{
    public function createPaiement(Request $request)
    {
        $abonnementId = $request->input('abonnement_id');
        $utilisateurId = $request->input('utilisateur_id') ?? session('user_id');

        // Validate input
        if (empty($abonnementId) || empty($utilisateurId)) {
            return response()->json(['error' => 'Missing abonnement_id or utilisateur_id'], 400);
        }

        try {
            $user = Utilisateur::find($utilisateurId);
            if (!$user) {
                return response()->json(['error' => 'Utilisateur introuvable'], 404);
            }

            // Try to load abonnement from Firestore
            $abonnement = Abonnement::find($abonnementId);

            if (!$abonnement) {
                return response()->json(['error' => 'Abonnement not found'], 404);
            }

            if (!empty($user['abonnement']) && $user['abonnement'] === $abonnementId) {
                return response()->json(['error' => 'Utilisateur déjà abonné à cet abonnement'], 409);
            }

            Stripe::setApiKey(env('STRIPE_SECRET'));

            // Create Stripe Checkout session
            $session = Session::create([
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price_data' => [
                            'currency' => 'eur',
                            'product_data' => [
                                'name' => $abonnement['type'],
                                'description' => $abonnement['description'] ?? '',
                            ],
                            'unit_amount' => $abonnement['tarif'] * 100,
                        ],
                        'quantity' => 1,
                    ]
                ],
                'mode' => 'payment',
                'success_url' => env('APP_URL') . '/paiement/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => env('APP_URL') . '/paiement/cancel',
                'metadata' => [
                    'utilisateur_id' => $utilisateurId,
                    'abonnement_id' => $abonnementId
                ]
            ]);

            return response()->json(['url' => $session->url]);
        } catch (\Throwable $e) {
            Log::error('[PaiementController] Stripe session failed: ' . $e->getMessage());
            return response()->json(['error' => 'Erreur lors de la création du paiement'], 500);
        }
    }
}
