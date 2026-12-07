<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Einfache Text-Mail mit Betreff, Überschrift, Absätzen und optionalem Link-Knopf. */
class SimpleMail extends Mailable
{
    /** @param list<string> $lines */
    public function __construct(public string $mailSubject, public string $heading, public array $lines, public ?string $actionLabel = null, public ?string $actionUrl = null, public ?string $replyAddress = null)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mailSubject, replyTo: $this->replyAddress ? [$this->replyAddress] : []);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.simple');
    }
}
