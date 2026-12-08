<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Einheitliche Mail im Stil der Plattform: Überschrift, Absätze, optional Angaben (Beschriftung → Wert), nummerierte Schritte,
 * Knopf mit Link und Schlusshinweis.
 */
class SimpleMail extends Mailable
{
    /**
     * @param  list<string>  $lines
     * @param  array<string,string>  $details  Beschriftung => Wert
     * @param  list<string>  $steps
     */
    public function __construct(
        public string $mailSubject, public string $heading, public array $lines,
        public ?string $actionLabel = null, public ?string $actionUrl = null, public ?string $replyAddress = null,
        public array $details = [], public array $steps = [], public ?string $stepsTitle = null, public ?string $note = null,
    ) {
    }

    /** Kontaktadresse für Rückfragen (FRESHRADAR_CONTACT_MAIL, sonst das Anfrage-Postfach); null, wenn keine eingerichtet ist. */
    public static function contactAddress(): ?string
    {
        return config('freshradar.access.contact') ?: (config('freshradar.access.notify_to') ?: null);
    }

    public function envelope(): Envelope
    {
        $reply = $this->replyAddress ?: static::contactAddress();   // Absender ist „noreply“ – Antworten gehen an die Kontaktadresse

        return new Envelope(subject: \App\Support\Translator::text($this->mailSubject), replyTo: $reply ? [$reply] : []);
    }

    public function content(): Content
    {
        return new Content(htmlString: \App\Support\Translator::page(view('emails.simple', ['heading' => $this->heading, 'lines' => $this->lines, 'actionLabel' => $this->actionLabel, 'actionUrl' => $this->actionUrl, 'details' => $this->details, 'steps' => $this->steps, 'stepsTitle' => $this->stepsTitle, 'note' => $this->note])->render()));
    }
}
