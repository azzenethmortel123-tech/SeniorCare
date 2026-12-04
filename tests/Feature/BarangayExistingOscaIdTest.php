<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class BarangayExistingOscaIdTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        View::share('errors', new ViewErrorBag());

        Schema::create('barangays', fn ($t) => [$t->id(), $t->string('name')]);
        Schema::create('sitio_zones', fn ($t) => [$t->id(), $t->unsignedBigInteger('barangay_id'), $t->string('name')]);
        Schema::create('seniors', function ($t) {
            $t->id();
            $t->string('first_name');
            $t->string('middle_name')->nullable();
            $t->string('last_name');
            $t->string('osca_id_no')->nullable();
            $t->date('birthdate')->nullable();
            $t->integer('age')->nullable();
            $t->string('gender')->nullable();
            $t->string('civil_status')->nullable();
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->default(0);
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->unsignedBigInteger('sitio_zone_id')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('has_illnesses')->nullable();
        });
        Schema::create('senior_illnesses', fn ($t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('illness_name'), $t->string('treatment_status')->nullable()]);
        Schema::create('senior_documents', fn ($t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('doc_type')->nullable(), $t->string('file_path')->nullable()]);
        Schema::create('service_applications', fn ($t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('service_slug')->nullable(), $t->string('service_name'), $t->string('step_status')->nullable(), $t->timestamp('applied_at')->nullable(), $t->timestamp('updated_at')->nullable()]);
        Schema::create('system_settings', fn ($t) => [$t->id(), $t->string('setting_key')->unique(), $t->text('setting_value')->nullable(), $t->timestamps()]);
        Schema::create('admins', fn ($t) => [$t->id(), $t->string('username'), $t->string('full_name')->nullable(), $t->string('password')->nullable(), $t->string('role'), $t->boolean('active')->default(1)]);

        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('seniors')->insert(['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => '1950-01-01', 'barangay_id' => 1]);
        DB::table('senior_illnesses')->insert(['senior_id' => 1, 'illness_name' => 'Diabetes Mellitus', 'treatment_status' => 'Hindi']);

        $this->seedServiceSetup();
    }

    public function test_a_barangay_cannot_add_a_record_with_an_existing_osca_id(): void
    {
        Schema::create('barangay_admin_accounts', fn ($t) => [$t->id(), $t->unsignedBigInteger('barangay_id'), $t->string('role')->default('barangay_admin'), $t->string('status')->default('Active'), $t->timestamp('archived_at')->nullable()]);
        DB::table('barangay_admin_accounts')->insert(['id' => 9, 'barangay_id' => 1]);

        $this->withoutMiddleware()->withSession(['admin_id' => 9, 'role' => 'barangay_admin'])
            ->post(route('barangay.seniors.register.submit'), ['has_osca_id' => '1', 'registration_type' => 'existing', 'osca_id_no' => 'B-1'])
            ->assertSessionHasErrors('has_osca_id');
        $this->assertSame(1, DB::table('seniors')->count());
    }
}
