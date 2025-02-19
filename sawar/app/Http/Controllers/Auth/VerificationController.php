<?php
namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use Google\Cloud\Firestore\FieldValue;

class VerificationCoController extends Controller
{
    /**
     * Afficher la page de saisie du code
     */
    public function showVerifyCodeForm($email)
    {
        return view('pages.auth.verify_code', ['email' => $email]);
    }
    

    /**
     * Vérifier le code entré par l'utilisateur
     */
    public function verifyCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|numeric|digits:6'
        ]);

        $users = User::where('email', '=', $request->email);

        if (empty($users)) {
            return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.']);
        }

        $user = $users[0];

        if ($user['verification_code'] != $request->code) {
            return back()->withErrors(['code' => 'Code incorrect.']);
        }

        // Supprimer le code de validation et activer le compte
        User::update($user['id'], [
            'is_verified' => true,
            'verification_code' => FieldValue::deleteField(), // Supprimer le champ
        ]);

        return redirect()->route('login')->with('message', 'Votre compte a été activé.');
    }

    /**
     * Renvoyer un nouveau code de vérification
     */
    public function resendCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $users = User::where('email', '=', $request->email);

        if (empty($users)) {
            return back()->withErrors(['email' => 'Aucun compte trouvé avec cet email.']);
        }

        $user = $users[0];
        $newCode = random_int(100000, 999999);

        User::update($user['id'], ['verification_code' => $newCode]);

        Mail::send('emails.verification_code', ['code' => $newCode], function ($message) use ($request) {
            $message->to($request->email)
                ->subject('Votre nouveau code de vérification');
        });

        return back()->with('message', 'Un nouveau code vous a été envoyé.');
    }
}
