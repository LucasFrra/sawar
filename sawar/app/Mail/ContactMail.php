<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Classe Mailable pour gérer l'envoi d'un email de contact.
 */
class ContactMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Données du formulaire de contact.
     *
     * @var array
     */
    public $data;

    /**
     * Crée une nouvelle instance du message.
     *
     * @param array $data Données à injecter dans l'email
     */
    public function __construct($data)
    {
        $this->data = $data;
    }

    /**
     * Construit le contenu de l'email.
     *
     * @return $this
     */
    public function build()
    {
        return $this->from(config('mail.from.address'), config('mail.from.name'))
            ->subject('Email de contact')
            ->view('emails.contact')
            ->with(['data' => $this->data]);
    }
}
