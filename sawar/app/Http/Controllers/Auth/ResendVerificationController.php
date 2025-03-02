<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Models\Utilisateur;

class ResendVerificationController extends Controller
{
    /**
     * Renvoyer un email de vérification
     */
    public function resend(Request $request)
    {
        $users = Utilisateur::where('email', '=', $request->email);

        if (empty($users)) {
            return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.']);
        }

        $user = $users[0];

        if ($user['is_verified']) {
            return back()->withErrors(['email' => 'Cet email est déjà vérifié.']);
        }

        $newToken = Str::random(40);
        Utilisateur::update($user['id'], ['verification_token' => $newToken]);

        Mail::send('emails.verify', ['token' => $newToken], function ($message) use ($request) {
            $message->to($request->email)
                ->subject('Nouveau mail de vérification');
        });

        return back()->with('message', 'Un nouveau mail de confirmation vous a été envoyé.');
    }
}
