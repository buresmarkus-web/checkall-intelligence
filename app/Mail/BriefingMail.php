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

        return new Envelope(subject: ($this->data['sample'] ? '[Muster] ' : '').'Ihr Wochenbriefing KW '.$this->data['week'].' – CHECKALL Intelligence', replyTo: $reply ? [$reply] : []);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.briefing');
    }
}
