<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Google\Cloud\Firestore\FieldValue;
use App\Models\Utilisateur;

class VerificationController extends Controller
{
    /**
     * Afficher la page de saisie du code
     */
    public function showVerifyCodeForm(Request $request)
    {
        if (session('verification_email')) {
            $email = session('verification_email');
        } else {
            session(['verification_email' =>  $request->query('email')]);
            $email = session('verification_email');
        }

        if (!$email) {
            return redirect()->route('login')->with('error', 'Aucune vérification en attente.');
        }

        return view('pages.auth.verify_code');
    }

    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|numeric|digits:6'
        ]);

        $email = session('verification_email');

        if (!$email) {
            return redirect()->route('login')->withErrors(['error' => 'Session expirée, veuillez vous reconnecter.']);
        }

        // Rechercher l'utilisateur
        $user = Utilisateur::where('email', '=', $email)->first();

        if (empty($user)) {
            return redirect()->route('login')->withErrors(['error' => 'Aucun compte trouvé.']);
        }

        if ($user['verification_code'] != $request->code) {
            return back()->withErrors(['code' => 'Code incorrect.']);
        }

        // Activer le compte et supprimer le code
        Utilisateur::update($user['id'], [
            'is_verified' => true,
            'verification_code' => FieldValue::deleteField(),
        ]);

        // Supprimer l'email de la session
        session()->forget('verification_email');

        return redirect()->route('login')->with('message', 'Votre compte a été activé avec succès.');
    }

    public function resendCode()
    {
        $email = session('verification_email');

        if (!$email) {
            return redirect()->route('login')->withErrors(['error' => 'Session expirée, veuillez vous reconnecter.']);
        }

        $user = Utilisateur::where('email', '=', $email)->first();

        if (empty($user)) {
            return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.']);
        }

        $newCode = random_int(100000, 999999);

        Utilisateur::update($user['id'], ['verification_code' => $newCode]);

        // Envoyer l'email avec le nouveau code
        Mail::send('emails.verification_code', ['code' => $newCode], function ($message) use ($email) {
            $message->to($email)
                ->subject('Votre nouveau code de vérification');
        });

        return back()->with('message', 'Un nouveau code vous a été envoyé.');
    }

}
