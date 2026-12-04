<?php

namespace Tests\Feature;

use App\Services\PhilHealthAdvice;
use App\Services\ServiceCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PhilHealthAdviceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('seniors', function ($t) {
            $t->id();
            $t->string('first_name');
            $t->string('last_name');
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->timestamps();
        });
        (require base_path('database/migrations/2026_12_09_000001_add_philhealth_to_seniors.php'))->up();
        Schema::create('barangay_admin_accounts', function ($t) {
            $t->id();
            $t->string('role');
            $t->unsignedBigInteger('barangay_id')->nullable();
        });
        Schema::create('service_applications', function ($t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_slug')->nullable();
            $t->string('service_name')->nullable();
            $t->string('status')->default('Pending');
            $t->timestamp('applied_at')->nullable();
            $t->timestamps();
        });
        Schema::create('system_activity_logs', function ($t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action')->nullable();
            $t->string('target_type')->nullable();
            $t->string('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        $this->seedServiceSetup();

        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Cruz', 'barangay_id' => 1, 'has_philhealth' => 'No'],
            ['id' => 2, 'first_name' => 'Ben', 'last_name' => 'Reyes', 'barangay_id' => 2, 'has_philhealth' => null],
        ]);
        DB::table('barangay_admin_accounts')->insert([['id' => 7, 'role' => 'barangay_admin', 'barangay_id' => 1]]);
    }

    /** A PhilHealth service like the one the Head added on the live site (any id, any sub-class). */
    private function addPhilhealthService(string $status = 'Active'): string
    {
        $id = DB::table('osca_services')->insertGetId([
            'title' => 'PhilHealth Registration for Seniors',
            'description' => 'Lifetime PhilHealth coverage for senior citizens.',
            'office' => 'OSCA Office',
            'status' => $status,
            'service_type' => 'standard',
            'subclass_id' => DB::table('osca_services')->where('slug', 'id_replacement')->value('subclass_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ServiceCatalog::flush();

        return 'service-' . $id;
    }

    public function test_the_philhealth_service_is_read_from_the_services_set_up_by_the_head(): void
    {
        $this->assertNull(PhilHealthAdvice::service());

        $this->addPhilhealthService('Inactive');
        $this->assertNull(PhilHealthAdvice::service(), 'An inactive service is not recommended.');

        DB::table('osca_services')->where('title', 'like', 'PhilHealth%')->update(['status' => 'Active']);
        ServiceCatalog::flush();
        $service = PhilHealthAdvice::service();
        $this->assertSame('PhilHealth Registration for Seniors', $service['title']);
        $this->assertStringStartsWith('service-', $service['slug']);
    }

    public function test_senior_without_philhealth_is_told_to_apply_and_sees_when_already_applied(): void
    {
        $slug = $this->addPhilhealthService();
        $ana = DB::table('seniors')->find(1);
        $ben = DB::table('seniors')->find(2);

        $this->assertTrue(PhilHealthAdvice::needs($ana));
        $this->assertFalse(PhilHealthAdvice::needs($ben), 'Not recorded is not treated as "no PhilHealth".');

        $html = view('senior.partials.philhealth_advice', ['senior' => $ana])->render();
        $this->assertStringContainsString('Wala ka pang PhilHealth', $html);
        $this->assertStringContainsString(e(route('senior.services', ['apply' => $slug])), $html);
        $this->assertSame('', trim(view('senior.partials.philhealth_advice', ['senior' => $ben])->render()));

        DB::table('service_applications')->insert(['senior_id' => 1, 'service_slug' => $slug, 'service_name' => 'PhilHealth Registration for Seniors', 'status' => 'Pending']);
        $html = view('senior.partials.philhealth_advice', ['senior' => $ana])->render();
        $this->assertStringContainsString('Naka-apply ka na ng PhilHealth', $html);

        // A rejected application does not count; the advice comes back.
        DB::table('service_applications')->update(['status' => 'Rejected']);
        $this->assertNull(PhilHealthAdvice::openApplication(1));
    }

    public function test_barangay_and_encoder_record_philhealth_after_osca_confirms(): void
    {
        $encoder = $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 3, 'full_name' => 'Encoder One']);
        $encoder->post(route('seniors.philhealth', 2), ['has_philhealth' => 'Yes', 'philhealth_no' => '123456789012'])->assertRedirect();
        $ben = DB::table('seniors')->find(2);
        $this->assertSame('Yes', $ben->has_philhealth);
        $this->assertSame('12-345678901-2', $ben->philhealth_no);
        $this->assertSame('Encoder One', $ben->philhealth_updated_by);

        $encoder->post(route('seniors.philhealth', 2), ['has_philhealth' => 'Yes', 'philhealth_no' => '12345'])->assertSessionHasErrors('philhealth_no');

        $barangay = $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 7, 'full_name' => 'Brgy Admin']);
        $barangay->post(route('seniors.philhealth', 2), ['has_philhealth' => 'No'])->assertForbidden();
        $barangay->post(route('seniors.philhealth', 1), ['has_philhealth' => 'Yes'])->assertRedirect();
        $this->assertSame('Yes', DB::table('seniors')->where('id', 1)->value('has_philhealth'));

        // "No" clears the number.
        $this->withSession(['role' => 'encoder', 'admin_id' => 3, 'full_name' => 'Encoder One'])
            ->post(route('seniors.philhealth', 2), ['has_philhealth' => 'No', 'philhealth_no' => '123456789012'])->assertRedirect();
        $this->assertNull(DB::table('seniors')->where('id', 2)->value('philhealth_no'));
    }

    public function test_registration_rules_accept_a_12_digit_number_in_any_format(): void
    {
        $rules = PhilHealthAdvice::rules();
        $this->assertTrue(Validator::make(['has_philhealth' => 'Yes', 'philhealth_no' => '12-345678901-2'], $rules)->passes());
        $this->assertTrue(Validator::make(['has_philhealth' => 'No'], $rules)->passes());
        $this->assertFalse(Validator::make(['has_philhealth' => 'Yes', 'philhealth_no' => '12-3456'], $rules)->passes());
        $this->assertFalse(Validator::make(['has_philhealth' => 'Maybe'], $rules)->passes());
    }
}
