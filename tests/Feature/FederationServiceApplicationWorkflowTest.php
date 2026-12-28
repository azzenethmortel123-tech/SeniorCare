<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FederationServiceApplicationWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);

        Schema::disableForeignKeyConstraints();
        foreach (['service_application_status_logs', 'service_applications', 'senior_birthday_incentives', 'system_activity_logs', 'notifications', 'seniors', 'barangays', 'barangay_admin_accounts', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username');
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('barangay_id');
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->boolean('active')->default(true);
        });
        Schema::create('senior_birthday_incentives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedSmallInteger('year');
            $table->string('status')->nullable();
        });
        Schema::create('service_applications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('service_slug');
            $table->string('service_name');
            $table->string('status')->nullable();
            $table->string('step_status')->default('Pending');
            $table->text('reject_reason')->nullable();
            $table->text('requirement_file_path')->nullable();
            $table->text('requirement_file_name')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
        Schema::create('service_application_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->string('from_step_status')->nullable();
            $table->string('to_step_status');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->string('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'federation', 'password' => 'test', 'role' => 'federation_president', 'active' => 1],
            ['id' => 2, 'username' => 'encoder', 'password' => 'test', 'role' => 'encoder', 'active' => 1],
            ['id' => 3, 'username' => 'head', 'password' => 'test', 'role' => 'head_admin', 'active' => 1],
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'San Isidro']);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 1,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Juan',
            'last_name' => 'Dela Cruz',
            'email' => null,
            'barangay_id' => 1,
        ]);
        DB::table('service_applications')->insert([
            'id' => 1,
            'senior_id' => 1,
            'service_slug' => 'osca_document',
            'service_name' => 'OSCA Document',
            'step_status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_service_applications_are_federation_only_and_federation_can_accept_them(): void
    {
        $this->assertTrue(Route::has('admin.federation.service_applications.index'));
        // The Encoder has its own page, only for services of the OSCA Office itself.
        $this->assertContains('admin.role:encoder', Route::getRoutes()->getByName('admin.encoder.service_applications.index')->gatherMiddleware());
        $this->assertFalse(Route::has('admin.services.approve'));
        $this->assertFalse(Route::has('admin.services.reject'));
        $this->assertFalse(Route::has('admin.services.forward'));
        $this->assertFalse(Route::has('admin.head.services.requirement_file'));
        $route = Route::getRoutes()->getByName('admin.federation.service_applications.index');
        $this->assertContains('admin.role:federation_president', $route->gatherMiddleware());

        $this->withSession(['role' => 'encoder', 'admin_id' => 2])
            ->get('http://localhost/admin/federation/service-applications')
            ->assertForbidden();

        $federationSession = ['role' => 'federation_president', 'admin_id' => 1];
        // Same layout as the OSCA Head: services by category, then "View" opens who applied.
        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/service-applications')
            ->assertOk()
            ->assertSee('All applications')
            ->assertSee('Processing');
        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/service-applications/service/all')
            ->assertOk()
            ->assertSee('Dela Cruz, Juan');
        // Old step links still land on the new page.
        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/service-applications?stage=Received')
            ->assertRedirect(route('admin.federation.service_applications.service', ['service' => 'all', 'stage' => 'processing', 'step' => 'Received']));

        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/service-applications/1')
            ->assertOk()
            ->assertSee('Applicant details')
            ->assertSee('Required documents');

        Storage::fake('public');
        Storage::disk('public')->put('service-applications/first.pdf', 'first');
        Storage::disk('public')->put('service-applications/second.pdf', 'second');
        DB::table('service_applications')->where('id', 1)->update([
            'requirement_file_path' => json_encode([
                'service-applications/first.pdf',
                'service-applications/second.pdf',
            ]),
            'requirement_file_name' => json_encode(['first.pdf', 'second.pdf']),
        ]);
        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/service-applications/1/requirement-file?file=1')
            ->assertDownload('second.pdf');

        $this->withSession($federationSession)
            ->post('http://localhost/admin/federation/service-applications/1/receive')
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->withSession($federationSession)
            ->post('http://localhost/admin/federation/service-applications/1/receive')
            ->assertStatus(409);

        $this->assertDatabaseHas('service_applications', [
            'id' => 1,
            'step_status' => 'Received',
        ]);
        $this->assertDatabaseHas('service_application_status_logs', [
            'application_id' => 1,
            'from_step_status' => 'Pending',
            'to_step_status' => 'Received',
            'changed_by' => 1,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_type' => 'senior',
            'recipient_id' => 1,
            'type' => 'status_update',
        ]);
        $this->assertSame(1, DB::table('service_application_status_logs')->where('application_id', 1)->count());
        $audit = DB::table('system_activity_logs')->where('action', 'service_application_step_changed')->where('target_id', 1)->first();
        $this->assertNotNull($audit, 'The step is in the audit log too.');
        $this->assertStringContainsString('Pending → Received', $audit->description);
        $this->assertSame(1, DB::table('notifications')->where('recipient_id', 1)->where('type', 'status_update')->count());
    }

    public function test_only_federation_can_accept_service_applications(): void
    {
        foreach ([
            ['role' => 'encoder', 'admin_id' => 2, 'account_source' => 'admins'],
            ['role' => 'head_admin', 'admin_id' => 3, 'account_source' => 'admins'],
            ['role' => 'barangay_admin', 'admin_id' => 1, 'account_source' => 'barangay_admin'],
        ] as $session) {
            $this->withSession($session)
                ->post('http://localhost/admin/federation/service-applications/1/receive')
                ->assertForbidden();
        }

        // Not an OSCA Office service, so the Encoder's own page cannot take it either.
        $this->withSession(['role' => 'encoder', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post('http://localhost/admin/encoder/service-applications/1/receive')
            ->assertForbidden();

        $this->assertDatabaseHas('service_applications', [
            'id' => 1,
            'step_status' => 'Pending',
        ]);
        $this->assertSame(0, DB::table('service_application_status_logs')->count());
    }

    /** Services Offered with ID Replacement (OSCA Office) as service-1 and a Mayor's Office aid as service-2. */
    private function withOscaOfficeService(): void
    {
        Schema::dropIfExists('osca_service_requirements');
        Schema::dropIfExists('osca_services');
        Schema::create('osca_services', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('office', 100)->default('OSCA Office');
            $table->string('form_path')->nullable();
            $table->string('form_name', 150)->nullable();
            $table->string('status', 20)->default('Active');
            $table->timestamps();
        });
        Schema::create('osca_service_requirements', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->string('label');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        DB::table('osca_services')->insert([
            ['id' => 1, 'title' => 'ID Replacement', 'office' => 'OSCA Office', 'status' => 'Active'],
            ['id' => 2, 'title' => 'Burial Assistance', 'office' => "Mayor's Office", 'status' => 'Active'],
        ]);
        \App\Services\ServiceCatalog::flush();
        DB::table('service_applications')->insert([
            ['id' => 2, 'senior_id' => 1, 'service_slug' => 'service-1', 'service_name' => 'ID Replacement', 'step_status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'senior_id' => 1, 'service_slug' => 'service-2', 'service_name' => 'Burial Assistance', 'step_status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_osca_office_services_skip_the_federation_and_the_encoder_processes_them(): void
    {
        $this->withOscaOfficeService();
        $this->assertTrue(\App\Services\ApplicationRouting::isOscaOffice('service-1'));
        $this->assertFalse(\App\Services\ApplicationRouting::isOscaOffice('service-2'));
        $this->assertFalse(\App\Services\ApplicationRouting::isOscaOffice('osca_document'), 'A service no longer in the catalog stays with the Federation.');
        $this->assertSame('OSCA Office (Encoder)', \App\Services\ApplicationRouting::for(DB::table('service_applications')->find(2))['with']);
        $this->assertSame('Federation', \App\Services\ApplicationRouting::for(DB::table('service_applications')->find(3))['with']);

        $federation = ['role' => 'federation_president', 'admin_id' => 1];
        $encoder = ['role' => 'encoder', 'admin_id' => 2, 'account_source' => 'admins'];

        // The Federation still sees it (view and monitor) but cannot move it.
        $this->withSession($federation)->get('http://localhost/admin/federation/service-applications/2')
            ->assertOk()->assertSee('View only.')->assertDontSee('Accept / Mark Received');
        $this->withSession($federation)->get('http://localhost/admin/federation/service-applications/service/all')
            ->assertOk()->assertSee('OSCA Office · view only');
        foreach (['receive', 'ready-for-pickup', 'claimed', 'resend-update'] as $step) {
            $this->withSession($federation)->post("http://localhost/admin/federation/service-applications/2/{$step}")->assertForbidden();
        }
        $this->withSession($federation)->post('http://localhost/admin/federation/service-applications/2/reject', ['reject_reason' => 'x'])->assertForbidden();
        $this->withSession($federation)->post('http://localhost/admin/federation/service-applications/2/request-document', ['document_request' => 'x'])->assertForbidden();
        // Bulk skips it.
        $this->withSession($federation)->post('http://localhost/admin/federation/service-applications/bulk-advance', ['ids' => [2, 3], 'stage' => 'Received'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 application(s) moved') && str_contains($m, '1 skipped'));
        $this->assertSame('Pending', DB::table('service_applications')->where('id', 2)->value('step_status'));
        $this->assertSame('Received', DB::table('service_applications')->where('id', 3)->value('step_status'));

        // The Encoder's page only lists OSCA Office services and cannot open or move the others.
        $this->withSession($encoder)->get('http://localhost/admin/encoder/service-applications')
            ->assertOk()->assertSee('ID Replacement')->assertDontSee('Burial Assistance');
        $this->withSession($encoder)->get('http://localhost/admin/encoder/service-applications/service/all')
            ->assertOk()->assertSee('Dela Cruz, Juan')->assertDontSee('Burial Assistance');
        $this->withSession($encoder)->get('http://localhost/admin/encoder/service-applications/service/service-2')->assertNotFound();
        $this->withSession($encoder)->get('http://localhost/admin/encoder/service-applications/3')->assertForbidden();
        $this->withSession($encoder)->post('http://localhost/admin/encoder/service-applications/3/ready-for-pickup')->assertForbidden();
        $this->withSession($encoder)->get('http://localhost/admin/encoder/service-applications/2')
            ->assertOk()->assertSee('Accept / Mark Received')->assertDontSee('View only.');

        // Receive → ready for pickup (at the OSCA Office) → claimed, each logged and audited.
        $this->withSession($encoder)->post('http://localhost/admin/encoder/service-applications/2/receive')->assertSessionHas('success');
        $this->withSession($encoder)->post('http://localhost/admin/encoder/service-applications/2/ready-for-pickup')->assertSessionHas('success');
        $this->assertStringContainsString('OSCA Office', (string) DB::table('notifications')->where('recipient_id', 1)->where('type', 'status_update')->latest('id')->value('message'));
        $this->withSession($encoder)->post('http://localhost/admin/encoder/service-applications/2/claimed')->assertSessionHas('success');
        $this->assertSame('Claimed', DB::table('service_applications')->where('id', 2)->value('step_status'));
        $this->assertSame(3, DB::table('service_application_status_logs')->where('application_id', 2)->where('changed_by', 2)->count());
        $this->assertSame(3, DB::table('system_activity_logs')->where('action', 'service_application_step_changed')->where('target_id', 2)->count());
    }

    public function test_encoder_rejects_osca_office_application_and_lands_on_its_own_page(): void
    {
        $this->withOscaOfficeService();
        $this->withSession(['role' => 'encoder', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post('http://localhost/admin/encoder/service-applications/2/reject', ['reject_reason' => 'Kulang ang requirements'])
            ->assertRedirect(route('admin.encoder.service_applications.index', ['stage' => 'Pending']));
        $this->assertDatabaseHas('service_applications', ['id' => 2, 'step_status' => 'Rejected', 'reject_reason' => 'Kulang ang requirements']);
    }

    public function test_ready_for_pickup_gets_a_pickup_day_that_fills_up_and_can_be_moved(): void
    {
        (require database_path('migrations/2027_01_13_000001_add_pickup_schedule_to_service_applications.php'))->up();
        Schema::dropIfExists('system_settings');
        Schema::create('system_settings', function (Blueprint $table) {
            $table->string('setting_key')->primary();
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-08 10:00')); // a Friday
        \App\Services\PickupSchedule::setPerSlot('OSCA Office', 1);
        DB::table('service_applications')->insert([
            ['id' => 4, 'senior_id' => 1, 'service_slug' => 'osca_document', 'service_name' => 'OSCA Document', 'step_status' => 'Received', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'senior_id' => 1, 'service_slug' => 'osca_document', 'service_name' => 'OSCA Document', 'step_status' => 'Received', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $federation = ['role' => 'federation_president', 'admin_id' => 1];

        $this->withSession($federation)->post('http://localhost/admin/federation/service-applications/1/receive');
        foreach ([1, 4, 5] as $id) {
            $this->withSession($federation)->post("http://localhost/admin/federation/service-applications/{$id}/ready-for-pickup")->assertSessionHas('success');
        }
        $slot = fn ($id) => DB::table('service_applications')->where('id', $id)->first(['pickup_date', 'pickup_slot']);
        // Weekend skipped; one senior per half-day here, so the next ones get the afternoon, then the next day.
        $this->assertEquals(['2027-01-11', 'AM'], array_values((array) $slot(1)));
        $this->assertEquals(['2027-01-11', 'PM'], array_values((array) $slot(4)));
        $this->assertEquals(['2027-01-12', 'AM'], array_values((array) $slot(5)));
        $this->assertStringContainsString('Iskedyul ng pagkuha: Lunes, Enero 11, 2027, umaga',
            (string) DB::table('notifications')->where('recipient_id', 1)->where('type', 'status_update')->orderBy('id')->skip(1)->value('message'));

        $this->withSession($federation)->get('http://localhost/admin/federation/service-applications/pickup-schedule')
            ->assertOk()->assertSee('Monday, January 11, 2027')->assertSee('Dela Cruz, Juan')->assertSee('1 / 1');

        // Moving: weekdays only, from today on; the senior is told.
        $this->withSession($federation)->post('http://localhost/admin/federation/service-applications/1/pickup', ['pickup_date' => '2027-01-16', 'pickup_slot' => 'AM'])
            ->assertSessionHasErrors('pickup_date');
        $this->withSession($federation)->post('http://localhost/admin/federation/service-applications/1/pickup', ['pickup_date' => '2027-01-13', 'pickup_slot' => 'PM'])
            ->assertSessionHas('success');
        $this->assertEquals(['2027-01-13', 'PM'], array_values((array) $slot(1)));
        $this->assertStringContainsString('Binago ang araw ng pagkuha. Iskedyul ng pagkuha: Miyerkules, Enero 13, 2027, hapon',
            (string) DB::table('notifications')->where('recipient_id', 1)->latest('id')->value('message'));
        $this->withSession(['role' => 'encoder', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post('http://localhost/admin/encoder/service-applications/1/pickup', ['pickup_date' => '2027-01-14', 'pickup_slot' => 'AM'])
            ->assertForbidden();

        // A day that passed without a claim is listed apart.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-14 09:00'));
        $board = \App\Services\PickupSchedule::board();
        $this->assertSame([1, 4, 5], $board['missed']->pluck('id')->sort()->values()->all());
    }
}
