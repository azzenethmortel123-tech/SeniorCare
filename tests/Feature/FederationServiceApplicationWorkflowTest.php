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
        $this->assertFalse(Route::has('admin.encoder.service_applications.index'));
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

        $this->assertDatabaseHas('service_applications', [
            'id' => 1,
            'step_status' => 'Pending',
        ]);
        $this->assertSame(0, DB::table('service_application_status_logs')->count());
    }
}
