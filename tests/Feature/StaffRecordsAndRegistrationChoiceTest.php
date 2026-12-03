<?php

namespace Tests\Feature;

use App\Services\StaffPermissions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StaffRecordsAndRegistrationChoiceTest extends TestCase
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
        DB::table('admins')->insert(['id' => 3, 'username' => 'staff1', 'full_name' => 'Maria Staff', 'role' => 'staff']);

        $this->seedServiceSetup();
    }

    private function staff()
    {
        return $this->withoutMiddleware()->withSession(['admin_id' => 3, 'role' => 'staff', 'full_name' => 'Maria Staff']);
    }

    public function test_staff_sees_the_masterlist_and_a_record_but_not_health_until_allowed(): void
    {
        $this->staff()->get(route('staff.seniors'))->assertOk()->assertSee('Santos')->assertDontSee('Print');
        $this->staff()->get(route('staff.seniors.show', 1))->assertOk()
            ->assertSee('Health information is hidden')
            ->assertDontSee('Diabetes Mellitus');
        $this->staff()->get(route('staff.seniors.print'))->assertForbidden();

        StaffPermissions::save(3, ['view_health', 'print_masterlist']);

        $this->staff()->get(route('staff.seniors.show', 1))->assertOk()->assertSee('Diabetes Mellitus');
        $this->staff()->get(route('staff.seniors'))->assertSee('Print');
    }

    public function test_only_the_head_sets_staff_access_and_only_for_staff_accounts(): void
    {
        DB::table('admins')->insert(['id' => 4, 'username' => 'enc', 'role' => 'encoder']);
        Schema::create('system_activity_logs', function ($t) {
            $t->id();
            foreach (['actor_name', 'actor_role', 'action', 'target_type', 'target_name', 'ip_address'] as $column) {
                $t->string($column)->nullable();
            }
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->unsignedBigInteger('target_id')->nullable();
            $t->text('description')->nullable();
            $t->text('user_agent')->nullable();
            $t->timestamps();
        });
        $head = fn () => $this->withoutMiddleware()->withSession(['admin_id' => 1, 'role' => 'head_admin']);

        $head()->post(route('admin.head.accounts.staff_access', 3), ['permissions' => ['view_documents', 'not_a_permission']])->assertSessionHasErrors();
        $head()->post(route('admin.head.accounts.staff_access', 3), ['permissions' => ['view_documents']])->assertSessionHas('success');
        $head()->post(route('admin.head.accounts.staff_access', 4), ['permissions' => ['view_health']])->assertNotFound();

        $this->assertSame(['view_documents'], StaffPermissions::granted(3));
        $this->assertSame([], StaffPermissions::granted(4));
    }

    public function test_switches_only_limit_staff(): void
    {
        session(['role' => 'encoder', 'admin_id' => 4]);
        $this->assertTrue(StaffPermissions::allows('view_health'));

        session(['role' => 'staff', 'admin_id' => 3]);
        $this->assertFalse(StaffPermissions::allows('view_health'));
    }

    public function test_staff_monitors_applications_without_actions(): void
    {
        DB::table('service_applications')->insert([
            ['senior_id' => 1, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement', 'step_status' => 'Pending', 'applied_at' => now(), 'updated_at' => now()],
            ['senior_id' => 1, 'service_slug' => 'provincial_incentive_75', 'service_name' => 'Provincial Incentive (75-79)', 'step_status' => 'Verified', 'applied_at' => now(), 'updated_at' => now()],
        ]);

        $this->staff()->get(route('staff.applications', ['kind' => 'incentives']))->assertOk()
            ->assertSee('Provincial Incentive (75-79)')
            ->assertDontSee('ID Replacement')
            ->assertDontSee('Verify</button>', false);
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
