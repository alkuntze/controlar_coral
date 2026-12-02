<?php

namespace App\Mail;

use App\Models\Aviso;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Aviso do coral por e-mail, um por coralista (ninguém vê o endereço dos outros). */
class AvisoMail extends Mailable
{
    public function __construct(public Aviso $aviso, public string $nome) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->aviso->titulo);
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.aviso');
    }
}
