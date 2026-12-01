<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Schema;
use Illuminate\Mail\Events\MessageSending;
use App\Models\Notification;
use App\Services\AuthLockoutService;
use App\Services\SystemSettingsService;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class SystemAdminAccountCreationTest extends TestCase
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
            $table->string('recipient_type');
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
            'id' => 1,
            'username' => 'system-admin',
            'full_name' => 'System Admin',
            'password' => 'test-hash',
            'role' => 'system_admin',
            'active' => 1,
        ]);
    }

    public function test_system_admin_can_create_an_lgu_admin_account(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.accounts.store'), [
            'full_name' => 'LGU Roster Officer',
            'username' => 'lgu-roster-officer',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'lgu_admin',
        ])
            ->assertRedirect(route('admin.system.accounts'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('admins', [
            'username' => 'lgu-roster-officer',
            'full_name' => 'LGU Roster Officer',
            'role' => 'lgu_admin',
            'active' => 1,
        ]);
    }

    public function test_system_admin_can_save_smtp_settings_with_an_encrypted_password(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.settings.smtp.update'), [
            'smtp_enabled' => '1',
            'smtp_host' => 'smtp.example.test',
            'smtp_port' => '587',
            'smtp_encryption' => 'tls',
            'smtp_username' => 'osca@example.test',
            'smtp_password' => 'smtp-test-secret',
            'smtp_from_address' => 'no-reply@example.test',
            'smtp_from_name' => 'OSCA SeniorCare',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'smtp']));

        $storedPassword = DB::table('system_settings')
            ->where('setting_key', 'smtp_password')
            ->value('setting_value');

        $this->assertNotSame('smtp-test-secret', $storedPassword);
        $this->assertSame('smtp-test-secret', Crypt::decryptString($storedPassword));
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'updated_smtp_settings']);
    }

    public function test_notification_switch_and_lockout_policy_take_effect(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.settings.notifications.update'), [
            'notifications_email_enabled' => '1',
            'notifications_sms_enabled' => '0',
            'notifications_in_app_enabled' => '0',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'notifications']));

        Notification::notifySenior(42, 'status_update', 'Test', 'Test message');
        $this->assertDatabaseHas('notifications', [
            'recipient_id' => 42,
            'is_read' => 1,
        ]);

        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.settings.security.update'), [
            'security_lockout_attempts' => '5',
            'security_lockout_hours' => '12',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'security']));

        $lockout = app(AuthLockoutService::class);
        $this->assertSame(5, $lockout->maxAttempts());
        $this->assertSame(12, $lockout->lockoutDurationHours());

        SystemSettingsService::set('notifications_email_enabled', '0');
        $this->assertFalse(Event::until(new MessageSending(new Email(), [])));
    }

    public function test_system_admin_settings_sections_render(): void
    {
        $session = [
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ];

        foreach ([
            'smtp' => 'Email (SMTP)',
            'notifications' => 'Notification Settings',
            'security' => 'Security',
            'backup' => 'Database Backup',
            'general' => 'Pangkalahatang Settings',
        ] as $section => $heading) {
            $this->withSession($session)
                ->get(route('admin.system.settings', ['section' => $section]))
                ->assertOk()
                ->assertSee($heading);
        }
    }
}
