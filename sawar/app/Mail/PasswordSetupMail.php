<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PasswordSetupMail extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $url;

    /**
     * Crée une nouvelle instance du mail.
     *
     * @param object $user Données utilisateur
     * @param string $url Lien de création de mot de passe
     */
    public function __construct($user, string $url)
    {
        $this->user = $user;
        $this->url = $url;
    }

    /**
     * Construit le contenu du mail.
     */
    public function build()
    {
        return $this->subject('Créez votre mot de passe')
                    ->view('emails.password_setup');
    }
}
