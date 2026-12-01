<?php

namespace Tests\Feature;

use App\Services\FederationBroadcastReminders;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FederationBroadcastTest extends TestCase
{
    private array $federation = ['admin_id' => 1, 'role' => 'federation_president', 'account_source' => 'admins', 'full_name' => 'Fed Pres'];

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('federation_broadcasts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sent_by')->nullable();
            $t->string('purpose', 40)->nullable();
            $t->string('title', 150);
            $t->text('message');
            $t->date('event_date')->nullable();
            $t->time('event_time')->nullable();
            $t->string('venue', 150)->nullable();
            $t->unsignedInteger('recipient_count')->default(0);
            $t->string('recipient_scope', 20)->default('all');
            $t->text('minutes')->nullable();
            $t->unsignedBigInteger('minutes_recorded_by')->nullable();
            $t->timestamp('minutes_recorded_at')->nullable();
            $t->timestamp('reminder_sent_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('federation_broadcast_recipients', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('broadcast_id');
            $t->unsignedBigInteger('barangay_id');
            $t->unsignedBigInteger('notification_id')->nullable();
            $t->timestamp('acknowledged_at')->nullable();
            $t->timestamps();
        });
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('system_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action');
            $t->string('target_type')->nullable();
            $t->string('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert(['id' => 1, 'username' => 'fed', 'full_name' => 'Fed Pres', 'role' => 'federation_president']);
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato'], ['id' => 3, 'name' => 'Conrazon']]);
    }

    private function send(array $data)
    {
        return $this->withSession($this->federation)->post('/admin/federation/broadcasts', $data + [
            'purpose' => 'reminder',
            'title' => 'Paalala',
            'message' => 'Dalhin ang listahan.',
        ]);
    }

    public function test_broadcast_can_go_to_selected_barangays_only(): void
    {
        $this->send(['recipient_scope' => 'selected'])->assertSessionHasErrors('barangay_ids');

        $this->send(['recipient_scope' => 'selected', 'barangay_ids' => [1, 3]])
            ->assertRedirect(route('admin.federation.broadcasts'));

        $this->assertDatabaseHas('federation_broadcasts', ['recipient_scope' => 'selected', 'recipient_count' => 2]);
        $this->assertSame([1, 3], DB::table('federation_broadcast_recipients')->orderBy('barangay_id')->pluck('barangay_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(0, DB::table('notifications')->where('recipient_barangay_id', 2)->count());
    }

    public function test_history_is_a_table_with_a_view_pop_up(): void
    {
        $this->send(['recipient_scope' => 'all', 'purpose' => 'meeting', 'event_date' => today()->addDay()->toDateString()]);

        $this->withSession($this->federation)->get('/admin/federation/broadcasts')
            ->assertOk()
            ->assertSee('data-open-dialog="bcView1"', false)
            ->assertSee('<dialog class="bc-dialog" id="bcView1"', false)
            ->assertSee('Upcoming')
            ->assertSee('Minutes can be added on or after the scheduled date');
    }

    public function test_minutes_only_on_or_after_the_scheduled_date(): void
    {
        $future = DB::table('federation_broadcasts')->insertGetId(['title' => 'Bukas', 'message' => 'x', 'event_date' => today()->addDay()]);
        $past = DB::table('federation_broadcasts')->insertGetId(['title' => 'Kahapon', 'message' => 'x', 'event_date' => today()->subDay()]);

        $this->withSession($this->federation)->post("/admin/federation/broadcasts/{$future}/minutes", ['minutes' => 'Too early'])
            ->assertStatus(422);

        $this->withSession($this->federation)->post("/admin/federation/broadcasts/{$past}/minutes", ['minutes' => "12 barangay ang dumalo.\nSusunod na pulong: Disyembre."])
            ->assertRedirect(route('admin.federation.broadcasts', ['view' => $past]));
        $this->assertDatabaseHas('federation_broadcasts', ['id' => $past, 'minutes_recorded_by' => 1]);
        $this->assertStringContainsString('12 barangay', DB::table('federation_broadcasts')->where('id', $past)->value('minutes'));
    }

    public function test_recipients_get_a_reminder_on_the_day_once(): void
    {
        $today = DB::table('federation_broadcasts')->insertGetId(['purpose' => 'meeting', 'title' => 'Pulong', 'message' => 'x', 'event_date' => today(), 'event_time' => '14:00', 'venue' => 'OSCA Office']);
        DB::table('federation_broadcasts')->insert(['title' => 'Bukas', 'message' => 'x', 'event_date' => today()->addDay()]);
        DB::table('federation_broadcast_recipients')->insert([
            ['broadcast_id' => $today, 'barangay_id' => 1],
            ['broadcast_id' => $today, 'barangay_id' => 2],
        ]);

        $reminders = app(FederationBroadcastReminders::class);
        $this->assertSame(1, $reminders->sendDue());
        $this->assertSame(0, $reminders->sendDue(), 'Already sent today');

        $sent = DB::table('notifications')->where('type', 'federation_broadcast_reminder')->get();
        $this->assertCount(2, $sent);
        $this->assertSame('Reminder: Pulong', $sent->first()->title);
        $this->assertStringContainsString('Today, 2:00 PM', $sent->first()->message);
        $this->assertStringContainsString('OSCA Office', $sent->first()->message);
    }

    public function test_a_meeting_cannot_be_scheduled_today_or_in_the_past(): void
    {
        Cache::flush();
        $this->send(['recipient_scope' => 'all', 'purpose' => 'meeting', 'event_date' => today()->toDateString()])
            ->assertSessionHasErrors('event_date');
        $this->send(['recipient_scope' => 'all', 'purpose' => 'meeting', 'event_date' => today()->subDay()->toDateString()])
            ->assertSessionHasErrors('event_date');

        $this->assertSame(0, DB::table('federation_broadcasts')->count());
    }
}
