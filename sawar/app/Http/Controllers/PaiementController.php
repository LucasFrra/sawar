<?php

namespace App\Http\Controllers;

use App\Models\Utilisateur;
use App\Models\Abonnement;
use App\Models\Paiement;
use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Exception\SignatureVerificationException;
use Stripe\Subscription;
use Stripe\Checkout\Session;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Carbon\Carbon;

/**
 * Gère les paiements et abonnements via Stripe.
 */
class PaiementController extends Controller
{
    /**
     * Crée une session de paiement Stripe pour s'abonner.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function subscribe(Request $request)
    {
        $priceId = $request->input('price_id');
        $userId = session('user.id');

        if (!$userId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        if (!$priceId) {
            return response()->json(['error' => 'Price ID manquant'], 400);
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        $user = Utilisateur::find($userId);
        if (!$user) {
            return response()->json(['error' => 'Utilisateur introuvable'], 404);
        }

        $abonnement = Abonnement::where('stripe_price_id', '=', $priceId)->first();
        if ($abonnement) {
            Utilisateur::update($userId, ['abonnement' => $abonnement['id']]);
            session()->put('user.abonnement', $abonnement['id']);
        }

        // L’utilisateur a déjà un abonnement actif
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
                Log::warning("Erreur récupération subscription : " . $e->getMessage());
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
                'success_url' => config('services.app_url') . '/paiement/success?session_id={CHECKOUT_SESSION_ID}',
                'cancel_url' => config('services.app_url') . '/paiement/cancel?session_id={CHECKOUT_SESSION_ID}',
                'customer_email' => $user['email'],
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

    /**
     * Résilie l’abonnement Stripe de l’utilisateur courant.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function unsubscribe()
    {
        /*----------------- 1. Auth -----------------*/
        /** @var string|null $userId ID Firestore stocké en session */
        $userId = session('user_id');
        if (!$userId) {
            return response()->json(['error' => 'Unauthenticated'], 401);
        }

        /*----------------- 2. User ------------------*/
        $user = Utilisateur::find($userId);
        if (!$user || empty($user['subscription_id'])) {
            return response()->json(['error' => 'Aucun abonnement actif'], 404);
        }

        /*---------------- 3. Stripe -----------------*/
        \Stripe\Stripe::setApiKey(config('services.stripe.secret'));

        try {
            // Fin de période (mets cancel_at=time() si tu veux couper cash)
            $sub = \Stripe\Subscription::update($user['subscription_id'], [
                'cancel_at_period_end' => true,
            ]);

            $expireAt = \Carbon\Carbon::createFromTimestamp(
                $sub->current_period_end ?? time()
            )->toDateTimeString();

            /*------------- 4. Firestore --------------*/
            Utilisateur::update($userId, [
                'subscription_id' => null,
                'customer_id'     => null,
                'abonnement'      => '',
                'est_actif'       => false,
                'expire_le'       => $expireAt,
            ]);

            /*------------- 5. Session ----------------*/
            session()->forget('user.abonnement');
            session()->put('user.est_actif', false);

            return response()->json([
                'status'    => 'Abonnement résilié',
                'expire_le' => $expireAt,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Unsubscribe error: '.$e->getMessage());
            return response()->json(['error' => 'Erreur résiliation'], 500);
        }
    }

    /**
     * Gère les webhooks Stripe (paiement réussi, échec, annulation, etc.).
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
        $endpointSecret = config('services.stripe.webhook_secret');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $endpointSecret);
        } catch (\UnexpectedValueException $e) {
            return response()->json(['error' => 'Invalid payload'], 400);
        } catch (SignatureVerificationException $e) {
            return response()->json(['error' => 'Invalid signature'], 400);
        }

        Stripe::setApiKey(config('services.stripe.secret'));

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
                    ]);
                }
                break;

            case 'invoice.paid':
                $lines = $event->data->object->lines->data ?? [];
                $subscription = $lines[0]->parent['subscription_item_details']['subscription'] ?? null;

                if ($subscription) {
                    try {
                        $subscriptionData = Subscription::retrieve($subscription);
                        $expireAt = Carbon::createFromTimestamp($subscriptionData->current_period_end);

                        $user = Utilisateur::where('subscription_id', '==', $subscription)->first();
                        if ($user) {
                            $invoiceId = $event->data->object->id ?? null;

                            if ($invoiceId) {
                                try {
                                    $invoice = \Stripe\Invoice::retrieve($invoiceId);

                                    Paiement::create([
                                        'organisation_id' => session('user.organisation.id'),
                                        'utilisateur_id' => $user['id'],
                                        'subscription_id' => $subscription,
                                        'invoice_id' => $invoice->id,
                                        'stripe_payment_intent_id' => $invoice->payment_intent ?? null,
                                        'somme' => $invoice->amount_paid,
                                        'monnaie' => $invoice->currency,
                                        'status' => $invoice->status,
                                        'paid_at' => Carbon::createFromTimestamp($invoice->status_transitions->paid_at),
                                        'invoice_pdf_url' => $invoice->invoice_pdf,
                                        'hosted_invoice_url' => $invoice->hosted_invoice_url,
                                        'mode' => 'subscription',
                                    ]);

                                    $priceId = $invoice->lines->data[0]->price->id ?? null;
                                    $abonnementId = null;
                                    $abonnements = Abonnement::all();

                                    foreach ($abonnements as $abonnement) {
                                        if (($abonnement['stripe_price_id'] ?? null) === $priceId) {
                                            $abonnementId = $abonnement['id'];
                                        }
                                    }
                                    Utilisateur::update($user['id'], [
                                        'expire_le' => $expireAt->toDateTimeString(),
                                        'est_actif' => true,
                                        'abonnement' => $abonnementId,
                                    ]);
                                } catch (\Exception $e) {
                                    Log::error("Erreur lors de la récupération de la facture $invoiceId : " . $e->getMessage());
                                }
                            }
                        } else {
                            Log::warning("invoice.paid → Aucun utilisateur trouvé pour subscription_id : $subscription");
                        }
                    } catch (\Exception $e) {
                        Log::error("invoice.paid ERROR : " . $e->getMessage());
                    }
                } else {
                    Log::warning('invoice.paid → subscription_id manquant dans l’event');
                }
                break;

            case 'invoice.payment_failed':
                $subscription = $event->data->object->lines->data[0]->parent->subscription_item_details->subscription;
                if ($subscription) {
                    $user = Utilisateur::where('subscription_id', '==', $subscription)->first();
                    if ($user) {
                        $invoiceId = $event->data->object->id ?? null;

                        if ($invoiceId) {
                            try {
                                $invoice = \Stripe\Invoice::retrieve($invoiceId);
                                Paiement::create([
                                    'organisation_id' => session('user.organisation.id'),
                                    'utilisateur_id' => $user['id'],
                                    'subscription_id' => $subscription,
                                    'invoice_id' => $invoice->id,
                                    'stripe_payment_intent_id' => $invoice->payment_intent ?? null,
                                    'somme' => $invoice->amount_due,
                                    'monnaie' => $invoice->currency,
                                    'status' => 'failed',
                                    'paid_at' => now(),
                                    'invoice_pdf_url' => $invoice->invoice_pdf,
                                    'hosted_invoice_url' => $invoice->hosted_invoice_url,
                                    'mode' => 'subscription',
                                ]);
                                Log::warning("Paiement échoué pour user {$user['id']} - abonnement toujours actif jusqu'à {$user['expire_le']}");

                            } catch (\Exception $e) {
                                Log::error("Erreur lors de la récupération de la facture $invoiceId : " . $e->getMessage());
                            }
                        } else {
                            Log::warning("invoice.payment_failed → invoice_id manquant dans l’event");
                        }
                    } else {
                        Log::warning("Paiement échoué mais aucun user lié à $subscription");
                    }
                }
                break;

            case 'customer.subscription.deleted':
                $subscriptionId = $event->data->object->id ?? null;
                if ($subscriptionId) {
                    $user = Utilisateur::where('subscription_id', '==', $subscriptionId)->first();
                    if ($user) {
                        Utilisateur::update($user['id'], [
                            'subscription_id' => null,
                            'customer_id' => null,
                            'expire_le' => null,
                            'est_actif' => false,
                        ]);
                        Log::warning("Abonnement supprimé pour user {$user['id']} - accès coupé après {$user['expire_le']}");
                    } else {
                        Log::warning("Subscription deleted mais aucun user trouvé pour $subscriptionId");
                    }
                }
                break;
        }

        return response()->json(['status' => 'webhook reçu']);
    }

    /**
     * Affiche la page d'annulation de paiement.
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function cancel(Request $request)
    {
        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            abort(403, 'Session ID manqudashboardant');
        }

        try {
            Stripe::setApiKey(config('services.stripe.secret'));

            return view('pages.payment.cancel');
        } catch (\Exception $e) {
            Log::warning("Erreur lors de la récupération session cancel : " . $e->getMessage());
            abort(403, 'Session invalide');
        }
    }

    /**
     * Affiche la page de succès de paiement.
     *
     * @param Request $request
     * @return \Illuminate\Contracts\View\View|\Illuminate\Http\Response
     */
    public function success(Request $request)
    {
        $sessionId = $request->query('session_id');

        if (!$sessionId) {
            abort(403, 'Session invalide.');
        }

        try {
            Stripe::setApiKey(config('services.stripe.secret'));
            $session = Session::retrieve($sessionId, [
                'expand' => ['subscription.latest_invoice.payment_intent']
            ]);

            return view('pages.payment.success', [
                'email' => $session->customer_details->email ?? null,
                'amount_total' => number_format($session->amount_total / 100, 2),
                'currency' => strtoupper($session->currency),
            ]);
        } catch (\Exception $e) {
            Log::error('Erreur success paiement : ' . $e->getMessage());
            abort(403, 'Erreur lors de la vérification de session.');
        }
    }

    /**
     * Retourne les paiements effectués par l'utilisateur connecté.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function showPayment()
    {
        $userId = session('user.id');

        if (!$userId) {
            return response()->json(['error' => 'Utilisateur non connecté'], 401);
        }

        // Récupération des paiements
        $paiements = Paiement::getPaiementsParUtilisateur($userId);

        return response()->json($paiements);
    }
}
