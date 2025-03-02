<?php

namespace App\Http\Controllers;

use App\Mail\contactMail;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function show()
    {
        return view('pages.contact');
    }

    public function sendEmail(Request $request)
    {
        $request->validate([
            'nom' => 'required',
            'prenom' => 'required',
            'email' => 'required|email',
            'societe' => 'required',
            'message' => 'required',
        ]);

        $data = $request->all();

        try {
            Mail::to(env('CONTACT_EMAIL'))->send(new ContactMail($data));
            return redirect()->route('contact.show')->with('success', 'Votre message a été envoyé avec succès!');
        } catch (Exception $e) {
            Log::error('Erreur lors de l\'envoi de l\'email: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Il y a eu un problème lors de l\'envoi de votre message. Veuillez réessayer plus tard.');
        }
    }
}
