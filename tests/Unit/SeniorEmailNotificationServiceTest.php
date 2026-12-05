<?php

namespace Tests\Unit;

use App\Mail\SeniorInformationMail;
use App\Services\SeniorEmailNotificationService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SeniorEmailNotificationServiceTest extends TestCase
{
    public function test_broadcast_is_sent_by_email_only(): void
    {
        Mail::fake();
        Http::fake();

        $report = app(SeniorEmailNotificationService::class)->sendToSeniorsWithReport([
            (object) ['id' => 9, 'first_name' => 'Lina', 'email' => 'lina@example.test', 'phone' => '09171234567'],
        ], 'Announcement', 'OSCA update.');

        $this->assertSame(1, $report['email_sent']);
        $this->assertSame(1, $report['notified']);
        $this->assertArrayNotHasKey('sms_sent', $report);
        Mail::assertQueued(SeniorInformationMail::class, fn ($mail) => $mail->hasTo('lina@example.test'));
        Http::assertNothingSent();
    }

    public function test_senior_without_email_is_skipped_and_counted(): void
    {
        Mail::fake();

        $report = app(SeniorEmailNotificationService::class)->sendToSeniorsWithReport([
            (object) ['id' => 10, 'first_name' => 'Ramon', 'email' => null, 'phone' => '09170000000'],
            (object) ['id' => 11, 'first_name' => 'Rosa', 'email' => 'rosa@example.test'],
        ], 'Announcement', 'OSCA update.');

        $this->assertSame(2, $report['recipients']);
        $this->assertSame(1, $report['email_skipped']);
        $this->assertSame(1, $report['email_sent']);
        $this->assertSame(1, $report['notified']);
        Mail::assertQueuedCount(1);
    }

    public function test_send_to_seniors_returns_number_notified(): void
    {
        Mail::fake();

        $sent = app(SeniorEmailNotificationService::class)->sendToSeniors([
            (object) ['id' => 12, 'first_name' => 'Nena', 'email' => 'nena@example.test'],
            (object) ['id' => 13, 'first_name' => 'Pilar', 'email' => ''],
        ], 'Event', 'May bagong event.', ['Petsa' => 'Nov 5, 2026']);

        $this->assertSame(1, $sent);
    }
}
