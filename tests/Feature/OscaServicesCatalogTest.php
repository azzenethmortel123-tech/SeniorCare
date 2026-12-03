<?php

namespace Tests\Feature;

use App\Services\RequirementDocuments;
use App\Services\ServiceCatalog;
use App\Services\SeniorEmailNotificationService;
use App\Services\SystemSettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OscaServicesCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();
        Storage::fake('senior_files');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('osca_services', function ($table) {
            $table->id();
            $table->string('title', 150);
            $table->text('description')->nullable();
            $table->string('office', 100)->default('OSCA Office');
            $table->string('category', 20)->nullable();
            $table->string('form_path')->nullable();
            $table->string('form_name', 150)->nullable();
            $table->string('status', 20)->default('Active');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('osca_service_requirements', function ($table) {
            $table->id();
            $table->unsignedBigInteger('service_id');
            $table->string('label');
            $table->string('document_kind', 40)->nullable();
            $table->boolean('is_required')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
        Schema::create('admins', function ($table) {
            $table->id();
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('password')->nullable();
            $table->string('role');
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
        });
        Schema::create('senior_documents', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->timestamp('uploaded_at')->nullable();
        });
        Schema::create('service_applications', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('service_slug');
            $table->string('service_name');
            $table->string('status')->default('Pending');
            $table->string('step_status')->default('Pending');
            $table->text('requirement_file_path')->nullable();
            $table->text('requirement_file_name')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->timestamps();
        });
        Schema::create('service_application_status_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->string('from_step_status')->nullable();
            $table->string('to_step_status')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function ($table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function ($table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
        Schema::create('system_activity_logs', function ($table) {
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
    }

    private function asHead()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
    }

    private function addService(array $overrides = [])
    {
        return $this->asHead()->post(route('admin.services.store'), $overrides + [
            'title' => 'Burial Assistance',
            'office' => 'OSCA Office',
            'description' => 'Tulong sa pagpapalibing.',
            'requirements' => [
                ['label' => 'OSCA ID ng namatay', 'kind' => 'auto', 'required' => '1'],
                ['label' => 'Death Certificate', 'kind' => 'none', 'required' => '1'],
                ['label' => 'Valid ID ng claimant', 'kind' => 'Valid ID', 'required' => '1'],
                ['label' => 'Barangay Certification', 'kind' => 'auto'],
            ],
        ]);
    }

    public function test_head_adds_a_service_with_requirements_in_their_own_table(): void
    {
        $this->asHead()->post(route('admin.services.store'), ['title' => 'Empty', 'requirements' => []])
            ->assertSessionHasErrors('requirements');

        $this->addService()->assertRedirect(route('admin.head.services'));

        $service = DB::table('osca_services')->first();
        $this->assertSame('Burial Assistance', $service->title);
        $rows = DB::table('osca_service_requirements')->where('service_id', $service->id)->orderBy('sort_order')->get();
        $this->assertSame(['OSCA ID ng namatay', 'Death Certificate', 'Valid ID ng claimant', 'Barangay Certification'], $rows->pluck('label')->all());
        // Auto read "OSCA ID" from the words; "Other" stays an upload; the Head's choice is kept.
        $this->assertSame(['OSCA ID', null, 'Valid ID', null], $rows->pluck('document_kind')->all());
        $this->assertSame([1, 1, 1, 0], $rows->pluck('is_required')->map(fn ($v) => (int) $v)->all());

        $catalog = ServiceCatalog::all();
        $this->assertArrayHasKey('service-' . $service->id, $catalog);
        $this->assertArrayHasKey('id_replacement', $catalog, 'Built-in services stay.');
    }

    public function test_senior_sees_the_new_service_and_their_saved_osca_id_is_attached(): void
    {
        $this->addService();
        $slug = 'service-' . DB::table('osca_services')->value('id');
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        Storage::disk('senior_files')->put('documents/osca.jpg', 'osca');
        Storage::disk('senior_files')->put('documents/umid.jpg', 'umid');
        $osca = DB::table('senior_documents')->insertGetId(['senior_id' => $seniorId, 'doc_type' => 'OSCA ID', 'file_path' => 'documents/osca.jpg']);
        $umid = DB::table('senior_documents')->insertGetId(['senior_id' => $seniorId, 'doc_type' => 'Valid ID - UMID', 'file_path' => 'documents/umid.jpg']);

        $plan = RequirementDocuments::plan(ServiceCatalog::find($slug)['requirements'], $seniorId);
        $this->assertSame(['Death Certificate'], array_column($plan['to_upload'], 'short'));

        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))
            ->assertOk()->assertSee('Burial Assistance')->assertSee('name="library_doc[0]"', false);

        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->post(route('senior.services'), [
            'service_slug' => $slug,
            'library_doc' => [0 => $osca, 2 => $umid],
            'requirement_files' => [1 => UploadedFile::fake()->create('death.pdf', 20, 'application/pdf')],
        ])->assertOk();

        $application = DB::table('service_applications')->first();
        $this->assertSame('Burial Assistance', $application->service_name);
        $this->assertContains('documents/osca.jpg', json_decode($application->requirement_file_path, true));
    }

    public function test_services_are_grouped_by_category_and_the_form_can_be_downloaded(): void
    {
        Storage::fake('local');
        $this->addService([
            'category' => 'financial',
            'form' => UploadedFile::fake()->create('Burial Form.pdf', 40, 'application/pdf'),
        ])->assertRedirect(route('admin.head.services'));
        $service = DB::table('osca_services')->first();
        $this->assertSame('financial', $service->category);
        $this->assertSame('Burial Form.pdf', $service->form_name);
        Storage::disk('local')->assertExists($service->form_path);

        // The filled-out form is an optional requirement ("kung").
        $catalogEntry = ServiceCatalog::find('service-' . $service->id);
        $this->assertContains(ServiceCatalog::FORM_REQUIREMENT, $catalogEntry['requirements']);
        $this->assertSame(['financial', 'OSCA Office'], ServiceCatalog::placement('service-' . $service->id, $catalogEntry));
        $this->assertSame('cash', ServiceCatalog::placement('provincial_incentive_75', [])[0]);
        $this->assertSame('ids', ServiceCatalog::placement('id_replacement', ['title' => 'ID Replacement'])[0]);

        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        $page = $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))->assertOk();
        $page->assertSee('data-sc-open="serviceCategory-financial"', false)
            ->assertSee('id="serviceCategory-financial"', false)
            ->assertSee(route('services.form', $service->id), false)
            ->assertDontSee('class="sc-req-list"', false);

        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('services.form', $service->id))
            ->assertOk()->assertDownload('Burial Form.pdf');
        $this->flushSession();
        $this->withoutMiddleware()->get(route('services.form', $service->id))->assertForbidden();
    }

    public function test_a_closed_service_cannot_be_applied_for(): void
    {
        $this->addService();
        $id = DB::table('osca_services')->value('id');
        $this->asHead()->post(route('admin.services.updateStatus', $id), ['status' => 'Inactive'])->assertSessionHas('success');

        $this->assertArrayNotHasKey('service-' . $id, ServiceCatalog::all());
        $this->assertArrayHasKey('service-' . $id, ServiceCatalog::all(true));
    }

    public function test_head_cannot_reset_or_deactivate_accounts_it_does_not_manage(): void
    {
        DB::table('admins')->insert([
            ['id' => 5, 'username' => 'sys', 'role' => 'system_admin', 'password' => 'x', 'active' => 1],
            ['id' => 6, 'username' => 'enc', 'role' => 'encoder', 'password' => 'x', 'active' => 1],
        ]);

        $this->asHead()->post(route('admin.head.accounts.reset_password', 5), ['password' => 'takeover1'])->assertNotFound();
        $this->asHead()->post(route('admin.head.accounts.toggle', 5))->assertRedirect();
        $this->assertSame('x', DB::table('admins')->where('id', 5)->value('password'));
        $this->assertSame(1, (int) DB::table('admins')->where('id', 5)->value('active'));

        $this->asHead()->post(route('admin.head.accounts.reset_password', 6), ['password' => 'newpass1'])->assertRedirect();
        $this->assertNotSame('x', DB::table('admins')->where('id', 6)->value('password'));
    }

    public function test_messages_carry_the_site_link_and_are_not_repeated_the_same_day(): void
    {
        $this->assertSame('https://seniorcare.freepage.cc', SystemSettingsService::siteUrl());
        SystemSettingsService::set('public_site_url', 'osca.example.ph/');
        $this->assertSame('https://osca.example.ph', SystemSettingsService::siteUrl());

        $html = (new \App\Mail\SeniorInformationMail('Ana', 'Paalala', 'May pulong bukas.', []))->render();
        $this->assertStringContainsString('href="https://osca.example.ph"', $html);
        $this->assertStringContainsString('Buksan ang SeniorCare', $html);

        $senior = (object) ['id' => 1, 'first_name' => 'Ana', 'email' => 'ana@example.test'];
        $service = app(SeniorEmailNotificationService::class);
        $this->assertSame(1, $service->sendToSeniors([$senior], 'Paalala', 'May pulong bukas.'));
        $this->assertSame(0, $service->sendToSeniors([$senior], 'Paalala', 'May pulong bukas.'), 'Same notice, same day: not sent again.');
        $this->assertSame(1, $service->sendToSeniors([$senior], 'Paalala', 'Iba nang mensahe.'));
        Mail::assertSent(\App\Mail\SeniorInformationMail::class, 2);
    }
}
