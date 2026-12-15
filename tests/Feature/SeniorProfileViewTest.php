<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** One senior profile pop-up for every admin; only the Barangay and Encoder edit, and edits are logged. */
class SeniorProfileViewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangays', fn (Blueprint $table) => [$table->id(), $table->string('name')]);
        Schema::create('sitio_zones', fn (Blueprint $table) => [$table->id(), $table->unsignedBigInteger('barangay_id'), $table->string('name')]);
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->unsignedBigInteger('sitio_zone_id')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->string('birthplace')->nullable();
            $table->string('gender')->nullable();
            $table->string('civil_status')->nullable();
            $table->string('spouse_name')->nullable();
            $table->string('education_level')->nullable();
            $table->string('annual_income')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('ip_status')->nullable();
            $table->string('social_pensioner')->nullable();
            $table->string('sss_gsis_pvao')->nullable();
            $table->boolean('is_pwd')->default(false);
            $table->string('remarks')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('senior_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path')->nullable();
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

        DB::table('barangays')->insert([['id' => 8, 'name' => 'Conrazon'], ['id' => 9, 'name' => 'Alcadesma']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 8, 'role' => 'barangay_admin', 'status' => 'Active']);
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 8, 'first_name' => 'Minda', 'last_name' => 'Nisperos', 'birthdate' => '1950-01-01', 'birthplace' => 'Bansud', 'gender' => 'Female', 'phone' => '0917'],
            ['id' => 2, 'barangay_id' => 9, 'first_name' => 'Pedro', 'last_name' => 'Juarez', 'birthdate' => '1951-02-02', 'birthplace' => 'Bansud', 'gender' => 'Male', 'phone' => null],
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAdminRole::class);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'last_name' => 'Nisperos', 'first_name' => 'Minda', 'birthdate' => '1950-01-01',
            'birthplace' => 'Bansud', 'gender' => 'Female', 'phone' => '0917', 'barangay_id' => 8,
        ], $overrides);
    }

    public function test_head_admin_sees_the_profile_without_edit_actions(): void
    {
        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get(route('admin.seniors.profile', 1))
            ->assertOk()
            ->assertSee('Nisperos, Minda')
            ->assertSee('Activity &amp; Changes', false)
            ->assertDontSee('Edit information');
    }

    public function test_encoder_and_barangay_get_edit_links_that_open_as_full_pages(): void
    {
        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get(route('admin.seniors.profile', 1))
            ->assertOk()
            ->assertSee('Edit information')
            ->assertSee('target="_top"', false);

        $this->withSession(['admin_id' => 5, 'role' => 'barangay_admin'])
            ->get(route('admin.seniors.profile', 1))
            ->assertOk()
            ->assertSee(route('barangay.seniors.edit', 1));
    }

    public function test_barangay_cannot_open_or_edit_another_barangays_senior(): void
    {
        $session = ['admin_id' => 5, 'role' => 'barangay_admin'];

        $this->withSession($session)->get(route('admin.seniors.profile', 2))->assertNotFound();
        $this->withSession($session)->get(route('barangay.seniors.edit', 2))->assertNotFound();
        $this->withSession($session)->post(route('barangay.seniors.update', 2), $this->form())->assertNotFound();
    }

    public function test_barangay_edit_is_logged_and_cannot_move_the_senior(): void
    {
        $this->withSession(['admin_id' => 5, 'role' => 'barangay_admin', 'full_name' => 'Brgy Conrazon'])
            ->post(route('barangay.seniors.update', 1), $this->form(['phone' => '0999', 'barangay_id' => 9]))
            ->assertRedirect(route('barangay.seniors.show', 1));

        $senior = DB::table('seniors')->find(1);
        $this->assertSame('0999', $senior->phone);
        $this->assertSame(8, (int) $senior->barangay_id);

        $log = DB::table('system_activity_logs')->where('action', 'senior_info_updated')->first();
        $this->assertNotNull($log);
        $this->assertSame('Brgy Conrazon', $log->actor_name);
        $this->assertStringContainsString('Phone: 0917 → 0999', $log->description);
        $this->assertStringNotContainsString('Barangay:', $log->description);
    }

    public function test_encoder_edit_logs_only_what_changed(): void
    {
        $this->withSession(['admin_id' => 2, 'role' => 'encoder', 'full_name' => 'Ana Encoder'])
            ->post(route('admin.encoder.senior_management.edit.pending.submit', 2), $this->form([
                'last_name' => 'Juarez', 'first_name' => 'Pedrito', 'birthdate' => '1951-02-02',
                'gender' => 'Male', 'phone' => null, 'barangay_id' => 9,
            ]))
            ->assertRedirect(route('admin.encoder.senior_management.show', 2));

        $log = DB::table('system_activity_logs')->where('target_id', 2)->first();
        $this->assertSame('Ana Encoder', $log->actor_name);
        $this->assertSame('Changed First name: Pedro → Pedrito (Encoder)', $log->description);

        // Saving again with nothing different adds no log.
        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->post(route('admin.encoder.senior_management.edit.pending.submit', 2), $this->form([
                'last_name' => 'Juarez', 'first_name' => 'Pedrito', 'birthdate' => '1951-02-02',
                'gender' => 'Male', 'phone' => null, 'barangay_id' => 9,
            ]));
        $this->assertSame(1, DB::table('system_activity_logs')->count());
    }
}
