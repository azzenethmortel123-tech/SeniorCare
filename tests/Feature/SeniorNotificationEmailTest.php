<?php

namespace Tests\Feature;

use App\Mail\SeniorInformationMail;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorNotificationEmailTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();

        Schema::create('seniors', fn ($t) => [$t->id(), $t->string('first_name'), $t->string('email')->nullable()]);
        Schema::create('notifications', function ($t) {
            $t->id();
            $t->string('recipient_type');
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->string('recipient_role')->nullable();
            $t->string('type');
            $t->string('title');
            $t->text('message')->nullable();
            $t->string('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function ($t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Ana', 'email' => 'ana@example.com'],
            ['id' => 2, 'first_name' => 'Ben', 'email' => null],
        ]);
    }

    public function test_a_senior_notice_also_goes_to_their_email(): void
    {
        Notification::notifySenior(1, 'id_ready', 'Handa na ang iyong OSCA ID', 'Kunin sa Barangay.');

        $this->assertSame(1, DB::table('notifications')->count());
        Mail::assertQueued(SeniorInformationMail::class, fn ($mail) => $mail->hasTo('ana@example.com') && $mail->title === 'Handa na ang iyong OSCA ID');
    }

    public function test_no_email_when_the_caller_sends_its_own_or_there_is_no_address(): void
    {
        Notification::notifySenior(1, 'status_update', 'Update', 'Has its own email.', null, email: false);
        Notification::notifySenior(2, 'id_ready', 'Ready', 'No address.');

        $this->assertSame(2, DB::table('notifications')->count());
        Mail::assertNothingOutgoing();
    }

    public function test_email_waits_until_the_transaction_is_saved(): void
    {
        DB::transaction(function () {
            Notification::notifySenior(1, 'id_ready', 'Ready', 'Saved first.');
            Mail::assertNothingOutgoing();
        });

        Mail::assertQueued(SeniorInformationMail::class);
    }

    public function test_bulk_notices_email_only_when_asked(): void
    {
        Notification::notifySeniors([1], 'announcement', 'Bulk', 'Has its own email.');
        Mail::assertNothingOutgoing();

        Notification::notifySeniors([1, 2], 'status_update', 'Incentive', 'Apply now.', null, email: true);
        Mail::assertQueued(SeniorInformationMail::class, 1);
    }
}
