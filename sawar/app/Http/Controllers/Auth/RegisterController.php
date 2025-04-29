<?php

namespace App\Http\Controllers\Auth;

use App\Models\Utilisateur;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class RegisterController extends Controller
{
    /**
     * Affiche le formulaire d'inscription
     */
    public function showRegistrationForm()
    {
        return view('pages.auth.register');
    }

    /**
     * Gère l'inscription d'un nouvel utilisateur
     */
    public function register(Request $request)
    {
        $request->validate([
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'nom_entreprise' => 'required|string|max:255',
            'mot_de_passe' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/'
            ],
            'terms' => 'accepted'
        ]);

        $existingUser = Utilisateur::where('email', '=', $request->email)->first();

        if ($existingUser) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cet email est déjà utilisé.'
                ]);
            }
            return back()->withErrors(['email' => 'Cet email est déjà utilisé.']);
        }

        $verificationCode = random_int(100000, 999999);
        Log::info('Code de vérification généré : ' . $verificationCode);

        $logoUrl = null;
        if ($request->hasFile('logo_entreprise')) {
            $logoPath = $request->file('logo_entreprise')->store('logos', 'public');
            $logoUrl = asset('storage/' . $logoPath);
            Log::info('Logo uploadé : ' . $logoUrl);
        }

        // Add user to Firestore using FirestoreModel
        try {
            $userData = [
                'prenom' => $request->prenom,
                'nom' => $request->nom,
                'email' => $request->email,
                'mot_de_passe' => Hash::make($request->mot_de_passe),
                'est_actif' => true,
                'abonnement' => "null", // valeur par défaut
                'role' => "w4QTJ5T0nvJjOwPbvidy",       // valeur par défaut
                'organisation' => uniqid(), // génère un ID unique comme dans l'image
                'est_verifie' => false,
                'verification_code' => $verificationCode,
                'created_at' => now(),
                'url_image' => $logoUrl,
            ];

            $user = Utilisateur::create($userData);
            Log::info('Utilisateur créé : ' . $user);

        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de l\'utilisateur : ' . $e->getMessage());

            if ($request->ajax()) {
                Log::error('Erreur lors de l\'inscription : ' . $e->getMessage());
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'inscription. Veuillez réessayer.'
                ]);
            }

            return back()->withErrors(['error' => 'Erreur lors de l\'inscription.']);
        }

        session(['verification_email' => $request->email]);

        try {
            Mail::send('emails.verification_code', ['code' => $verificationCode], function ($message) use ($request) {
                $message->to($request->email)
                    ->subject('Votre code de vérification');
            });

        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de l\'email : ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de l\'envoi du mail de vérification.'
                ]);
            }

            return back()->withErrors(['error' => 'Erreur lors de l\'envoi du mail de vérification.']);
        }

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'redirect' => route('verify.code')
            ]);
        }
    }
}
