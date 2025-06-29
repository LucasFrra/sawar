<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable pour l'envoi d'un lien de création de mot de passe.
 */
class PasswordSetupMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Utilisateur concerné par l'envoi.
     *
     * @var object
     */
    public $user;

    /**
     * URL de configuration du mot de passe.
     *
     * @var string
     */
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
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Créez votre mot de passe')
                    ->view('emails.password_setup');
    }
}
