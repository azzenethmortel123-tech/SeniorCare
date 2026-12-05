<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Notices sent to many seniors at once (pension releases, announcements, ...). Queued, so the admin's page
 * returns right away; the cron worker (routes/console.php) sends them in the background.
 */
class SeniorInformationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** A busy mail server gets a few more tries, a minute apart. */
    public int $tries = 3;
    public int $backoff = 60;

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
