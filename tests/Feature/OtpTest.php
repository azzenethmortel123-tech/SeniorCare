<?php

namespace Tests\Feature;

use App\Http\Controllers\RegistrationContactController;
use App\Mail\OtpCodeMail;
use App\Services\Otp;
use App\Services\SystemSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** One-time codes: admin sign-in, forgot password, a new phone or email, and registration. */
class OtpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
            $t->timestamps();
        });
        Schema::create('otp_codes', function (Blueprint $t) {
            $t->id();
            $t->string('purpose', 40);
            $t->string('subject', 120);
            $t->string('channel', 10);
            $t->string('destination');
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('consumed_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });
        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('email')->nullable();
            $t->string('password');
            $t->string('role');
            $t->boolean('active')->nullable();
            $t->unsignedTinyInteger('failed_login_attempts')->default(0);
            $t->dateTime('login_locked_until')->nullable();
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id');
            $t->string('username');
            $t->string('password');
            $t->string('brgy_staff_name')->nullable();
            $t->string('role')->default('barangay_admin');
            $t->string('status')->default('Active');
            $t->timestamp('archived_at')->nullable();
            $t->unsignedTinyInteger('failed_login_attempts')->default(0);
            $t->dateTime('login_locked_until')->nullable();
        });
        Schema::create('system_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action');
            $t->string('target_type')->nullable();
            $t->unsignedBigInteger('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name');
            $t->string('username')->nullable();
            $t->string('password')->nullable();
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->string('account_claim_status')->default('active');
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(true);
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->unsignedBigInteger('sitio_zone_id')->nullable();
            $t->decimal('weight_kg')->nullable();
            $t->decimal('height_in')->nullable();
            $t->string('skills')->nullable();
            $t->string('language_used')->nullable();
            $t->string('receives_pension')->nullable();
            $t->string('pension_source')->nullable();
            $t->string('org_affiliated')->nullable();
            $t->string('org_position')->nullable();
            $t->unsignedTinyInteger('failed_login_attempts')->default(0);
            $t->dateTime('login_locked_until')->nullable();
            $t->timestamps();
        });
        Schema::create('barangays', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('sitio_zones', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id');
            $t->string('name');
        });
        Schema::create('senior_profile_change_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->text('changes');
            $t->string('status')->default('pending');
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });

        // The login form lock is not what these tests are about.
        SystemSettingsService::set('security_form_lock_seconds', '0');

        $password = Hash::make('secret-pass');
        DB::table('admins')->insert([
            ['username' => 'head', 'full_name' => 'Head', 'email' => 'head@example.com', 'password' => $password, 'role' => 'head_admin', 'active' => 1],
            ['username' => 'enc', 'full_name' => 'Encoder', 'email' => 'enc@example.com', 'password' => $password, 'role' => 'encoder', 'active' => 1],
            ['username' => 'sys', 'full_name' => 'System', 'email' => null, 'password' => $password, 'role' => 'system_admin', 'active' => 1],
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('sitio_zones')->insert(['id' => 1, 'barangay_id' => 1, 'name' => 'Purok 1']);
        DB::table('seniors')->insert([
            'id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'username' => 'ana', 'password' => Hash::make('Old-pass1'),
            'email' => 'ana@example.com', 'phone' => '0917 123 4567', 'barangay_id' => 1, 'sitio_zone_id' => 1,
            'failed_login_attempts' => 3, 'login_locked_until' => now()->addDay(),
        ]);
    }

    private function sentCode(?string $to = null): string
    {
        $code = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$code, $to) {
            if ($to === null || $mail->hasTo($to)) {
                $code = $mail->code;
            }

            return true;
        });
        $this->assertNotNull($code);

        return $code;
    }

    private function adminLogin(string $username)
    {
        return $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->from(route('admin.login'))
            ->post(route('admin.login.submit'), ['username' => $username, 'password' => 'secret-pass']);
    }

    private function turnOnSms(): void
    {
        SystemSettingsService::set('sms_enabled', '1');
        SystemSettingsService::set('sms_api_token', Crypt::encryptString('token'));
        Http::fake(['*' => Http::response(['status' => 200, 'message' => 'ok'])]);
    }

    private function smsCode(): string
    {
        $code = null;
        Http::assertSent(function ($request) use (&$code) {
            if (preg_match('/\b(\d{6})\b/', (string) ($request['message'] ?? ''), $match)) {
                $code = $match[1];
            }

            return true;
        });
        $this->assertNotNull($code);

        return $code;
    }

    public function test_the_head_confirms_the_sign_in_with_a_code_and_can_remember_the_device(): void
    {
        $this->adminLogin('head')->assertRedirect(route('admin.login.verify'));
        $this->assertNull(session('role'));
        $code = $this->sentCode('head@example.com');

        $this->get(route('admin.login.verify'))->assertOk()->assertSee('he***@example.com')->assertSee('Remember this device');
        $this->post(route('admin.login.verify.submit'), ['code' => $code === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('code');
        $this->assertNull(session('role'));

        $response = $this->post(route('admin.login.verify.submit'), ['code' => $code, 'remember_device' => '1'])
            ->assertRedirect(route('admin.head.dashboard'));
        $this->assertSame('head_admin', session('role'));
        $device = $response->getCookie('osca_admin_device');
        $this->assertNotNull($device);

        // On the remembered browser the next sign-in needs no code.
        $this->flushSession();
        $this->withCookie('osca_admin_device', $device->getValue())
            ->post(route('admin.login.submit'), ['username' => 'head', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.head.dashboard'));
        Mail::assertSentCount(1);

        // A new password ends the remembered device.
        DB::table('admins')->where('username', 'head')->update(['password' => Hash::make('secret-pass')]);
        $this->flushSession();
        $this->withCookie('osca_admin_device', $device->getValue())
            ->post(route('admin.login.submit'), ['username' => 'head', 'password' => 'secret-pass'])
            ->assertRedirect(route('admin.login.verify'));
    }

    public function test_other_roles_and_accounts_without_email_sign_in_without_a_code(): void
    {
        $this->adminLogin('enc')->assertRedirect(route('admin.encoder.dashboard'));
        $this->flushSession();
        $this->adminLogin('sys')->assertRedirect(route('admin.system.dashboard'));
        Mail::assertNothingSent();
        $this->assertTrue(DB::table('system_activity_logs')->where('action', 'otp_skipped')->exists());

        // Turned off in Settings > Security.
        SystemSettingsService::set('security_otp_admin_login', '0');
        $this->flushSession();
        $this->adminLogin('head')->assertRedirect(route('admin.head.dashboard'));
    }

    public function test_five_wrong_codes_send_the_admin_back_to_sign_in(): void
    {
        $this->adminLogin('head');
        $wrong = $this->sentCode() === '000000' ? '111111' : '000000';
        for ($i = 1; $i < Otp::MAX_ATTEMPTS; $i++) {
            $this->post(route('admin.login.verify.submit'), ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post(route('admin.login.verify.submit'), ['code' => $wrong])->assertRedirect(route('admin.login'));
        $this->get(route('admin.login.verify'))->assertRedirect(route('admin.login'));
    }

    public function test_forgot_password_sends_a_code_by_email_and_the_senior_makes_a_new_password(): void
    {
        $this->post(route('senior.password.email'), ['contact' => 'ANA@example.com'])
            ->assertRedirect(route('senior.password.verify'));
        $code = $this->sentCode('ana@example.com');
        $this->get(route('senior.password.verify'))->assertOk()->assertSee('an***@example.com')->assertSee('Bagong password');

        $this->post(route('senior.password.reset'), ['code' => $code, 'password' => 'weak', 'password_confirmation' => 'weak'])
            ->assertSessionHasErrors('password');
        $this->post(route('senior.password.reset'), ['code' => $code, 'password' => 'New-pass9', 'password_confirmation' => 'New-pass9'])
            ->assertRedirect(route('senior.login.form'));

        $senior = DB::table('seniors')->find(1);
        $this->assertTrue(Hash::check('New-pass9', $senior->password));
        $this->assertNull($senior->login_locked_until, 'The code proves the account: the lock is lifted.');
        // The code works once.
        $this->get(route('senior.password.verify'))->assertRedirect(route('senior.password.request'));
    }

    public function test_forgot_password_does_not_tell_whether_an_account_exists(): void
    {
        $this->post(route('senior.password.email'), ['contact' => 'nobody@example.com'])
            ->assertRedirect(route('senior.password.verify'))
            ->assertSessionHas('status');
        Mail::assertNothingSent();
        $this->post(route('senior.password.reset'), ['code' => '123456', 'password' => 'New-pass9', 'password_confirmation' => 'New-pass9'])
            ->assertSessionHasErrors('code');
    }

    public function test_forgot_password_by_mobile_number_uses_sms(): void
    {
        $this->post(route('senior.password.email'), ['contact' => '09171234567'])
            ->assertSessionHasErrors('contact');

        $this->turnOnSms();
        $this->post(route('senior.password.email'), ['contact' => '+63 917 123 4567'])
            ->assertRedirect(route('senior.password.verify'));
        $this->post(route('senior.password.reset'), ['code' => $this->smsCode(), 'password' => 'New-pass9', 'password_confirmation' => 'New-pass9'])
            ->assertRedirect(route('senior.login.form'));
        $this->assertTrue(Hash::check('New-pass9', DB::table('seniors')->value('password')));
    }

    private function profileUpdate(array $changes)
    {
        return $this->withoutMiddleware()->withSession(['senior_id' => 1])->post(route('senior.profile.update'), $changes + [
            'email' => 'ana@example.com', 'phone' => '0917 123 4567', 'barangay_id' => 1, 'sitio_zone_id' => 1,
        ]);
    }

    public function test_a_new_email_or_number_is_confirmed_before_it_goes_to_the_encoder(): void
    {
        $this->turnOnSms();
        $this->profileUpdate(['email' => 'new@example.com', 'phone' => '0918 000 1111', 'skills' => 'Gardening'])
            ->assertRedirect(route('senior.profile.verify_contact'));
        $this->assertSame(0, DB::table('senior_profile_change_requests')->count());
        $this->assertNull(DB::table('seniors')->value('skills'), 'Nothing is saved before the codes.');

        $emailCode = $this->sentCode('new@example.com');
        $smsCode = $this->smsCode();
        $this->withoutMiddleware()->withSession(['senior_id' => 1])->get(route('senior.profile.verify_contact'))
            ->assertOk()->assertSee('ne***@example.com')->assertSee('0918 *** 1111');

        $this->withoutMiddleware()->post(route('senior.profile.verify_contact.submit'), ['code_email' => $emailCode, 'code_sms' => $smsCode === '000000' ? '111111' : '000000'])
            ->assertSessionHasErrors('code_sms');
        $this->withoutMiddleware()->post(route('senior.profile.verify_contact.submit'), ['code_email' => $emailCode, 'code_sms' => $smsCode])
            ->assertRedirect(route('senior.profile'));

        $changes = json_decode(DB::table('senior_profile_change_requests')->value('changes'), true);
        $this->assertSame('new@example.com', $changes['email']['to']);
        $this->assertSame('Gardening', DB::table('seniors')->value('skills'));
    }

    public function test_other_profile_changes_need_no_code(): void
    {
        $this->profileUpdate(['skills' => 'Cooking'])->assertRedirect(route('senior.profile'));
        $this->assertSame('Cooking', DB::table('seniors')->value('skills'));
        Mail::assertNothingSent();
    }

    public function test_registration_needs_the_code_sent_to_the_number_on_the_form(): void
    {
        $this->turnOnSms();
        $check = function (array $input) {
            $request = Request::create('/', 'POST', $input);
            $request->setLaravelSession(app('session')->driver());

            return RegistrationContactController::check($request, $input['phone'] ?? null, $input['email'] ?? null);
        };

        try {
            $check(['phone' => '0918 222 3333', 'email' => 'new@example.com', 'contact_otp' => '123456']);
            $this->fail('A code is needed.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('contact_otp', $e->errors());
        }

        $this->postJson(route('senior.register.contact_code'), ['phone' => '0918 222 3333', 'email' => 'new@example.com'])
            ->assertOk()->assertJson(['ok' => true, 'channel' => 'sms']);
        $code = $this->smsCode();

        // The code is for the number it was sent to.
        try {
            $check(['phone' => '0918 999 3333', 'contact_otp' => $code]);
            $this->fail('Another number needs its own code.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Napalitan', $e->errors()['contact_otp'][0]);
        }
        $this->assertNotNull($check(['phone' => '0918 222 3333', 'contact_otp' => $code]));

        // Turned off in Settings > Security: no code.
        SystemSettingsService::set('security_otp_registration', '0');
        $this->assertNull($check(['phone' => '0918 222 3333']));
    }

    public function test_codes_wait_a_minute_between_sends_and_expire(): void
    {
        $first = Otp::send('password_reset', 'senior:1', 'email', 'ana@example.com', 'Ana');
        $this->assertTrue($first['ok']);
        $again = Otp::send('password_reset', 'senior:1', 'email', 'ana@example.com', 'Ana');
        $this->assertFalse($again['ok']);
        $this->assertGreaterThan(0, $again['wait']);

        $code = $this->sentCode();
        $this->travel(Otp::TTL_MINUTES + 1)->minutes();
        $this->assertStringContainsString('Expired', Otp::verify('password_reset', 'senior:1', $code)['message']);
    }
}
