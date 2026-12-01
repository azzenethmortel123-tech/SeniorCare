<?php

namespace App\Mail;

use App\Models\Senior;
use App\Services\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SeniorTemporaryPasswordMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Senior $senior,
        public string $temporaryPassword,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailTemplates::text('temporary_password', 'subject', ['name' => $this->senior->first_name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.senior-temporary-password',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
