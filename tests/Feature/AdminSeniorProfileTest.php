<?php

namespace Tests\Feature;

use App\Services\AdminSeniorLink;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** An admin who is 60 or older sees where they stand as a senior; staff can take requirement photos with the camera. */
class AdminSeniorProfileTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('seniors', function ($table) {
            $table->string('username')->nullable();
            $table->string('account_claim_status')->default('active');
        });
        Schema::create('admins', function ($table) {
            $table->id(); $table->string('username'); $table->string('full_name')->nullable(); $table->string('role');
            $table->string('position')->nullable(); $table->string('contact_number')->nullable(); $table->string('email')->nullable();
            $table->string('address')->nullable(); $table->string('photo_path')->nullable(); $table->unsignedBigInteger('osca_member_id')->nullable();
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('username'); $table->string('brgy_staff_name')->nullable();
            $table->string('role')->default('barangay_admin'); $table->string('status')->default('Active'); $table->string('contact_number')->nullable();
            $table->string('phone')->nullable(); $table->string('email')->nullable(); $table->string('address')->nullable(); $table->string('photo_path')->nullable();
            $table->timestamp('archived_at')->nullable();
        });
        (require database_path('migrations/2027_01_16_000001_add_birthdate_to_admin_accounts.php'))->up();
    }

    public function test_the_senior_record_of_an_admin_is_found_by_name_and_birthday_from_60(): void
    {
        $born = now()->subYears(64)->toDateString();
        $this->senior(64, ['first_name' => 'Rosa', 'last_name' => 'Dela Cruz', 'birthdate' => $born, 'osca_id_no' => 'OSCA-77', 'username' => 'rosa', 'account_claim_status' => 'active']);

        $this->assertNull(AdminSeniorLink::for('Rosa M. Dela Cruz', now()->subYears(59)->toDateString()));
        $link = AdminSeniorLink::for('Rosa M. Dela Cruz', $born);
        $this->assertSame('account', $link['state']);
        $this->assertSame('OSCA-77', $link['osca_id']);
        $this->assertStringEndsWith('/senior/login', $link['link']);

        // A record without an online account: open it with the OSCA ID.
        DB::table('seniors')->update(['username' => null, 'account_claim_status' => 'unclaimed']);
        $this->assertSame('no_account', AdminSeniorLink::for('Rosa Dela Cruz', $born)['state']);
        $this->assertStringEndsWith('/senior/register/record', AdminSeniorLink::for('Rosa Dela Cruz', $born)['link']);

        // Another name or birthday: no record, register as a senior.
        $this->assertSame('none', AdminSeniorLink::for('Rosa Santos', $born)['state']);
        $this->assertSame('none', AdminSeniorLink::for('Rosa Dela Cruz', now()->subYears(70)->toDateString())['state']);

        // Two records that fit are never guessed between.
        $this->senior(64, ['first_name' => 'Rosa', 'last_name' => 'Dela Cruz', 'birthdate' => $born]);
        $this->assertSame('none', AdminSeniorLink::for('Rosa Dela Cruz', $born)['state']);
    }

    public function test_a_barangay_admin_saves_their_birthday_and_gets_the_senior_box(): void
    {
        DB::table('barangay_admin_accounts')->insert(['id' => 3, 'barangay_id' => 1, 'username' => 'kap', 'brgy_staff_name' => 'Pedro Reyes']);
        $session = ['admin_id' => 3, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin'];

        $this->withoutMiddleware()->withSession($session)->postJson(route('admin.profile.birthdate'), ['birthdate' => now()->subYears(10)->toDateString()])
            ->assertStatus(422);
        $this->withoutMiddleware()->withSession($session)->postJson(route('admin.profile.birthdate'), ['birthdate' => now()->subYears(45)->toDateString()])
            ->assertOk()->assertJson(['senior' => null]);
        $this->withoutMiddleware()->withSession($session)->postJson(route('admin.profile.birthdate'), ['birthdate' => now()->subYears(61)->toDateString()])
            ->assertOk()->assertJsonPath('senior.state', 'none')->assertJsonPath('birthday_text', fn ($text) => str_contains($text, '61 years old'));
        $this->assertSame(now()->subYears(61)->toDateString(), substr((string) DB::table('barangay_admin_accounts')->where('id', 3)->value('birthdate'), 0, 10));
    }

    public function test_the_staff_requirement_fields_have_the_camera_button(): void
    {
        $html = view('partials.requirement_slots_staff', ['slots' => [[
            'index' => 0, 'label' => 'Valid ID', 'office_original' => false, 'required' => true, 'options' => [], 'covered_by' => null,
            'back' => true, 'kind' => 'Valid ID', 'any_id' => false, 'id_type' => 'UMID',
        ]]])->render();

        $this->assertSame(2, substr_count($html, 'data-camera>'));
        $this->assertStringContainsString('capture="environment"', $html);
        $this->assertStringContainsString('Take a photo', $html);
    }
}
