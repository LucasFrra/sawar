<?php

namespace App\Http\Controllers;

use App\Mail\ContactMail;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Class ContactController
 *
 * Gère l'affichage de la page de contact et l'envoi de mails via formulaire.
 *
 * @package App\Http\Controllers
 */
class ContactController extends Controller
{
    /**
     * Affiche la page de contact (formulaire).
     *
     * @return \Illuminate\View\View Vue du formulaire de contact
     */
    public function show()
    {
        return view('pages.contact');
    }

    /**
     * Envoie un email à partir du formulaire de contact.
     *
     * @param  Request $request Données du formulaire (nom, email, message, etc.)
     * @return \Illuminate\Http\RedirectResponse Redirection avec message de succès ou d’erreur
     */
    public function sendEmail(Request $request)
    {
        // Validation des champs requis
        $request->validate([
            'nom'     => 'required',
            'prenom'  => 'required',
            'email'   => 'required|email',
            'societe' => 'required',
            'message' => 'required',
        ]);

        $data = $request->all();

        try {
            // Envoi de l'e-mail vers l'adresse définie dans .env
            Mail::to(env('CONTACT_EMAIL'))->send(new ContactMail($data));

            return redirect()
                ->route('contact.show')
                ->with('success', 'Votre message a été envoyé avec succès!');
        } catch (Exception $e) {
            Log::error('Erreur lors de l\'envoi de l\'email: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'Il y a eu un problème lors de l\'envoi de votre message. Veuillez réessayer plus tard.');
        }
    }
}
