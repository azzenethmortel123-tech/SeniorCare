<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** The admin picks the role (and barangay), then types the username and password; the role must belong to the account. */
class AdminLoginByAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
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

        $password = Hash::make('secret-pass');
        foreach (['head' => 'head_admin', 'enc' => 'encoder', 'sys' => 'system_admin', 'fed' => 'federation_president', 'old-mswdo' => 'mswdo_president'] as $username => $role) {
            DB::table('admins')->insert(['username' => $username, 'full_name' => ucfirst($username), 'password' => $password, 'role' => $role, 'active' => 1]);
        }
        DB::table('admins')->insert(['username' => 'gone', 'password' => $password, 'role' => 'encoder', 'active' => 0]);
        DB::table('barangay_admin_accounts')->insert(['barangay_id' => 3, 'username' => 'brgy', 'password' => $password, 'brgy_staff_name' => 'Brgy Admin']);
    }

    private function login(string $username, string $password = 'secret-pass', array $fields = [])
    {
        return $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)->from(route('admin.login'))
            ->post(route('admin.login.submit'), array_merge(['username' => $username, 'password' => $password], $this->roleFields($username), $fields));
    }

    /** What the login form sends: the account's own role, and the barangay of a Barangay Admin. */
    private function roleFields(string $username): array
    {
        $brgy = DB::table('barangay_admin_accounts')->where('username', $username)->first();
        if ($brgy) {
            return ['role' => 'barangay_admin', 'barangay_id' => $brgy->barangay_id];
        }
        $role = DB::table('admins')->where('username', $username)->value('role');

        return ['role' => in_array($role, \App\Services\AdminRoles::all(), true) ? $role : 'encoder'];
    }

    public function test_the_chosen_role_and_barangay_must_match_the_account(): void
    {
        $this->get(route('admin.login'))->assertOk()->assertSee('Choose your role')->assertSee('Choose your barangay');
        $this->login('enc', 'secret-pass', ['role' => ''])->assertSessionHasErrors('role');
        $this->login('brgy', 'secret-pass', ['barangay_id' => ''])->assertSessionHasErrors('barangay_id');

        $this->login('enc', 'secret-pass', ['role' => 'head_admin'])->assertSessionHasErrors('login');
        $this->assertNull(session('role'));
        $this->travel(6)->minutes();
        $this->login('brgy', 'secret-pass', ['barangay_id' => 4])->assertSessionHasErrors('login');
        $this->assertNull(session('role'));
    }

    public function test_an_encoder_who_is_also_system_admin_picks_the_role_at_login(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('admins', 'switch_role')) {
            Schema::table('admins', fn (Blueprint $t) => $t->string('switch_role')->nullable());
        }
        DB::table('admins')->where('username', 'enc')->update(['switch_role' => 'system_admin']);

        $this->login('enc', 'secret-pass', ['role' => 'system_admin'])->assertRedirect(route('admin.system.dashboard'));
        $this->assertSame('system_admin', session('role'));
        $this->flushSession();
        $this->login('enc')->assertRedirect(route('admin.encoder.dashboard'));
        $this->assertSame('encoder', session('role'));
    }

    public function test_each_role_goes_straight_to_its_own_page(): void
    {
        $expected = [
            ['head', 'admin.head.dashboard', 'head_admin'],
            ['enc', 'admin.encoder.dashboard', 'encoder'],
            ['sys', 'admin.system.dashboard', 'system_admin'],
            ['fed', 'admin.federation.dashboard', 'federation_president'],
            ['brgy', 'barangay.dashboard', 'barangay_admin'],
        ];
        foreach ($expected as [$username, $route, $role]) {
            $this->flushSession();
            $this->login($username)->assertRedirect(route($route));
            $this->assertSame($role, session('role'), $username);
            if ($role === 'barangay_admin') {
                $this->assertSame(3, (int) session('barangay_id'));
            }
        }
    }

    public function test_a_removed_lgu_role_cannot_sign_in(): void
    {
        $this->login('old-mswdo')->assertSessionHasErrors(['login' => 'Incorrect username or password, or the account is inactive.']);
        $this->assertNull(session('role'));
    }

    public function test_wrong_password_and_inactive_accounts_do_not_sign_in(): void
    {
        $this->login('enc', 'wrong')->assertSessionHasErrors('login');
        $this->assertSame(1, (int) DB::table('admins')->where('username', 'enc')->value('failed_login_attempts'));
        $this->travel(6)->minutes();
        $this->login('gone')->assertSessionHasErrors(['login' => 'Incorrect username or password, or the account is inactive.']);
        $this->travel(6)->minutes();
        $this->login('nobody')->assertSessionHasErrors('login');
        $this->assertNull(session('role'));
    }

    public function test_wrong_credentials_lock_the_login_form_for_a_few_minutes(): void
    {
        $this->login('nobody', 'guess')->assertSessionHasErrors('login');
        $this->get(route('admin.login'))->assertOk()->assertSee('data-form-lock="adminLoginForm"', false)->assertSee('5:00');

        // Even the right password waits until the form opens again, and the account is not counted.
        $this->login('enc')->assertSessionHasErrors(['login' => 'Too many wrong tries. Wait until the login form opens again.']);
        $this->assertNull(session('role'));
        $this->assertSame(0, (int) DB::table('admins')->where('username', 'enc')->value('failed_login_attempts'));

        $this->travel(5)->minutes();
        $this->travel(1)->seconds();
        $this->get(route('admin.login'))->assertOk()->assertDontSee('data-form-lock=', false);
        $this->login('enc')->assertRedirect(route('admin.encoder.dashboard'));
    }
}
