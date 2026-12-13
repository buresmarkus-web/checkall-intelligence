<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Wochenbriefing (Aufbau siehe App\Support\WeeklyBriefing). */
class BriefingMail extends Mailable
{
    public function __construct(public array $data) {}

    public function envelope(): Envelope
    {
        $reply = SimpleMail::contactAddress();

        return new Envelope(subject: ($this->data['sample'] ? '[Muster] ' : '').\App\Support\Translator::text('Ihr Wochenbriefing KW '.$this->data['week'].' – CHECKALL Intelligence').(! empty($this->data['multi']) ? ' · '.$this->data['marketName'] : ''), replyTo: $reply ? [$reply] : []);
    }

    public function content(): Content
    {
        // Bei englischer Sprache des Empfängers wird die fertige Mail übersetzt (Speicher, ggf. KI).
        return new Content(htmlString: \App\Support\Translator::page(view('emails.briefing', ['data' => $this->data])->render()));
    }
}
