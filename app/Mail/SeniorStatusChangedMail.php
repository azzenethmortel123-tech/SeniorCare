<?php

namespace App\Mail;

use App\Models\Senior;
use App\Services\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SeniorStatusChangedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Senior $senior,
        public string $newStatus,
        public ?string $reason = null,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailTemplates::text(
                match ($this->newStatus) { 'Interview' => 'status_interview', 'Approved' => 'status_approved', 'Returned' => 'status_returned', default => 'status_rejected' },
                'subject',
                ['name' => $this->senior->first_name, 'status' => $this->newStatus]
            ),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.senior-status-changed',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
