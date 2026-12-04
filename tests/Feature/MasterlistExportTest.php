<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The Encoder checks the masterlist for missing or wrong data, then downloads it as a CSV. Nothing is sent to an LGU. */
class MasterlistExportTest extends TestCase
{
    private array $encoder = ['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins', 'full_name' => 'Pedro Encoder', 'admin' => 'encoder1'];
    private array $head = ['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins', 'full_name' => 'Juan Head', 'admin' => 'head'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('sitio_zones', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->unsignedBigInteger('barangay_id')]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->string('osca_id_no')->nullable();
            $t->string('last_name');
            $t->string('first_name');
            $t->string('middle_name')->nullable();
            $t->date('birthdate')->nullable();
            $t->integer('age')->nullable();
            $t->string('gender')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->unsignedBigInteger('sitio_zone_id')->nullable();
            $t->boolean('is_pwd')->nullable();
            $t->string('ip_status')->nullable();
            $t->string('social_pensioner')->nullable();
            $t->string('sss_gsis_pvao')->nullable();
            $t->string('status')->default('Pending');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->nullable();
            $t->timestamps();
        });
        Schema::create('senior_birthday_incentives', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->integer('year'), $t->string('status')->nullable()]);
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type')->nullable();
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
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
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('admins', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Juan Head', 'role' => 'head_admin'],
            ['id' => 2, 'username' => 'encoder1', 'full_name' => 'Pedro Encoder', 'role' => 'encoder'],
        ]);
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('sitio_zones')->insert(['id' => 1, 'name' => 'Barriohall', 'barangay_id' => 1]);
        DB::table('seniors')->insert([
            ['osca_id_no' => '1', 'last_name' => 'Saguid', 'first_name' => 'Camile', 'birthdate' => '1960-10-14', 'gender' => 'Female', 'barangay_id' => 1, 'sitio_zone_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0],
            ['osca_id_no' => '2', 'last_name' => 'Cruz', 'first_name' => 'Juan', 'birthdate' => '1950-01-02', 'gender' => 'Male', 'barangay_id' => 2, 'sitio_zone_id' => null, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0],
            ['osca_id_no' => null, 'last_name' => 'Pending', 'first_name' => 'Pia', 'birthdate' => '1955-03-03', 'gender' => 'Female', 'barangay_id' => 1, 'sitio_zone_id' => null, 'status' => 'Pending', 'active' => 1, 'is_deceased' => 0],
            ['osca_id_no' => '9', 'last_name' => 'Gone', 'first_name' => 'Gil', 'birthdate' => '1940-03-03', 'gender' => 'Male', 'barangay_id' => 1, 'sitio_zone_id' => null, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 1],
        ]);
    }

    public function test_data_check_lists_problems_for_the_selected_scope(): void
    {
        $this->withSession($this->encoder)->get(route('admin.encoder.masterlist_export'))
            ->assertOk()
            ->assertSee('Download CSV')
            ->assertDontSee('LGU');

        // The sample data has warnings only: Cruz has no sitio, and nobody answered the pension questions.
        $this->withSession($this->encoder)->get(route('admin.encoder.masterlist_export.check', ['scope' => 'approved']))
            ->assertOk()
            ->assertSee('No sitio / zone')
            ->assertSee('Cruz, Juan')
            ->assertSee('data-errors="0"', false)
            ->assertDontSee('Possible duplicate');

        DB::table('seniors')->insert([
            'osca_id_no' => '3', 'last_name' => 'Saguid', 'first_name' => 'Camile', 'birthdate' => '1960-10-14', 'gender' => 'Female',
            'barangay_id' => null, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
        ]);

        $this->withSession($this->encoder)->get(route('admin.encoder.masterlist_export.check', ['scope' => 'approved']))
            ->assertOk()
            ->assertSee('Possible duplicate record')
            ->assertSee('No barangay')
            ->assertSee('data-errors="3"', false); // 2 duplicates + 1 without a barangay
    }

    public function test_the_csv_has_the_chosen_scope_and_leaves_out_deceased_seniors(): void
    {
        $csv = $this->withSession($this->encoder)->get(route('admin.encoder.masterlist_export.download', ['scope' => 'approved']))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8')
            ->getContent();
        $this->assertStringContainsString('Saguid', $csv);
        $this->assertStringContainsString('Cruz', $csv);
        $this->assertStringNotContainsString('Pending', $csv);
        $this->assertStringNotContainsString('Gone', $csv);

        $all = $this->withSession($this->encoder)->get(route('admin.encoder.masterlist_export.download', ['scope' => 'all', 'barangay_id' => 1]))->getContent();
        $this->assertStringContainsString('Pending', $all);
        $this->assertStringNotContainsString('Cruz', $all);
        $this->assertTrue(DB::table('system_activity_logs')->where('action', 'masterlist_downloaded')->exists());

        $this->withSession($this->head)->get(route('admin.encoder.masterlist_export'))->assertForbidden();
    }
}
