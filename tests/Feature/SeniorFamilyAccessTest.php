<?php

namespace Tests\Feature;

use App\Services\SeniorFamilyAccess;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/** Family access: request with the senior's OSCA ID, Barangay approval, sign-in, limits and removal. */
class SeniorFamilyAccessTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('account_claim_status')->default('active');
        });
        foreach ([
            '2027_01_04_000001_create_senior_device_sessions_and_notice_settings.php',
            '2027_01_14_000004_create_senior_family_accounts_table.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
        Schema::create('system_activity_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active'); $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangay_admin_accounts')->insert([['id' => 1, 'barangay_id' => 1], ['id' => 2, 'barangay_id' => 2]]);

        // A page behind the senior sign-in check, to see what the check lets through.
        Route::middleware(['web', 'senior.auth'])->get('/_family-probe', fn () => 'inside')->name('senior.probe');
    }

    private function request(object $senior, array $overrides = [])
    {
        return $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->post(route('family.register.store'), array_merge([
                'osca_id_no' => $senior->osca_id_no,
                'birthdate' => $senior->birthdate,
                'full_name' => 'Maria Santos',
                'relation' => 'Daughter',
                'phone' => '09171234567',
                'username' => 'maria.santos',
                'password' => 'Secret123',
                'password_confirmation' => 'Secret123',
                'consent' => '1',
            ], $overrides));
    }

    private function asBarangay(int $adminId)
    {
        return $this->withoutMiddleware()->withSession(['admin_id' => $adminId, 'role' => 'barangay_admin', 'full_name' => 'Brgy Sec']);
    }

    public function test_a_family_member_asks_with_the_osca_id_and_one_family_member_per_senior(): void
    {
        $ana = $this->senior(70, ['osca_id_no' => '0123-2024']);

        $this->request($ana, ['birthdate' => '1950-01-01'])->assertSessionHasErrors('osca_id_no');
        $this->request($ana, ['osca_id_no' => '0123 2024'])->assertRedirect(route('family.login.form'));

        $row = DB::table('senior_family_accounts')->first();
        $this->assertSame('pending', $row->status);
        $this->assertSame('09171234567', $row->phone);
        $this->assertNotNull($row->consented_at);
        $this->assertTrue(DB::table('notifications')->where('recipient_barangay_id', 1)->where('type', 'family_access')->exists());
        $this->assertTrue(DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', $ana->id)->where('type', 'family_access')->exists());

        // Only one family member per senior; a username in use cannot be taken.
        $this->request($ana, ['username' => 'other.one'])->assertSessionHasErrors('osca_id_no');
        $ben = $this->senior(72, ['first_name' => 'Ben', 'osca_id_no' => '0456-2024']);
        $this->request($ben, ['username' => 'Maria.Santos'])->assertSessionHasErrors('username');

        // A senior who is not Approved cannot get family access.
        $carla = $this->senior(66, ['first_name' => 'Carla', 'osca_id_no' => '0789-2024', 'status' => 'Pending']);
        $this->request($carla, ['username' => 'carla.fam'])->assertSessionHasErrors('osca_id_no');
        $this->assertSame(1, DB::table('senior_family_accounts')->count());
    }

    public function test_only_the_seniors_barangay_decides_and_sign_in_waits_for_approval(): void
    {
        $ana = $this->senior(70, ['osca_id_no' => '0123-2024']);
        $this->request($ana);
        $id = DB::table('senior_family_accounts')->value('id');
        $login = fn () => $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class)
            ->from(route('family.login.form'))
            ->post(route('family.login'), ['username' => 'maria.santos', 'password' => 'Secret123']);

        $login()->assertSessionHasErrors('login');
        $this->assertStringContainsString('Hinihintay', session('errors')->first('login'));

        $this->asBarangay(2)->post(route('barangay.family_access.review', $id), ['decision' => 'approve'])->assertNotFound();
        $this->asBarangay(1)->post(route('barangay.family_access.review', $id), ['decision' => 'reject'])->assertSessionHasErrors('note');
        $this->asBarangay(1)->get(route('barangay.family_access'))->assertOk()->assertSee('Maria Santos')->assertSee('0123-2024');
        $this->asBarangay(1)->post(route('barangay.family_access.review', $id), ['decision' => 'approve'])->assertSessionHas('success');
        $this->assertSame('approved', DB::table('senior_family_accounts')->where('id', $id)->value('status'));
        $this->assertSame('Brgy Sec', DB::table('senior_family_accounts')->where('id', $id)->value('reviewed_by_name'));

        $this->withMiddleware()->flushSession();
        $login()->assertRedirect(route('senior.dashboard'));
        $this->assertSame($ana->id, session('senior_id'));
        $this->assertSame($id, session(SeniorFamilyAccess::SESSION_KEY));
        $this->assertSame('Family member Maria Santos (Daughter)', SeniorFamilyAccess::submittedBy());
        $device = DB::table('senior_device_sessions')->first();
        $this->assertSame($id, (int) $device->family_account_id);
        $this->assertStringStartsWith('Kapamilya: Maria Santos', $device->device_name);
    }

    public function test_a_family_session_cannot_open_account_settings_and_ends_when_access_is_removed(): void
    {
        // The senior has no online account of their own: family access still works.
        $ana = $this->senior(70, ['osca_id_no' => '0123-2024', 'account_claim_status' => 'unclaimed']);
        $id = DB::table('senior_family_accounts')->insertGetId([
            'senior_id' => $ana->id, 'full_name' => 'Maria Santos', 'relation' => 'Daughter', 'username' => 'maria',
            'password' => Hash::make('x'), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $session = ['senior_id' => $ana->id, SeniorFamilyAccess::SESSION_KEY => $id, 'family_name' => 'Maria Santos', 'family_label' => 'Family member Maria Santos (Daughter)'];

        $this->withSession($session)->get('/_family-probe')->assertOk()->assertSee('inside');
        $this->withSession($session)->get(route('senior.account.settings'))->assertRedirect(route('senior.dashboard'))->assertSessionHas('warning');
        $this->withSession($session)->post(route('senior.representatives.store'), ['full_name' => 'X'])->assertRedirect(route('senior.dashboard'));

        // Removed by the Barangay: the family member is signed out at once.
        $account = DB::table('senior_family_accounts')->find($id);
        $this->assertTrue(SeniorFamilyAccess::decide($account, 'revoke', null, 'Brgy Sec'));
        $this->withSession($session)->get('/_family-probe')->assertRedirect(route('family.login.form'));

        // Without family access the unclaimed senior is not let in.
        $this->withSession(['senior_id' => $ana->id])->get('/_family-probe')->assertRedirect(route('senior.login.form'));
    }

    public function test_the_senior_removes_their_family_member_and_the_devices_are_signed_out(): void
    {
        $ana = $this->senior(70, ['osca_id_no' => '0123-2024']);
        $id = DB::table('senior_family_accounts')->insertGetId([
            'senior_id' => $ana->id, 'full_name' => 'Maria Santos', 'relation' => 'Daughter', 'username' => 'maria',
            'password' => Hash::make('x'), 'status' => 'approved', 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('senior_device_sessions')->insert([
            ['senior_id' => $ana->id, 'device_name' => 'Kapamilya: Maria · Chrome', 'family_account_id' => $id, 'last_activity' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['senior_id' => $ana->id, 'device_name' => 'Chrome', 'family_account_id' => null, 'last_activity' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withoutMiddleware()->withSession(['senior_id' => $ana->id, 'senior_name' => 'Ana Santos'])
            ->post(route('senior.account.family.revoke'))->assertSessionHas('status');

        $this->assertSame('revoked', DB::table('senior_family_accounts')->where('id', $id)->value('status'));
        $this->assertNotNull(DB::table('senior_device_sessions')->where('family_account_id', $id)->value('revoked_at'));
        $this->assertNull(DB::table('senior_device_sessions')->whereNull('family_account_id')->value('revoked_at'));
        $this->assertNull(SeniorFamilyAccess::current($ana->id));
    }
}
