<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\Utilisateur;
use App\Services\AuthenticationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/**
 * Contrôleur gérant la demande de lien de réinitialisation de mot de passe.
 */
class PasswordResetLinkController extends Controller
{
    /**
     * Affiche le formulaire de demande de réinitialisation.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('pages.auth.forgot_password');
    }

    /**
     * Gère l'envoi du lien de réinitialisation de mot de passe.
     *
     * @param Request $request Requête contenant l'email de l'utilisateur
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $users = Utilisateur::where('email', '=', $request->input('email'))->getResults();

        if (!empty($users)) {
            $user = reset($users);
            $authenticationService = new AuthenticationService($user);

            $data = [
                'url' => route('password.reset', [
                    'token' => $authenticationService->createToken('password_reset'),
                    'email' => $user['email'],
                    'redirect_to' => $redirect_to ?? url("/home"),
                ]),
            ];

            Mail::to($user['email'])->send(new ResetPasswordMail($data));

            return response()->json([
                'status' => 'success',
                'message' => 'Un email de réinitialisation de mot de passe a été envoyé à votre adresse email.'
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Aucun utilisateur trouvé avec cette adresse email.'
        ]);
    }
}
