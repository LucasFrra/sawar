<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable pour envoyer un mail de bienvenue lors de la création d'un compte utilisateur.
 */
class UserCreationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Données à transmettre à la vue du mail.
     *
     * @var array
     */
    public $data;

    /**
     * Crée une nouvelle instance du mail.
     *
     * @param array $data Données du nouvel utilisateur (nom, lien, etc.)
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
            ->subject('Bienvenue l\'application Sawar')
            ->view('emails.new_account')
            ->with(['data' => $this->data]);
    }
}
