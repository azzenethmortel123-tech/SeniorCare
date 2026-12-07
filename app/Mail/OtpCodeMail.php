<?php

namespace App\Mail;

use App\Services\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;

/** A one-time code (OTP). Sent right away (not queued): the person is waiting for it. */
class OtpCodeMail extends Mailable
{
    use Queueable;

    /** Marks a security email, which is sent even when email notices are turned off. */
    public const HEADER = 'X-OSCA-Security-Code';

    public function __construct(
        public string $code,
        public string $purpose,
        public string $name = '',
    ) {
    }

    private function vars(): array
    {
        return ['name' => $this->name !== '' ? $this->name : 'po', 'purpose' => $this->purpose];
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: EmailTemplates::text('otp_code', 'subject', $this->vars()));
    }

    public function headers(): Headers
    {
        return new Headers(text: [self::HEADER => '1']);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.otp-code', with: ['vars' => $this->vars()]);
    }
}
