<?php

namespace App\Http\Controllers;

use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Models\Abonnement;


class SubscriptionController extends Controller
{
    /**
     * Permet à un utilisateur de s'abonner.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function subscribe(Request $request): JsonResponse
    {
        $userId = session('id');
        $email = $request->input('email');
        $subscriptionTypeId = $request->input('types_abonnement_id');
        $autoRenew = $request->input('auto_renew', false);

        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Données manquantes 1.'], 400);
        }
        if (!$email) {
            return response()->json(['success' => false, 'message' => 'Données manquantes 2.'], 400);
        }
        if (!isset($subscriptionTypeId)) {
            return response()->json(['success' => false, 'message' => 'Données manquantes 3.'], 400);
        }

        // Vérifier si l'utilisateur a déjà un abonnement actif
        $existingSubscription = Subscription::where('user_id', '==', $userId)
                                            ->where('est_actif', '==', true)
                                            ->getResults();

        if ($existingSubscription) {
            return response()->json(['success' => false, 'message' => 'Vous avez déjà un abonnement actif.'], 400);
        }

        // Créer un nouvel abonnement
        $subscriptionData = [
            'user_id' => $userId,
            'types_abonnement_id' => $subscriptionTypeId,
            'est_actif' => true,
            'date_debut' => Carbon::now()->toDateString(),
            'date_fin' => Carbon::now()->addMonth()->toDateString(), // Exemple : abonnement d'un mois
            'auto_renew' => $autoRenew
        ];

        $subscriptionId = Subscription::create($subscriptionData);

        // Envoyer l'email de confirmation
        Mail::raw("Merci pour votre abonnement (ID: $subscriptionTypeId) ! Votre abonnement est valide jusqu'au " . Carbon::now()->addMonth()->format('d/m/Y'), function ($message) use ($email) {
            $message->to($email)->subject('Confirmation d’abonnement');
        });

        return response()->json(['success' => true, 'message' => 'Abonnement réussi.', 'subscription_id' => $subscriptionId], 201);
    }

    /**
     * Permet à un utilisateur de se désabonner.
     * 
     * @param Request $request
     * @return JsonResponse
     */
    public function unsubscribe(Request $request): JsonResponse
    {
        $userId = session('id');

        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Utilisateur non spécifié.'], 400);
        }

        $subscription = Subscription::where('user_id', '==', $userId)
                                    ->where('est_actif', '==', true)
                                    ->first();

        if (!$subscription) {
            return response()->json(['success' => false, 'message' => 'Aucun abonnement actif trouvé.'], 404);
        }

        // Désactiver l'abonnement
        Subscription::update($subscription['id'], ['est_actif' => false, 'auto_renew' => false]);

        return response()->json(['success' => true, 'message' => 'Abonnement annulé.'], 200);
    }

    /**
     * Gère le renouvellement automatique des abonnements expirés.
     */
    public function renewSubscriptions()
    {
        $expiredSubscriptions = Subscription::where('est_actif', '==', true)
                                            ->where('date_fin', '<', Carbon::now()->toDateString())
                                            ->where('auto_renew', '==', true)
                                            ->getResults();

        foreach ($expiredSubscriptions as $subscription) {
            // Renouveler l'abonnement
            Subscription::update($subscription['id'], [
                'date_debut' => Carbon::now()->toDateString(),
                'date_fin' => Carbon::now()->addMonth()->toDateString()
            ]);

            // Envoyer un email de confirmation
            Mail::raw("Votre abonnement a été renouvelé avec succès ! Il est maintenant valide jusqu'au " . Carbon::now()->addMonth()->format('d/m/Y'), function ($message) use ($subscription) {
                $message->to($subscription['email'])->subject('Renouvellement d’abonnement');
            });
        }

        return response()->json(['success' => true, 'message' => 'Renouvellement des abonnements terminé.'], 200);
    }

    public function showAbonnement()
    {
        $user = session('user');
        $user = [
                'id' => $user['id'],
                'prenom' => $user['prenom'],
                'nom' => $user['nom'],
                'email' => $user['email'],
                'nom_entreprise' => $user['organisation']['nom'] ?? '',
                'logo_entreprise' => $user['organisation']['url_logo'] ?? ''
        ];

        $abonnements = Abonnement::all();

        $abonnements = Abonnement::where('periode','=', 'mensuel')->getResults();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return view('pages.users.abonnement', compact('abonnements', 'user'));
    }
}
