<?php

namespace App\Mail;

use App\Models\Senior;
use App\Services\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** One-time code for claiming an existing OSCA record as a portal account. */
class SeniorClaimVerificationCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Senior $senior,
        public string $code,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailTemplates::text('claim_code', 'subject', ['name' => $this->senior->first_name]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.senior-claim-verification-code',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
