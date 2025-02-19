<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use App\Models\User;
use Illuminate\Support\Facades\Log;


class RegisterController extends Controller
{
    public function showRegistrationForm()
    {
        return view('pages.auth.register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:utilisateurs,email',
            'mot_de_passe' => 'required|string|min:8',
            'id_role' => 'required|string',
            'terms' => 'accepted'
        ]);

        // Vérifier si l'utilisateur existe déjà
        $existingUser = User::where('email', '=', $request->email);
        if (!empty($existingUser)) {
            return back()->withErrors(['email' => 'Cet email est déjà utilisé.']);
        }

        // Générer un code à 6 chiffres
        $verificationCode = random_int(100000, 999999);

        // Insérer l'utilisateur en base Firestore avec le code
        $userId = User::create([
            'prenom' => $request->prenom,
            'nom' => $request->nom,
            'email' => $request->email,
            'mot_de_passe' => Hash::make($request->mot_de_passe),
            'is_verified' => false,
            'verification_code' => $verificationCode,
            'created_at' => now(),
        ]);

        // Envoyer l'email de validation
        Mail::send('emails.verification_code', ['code' => $verificationCode], function ($message) use ($request) {
            $message->to($request->email)
                ->subject('Votre code de vérification');
        });

        return redirect()->route('auth.verify_code', ['email' => $request->email]);

    }   

}
