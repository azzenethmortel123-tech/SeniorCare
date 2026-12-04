<?php

namespace Tests\Feature;

use App\Services\AuthLockoutService;
use App\Services\SystemHealthService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SystemAdminMonitoringTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->dateTime('login_locked_until')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->dateTime('login_locked_until')->nullable();
        });
        Schema::create('senior_unlock_requests', function (Blueprint $table) {
            $table->id();
            $table->string('status')->default('Pending');
        });
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type')->nullable();
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'sysadmin', 'full_name' => 'System Admin', 'password' => Hash::make('secret123'), 'role' => 'system_admin', 'active' => 1],
            ['id' => 2, 'username' => 'encoder1', 'full_name' => 'Pedro Encoder', 'password' => Hash::make('secret123'), 'role' => 'encoder', 'active' => 1],
        ]);
        DB::table('senior_unlock_requests')->insert(['status' => 'Pending']);
    }

    public function test_failed_logins_and_lockouts_are_written_to_the_activity_log(): void
    {
        $lockout = app(AuthLockoutService::class);
        $max = $lockout->maxAttempts();

        for ($i = 0; $i < $max; $i++) {
            $lockout->recordFailure('admins', 2);
        }

        $this->assertSame($max, DB::table('system_activity_logs')->where('action', 'login_failed')->where('target_id', 2)->count());
        $this->assertDatabaseHas('system_activity_logs', [
            'action' => 'account_locked',
            'target_type' => 'admin',
            'target_id' => 2,
            'target_name' => 'Pedro Encoder',
        ]);
        $this->assertTrue($lockout->isLocked('admins', 2));
    }

    public function test_wrong_password_on_the_admin_login_form_is_logged(): void
    {
        $this->post('/admin/login', ['username' => 'encoder1', 'password' => 'wrong', 'role' => 'encoder']);

        $this->assertDatabaseHas('system_activity_logs', ['action' => 'login_failed', 'target_id' => 2]);
    }

    public function test_health_snapshot_reports_security_counts(): void
    {
        app(AuthLockoutService::class)->recordFailure('admins', 2);
        DB::table('seniors')->insert(['login_locked_until' => now()->addHour()]);

        $security = app(SystemHealthService::class)->security();

        $this->assertSame(1, $security['failed_logins_24h']);
        $this->assertSame(1, $security['locked_now']);
        $this->assertSame(1, $security['pending_unlocks']);
        $this->assertTrue(app(SystemHealthService::class)->database()['ok']);
    }

    public function test_dashboard_health_and_security_filter_render_for_system_admin(): void
    {
        app(AuthLockoutService::class)->recordFailure('admins', 2);
        DB::table('system_activity_logs')->insert(['action' => 'created_account', 'actor_name' => 'System Admin', 'created_at' => now()]);
        $session = ['admin_id' => 1, 'role' => 'system_admin', 'account_source' => 'admins', 'full_name' => 'System Admin', 'admin' => 'sysadmin'];

        $this->withSession($session)->get('/admin/system/dashboard')
            ->assertOk()
            ->assertSee('Failed logins (24 hours)')
            ->assertSee('System Status')
            ->assertSee('Pedro Encoder');

        $this->withSession($session)->get('/admin/system/health')
            ->assertOk()
            ->assertSee('System at a glance')
            ->assertSee('Database updates')
            ->assertSee('Recent errors')
            ->assertSee('Error log');

        $this->withSession($session)->get('/admin/system/errors')->assertOk()->assertSee('All entries');

        $this->withSession($session)->get('/admin/system/activity?action=security')
            ->assertOk()
            ->assertSee('Failed login attempt')
            ->assertDontSee('Gumawa ng account</td>', false);
    }

    public function test_health_page_is_only_for_system_admin(): void
    {
        $this->withSession(['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins'])
            ->get('/admin/system/health')
            ->assertForbidden();
    }
}
