<?php

namespace Tests\Feature;

use App\Services\AdminNotificationInbox;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    private array $head = ['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins', 'full_name' => 'Juan Head'];

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedBigInteger('barangay_id');
            $t->string('username');
            $t->string('role')->default('barangay_admin');
            $t->string('status')->default('Active');
            $t->timestamp('archived_at')->nullable();
        });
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
        Schema::create('seniors', fn (Blueprint $t) => [$t->id(), $t->string('first_name')->nullable(), $t->string('last_name')->nullable(), $t->date('birthdate')->nullable(), $t->boolean('active')->default(1)]);
        Schema::create('senior_birthday_incentives', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->integer('year'), $t->string('status')->nullable()]);
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'role' => 'head_admin'],
            ['id' => 8, 'username' => 'lgu', 'role' => 'lgu_admin'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 5, 'barangay_id' => 8, 'username' => 'pob'],
        ]);

        collect([
            ['id' => 1, 'recipient_type' => 'admin', 'recipient_role' => 'head_admin', 'type' => 'new_registration', 'title' => 'Head item', 'message' => 'For head',
             'link' => 'http://snub-relic-photo.ngrok-free.dev/admin/encoder/admin/encoder/senior_management/application/3', 'is_read' => 0, 'created_at' => now()->subMinutes(5)],
            ['id' => 2, 'recipient_type' => 'admin', 'recipient_role' => 'encoder', 'type' => 'new_announcement', 'title' => 'Encoder item', 'message' => null, 'link' => null, 'is_read' => 0, 'created_at' => now()],
            ['id' => 3, 'recipient_type' => 'admin', 'recipient_role' => 'barangay_admin', 'type' => 'new_registration', 'title' => 'Poblacion item', 'message' => null, 'link' => null, 'is_read' => 0, 'created_at' => now(), 'recipient_barangay_id' => 8],
            ['id' => 4, 'recipient_type' => 'admin', 'recipient_role' => 'barangay_admin', 'type' => 'new_registration', 'title' => 'Sumagui item', 'message' => null, 'link' => null, 'is_read' => 0, 'created_at' => now(), 'recipient_barangay_id' => 12],
            ['id' => 5, 'recipient_type' => 'admin', 'recipient_role' => 'head_admin', 'type' => 'masterlist_submitted', 'title' => 'Old head item', 'message' => null, 'link' => '/head_admin/masterlist-submissions/1', 'is_read' => 0, 'created_at' => now()->subDays(3)],
        ])->each(fn ($row) => DB::table('notifications')->insert($row));
    }

    public function test_each_admin_only_sees_their_role_and_barangay(): void
    {
        session($this->head);
        $this->assertSame(['Head item', 'Old head item'], app(AdminNotificationInbox::class)->recent()->pluck('title')->all());

        session(['admin_id' => 5, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin']);
        $this->assertSame(['Poblacion item'], app(AdminNotificationInbox::class)->recent()->pluck('title')->all());
    }

    public function test_pop_ups_show_once_and_only_recent_ones_after_login(): void
    {
        session($this->head);
        $inbox = app(AdminNotificationInbox::class);

        // After login only the last day's unread items pop up (not the 3-day-old one).
        $this->assertSame(['Head item'], $inbox->takeNewToasts()->pluck('title')->all());
        // The next page load shows nothing again.
        $this->assertTrue($inbox->takeNewToasts()->isEmpty());

        DB::table('notifications')->insert(['id' => 6, 'recipient_type' => 'admin', 'recipient_role' => 'head_admin', 'type' => 'senior_ready_for_id', 'title' => 'Brand new', 'is_read' => 0, 'created_at' => now()]);
        $this->assertSame(['Brand new'], $inbox->takeNewToasts()->pluck('title')->all());
    }

    public function test_links_from_other_hosts_and_doubled_paths_are_fixed(): void
    {
        $inbox = app(AdminNotificationInbox::class);

        $this->assertSame(url('/admin/encoder/senior_management/application/3'), $inbox->safeLink('http://snub-relic-photo.ngrok-free.dev/admin/encoder/admin/encoder/senior_management/application/3'));
        $this->assertSame(url('/barangay/seniors?status=Pending'), $inbox->safeLink('http://127.0.0.1:8000/barangay/seniors?status=Pending'));
        $this->assertNull($inbox->safeLink('javascript:alert(1)'));
        $this->assertNull($inbox->safeLink(null));
    }

    public function test_opening_marks_read_and_redirects_but_not_for_other_roles(): void
    {
        $this->withSession($this->head)->get('/admin/notifications/1/open')
            ->assertRedirect(url('/admin/encoder/senior_management/application/3'));
        $this->assertSame(1, (int) DB::table('notifications')->where('id', 1)->value('is_read'));

        $this->withSession($this->head)->get('/admin/notifications/2/open')->assertNotFound();
        $this->assertSame(0, (int) DB::table('notifications')->where('id', 2)->value('is_read'));
    }

    public function test_page_lists_filters_and_marks_selected_or_all_read(): void
    {
        $this->withSession($this->head)->get('/admin/notifications')
            ->assertOk()
            ->assertSee('Head item')
            ->assertSee('Old head item')
            ->assertDontSee('Encoder item');

        $this->withSession($this->head)->get('/admin/notifications?q=Old')
            ->assertOk()->assertSee('Old head item')->assertDontSee('>Head item<', false);

        $this->withSession($this->head)->post('/admin/notifications/mark-selected-read', ['ids' => [5, 2]])->assertRedirect();
        $this->assertSame(1, (int) DB::table('notifications')->where('id', 5)->value('is_read'));
        $this->assertSame(0, (int) DB::table('notifications')->where('id', 2)->value('is_read'), 'Other roles are untouched');

        $this->withSession($this->head)->post('/admin/notifications/mark-read')->assertRedirect();
        $this->assertSame(1, (int) DB::table('notifications')->where('id', 1)->value('is_read'));
        $this->assertSame(0, (int) DB::table('notifications')->where('id', 2)->value('is_read'));
    }

    public function test_lgu_can_open_the_notifications_page(): void
    {
        $this->withSession(['admin_id' => 8, 'role' => 'lgu_admin', 'account_source' => 'admins'])
            ->get('/admin/notifications')
            ->assertOk()
            ->assertSee('Notifications');
    }
}
