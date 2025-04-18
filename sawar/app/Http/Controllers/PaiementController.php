<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Utilisateur;
use App\Models\AbonnementPaiement;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;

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

    public function webhook(Request $request){
        $payload = $request->getContent();
        $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        $endpointSecret = env('STRIPE_WEBHOOK_SECRET');

        try {
            $event = Webhook::constructEvent(
                $payload, $sigHeader, $endpointSecret
            );
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        if ($event->type === 'checkout.session.completed') {
            $session = $event->data->object;

            $utilisateurId = $session->metadata->utilisateur_id ?? null;
            $abonnementId = $session->metadata->abonnement_id ?? null;
            $paiementId = $session->payment_intent ?? null;

            if ($utilisateurId && $abonnementId && $paiementId) {
                // Update utilisateur
                Utilisateur::update($utilisateurId, ['abonnement' => $abonnementId]);

                // Créer le document abonnement_paiement
                AbonnementPaiement::create([
                    'utilisateur' => $utilisateurId,
                    'abonnement' => $abonnementId,
                    'paiement' => $paiementId,
                    'date' => now()
                ]);

                Log::info("Paiement Stripe complété pour l’utilisateur $utilisateurId");
            }
        }

        return response()->json(['status' => 'success']);
    }
}
