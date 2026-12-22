<?php

namespace Tests\Feature;

use App\Services\AdminPin;
use App\Services\SystemSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** Admin PIN: set on the first sign-in, asked after the password, and on the lock screen after being idle. */
class AdminPinTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key')->unique();
            $t->text('setting_value')->nullable();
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
            $t->string('login_pin')->nullable();
            $t->timestamp('pin_set_at')->nullable();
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
            $t->string('login_pin')->nullable();
            $t->timestamp('pin_set_at')->nullable();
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
        SystemSettingsService::set('security_form_lock_seconds', '0');

        $password = Hash::make('secret-pass');
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head', 'password' => $password, 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'enc', 'full_name' => 'Encoder', 'password' => $password, 'role' => 'encoder', 'active' => 1],
        ]);
        DB::table('barangay_admin_accounts')->insert(['id' => 7, 'barangay_id' => 1, 'username' => 'brgy', 'password' => $password, 'brgy_staff_name' => 'Brgy']);

        // A small page behind the admin check, for the idle lock.
        Route::middleware(['web', 'admin.role:head_admin,encoder'])->get('/_pin-test-page', fn () => 'inside');
    }

    private function http()
    {
        return $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function login(string $username, ?string $role = null)
    {
        $fields = $username === 'brgy'
            ? ['role' => 'barangay_admin', 'barangay_id' => 1]
            : ['role' => $role ?? DB::table('admins')->where('username', $username)->value('role')];

        return $this->http()->from(route('admin.login'))
            ->post(route('admin.login.submit'), ['username' => $username, 'password' => 'secret-pass'] + $fields);
    }

    private function signedInHead(int $idleSeconds = 0): void
    {
        AdminPin::set('admins', 1, '2580');
        $this->withSession(['admin' => 'head', 'admin_id' => 1, 'account_source' => 'admins', 'role' => 'head_admin',
            AdminPin::SESSION_ACTIVE => now()->getTimestamp() - $idleSeconds]);
    }

    public function test_the_first_sign_in_sets_a_pin_and_later_sign_ins_skip_it(): void
    {
        $this->login('head')->assertRedirect(route('admin.login.pin'));
        $this->get(route('admin.login.pin'))->assertOk()->assertSee('Set your PIN');

        $this->http()->post(route('admin.login.pin.submit'), ['pin' => '1234', 'pin_confirmation' => '1234'])->assertSessionHasErrors('pin');
        $this->http()->post(route('admin.login.pin.submit'), ['pin' => '2580', 'pin_confirmation' => '2581'])->assertSessionHasErrors('pin');
        $response = $this->http()->post(route('admin.login.pin.submit'), ['pin' => '2580', 'pin_confirmation' => '2580'])
            ->assertRedirect(route('admin.head.dashboard'));
        $this->assertSame('head_admin', session('role'));
        $this->assertTrue(Hash::check('2580', (string) DB::table('admins')->where('id', 1)->value('login_pin')));
        $known = $response->getCookie(AdminPin::KNOWN_COOKIE)?->getValue();
        $this->assertNotEmpty($known);

        // On the same browser, the password is enough; the PIN is asked only when the screen locks.
        session()->flush();
        $this->withCookie(AdminPin::KNOWN_COOKIE, $known);
        $this->login('head')->assertRedirect(route('admin.head.dashboard'));
        $this->assertSame('head_admin', session('role'));
        $this->assertNull(session('admin_pin'));
    }

    public function test_every_admin_account_uses_the_pin_and_it_can_be_turned_off(): void
    {
        $this->login('enc')->assertRedirect(route('admin.login.pin'));
        session()->flush();
        $this->login('brgy')->assertRedirect(route('admin.login.pin'));
        $this->http()->post(route('admin.login.pin.submit'), ['pin' => '4826', 'pin_confirmation' => '4826'])
            ->assertRedirect(route('barangay.dashboard'));
        $this->assertNotNull(DB::table('barangay_admin_accounts')->where('id', 7)->value('login_pin'));

        session()->flush();
        SystemSettingsService::set(AdminPin::SETTING, '0');
        $this->login('enc')->assertRedirect(route('admin.encoder.dashboard'));
    }

    public function test_a_new_device_asks_the_pin_once_then_only_when_idle(): void
    {
        AdminPin::set('admins', 1, '2580');
        // A browser where this account has not typed its PIN yet: the PIN is asked.
        $this->login('head')->assertRedirect(route('admin.login.pin'));
        $this->get(route('admin.login.pin'))->assertOk()->assertSee('new device');
        $response = $this->http()->post(route('admin.login.pin.submit'), ['pin' => '2580'])->assertRedirect(route('admin.head.dashboard'));

        // Next sign-in on that browser: the password is enough.
        session()->flush();
        $this->withCookie(AdminPin::KNOWN_COOKIE, $response->getCookie(AdminPin::KNOWN_COOKIE)->getValue());
        $this->login('head')->assertRedirect(route('admin.head.dashboard'));
        // Nothing is waiting for a PIN, so the sign-in PIN page sends back to sign in.
        session()->forget(['admin_id', 'role', 'account_source']);
        $this->get(route('admin.login.pin'))->assertRedirect(route('admin.login'));
    }

    public function test_the_admin_pages_lock_after_being_idle_and_the_pin_opens_them(): void
    {
        $this->signedInHead();
        $this->get('/_pin-test-page')->assertOk()->assertSee('inside');

        // Idle past the time (5 minutes, and the server's minute of grace).
        $this->signedInHead(5 * 60 + AdminPin::SERVER_GRACE_SECONDS + 1);
        $this->get('/_pin-test-page')->assertRedirect(route('admin.locked'));
        $this->getJson('/_pin-test-page')->assertStatus(423);
        $this->get(route('admin.locked'))->assertOk()->assertSee('Welcome back');

        $this->http()->postJson(route('admin.unlock'), ['pin' => '9999'])->assertStatus(422)->assertJson(['ok' => false]);
        $this->http()->postJson(route('admin.unlock'), ['pin' => '2580'])->assertOk()->assertJson(['ok' => true]);
        $this->get('/_pin-test-page')->assertOk();
    }

    public function test_the_page_locks_the_server_too_and_wrong_pins_sign_out(): void
    {
        $this->signedInHead();
        $this->http()->postJson(route('admin.activity'))->assertNoContent();
        $this->http()->postJson(route('admin.activity'), ['lock' => '1'])->assertStatus(423);
        $this->get('/_pin-test-page')->assertRedirect(route('admin.locked'));

        for ($i = 1; $i < AdminPin::MAX_TRIES; $i++) {
            $this->http()->postJson(route('admin.unlock'), ['pin' => '1111'])->assertStatus(422);
        }
        $this->http()->postJson(route('admin.unlock'), ['pin' => '1111'])->assertStatus(401)->assertJson(['signedOut' => true]);
        $this->assertNull(session('admin_id'));
    }

    public function test_a_page_in_a_frame_shows_a_short_note_instead_of_a_second_lock_screen(): void
    {
        $this->signedInHead(5 * 60 + AdminPin::SERVER_GRACE_SECONDS + 1);
        $this->get('/_pin-test-page?embed=1')->assertStatus(423)->assertSee('data-osca-locked', false)
            ->assertDontSee('Welcome back');
        $this->withHeader('Sec-Fetch-Dest', 'iframe')->get('/_pin-test-page')->assertStatus(423);
        // The frame does not decide where the admin goes after the PIN.
        $this->assertNull(session('admin_locked_from'));
    }

    public function test_an_old_lock_screen_goes_to_sign_in_instead_of_page_expired(): void
    {
        $handler = app(\Illuminate\Contracts\Debug\ExceptionHandler::class);
        $expired = new \Symfony\Component\HttpKernel\Exception\HttpException(419, 'CSRF token mismatch.');

        // The session ended while the lock screen was open.
        session()->flush();
        $response = $handler->render(\Illuminate\Http\Request::create('/admin/unlock', 'POST'), $expired);
        $this->assertSame(route('admin.login'), $response->headers->get('Location'));

        // Still signed in (the form token changed in another tab): back to the lock screen to try again.
        session(['admin_id' => 1, 'role' => 'head_admin']);
        $response = $handler->render(\Illuminate\Http\Request::create('/admin/unlock', 'POST'), $expired);
        $this->assertSame(route('admin.locked'), $response->headers->get('Location'));

        // Other pages keep the usual response.
        $this->assertSame(419, $handler->render(\Illuminate\Http\Request::create('/admin/head/seniors', 'POST'), $expired)->getStatusCode());
    }

    public function test_idle_lock_zero_never_locks(): void
    {
        SystemSettingsService::set(AdminPin::IDLE_SETTING, '0');
        $this->signedInHead(3600);
        $this->get('/_pin-test-page')->assertOk();
    }

    public function test_the_admin_changes_the_pin_with_the_current_one(): void
    {
        $this->signedInHead();
        $this->get(route('admin.pin'))->assertOk()->assertSee('Change your PIN');
        $this->http()->post(route('admin.pin.update'), ['current_pin' => '1111', 'pin' => '3691', 'pin_confirmation' => '3691'])
            ->assertSessionHasErrors('current_pin');
        $this->http()->post(route('admin.pin.update'), ['current_pin' => '2580', 'pin' => '3691', 'pin_confirmation' => '3691'])
            ->assertRedirect(route('admin.head.dashboard'));
        $this->assertTrue(Hash::check('3691', (string) DB::table('admins')->where('id', 1)->value('login_pin')));

        AdminPin::clear('admins', 1);
        $this->assertNull(DB::table('admins')->where('id', 1)->value('login_pin'));
    }
}
