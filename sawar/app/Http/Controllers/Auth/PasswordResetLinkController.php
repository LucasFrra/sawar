<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\ResetPasswordMail;
use App\Models\Utilisateur;
use App\Services\AuthenticationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class PasswordResetLinkController extends Controller
{

    public function create()
    {
        return view('pages.auth.forgot_password');
    }

    public function store(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // Check if email is linked to a user
        $users = Utilisateur::where('email', '=', $request->input('email'))->getResults();

        // If yes, send email with reset link
        if (!empty($users)) {
            $user = reset($users);
            $authenticationService = new AuthenticationService($user);

            // Create the URL with the token
            $data = [
                'url' => route('password.reset', [
                    'token' => $authenticationService->createToken('password_reset'),
                    'email' => $user['email'],
                    'redirect_to' => $redirect_to ?? url("/home"),
                ]),
            ];

            // Send email with the URL
            Mail::to($user['email'])->send(new ResetPasswordMail($data));

            return response()->json(['status' => 'success', 'message' => 'Un email de réinitialisation de mot de passe a été envoyé à votre adresse email.']);
        }

        // If no, return error message
        return response()->json(['status' => 'error', 'message' => 'Aucun utilisateur trouvé avec cette adresse email.']);
    }

}
