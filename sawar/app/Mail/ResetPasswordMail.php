<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable pour envoyer un lien de réinitialisation de mot de passe.
 */
class ResetPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Données à transmettre à la vue du mail.
     *
     * @var array
     */
    public $data;

    /**
     * Crée une nouvelle instance de mail.
     *
     * @param array $data Données nécessaires pour le mail (ex: lien)
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Construit le contenu du mail.
     *
     * @return $this
     */
    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject('Mot de passe oublié')
            ->view('emails.password')
            ->with(['data' => $this->data]);
    }
}
