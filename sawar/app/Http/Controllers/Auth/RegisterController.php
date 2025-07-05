<?php

namespace App\Http\Controllers\Auth;

use App\Models\Organisation;
use App\Models\Utilisateur;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

/**
 * Contrôleur pour l'inscription des utilisateurs.
 * Gère la création de compte, la validation SIRET, et l'envoi d'emails de vérification.
 */
class RegisterController extends Controller
{
    /**
     * Affiche le formulaire d'inscription.
     *
     * @return \Illuminate\View\View
     */
    public function showRegistrationForm()
    {
        return view('pages.auth.register');
    }

    /**
     * Gère la soumission du formulaire d'inscription.
     * Valide les champs, vérifie le SIRET, crée les entrées utilisateur et organisation,
     * envoie le mail avec le code de vérification.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse|null
     */
    public function register(Request $request)
    {
        $request->validate([
            'prenom' => 'required|string|max:255',
            'nom' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            'nom_entreprise' => 'required|string|max:255',
            'adresse' => 'required|string|max:255',
            'code_postal' => 'required|string|max:10',
            'ville' => 'required|string|max:255',
            'siret' => 'required|string|digits:14',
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

        // SIRET Validation using INSEE API
        $apiKey = config('services.sirene.api_key');
        if (!$apiKey) {
            Log::error('API_SIRENE_KEY not found in .env file.');
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur de configuration du serveur pour la validation SIRET.'
                ]);
            }
            return back()->withErrors(['siret' => 'Erreur de configuration du serveur.']);
        }

        try {
            $siretApiResponse = Http::withHeaders([
                'X-INSEE-Api-Key-Integration' =>  $apiKey,
            ])->get('https://api.insee.fr/api-sirene/3.11/siret/' . $request->siret);

            if (!$siretApiResponse->successful() || !isset($siretApiResponse->json()['etablissement'])) {
                Log::warning('SIRET validation failed for: ' . $request->siret . '. API Response: ' . $siretApiResponse->body());
                if ($request->ajax()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Le numéro SIRET fourni est invalide ou n\'a pas été trouvé.'
                    ]);
                }
                return back()->withErrors(['siret' => 'Le numéro SIRET fourni est invalide ou n\'a pas été trouvé.'])->withInput();
            }
            Log::info('SIRET validation successful for: ' . $request->siret);

        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('SIRET API request error: ' . $e->getMessage());
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Erreur lors de la communication avec le service de validation SIRET.'
                ]);
            }
            return back()->withErrors(['siret' => 'Erreur de communication avec le service de validation SIRET.']);
        }

        $verificationCode = random_int(100000, 999999);
        Log::info('Code de vérification généré : ' . $verificationCode);

        $logoUrl = 'https://storage.googleapis.com/sawar-grp14.firebasestorage.app/project_logos/d0e13af6-4448-4018-b290-0177a7bdb756.jpg';
        if ($request->hasFile('logo_entreprise')) {
            $logoPath = $request->file('logo_entreprise')->store('logos', 'public');
            $logoUrl = asset('storage/' . $logoPath);
            Log::info('Logo uploadé : ' . $logoUrl);
        }

        try {
            $OrgData = [
                'nom' => $request->nom_entreprise,
                'adresse' => $request->adresse,
                'cp' => $request->code_postal,
                'ville' => $request->ville,
                'siret' => $request->siret,
                'url_logo' => $logoUrl,
                'est_actif' => false,
            ];

            $org = Organisation::create($OrgData);

            $userData = [
                'prenom' => $request->prenom,
                'nom' => $request->nom,
                'email' => $request->email,
                'mot_de_passe' => Hash::make($request->mot_de_passe),
                'est_actif' => true,
                'abonnement' => "null",
                'role' => "3wOSwIwqTVfG5f3Rw5Gt",
                'organisation' => $org,
                'est_verifie' => false,
                'verification_code' => $verificationCode,
                'created_at' => now(),
                'url_image' => "https://storage.googleapis.com/sawar-grp14.firebasestorage.app/images/4cfafe45-8ee5-48f1-97fe-50d7ae4d1a73.png",
            ];

            Utilisateur::create($userData);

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

    /**
     * Vérifie un numéro SIRET via l'API INSEE.
     *
     * @param Request $request Requête contenant un SIRET
     * @return \Illuminate\Http\JsonResponse
     */
    public function checkSiret(Request $request)
    {
        $request->validate(['siret' => 'required|string|digits:14']);

        $apiKey = config('services.sirene.api_key');
        if (!$apiKey) {
            Log::error('API_SIRENE_KEY not found in .env file.');
            return response()->json(['success' => false, 'message' => 'Erreur de configuration du serveur.'], 500);
        }

        try {
            $siret = $request->siret;
            $siretApiResponse = Http::withHeaders([
                'X-INSEE-Api-Key-Integration' =>  $apiKey,
            ])->get('https://api.insee.fr/api-sirene/3.11/siret/' . $siret);

            if (!$siretApiResponse->successful() || !isset($siretApiResponse->json()['etablissement'])) {
                Log::warning('SIRET check failed for: ' . $siret . '. API Response: ' . $siretApiResponse->body());
                return response()->json(['success' => false, 'message' => 'Le numéro SIRET fourni est invalide ou n\'a pas été trouvé.']);
            }

            $etablissement = $siretApiResponse->json()['etablissement'];
            $uniteLegale = $etablissement['uniteLegale'] ?? [];
            $adresse = $etablissement['adresseEtablissement'] ?? [];

            // Build company name robustly
            $companyName = $uniteLegale['denominationUniteLegale'] ?? null;
            if (!$companyName) {
                $nameParts = array_filter([
                    $uniteLegale['prenom1UniteLegale'] ?? null,
                    $uniteLegale['nomUniteLegale'] ?? null
                ]);
                $companyName = implode(' ', $nameParts);
            }

            // Build address robustly
            $addressParts = array_filter([
                $adresse['numeroVoieEtablissement'] ?? null,
                $adresse['typeVoieEtablissement'] ?? null,
                $adresse['libelleVoieEtablissement'] ?? null
            ]);
            $fullAddress = implode(' ', $addressParts);

            $data = [
                'nom_entreprise' => $companyName,
                'adresse' => $fullAddress,
                'code_postal' => $adresse['codePostalEtablissement'] ?? '',
                'ville' => $adresse['libelleCommuneEtablissement'] ?? '',
            ];

            return response()->json(['success' => true, 'data' => $data]);

        } catch (\Illuminate\Http\Client\RequestException $e) {
            Log::error('SIRET API request error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Erreur lors de la communication avec le service de validation SIRET.'], 500);
        }
    }
}
