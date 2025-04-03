<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Utilisateur;
use App\Services\AuthenticationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use function PHPUnit\Framework\isEmpty;

class NewPasswordController extends Controller
{
    public function create($token)
    {
        $users = Utilisateur::where('authentication_token', '=', $token)->getResults();

        if (!empty($users)) {
            $user = reset($users);
            $authenticationService = new AuthenticationService($user);

            if ($user && $authenticationService->checkToken($token)) {
                return view('pages.auth.reset_password', ['token' => $token]);
            }
        }

        return redirect()->route('password.request')
            ->withErrors(['token' => 'Le lien de réinitialisation est invalide ou a expiré.']);
    }

    public function store(Request $request)
    {
        try {

            $request->validate([
                'token' => ['required'],
                'email' => ['required', 'email'],
                'password' => ['required', 'confirmed'],
            ]);

            // Retrieve the user associated with the provided token and email
            $users = Utilisateur::where('email', '=', $request->input('email'))->getResults();

            if (!empty($users)) {
                $user = reset($users);
                $authenticationService = new AuthenticationService($user);

                // Check if the user exists and the token is valid
                if ($user && $authenticationService->checkToken($request->input('token'))) {

                    // Update the user's password
                    Utilisateur::update($user['id'], [
                        'mot_de_passe' => bcrypt($request->input('password')),
                        'authentication_token' => null,
                        'authentication_token_generated_at' => null
                    ]);

                    // Return a JSON response indicating success
                    return response()->json([
                        'status' => 'success',
                        'message' => 'Votre mot de passe a été réinitialisé avec succès.',
                        'redirect' => route('login'),
                    ], 200);
                }
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Aucun utilisateur trouvé avec cette adresse email ou ce jeton.',
            ], 400);

        } catch (\Exception $e) {
            // Return a JSON response for any unexpected errors
            return response()->json([
                'status' => 'error',
                'message' => 'Une erreur inattendue s\'est produite. Veuillez réessayer plus tard.',
            ], 500);

        }
    }
}

