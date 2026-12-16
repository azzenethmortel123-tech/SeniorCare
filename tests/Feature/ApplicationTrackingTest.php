<?php

namespace Tests\Feature;

use App\Services\ApplicationTracking;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ApplicationTrackingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        view()->share('errors', new ViewErrorBag());

        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id'); $table->string('role'); $table->string('status');
            $table->string('brgy_staff_name')->nullable(); $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('osca_id_no')->nullable();
            $table->string('first_name'); $table->string('middle_name')->nullable(); $table->string('last_name');
        });
        Schema::create('service_applications', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('service_slug'); $table->string('service_name');
            $table->string('status')->nullable(); $table->string('step_status')->nullable(); $table->string('reject_reason')->nullable();
            $table->timestamp('applied_at')->nullable(); $table->timestamps();
        });
        Schema::create('service_application_status_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('application_id'); $table->string('from_step_status')->nullable();
            $table->string('to_step_status')->nullable(); $table->unsignedBigInteger('changed_by')->nullable();
            $table->text('note')->nullable(); $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function ($table) {
            $table->id(); $table->string('recipient_type'); $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable(); $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable(); $table->string('title')->nullable(); $table->text('message')->nullable();
            $table->text('link')->nullable(); $table->boolean('is_read')->default(false); $table->timestamp('created_at')->nullable();
        });

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'San Isidro']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Rosa Reyes']);
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 1, 'osca_id_no' => '0101', 'first_name' => 'Ana', 'last_name' => 'Santos'],
            ['id' => 2, 'barangay_id' => 2, 'osca_id_no' => '0202', 'first_name' => 'Lito', 'last_name' => 'Garcia'],
        ]);
        DB::table('service_applications')->insert([
            ['id' => 123, 'senior_id' => 1, 'service_slug' => 'burial', 'service_name' => 'Burial Assistance', 'status' => 'Pending', 'step_status' => 'Received', 'applied_at' => '2026-03-02 08:00:00', 'created_at' => '2026-03-02 08:00:00', 'updated_at' => now()],
            ['id' => 124, 'senior_id' => 2, 'service_slug' => 'burial', 'service_name' => 'Burial Assistance', 'status' => 'Pending', 'step_status' => 'Pending', 'applied_at' => '2026-03-05 08:00:00', 'created_at' => '2026-03-05 08:00:00', 'updated_at' => now()],
        ]);
        DB::table('service_application_status_logs')->insert([
            ['application_id' => 123, 'from_step_status' => null, 'to_step_status' => 'Pending', 'note' => 'Application submitted by senior', 'created_at' => '2026-03-02 08:00:00'],
            ['application_id' => 123, 'from_step_status' => 'Pending', 'to_step_status' => 'Received', 'note' => 'Papers complete', 'created_at' => '2026-03-04 10:30:00'],
        ]);
    }

    private function as(string $role, int $id = 1)
    {
        $this->flushSession();

        return $this->withoutMiddleware()->withSession(['role' => $role, 'admin_id' => $id, 'full_name' => 'Officer', 'account_source' => $role === 'barangay_admin' ? 'barangay_admin' : 'admins']);
    }

    public function test_the_number_and_the_ways_it_can_be_typed(): void
    {
        $this->assertSame('OSCA-2026-00123', ApplicationTracking::number((object) ['id' => 123, 'applied_at' => '2026-03-02']));
        foreach (['OSCA-2026-00123', 'osca 2026 123', ' 2026-00123 ', '#123', 'OSCA2026-00123'] as $typed) {
            $this->assertSame(123, ApplicationTracking::parse($typed)[0], $typed);
        }
        $this->assertNull(ApplicationTracking::parse('Santos'));
        // The year must match the application.
        $this->assertNull(ApplicationTracking::find('OSCA-2025-00123'));
        $this->assertSame('2 days 2 hours', ApplicationTracking::duration(\Carbon\Carbon::parse('2026-03-02 08:00'), \Carbon\Carbon::parse('2026-03-04 10:30')));
    }

    public function test_staff_open_an_application_by_tracking_number_and_see_its_history(): void
    {
        foreach (['head_admin', 'encoder', 'federation_president'] as $role) {
            $this->as($role)->get(route('admin.applications.track', ['q' => 'osca-2026-00123']))
                ->assertRedirect(route('admin.applications.track.show', 123));
        }

        $this->as('encoder')->get(route('admin.applications.track.show', 123))->assertOk()
            ->assertSee('OSCA-2026-00123')->assertSee('Santos, Ana')->assertSee('Pending → Received')
            ->assertSee('after 2 days 2 hours')->assertSee('Papers complete');
    }

    public function test_a_name_search_lists_matches_and_the_barangay_only_finds_its_own(): void
    {
        $this->as('head_admin')->get(route('admin.applications.track', ['q' => 'Burial']))->assertOk()
            ->assertSeeText('2 application(s) found')->assertSee('OSCA-2026-00123')->assertSee('OSCA-2026-00124');

        $this->as('barangay_admin', 5)->get(route('admin.applications.track', ['q' => 'OSCA-2026-00123']))
            ->assertRedirect(route('admin.applications.track.show', 123));
        $this->as('barangay_admin', 5)->get(route('admin.applications.track', ['q' => 'OSCA-2026-00124']))->assertOk()
            ->assertSeeText('0 application(s) found');
        $this->as('barangay_admin', 5)->get(route('admin.applications.track', ['q' => 'Burial']))->assertOk()
            ->assertSee('Santos, Ana')->assertDontSee('Garcia, Lito');
        $this->as('barangay_admin', 5)->get(route('admin.applications.track.show', 124))->assertNotFound();
    }

    public function test_tracking_is_part_of_service_applications_and_shows_who_handles_it(): void
    {
        // Opened from inside Service Applications: a way back, the responsible office and who acts next.
        $this->as('head_admin')->get(route('admin.applications.track.show', 124))->assertOk()
            ->assertSee(route('admin.head.services'), false)->assertSee('Track application')
            ->assertSee('Responsible office')->assertSee('Now with')->assertSee('Federation')
            ->assertSee('Receive the application and check the requirements');
        $this->as('barangay_admin', 5)->get(route('admin.applications.track.show', 123))->assertOk()
            ->assertSee(route('barangay.applications'), false)->assertSee('Processing; the Federation marks it ready for pickup');

        // There is no separate "Track Application" menu item any more for these roles.
        $sidebar = file_get_contents(resource_path('views/admin/head/partials/sidebar.blade.php'))
            . file_get_contents(resource_path('views/barangay/partials/sidebar.blade.php'))
            . file_get_contents(resource_path('views/admin/federation/partials/sidebar.blade.php'));
        $this->assertStringNotContainsString('Track Application</a>', $sidebar);
        $this->assertStringNotContainsString("> Track Application\n", $sidebar);
    }

    public function test_routing_follows_each_kind_of_service(): void
    {
        $route = fn (string $slug, string $step) => \App\Services\ApplicationRouting::for((object) ['service_slug' => $slug, 'step_status' => $step]);

        $this->assertSame('Federation', $route('burial', 'Pending')['with']);
        $this->assertSame('Senior citizen', $route('burial', 'Ready for Pickup')['with']);
        $this->assertTrue($route('burial', 'Claimed')['done']);
        $this->assertSame("Mayor's Office", $route('provincial_incentive_85', "At Mayor's Office")['with']);
        $this->assertSame('Federation', $route('provincial_incentive_85', 'Pending')['with']);
    }
}
