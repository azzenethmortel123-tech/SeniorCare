<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MswdoAnnouncementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('barangays', fn ($t) => [$t->id(), $t->string('name')]);
        Schema::create('announcements', function ($t) {
            $t->id();
            $t->string('title');
            $t->string('category')->nullable();
            $t->text('purpose')->nullable();
            $t->string('place')->nullable();
            $t->date('date')->nullable();
            $t->string('time')->nullable();
            $t->string('audience')->nullable();
            $t->text('barangay_ids')->nullable();
            $t->boolean('archived')->default(false);
            $t->string('approval_status')->default('approved');
            $t->unsignedBigInteger('submitted_by')->nullable();
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('seniors', function ($t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name')->nullable();
            $t->string('email')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(true);
            $t->boolean('is_deceased')->default(false);
        });
        Schema::create('mswdo_announcements', function ($t) {
            $t->id();
            $t->string('title');
            $t->text('message');
            $t->date('event_date')->nullable();
            $t->string('event_time')->nullable();
            $t->string('venue')->nullable();
            $t->unsignedBigInteger('sent_by')->nullable();
            $t->string('sent_by_name')->nullable();
            $t->unsignedBigInteger('broadcast_id')->nullable();
            $t->timestamp('forwarded_at')->nullable();
            $t->timestamps();
        });
        Schema::create('federation_broadcasts', function ($t) {
            $t->id();
            $t->unsignedBigInteger('sent_by')->nullable();
            $t->string('purpose')->nullable();
            $t->string('title');
            $t->text('message');
            $t->date('event_date')->nullable();
            $t->string('event_time')->nullable();
            $t->string('venue')->nullable();
            $t->string('recipient_scope')->nullable();
            $t->unsignedInteger('recipient_count')->default(0);
            $t->timestamp('reminder_sent_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('federation_broadcast_recipients', function ($t) {
            $t->id();
            $t->unsignedBigInteger('broadcast_id');
            $t->unsignedBigInteger('barangay_id');
            $t->unsignedBigInteger('notification_id')->nullable();
            $t->timestamp('acknowledged_at')->nullable();
            $t->timestamps();
        });
        Schema::create('notifications', function ($t) {
            $t->id();
            $t->string('recipient_type');
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('recipient_role')->nullable();
            $t->string('type');
            $t->string('title');
            $t->text('message')->nullable();
            $t->string('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamps();
        });
        Schema::create('system_settings', function ($t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });
        Schema::create('system_activity_logs', function ($t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('actor_role')->nullable();
            $t->string('action');
            $t->string('target_type')->nullable();
            $t->unsignedBigInteger('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->string('ip_address')->nullable();
            $t->text('user_agent')->nullable();
            $t->timestamps();
        });
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Manihala']]);
    }

    public function test_mswdo_posts_an_announcement_straight_to_seniors_and_officers(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        DB::table('seniors')->insert(['first_name' => 'Ana', 'email' => 'ana@example.test', 'barangay_id' => DB::table('barangays')->value('id')]);

        $this->withoutMiddleware()->withSession(['admin_id' => 7, 'role' => 'mswdo_president', 'full_name' => 'MSWDO'])
            ->post(route('admin.mswdo.announcements.store'), [
                'title' => 'Social pension payout',
                'category' => array_key_first(config('portal_content.announcement_categories')),
                'purpose' => 'Payout sa Lunes.',
                'place' => 'Municipal Gym',
                'date' => now()->addDays(3)->toDateString(),
                'time' => '08:00',
                'audience' => 'Panglahatan',
            ])->assertSessionHas('success');

        $this->assertSame('approved', DB::table('announcements')->value('approval_status'));
        $this->assertSame(1, DB::table('notifications')->where('recipient_type', 'senior')->count());
        $this->assertTrue(DB::table('notifications')->where('recipient_role', 'federation_president')->where('type', 'announcement')->exists());
        $this->assertSame(0, DB::table('mswdo_announcements')->count(), 'Nothing waits for the Federation to forward it.');
    }
}
