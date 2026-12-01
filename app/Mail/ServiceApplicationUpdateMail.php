<?php

namespace App\Mail;

use App\Services\EmailTemplates;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ServiceApplicationUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $firstName,
        public string $serviceName,
        public string $office,
        public array $requirements,
        public string $status,
        public string $body,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: EmailTemplates::text('service_update', 'subject', ['name' => $this->firstName, 'service' => $this->serviceName, 'status' => $this->status]),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.service-application-update',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
