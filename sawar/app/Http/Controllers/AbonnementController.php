<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Mail;
use Carbon\Carbon;
use App\Models\Abonnement;

/**
 * Contrôleur pour la gestion des abonnements utilisateurs.
 */
class AbonnementController extends Controller
{
    /**
     * Souscrit l’utilisateur courant à un abonnement.
     * 
     * @param  Request $request Requête avec :
     *                          - email                (string)  courriel de contact
     *                          - types_abonnement_id  (string)  ID de l’offre choisie
     *                          - auto_renew           (bool)    renouvellement auto (optionnel)
     * @return JsonResponse     JSON succès/erreur + ID d’abonnement
     */
    public function subscribe(Request $request)
    {
        $userId            = session('id');
        $email             = $request->input('email');
        $subscriptionTypeId = $request->input('types_abonnement_id');
        $autoRenew         = $request->input('auto_renew', false);

        // Vérifs rapides
        if (!$userId || !$email || !isset($subscriptionTypeId)) {
            return response()->json(['success' => false, 'message' => 'Données manquantes.'], 400);
        }

        // Vérifier si l'utilisateur a déjà un abonnement actif
        $existingSubscription = Abonnement::where('user_id', '==', $userId)
                                            ->where('est_actif', '==', true)
                                            ->getResults();

        if ($existingSubscription) {
            return response()->json(['success' => false, 'message' => 'Vous avez déjà un abonnement actif.'], 400);
        }

        // Créer un nouvel abonnement
        $subscriptionData = [
            'user_id'            => $userId,
            'types_abonnement_id'=> $subscriptionTypeId,
            'est_actif'          => true,
            'date_debut'         => Carbon::now()->toDateString(),
            'date_fin'           => Carbon::now()->addMonth()->toDateString(),
            'auto_renew'         => $autoRenew,
        ];

        $subscriptionId = Abonnement::create($subscriptionData);

        // Envoyer l'email de confirmation
        Mail::raw(
            "Merci pour votre abonnement (ID: $subscriptionTypeId) !\nVotre abonnement est valide jusqu'au " .
            Carbon::now()->addMonth()->format('d/m/Y'),
            function ($message) use ($email) {
                $message->to($email)->subject('Confirmation d’abonnement');
            }
        );

        return response()->json([
            'success'         => true,
            'message'         => 'Abonnement réussi.',
            'subscription_id' => $subscriptionId,
        ], 201);
    }

    /**
     * Résilie l’abonnement actif de l’utilisateur.
     * 
     * @return JsonResponse     JSON succès/erreur
     */
    public function unsubscribe()
    {
        $userId = session('id');

        if (!$userId) {
            return response()->json(['success' => false, 'message' => 'Utilisateur non spécifié.'], 400);
        }

        $subscription = Abonnement::where('user_id', '==', $userId)
                                    ->where('est_actif', '==', true)
                                    ->first();

        if (!$subscription) {
            return response()->json(['success' => false, 'message' => 'Aucun abonnement actif trouvé.'], 404);
        }

        // Désactiver l'abonnement
        Abonnement::update($subscription['id'], ['est_actif' => false, 'auto_renew' => false]);

        return response()->json(['success' => true, 'message' => 'Abonnement annulé.']);
    }

    /**
     * Affiche la page des offres d’abonnement.
     *
     * @return \Illuminate\Contracts\View\View Vue Blade avec
     *         - $abonnements (array) offres filtrées
     *         - $user        (array) infos utilisateur
     */
    public function showAbonnement()
    {
        $sessionUser = session('user');

        $user = [
            'id'              => $sessionUser['id'],
            'prenom'          => $sessionUser['prenom'],
            'nom'             => $sessionUser['nom'],
            'url_image'       => $sessionUser['url_image'],
            'email'           => $sessionUser['email'],
            'abonnement'      => $sessionUser['abonnement']               ?? '',
            'nom_entreprise'  => $sessionUser['organisation']['nom']      ?? '',
            'logo_entreprise' => $sessionUser['organisation']['url_logo'] ?? '',
        ];
        // Exemple : uniquement abonnements mensuels payants ≠ « Invité »
        $abonnements = Abonnement::where('periode', '=', 'mensuel')
                                 ->getResults();

        $abonnements = array_filter($abonnements, function ($abonnement) {
            return $abonnement['type'] !== 'Invité' && $abonnement['tarif'] > 0;
        });

        return view('pages.users.abonnement', compact('abonnements', 'user'));
    }
}
