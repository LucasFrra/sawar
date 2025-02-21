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
        Log::info('Début de l\'inscription.');
    
        $request->validate([
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:utilisateurs,email',
            'mot_de_passe' => 'required|string|min:8',
            'nom_entreprise' => 'nullable|string|max:255',
            'logo_entreprise' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            'terms' => 'accepted'
        ]);
    
        Log::info('Validation réussie.');
    
        // Vérifier si l'utilisateur existe déjà
        $existingUser = User::where('email', '=', $request->email);

        if (!empty($existingUser)) {
            return back()->withErrors(['email' => 'Cet email est déjà utilisé.']);
        }
               
       
       // Générer un code à 6 chiffres
       $verificationCode = random_int(100000, 999999);
       Log::info('Code de vérification généré : ' . $verificationCode);
       
       // Gérer l'upload du logo
       $logoUrl = null;
       if ($request->hasFile('logo_entreprise')) {
           $logoPath = $request->file('logo_entreprise')->store('logos', 'public');
           $logoUrl = asset('storage/' . $logoPath);
           Log::info('Logo uploadé : ' . $logoUrl);
        }
        
        // Essayer d'insérer l'utilisateur dans Firestore
        try {
            $userId = User::create([
                'prenom' => $request->prenom,
                'nom' => $request->nom,
                'email' => $request->email,
                'mot_de_passe' => Hash::make($request->mot_de_passe),
                'nom_entreprise' => $request->nom_entreprise,
                'logo_entreprise' => $logoUrl,
                'is_verified' => false,
                'verification_code' => $verificationCode,
                'created_at' => now(),
            ]);
    
            Log::info('Utilisateur créé avec ID : ' . $userId);
        } catch (\Exception $e) {
            Log::error('Erreur lors de la création de l\'utilisateur : ' . $e->getMessage());
            return back()->withErrors(['error' => 'Erreur lors de l\'inscription.']);
        }
    
        // Stocker l'email en session
        session(['verification_email' => $request->email]);
    
        // Envoyer l'email
        try {
            Mail::send('emails.verification_code', ['code' => $verificationCode], function ($message) use ($request) {
                $message->to($request->email)
                    ->subject('Votre code de vérification');
            });
    
            Log::info('Email envoyé à : ' . $request->email);
        } catch (\Exception $e) {
            Log::error('Erreur lors de l\'envoi de l\'email : ' . $e->getMessage());
            return back()->withErrors(['error' => 'Erreur lors de l\'envoi du mail de vérification.']);
        }
    
        Log::info('Redirection vers la vérification du code.');
        return redirect()->route('verify.code');
    }

}
