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
            $table->string('position', 60)->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('username')->unique();
            $table->string('password')->nullable();
            $table->string('brgy_staff_name')->nullable();
            $table->string('role')->default('barangay_admin');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('address')->nullable();
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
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

    public function test_system_admin_creates_an_account_with_its_role_and_details(): void
    {
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'full_name' => 'System Admin',
        ])->post(route('admin.system.accounts.store'), [
            'full_name' => 'Rosa Cruz',
            'username' => 'encoder-rosa',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
            'role' => 'encoder',
            'designation' => 'Job Order Personnel',
        ])
            ->assertRedirect(route('admin.system.accounts'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('admins', [
            'username' => 'encoder-rosa',
            'full_name' => 'Rosa Cruz',
            'role' => 'encoder',
            'position' => 'Job Order Personnel',
            'active' => 1,
        ]);
    }

    public function test_the_chosen_role_is_saved_and_removed_roles_are_refused(): void
    {
        $session = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];
        foreach (['head_admin', 'encoder', 'federation_president', 'system_admin'] as $role) {
            $this->withSession($session)->post(route('admin.system.accounts.store'), [
                'full_name' => 'Person ' . $role,
                'username' => 'user-' . $role,
                'password' => 'secure-password',
                'password_confirmation' => 'secure-password',
                'role' => $role,
            ])->assertSessionHas('success');
            $this->assertDatabaseHas('admins', ['username' => 'user-' . $role, 'role' => $role]);
        }

        foreach (['staff', 'support_agent', 'mswdo_president', 'lgu_admin', 'treasurer', 'budget', ''] as $bad) {
            $this->withSession($session)->post(route('admin.system.accounts.store'), [
                'full_name' => 'Bad ' . $bad, 'username' => 'bad-' . $bad,
                'password' => 'secure-password', 'password_confirmation' => 'secure-password', 'role' => $bad,
            ])->assertSessionHasErrors('role');
            $this->assertDatabaseMissing('admins', ['username' => 'bad-' . $bad]);
        }

        $id = DB::table('admins')->where('username', 'user-encoder')->value('id');
        $this->withSession($session)->post(route('admin.system.accounts.update', $id), [
            'full_name' => 'Person encoder', 'username' => 'user-encoder', 'role' => 'head_admin', 'designation' => 'OSCA Head',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('admins', ['id' => $id, 'role' => 'head_admin', 'position' => 'OSCA Head']);

        // The System Admin cannot take away their own role.
        $this->withSession($session)->post(route('admin.system.accounts.update', 1), [
            'full_name' => 'System Admin', 'username' => 'system-admin', 'role' => 'encoder',
        ])->assertSessionHas('error');
        $this->assertDatabaseHas('admins', ['id' => 1, 'role' => 'system_admin']);
    }

    public function test_a_barangay_admin_is_made_in_the_same_form_and_replaces_the_current_one(): void
    {
        DB::table('barangays')->insert(['id' => 4, 'name' => 'Bato']);
        DB::table('barangay_admin_accounts')->insert(['id' => 9, 'barangay_id' => 4, 'username' => 'old-bato', 'brgy_staff_name' => 'Old Admin', 'status' => 'Active']);
        $session = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];

        $this->withSession($session)->post(route('admin.system.accounts.store'), [
            'full_name' => 'Lito Ramos', 'username' => 'bato-lito', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
            'role' => 'barangay_admin',
        ])->assertSessionHasErrors('barangay_id');

        $this->withSession($session)->post(route('admin.system.accounts.store'), [
            'full_name' => 'Lito Ramos', 'username' => 'bato-lito', 'password' => 'secure-password', 'password_confirmation' => 'secure-password',
            'role' => 'barangay_admin', 'barangay_id' => 4, 'contact_number' => '0917 000 1111', 'email' => 'lito@example.com', 'address' => 'Barangay Hall, Bato',
        ])->assertRedirect(route('admin.system.accounts'))->assertSessionHas('success');

        $this->assertDatabaseHas('barangay_admin_accounts', [
            'username' => 'bato-lito', 'brgy_staff_name' => 'Lito Ramos', 'barangay_id' => 4, 'role' => 'barangay_admin',
            'phone' => '0917 000 1111', 'email' => 'lito@example.com', 'address' => 'Barangay Hall, Bato', 'status' => 'Active',
        ]);
        $this->assertSame('Inactive', DB::table('barangay_admin_accounts')->where('id', 9)->value('status'));
        $this->assertDatabaseMissing('admins', ['username' => 'bato-lito']);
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
            'security_form_lock_attempts' => '2',
            'form_lock_amount' => '45',
            'form_lock_unit' => 'seconds',
        ])->assertRedirect(route('admin.system.settings', ['section' => 'security']));

        $lockout = app(AuthLockoutService::class);
        $this->assertSame(5, $lockout->maxAttempts());
        $this->assertSame(12, $lockout->lockoutDurationHours());
        $this->assertSame(2, \App\Services\LoginFormLock::tries());
        $this->assertSame(45, \App\Services\LoginFormLock::seconds());
        $this->assertSame('45 seconds', \App\Services\LoginFormLock::describe(45));
        $this->assertSame('1 minute 30 seconds', \App\Services\LoginFormLock::describe(90));

        $this->withSession(['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'])
            ->post(route('admin.system.settings.security.update'), [
                'security_lockout_attempts' => '5', 'security_lockout_hours' => '12',
                'security_form_lock_attempts' => '2', 'form_lock_amount' => '2', 'form_lock_unit' => 'minutes',
            ])->assertRedirect();
        $this->assertSame(120, \App\Services\LoginFormLock::seconds());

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
            'general' => 'General Settings',
        ] as $section => $heading) {
            $this->withSession($session)
                ->get(route('admin.system.settings', ['section' => $section]))
                ->assertOk()
                ->assertSee($heading);
        }
    }
}
