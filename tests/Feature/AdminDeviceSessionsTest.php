<?php

namespace Tests\Feature;

use App\Services\AdminDeviceSessions;
use App\Services\AdminPin;
use App\Services\SystemSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminDeviceSessionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createNotificationsTable(); // the System Admin header has the notification bell

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->string('switch_role')->nullable();
            $table->boolean('active')->nullable();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->string('login_pin')->nullable();
            $table->timestamp('pin_set_at')->nullable();
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('username');
            $table->string('password');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->string('login_pin')->nullable();
            $table->timestamp('pin_set_at')->nullable();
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

        $migration = require base_path('database/migrations/2026_12_30_000001_create_admin_device_sessions_table.php');
        $migration->up();
        (require base_path('database/migrations/2027_01_03_000001_add_account_table_to_admin_device_sessions.php'))->up();
        SystemSettingsService::set('security_form_lock_seconds', '0');
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'sys',
            'full_name' => 'System Admin',
            'password' => Hash::make('secret-pass'),
            'role' => 'system_admin',
            'active' => 1,
        ]);
        AdminPin::set('admins', 1, '2580');
        DB::table('admins')->insert([
            'id' => 2,
            'username' => 'other',
            'full_name' => 'Other Admin',
            'password' => Hash::make('secret-pass'),
            'role' => 'system_admin',
            'active' => 1,
        ]);
    }

    /** The account already has a PIN and typed it on this browser before, so the password signs in directly. */
    private function signInRememberedDevice()
    {
        $this->assertSame(0, DB::table('admin_device_sessions')->count());

        return $this->withCookie(AdminPin::KNOWN_COOKIE, AdminPin::deviceMark('admins', 1))->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('admin.login.submit'), [
                'role' => 'system_admin',
                'username' => 'sys',
                'password' => 'secret-pass',
                'remember_device' => '1',
            ])
            ->assertRedirect(route('admin.system.dashboard'));
    }

    public function test_a_remembered_device_is_registered_after_sign_in_and_can_restore_the_admin_session(): void
    {
        $response = $this->signInRememberedDevice();
        $device = DB::table('admin_device_sessions')->where('admin_id', 1)->first();

        $this->assertNotNull($device);
        $this->assertNotNull($device->remember_token_hash);
        $this->assertGreaterThan(now()->addDays(29)->timestamp, strtotime($device->remembered_until));
        $cookie = $response->getCookie(AdminDeviceSessions::COOKIE_NAME);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame(64, strlen($device->remember_token_hash));
        $this->assertNotSame($cookie->getValue(), $device->remember_token_hash);

        $this->flushSession();
        $restoredResponse = $this->withCookie(AdminDeviceSessions::COOKIE_NAME, $cookie->getValue())
            ->get(route('admin.system.devices'))
            ->assertOk()
            ->assertSee('Devices Signed In to Your Account')
            ->assertSee('This device');
        $this->assertSame('system_admin', session('role'));
        $this->assertSame(1, (int) session('admin_id'));
        $rotatedCookie = $restoredResponse->getCookie(AdminDeviceSessions::COOKIE_NAME);
        $this->assertNotSame($cookie->getValue(), $rotatedCookie->getValue());
        $this->assertSame(hash('sha256', $rotatedCookie->getValue()), DB::table('admin_device_sessions')->value('remember_token_hash'));

        $this->flushSession();
        $this->withCookie(AdminDeviceSessions::COOKIE_NAME, $cookie->getValue())
            ->get(route('admin.system.devices'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_signing_out_other_devices_revokes_their_next_protected_request(): void
    {
        $this->signInRememberedDevice();
        $currentDeviceId = (int) session('admin_device_session_id');
        $otherDeviceId = DB::table('admin_device_sessions')->insertGetId([
            'admin_id' => 1,
            'session_id' => 'other-device-session',
            'device_name' => 'Edge on Windows',
            'last_activity' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('admin.system.devices.sign_out_others'))
            ->assertSessionHas('success', 'Signed out 1 other device(s).');
        $this->assertNotNull(DB::table('admin_device_sessions')->where('id', $otherDeviceId)->value('revoked_at'));
        $this->assertNull(DB::table('admin_device_sessions')->where('id', $currentDeviceId)->value('revoked_at'));

        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'admins',
            'role' => 'system_admin',
            'admin_device_session_id' => $otherDeviceId,
        ])->get(route('admin.system.devices'))
            ->assertRedirect(route('admin.login'));
        $this->assertNull(session('role'));
    }

    public function test_the_system_admin_sees_and_signs_out_devices_of_other_admin_accounts(): void
    {
        DB::table('barangay_admin_accounts')->insert(['id' => 4, 'barangay_id' => 1, 'username' => 'brgy', 'password' => 'x']);
        $other = DB::table('admin_device_sessions')->insertGetId(['admin_id' => 2, 'account_table' => 'admins', 'session_id' => 's-other', 'device_name' => 'Chrome on Android', 'last_activity' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $barangay = DB::table('admin_device_sessions')->insertGetId(['admin_id' => 4, 'account_table' => 'barangay_admin_accounts', 'session_id' => 's-brgy', 'device_name' => 'Edge on Windows', 'last_activity' => now(), 'created_at' => now(), 'updated_at' => now()]);
        $session = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];

        $this->withSession($session)->get(route('admin.system.devices'))
            ->assertOk()->assertSee('Other Admin Accounts')->assertSee('Other Admin')->assertSee('Chrome on Android')->assertSee('Barangay Admin');

        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->withSession($session)
            ->post(route('admin.system.devices.revoke', $barangay))->assertSessionHas('success');
        $this->assertNotNull(DB::table('admin_device_sessions')->where('id', $barangay)->value('revoked_at'));
        $this->assertNull(DB::table('admin_device_sessions')->where('id', $other)->value('revoked_at'));
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'admin_device_signed_out')->count());
    }
}
