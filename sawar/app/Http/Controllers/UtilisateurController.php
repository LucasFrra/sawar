<?php

namespace App\Http\Controllers;

use App\Models\Abonnement;
use App\Models\Utilisateur;

class UtilisateurController extends BaseController
{
    protected string $model = Utilisateur::class;

    public function getCurrentSubscription() {
        $subscriptionId = session('user')['abonnement'];

        $subscription = Abonnement::getAbonnementAvecDernierPaiement($subscriptionId);

        if(!$subscription) {
            return response()->json(['success' => false, 'message' => 'Aucun abonnement trouvé.'], 400);
        }

        return response()->json($subscription);
    }

    public function getCurrentCompanyUsers() {
        $userId = session('user_id');

        $users = Utilisateur::getOtherUsersInSameOrganisation($userId);

        return response()->json($users);
    }

    public function getCurrentInfos() {
        
        $data = [
            "organisation_image" => session('user')['organisation']['url_logo'],
            "organisation_name" => session('user')['organisation']['nom'],
            "count_projects" => Utilisateur::countUserProjects(session('user_id'))
        ];
        return response()->json($data);

    }    

    public function getProjectUsers($projectId) {
        $userId = session('user_id');

        $users = Utilisateur::getUsersByProject($projectId, $userId);

        return response()->json($users);
    }
}
