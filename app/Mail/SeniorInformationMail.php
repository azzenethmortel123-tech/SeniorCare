<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SeniorInformationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $firstName,
        public string $title,
        public string $body,
        public array $details = [],
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'OSCA SeniorCare - ' . $this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.senior-information',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
