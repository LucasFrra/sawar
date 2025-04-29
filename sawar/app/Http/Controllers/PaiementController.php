<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use App\Models\Abonnement;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Subscription;
use Stripe\Checkout\Session;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Carbon\Carbon;

class PaiementController extends Controller
{
    public function subscribe(Request $request)
    {
        $priceId = $request->input('price_id');
        $userId = $request->input('utilisateur_id');

        if (!$priceId || !$userId) {
            return response()->json(['error' => 'Missing price_id or utilisateur_id'], 400);
        }

        Stripe::setApiKey(env('STRIPE_SECRET'));

        $user = Utilisateur::find($userId);
        if (!$user) {
            return response()->json(['error' => 'Utilisateur introuvable'], 404);
        }

        // L’utilisateur a déjà un abonnement actif ?
        if (!empty($user['subscription_id']) && $user['est_actif']) {
            try {
                $currentSub = Subscription::retrieve($user['subscription_id']);
                $currentPrice = $currentSub->items->data[0]->price->id ?? null;

                if ($currentPrice === $priceId) {
                    return response()->json(['error' => 'Tu as déjà cet abonnement actif.'], 400);
                }

                // Sinon : on annule l'ancien abonnement Stripe
                Subscription::update($user['subscription_id'], ['cancel_at_period_end' => true]);
            } catch (\Exception $e) {
                // Si l'abo Stripe n'existe plus → on continue comme si y'avait rien
                \Log::warning("⚠️ Erreur récupération subscription : " . $e->getMessage());
            }
        }

        try {
            $session = Session::create([
                'mode' => 'subscription',
                'payment_method_types' => ['card'],
                'line_items' => [
                    [
                        'price' => $priceId,
                        'quantity' => 1
                    ]
                ],
                'success_url' => env('APP_URL') . '/paiement/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => env('APP_URL') . '/paiement/cancel',
                'metadata' => [
                    'utilisateur_id' => $userId,
                    'price_id' => $priceId
                ]
            ]);

            return response()->json(['url' => $session->url]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }


    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        $endpointSecret = env('STRIPE_WEBHOOK_SECRET');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        Stripe::setApiKey(env('STRIPE_SECRET'));

        switch ($event->type) {
            case 'checkout.session.completed':
                $session = $event->data->object;

                $userId = $session->metadata->utilisateur_id ?? null;
                $customerId = $session->customer ?? null;
                $subscriptionId = $session->subscription ?? null;
                $priceId = $session->metadata->price_id ?? null;

                if ($userId && $subscriptionId && $customerId && $priceId) {
                    $subscription = Subscription::retrieve($subscriptionId);
                    $expireAt = Carbon::createFromTimestamp($subscription->current_period_end);

                    $abonnementId = null;
                    $abonnements = Abonnement::all();

                    foreach ($abonnements as $abonnement) {
                        if (($abonnement['stripe_price_id'] ?? null) === $priceId) {
                            $abonnementId = $abonnement['id'];
                        }
                    }

                    Utilisateur::update($userId, [
                        'subscription_id' => $subscriptionId,
                        'customer_id' => $customerId,
                        'expire_le' => $expireAt->toDateTimeString(),
                        'est_actif' => true,
                        'abonnement' => $abonnementId
                    ]);

                    Log::info("✅ Abonnement créé pour $userId, $abonnementId jusqu'au $expireAt");
                }
                break;

            case 'invoice.paid':
                Log::debug('📥 invoice.paid reçu', (array) $event->data->object);
                $lines = $event->data->object->lines->data ?? [];
                $subscription = $lines[0]->parent['subscription_item_details']['subscription'] ?? null;

                if ($subscription) {
                    try {
                        $subscriptionData = Subscription::retrieve($subscription);
                        $expireAt = Carbon::createFromTimestamp($subscriptionData->current_period_end);

                        $user = Utilisateur::where('subscription_id', '==', $subscription)->first();
                        if ($user) {
                            Utilisateur::update($user['id'], [
                                'expire_le' => $expireAt->toDateTimeString(),
                                'est_actif' => true,
                            ]);
                            Log::info("✅ Paiement reçu pour user {$user['id']} - prolongé jusqu'à $expireAt");
                        } else {
                            Log::warning("⚠️ invoice.paid → Aucun utilisateur trouvé pour subscription_id : $subscription");
                        }
                        $invoiceId = $event->data->object->id ?? null;

                        if ($invoiceId) {
                            try {
                                $invoice = \Stripe\Invoice::retrieve($invoiceId);

                                $pdfUrl = $invoice->invoice_pdf;
                                $hostedUrl = $invoice->hosted_invoice_url;

                                Log::info("🧾 Facture Stripe pour l'utilisateur {$user['id']} :");
                                Log::info("📄 PDF direct : $pdfUrl");
                                Log::info("🌐 Page Stripe (téléchargement facture + reçu) : $hostedUrl");
                            } catch (\Exception $e) {
                                Log::error("❌ Erreur lors de la récupération de la facture $invoiceId : " . $e->getMessage());
                            }
                        }


                    } catch (\Exception $e) {
                        Log::error("❌ invoice.paid ERROR : " . $e->getMessage());
                    }
                } else {
                    Log::warning('⚠️ invoice.paid → subscription_id manquant dans l’event');
                }
                break;

            case 'invoice.payment_failed':
                $subscription = $event->data->object->lines->data[0]->parent->subscription_item_details->subscription;
                if ($subscription) {
                    $user = Utilisateur::where('subscription_id', '==', $subscription)->first();

                    if ($user) {
                        Log::warning("⚠️ Paiement échoué pour user {$user['id']} - abonnement toujours actif jusqu'à {$user['expire_le']}");
                        // Optionnel : envoie un email ou affiche un message dans le front
                    } else {
                        Log::warning("⚠️ Paiement échoué mais aucun user lié à $subscription");
                    }
                }
                break;

            case 'customer.subscription.deleted':
                $subscriptionId = $event->data->object->id ?? null;

                if ($subscriptionId) {
                    $user = Utilisateur::where('subscription_id', '==', $subscriptionId)->first();
                    if ($user) {
                        Utilisateur::update($user['id'], ['est_actif' => false]);
                        Log::warning("❌ Abonnement supprimé pour user {$user['id']} - accès coupé après {$user['expire_le']}");
                    } else {
                        Log::warning("❌ Subscription deleted mais aucun user trouvé pour $subscriptionId");
                    }
                }
                break;
        }

        return response()->json(['status' => 'webhook reçu']);
    }


}
