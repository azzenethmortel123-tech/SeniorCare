<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPortalController;
use App\Http\Controllers\EncoderController;
use App\Http\Controllers\SeniorPortalController;
use App\Mail\SeniorInformationMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PortalContentApprovalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        foreach (['event_barangays', 'notifications', 'seniors', 'events', 'announcements', 'barangays'] as $table) {
            DB::statement("DROP TABLE IF EXISTS {$table}");
        }

        DB::statement('CREATE TABLE barangays (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(255)
        )');
        DB::statement('CREATE TABLE seniors (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            first_name VARCHAR(255),
            last_name VARCHAR(255),
            email VARCHAR(255),
            phone VARCHAR(50),
            barangay_id INTEGER,
            status VARCHAR(30),
            active INTEGER,
            is_deceased INTEGER
        )');
        DB::statement('CREATE TABLE announcements (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255),
            category VARCHAR(60),
            purpose TEXT,
            place VARCHAR(255),
            date DATE,
            time TIME,
            audience VARCHAR(100),
            barangay_ids TEXT,
            barangay_id INTEGER,
            archived INTEGER DEFAULT 0,
            approval_status VARCHAR(20) DEFAULT "approved",
            submitted_by INTEGER,
            reviewed_by INTEGER,
            reviewed_at DATETIME,
            created_at DATETIME
        )');
        DB::statement('CREATE TABLE events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255),
            category VARCHAR(60),
            date DATE,
            description TEXT,
            target_audience VARCHAR(100),
            archived INTEGER DEFAULT 0,
            approval_status VARCHAR(20) DEFAULT "approved",
            submitted_by INTEGER,
            reviewed_by INTEGER,
            reviewed_at DATETIME,
            review_note TEXT,
            created_at DATETIME,
            updated_at DATETIME
        )');
        DB::statement('CREATE TABLE event_barangays (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            event_id INTEGER,
            barangay_id INTEGER,
            created_at DATETIME
        )');
        DB::statement('CREATE TABLE notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            recipient_type VARCHAR(30),
            recipient_role VARCHAR(30),
            recipient_id INTEGER,
            type VARCHAR(80),
            title VARCHAR(255),
            message TEXT,
            link TEXT,
            is_read INTEGER DEFAULT 0,
            created_at DATETIME
        )');
    }

    public function test_encoder_announcement_is_posted_at_once_without_approval(): void
    {
        Mail::fake();
        Http::fake();
        session(['admin_id' => 7, 'role' => 'encoder']);
        DB::table('seniors')->insert([
            'first_name' => 'Test',
            'last_name' => 'Senior',
            'email' => 'senior@example.test',
            'phone' => '09171234567',
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);

        $announcementRequest = Request::create('/encoder/announcements/store', 'POST', [
            'title' => 'Office schedule',
            'category' => array_key_first(config('portal_content.announcement_categories')),
            'purpose' => 'Updated office schedule.',
            'place' => 'OSCA Office',
            'date' => now()->addDay()->toDateString(),
            'time' => '10:00',
            'audience' => 'Seniors',
        ]);
        app(EncoderController::class)->storeAnnouncement($announcementRequest);

        $announcementId = DB::table('announcements')->where('title', 'Office schedule')->value('id');
        $this->assertSame('approved', DB::table('announcements')->where('id', $announcementId)->value('approval_status'));
        $this->assertFalse(DB::table('notifications')->where('type', 'announcement_pending_review')->exists());
        $this->assertSame(1, DB::table('notifications')->where('recipient_type', 'senior')->where('type', 'announcement')->count());
        Mail::assertQueued(SeniorInformationMail::class, fn ($mail) => $mail->hasTo('senior@example.test'));
        // Notifications are email-only; nothing is sent to an SMS provider.
        Http::assertNothingSent();

        $queryMethod = new \ReflectionMethod(SeniorPortalController::class, 'seniorAnnouncementsQuery');
        $visibleTitles = $queryMethod->invoke(app(SeniorPortalController::class))->pluck('title')->all();
        $this->assertContains('Office schedule', $visibleTitles);
    }

    public function test_only_the_head_encoder_and_mswdo_can_post(): void
    {
        session(['admin_id' => 3, 'role' => 'federation_president']);
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        \App\Services\AnnouncementPublisher::publish([
            'title' => 'X', 'category' => 'x', 'purpose' => 'x', 'place' => 'x',
            'date' => now()->addDay()->toDateString(), 'time' => '10:00', 'audience' => 'Seniors',
        ], 'federation_president');
    }

    public function test_encoder_event_stays_pending_until_review_and_can_be_rejected(): void
    {
        Mail::fake();
        session(['admin_id' => 7, 'role' => 'encoder']);
        DB::table('seniors')->insert([
            'first_name' => 'Test',
            'last_name' => 'Senior',
            'email' => 'senior@example.test',
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);

        $request = Request::create('/encoder/events/store', 'POST', [
            'title' => 'Community event',
            'category' => array_key_first(config('portal_content.event_categories')),
            'date' => now()->addDay()->toDateString(),
            'description' => 'A community gathering.',
            'target_audience' => 'Seniors',
        ]);
        app(EncoderController::class)->storeEvent($request);

        $eventId = DB::table('events')->where('title', 'Community event')->value('id');
        $this->assertSame('pending', DB::table('events')->where('id', $eventId)->value('approval_status'));
        $this->assertSame('head_admin', DB::table('notifications')->where('type', 'event_pending_review')->value('recipient_role'));
        Mail::assertNothingOutgoing();

        session(['role' => 'head_admin']);
        app(AdminPortalController::class)->approveEvent($eventId);
        $this->assertSame('approved', DB::table('events')->where('id', $eventId)->value('approval_status'));
        Mail::assertQueued(SeniorInformationMail::class);
        $this->assertSame(1, DB::table('notifications')->where('recipient_type', 'senior')->where('type', 'new_event')->count());
        // Federation is told the approved event is ready to forward to the Barangays.
        $this->assertSame('federation_president', DB::table('notifications')->where('type', 'event_ready_to_forward')->value('recipient_role'));

        session(['role' => 'encoder']);
        $rejectedRequest = Request::create('/encoder/events/store', 'POST', [
            'title' => 'Rejected event',
            'category' => array_key_first(config('portal_content.event_categories')),
            'date' => now()->addDay()->toDateString(),
            'description' => 'Not approved for publication.',
            'target_audience' => 'Officers',
        ]);
        app(EncoderController::class)->storeEvent($rejectedRequest);
        $rejectedEventId = DB::table('events')->where('title', 'Rejected event')->value('id');

        session(['role' => 'head_admin']);
        app(AdminPortalController::class)->rejectEvent(Request::create('/x', 'POST', ['review_note' => 'Wrong date, please fix.']), $rejectedEventId);

        $this->assertSame('rejected', DB::table('events')->where('id', $rejectedEventId)->value('approval_status'));
        // The Head's reason is kept and sent to the Encoder; the approval earlier was announced too.
        $this->assertSame('Wrong date, please fix.', DB::table('events')->where('id', $rejectedEventId)->value('review_note'));
        $rejectedNotice = DB::table('notifications')->where('type', 'event_reviewed')->where('title', 'like', 'Event rejected%')->first();
        $this->assertSame('encoder', $rejectedNotice->recipient_role);
        $this->assertStringContainsString('Wrong date, please fix.', $rejectedNotice->message);
        $this->assertTrue(DB::table('notifications')->where('type', 'event_reviewed')->where('title', 'like', 'Event approved%')->exists());
        Mail::assertQueued(SeniorInformationMail::class, 1);
    }

    public function test_rejecting_without_a_reason_is_refused(): void
    {
        DB::table('announcements')->insert(['id' => 50, 'title' => 'Needs work', 'date' => now()->addDay()->toDateString(), 'archived' => 0, 'approval_status' => 'pending']);
        session(['admin_id' => 1, 'role' => 'head_admin']);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        try {
            app(AdminPortalController::class)->rejectAnnouncement(Request::create('/x', 'POST', ['review_note' => '  ']), 50);
        } finally {
            $this->assertSame('pending', DB::table('announcements')->where('id', 50)->value('approval_status'));
        }
    }

    public function test_announcement_approval_warns_about_seniors_without_email(): void
    {
        Mail::fake();

        DB::table('seniors')->insert([
            [
                'first_name' => 'Cora',
                'last_name' => 'Senior',
                'email' => 'cora@example.test',
                'phone' => '09171230000',
                'status' => 'Approved',
                'active' => 1,
                'is_deceased' => 0,
            ],
            [
                'first_name' => 'Nilo',
                'last_name' => 'Senior',
                'email' => null,
                'phone' => '09171239999',
                'status' => 'Approved',
                'active' => 1,
                'is_deceased' => 0,
            ],
        ]);
        $announcementId = DB::table('announcements')->insertGetId([
            'title' => 'Email delivery test',
            'category' => 'general_advisory',
            'purpose' => 'Test announcement.',
            'place' => 'OSCA Office',
            'date' => now()->addDay()->toDateString(),
            'time' => '10:00',
            'audience' => 'Seniors',
            'archived' => 0,
            'approval_status' => 'pending',
            'created_at' => now(),
        ]);

        session(['admin_id' => 7, 'role' => 'head_admin']);
        $response = app(AdminPortalController::class)->approveAnnouncement($announcementId);

        $this->assertStringContainsString('Email was skipped for 1 senior(s) without an email address', (string) $response->getSession()->get('warning'));
        $this->assertSame('approved', DB::table('announcements')->where('id', $announcementId)->value('approval_status'));
        Mail::assertQueued(SeniorInformationMail::class);

        // Both seniors get the bell notice, including Nilo who has no email.
        $notices = DB::table('notifications')->where('recipient_type', 'senior')->where('type', 'new_announcement')->get();
        $this->assertCount(2, $notices);
        $niloId = DB::table('seniors')->where('first_name', 'Nilo')->value('id');
        $this->assertTrue($notices->contains('recipient_id', $niloId));
        $this->assertSame('Bagong anunsyo: Email delivery test', $notices->first()->title);
        $this->assertStringContainsString('OSCA Office', $notices->first()->message);
    }

    public function test_head_announcements_summary_and_filters_use_approved_schedule_data(): void
    {
        $today = today()->toDateString();
        DB::table('announcements')->insert([
            [
                'title' => 'Today advisory',
                'category' => 'general_advisory',
                'purpose' => 'Today details',
                'place' => 'OSCA Office',
                'date' => $today,
                'time' => '09:00',
                'audience' => 'General Public',
                'archived' => 0,
                'approval_status' => 'approved',
            ],
            [
                'title' => 'Upcoming advisory',
                'category' => 'general_advisory',
                'purpose' => 'Upcoming details',
                'place' => 'OSCA Office',
                'date' => today()->addDay()->toDateString(),
                'time' => '09:00',
                'audience' => 'General Public',
                'archived' => 0,
                'approval_status' => 'approved',
            ],
            [
                'title' => 'Pending advisory',
                'category' => 'general_advisory',
                'purpose' => 'Pending details',
                'place' => 'OSCA Office',
                'date' => today()->addDay()->toDateString(),
                'time' => '09:00',
                'audience' => 'General Public',
                'archived' => 0,
                'approval_status' => 'pending',
            ],
            [
                'title' => 'Upcoming health notice',
                'category' => 'health_safety',
                'purpose' => 'Health details',
                'place' => 'OSCA Office',
                'date' => today()->addDay()->toDateString(),
                'time' => '09:00',
                'audience' => 'General Public',
                'archived' => 0,
                'approval_status' => 'approved',
            ],
        ]);

        $view = app(AdminPortalController::class)->announcements(
            Request::create('/head_admin/announcements', 'GET', [
                'period' => 'upcoming',
                'category' => 'general_advisory',
            ])
        );

        $this->assertSame(1, $view->getData()['stats']['today']);
        $this->assertSame(2, $view->getData()['stats']['upcoming']);
        $this->assertSame(
            ['Pending advisory', 'Upcoming advisory'],
            $view->getData()['announcements']->getCollection()->pluck('title')->all()
        );
    }
}
