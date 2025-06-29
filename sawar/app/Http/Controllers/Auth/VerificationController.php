<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Google\Cloud\Firestore\FieldValue;
use App\Models\Utilisateur;

/**
 * Contrôleur gérant la vérification des comptes utilisateurs via un code.
 */
class VerificationController extends Controller
{
    /**
     * Affiche la page de saisie du code de vérification.
     *
     * @param Request $request Requête entrante (peut contenir un email)
     * @return \Illuminate\Http\RedirectResponse|\Illuminate\View\View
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

    /**
     * Vérifie le code soumis par l'utilisateur.
     *
     * @param Request $request Requête contenant le code à valider
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function verifyCode(Request $request)
    {
        $request->validate([
            'code' => 'required|numeric|digits:6'
        ]);

        $email = session('verification_email');

        if (!$email) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session expirée, veuillez vous reconnecter.',
                ]);
            }
            return redirect()->route('login')->withErrors(['error' => 'Session expirée, veuillez vous reconnecter.']);
        }

        $user = Utilisateur::where('email', '=', $email)->first();

        if (empty($user)) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun compte trouvé.',
                ]);
            }
            return redirect()->route('login')->withErrors(['error' => 'Aucun compte trouvé.']);
        }

        if ($user['verification_code'] != $request->code) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Code incorrect.',
                ]);
            }
            return back()->withErrors(['code' => 'Code incorrect.']);
        }

        Utilisateur::update($user['id'], [
            'est_verifie' => true,
            'verification_code' => FieldValue::deleteField(),
        ]);

        session()->forget('verification_email');

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Votre compte a été activé avec succès.',
                'redirect' => route('login'),
            ]);
        }

        return redirect()->route('login')->with('message', 'Votre compte a été activé avec succès.');
    }

    /**
     * Réenvoie un nouveau code de vérification à l'utilisateur.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
     */
    public function resendCode(Request $request)
    {
        $email = session('verification_email');
    
        if (!$email) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Session expirée, veuillez vous reconnecter.',
                ]);
            }
    
            return redirect()->route('login')->withErrors(['error' => 'Session expirée, veuillez vous reconnecter.']);
        }
    
        $user = Utilisateur::where('email', '=', $email)->first();
    
        if (empty($user)) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aucun compte trouvé avec cet email.',
                ]);
            }
    
            return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.']);
        }
    
        $newCode = random_int(100000, 999999);
    
        Utilisateur::update($user['id'], ['verification_code' => $newCode]);
    
        Mail::send('emails.verification_code', ['code' => $newCode], function ($message) use ($email) {
            $message->to($email)
                ->subject('Votre nouveau code de vérification');
        });
    
        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Un nouveau code vous a été envoyé par email.',
            ]);
        }
    
        return back()->with('message', 'Un nouveau code vous a été envoyé.');
    }
}
