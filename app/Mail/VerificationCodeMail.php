<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class VerificationCodeMail extends Mailable
{
    public function __construct(
        public readonly string $code,
        public readonly string $lang,
        public readonly int $minutes,
    ) {
        $this->locale($lang);
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: __('mail.verification.subject', [], $this->lang));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.verification');
    }
}