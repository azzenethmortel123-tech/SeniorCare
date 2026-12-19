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

        $this->seedServiceSetup();
    }

    private function asHead()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
    }

    /** A sub-class under "Financial Assistance" (from the first run of the migration). */
    private function financialSubclass(): int
    {
        $classId = DB::table('service_classifications')->where('name', 'Financial Assistance')->value('id');
        $this->asHead()->post(route('admin.services.subclasses.store', $classId), ['name' => 'Burial', 'agency' => 'MSWDO']);

        return (int) DB::table('service_subclasses')->where('classification_id', $classId)->where('name', 'Burial')->value('id');
    }

    private function addService(array $overrides = [])
    {
        return $this->asHead()->post(route('admin.services.store'), $overrides + [
            'subclass_id' => $this->financialSubclass(),
            'service_type' => 'standard',
            'title' => 'Burial Assistance',
            'office' => 'OSCA Office',
            'description' => 'Tulong sa pagpapalibing.',
            'age_rule' => 'all',
            'requirements' => [
                ['choice' => 'OSCA ID', 'required' => '1', 'copy_type' => 'photocopy', 'copies' => 1],
                ['choice' => 'Death Certificate', 'required' => '1', 'copy_type' => 'original', 'copies' => 1],
                ['choice' => 'UMID', 'required' => '1', 'copy_type' => 'photocopy', 'copies' => 2],
                ['choice' => '__other', 'label' => 'Barangay Certification', 'required' => '0', 'copy_type' => 'photocopy'],
            ],
        ]);
    }

    public function test_public_services_page_lists_live_services_and_apply_links_to_senior_login(): void
    {
        $this->addService();
        ServiceCatalog::flush();
        session()->flush();

        $this->get('/services')
            ->assertOk()
            ->assertSee('OSCA Services')
            ->assertSee('Financial Assistance')
            ->assertSee('Burial Assistance')
            ->assertSee('Death Certificate')
            ->assertSee('href="' . e(route('senior.login.form')) . '"', false);

        $this->get(route('senior.login.form'))->assertOk();
    }

    public function test_head_builds_classification_subclass_and_service(): void
    {
        // A classification that already exists is not added again, whatever the capital letters.
        $this->asHead()->post(route('admin.services.classes.store'), ['name_choice' => 'Financial Incentives'])->assertSessionHasErrors('class_name');
        $this->asHead()->post(route('admin.services.classes.store'), ['name_choice' => '__other', 'name_other' => 'Livelihood Help', 'icon' => 'bi-tools'])
            ->assertSessionHas('reopen_modal');
        $this->asHead()->post(route('admin.services.classes.store'), ['name_choice' => '__other', 'name_other' => '  livelihood   help '])->assertSessionHasErrors('class_name');
        $this->assertSame(1, DB::table('service_classifications')->where('name', 'Livelihood Help')->count());

        $classId = DB::table('service_classifications')->where('name', 'Livelihood Help')->value('id');
        $this->asHead()->post(route('admin.services.subclasses.store', $classId), ['name' => 'Municipal', 'agency' => 'MSWDO']);
        $this->assertTrue(DB::table('service_subclasses')->where('classification_id', $classId)->where('name', 'Municipal')->exists());
        $this->asHead()->post(route('admin.services.subclasses.store', $classId), ['name' => 'municipal'])->assertSessionHasErrors('name');

        $this->asHead()->post(route('admin.services.store'), ['title' => 'Empty', 'subclass_id' => $this->financialSubclass(), 'requirements' => []])
            ->assertSessionHasErrors('requirements');
        $this->addService()->assertRedirect(route('admin.head.services'));

        $service = DB::table('osca_services')->where('title', 'Burial Assistance')->first();
        $rows = DB::table('osca_service_requirements')->where('service_id', $service->id)->orderBy('sort_order')->get();
        $this->assertSame(['OSCA ID', 'Death Certificate', 'UMID', 'Barangay Certification'], $rows->pluck('label')->all());
        // An ID from the list is a "Valid ID"; others are read from the words.
        $this->assertSame(['OSCA ID', null, 'Valid ID', null], $rows->pluck('document_kind')->all());
        $this->assertSame([1, 1, 1, 0], $rows->pluck('is_required')->map(fn ($v) => (int) $v)->all());
        $this->assertSame(['photocopy', 'original', 'photocopy', 'photocopy'], $rows->pluck('copy_type')->all());
        $this->assertSame(2, (int) $rows[2]->copies);

        $catalog = ServiceCatalog::all();
        $entry = $catalog['service-' . $service->id];
        $this->assertSame(['Financial Assistance', 'Burial'], [$entry['classification'], $entry['subclass']]);
        $this->assertArrayHasKey('id_replacement', $catalog, 'ID Replacement is a database row now.');
        $this->assertFileDoesNotExist(config_path('osca_services.php'));

        // The setup page shows the classifications and their pop-ups.
        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        $this->asHead()->get(route('admin.head.services'))->assertOk()
            ->assertSee('Livelihood Help')->assertSee('id="classModal-' . $classId . '"', false)->assertSee('id="serviceModal"', false);
    }

    public function test_processing_time_sets_a_due_date_flags_overdue_once_and_lists_the_most_urgent_first(): void
    {
        $this->addService(['processing_amount' => 2, 'processing_unit' => 'days'])->assertSessionHasNoErrors();
        $serviceId = DB::table('osca_services')->where('title', 'Burial Assistance')->value('id');
        $slug = 'service-' . $serviceId;
        $this->assertSame(48, (int) DB::table('osca_services')->where('id', $serviceId)->value('processing_hours'));

        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))
            ->assertOk()->assertSee('Processing time')->assertSee('2 days');

        $row = fn ($status, $filed) => DB::table('service_applications')->insertGetId([
            'senior_id' => $seniorId, 'service_slug' => $slug, 'service_name' => 'Burial Assistance',
            'step_status' => $status, 'applied_at' => $filed, 'created_at' => $filed, 'updated_at' => $filed,
        ]);
        $late = $row('Received', now()->subDays(3));
        $fresh = $row('Pending', now()->subHours(2));
        $done = $row('Claimed', now()->subDays(5));
        $noTime = DB::table('service_applications')->insertGetId(['senior_id' => $seniorId, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement', 'step_status' => 'Pending', 'applied_at' => now(), 'created_at' => now()]);
        foreach ([$late, $fresh, $done, $noTime] as $id) {
            \App\Services\ApplicationDeadlines::stamp($id);
        }
        $this->assertNull(DB::table('service_applications')->where('id', $noTime)->value('due_at'));
        $this->assertEquals(now()->subHours(2)->addHours(48)->format('Y-m-d H:i'), \Carbon\Carbon::parse(DB::table('service_applications')->where('id', $fresh)->value('due_at'))->format('Y-m-d H:i'));

        // The overdue one is told once to the Federation President, who handles regular services.
        $this->assertSame(1, \App\Services\ApplicationDeadlines::notifyOverdue());
        $this->assertSame(0, \App\Services\ApplicationDeadlines::notifyOverdue());
        $notice = DB::table('notifications')->where('type', 'application_overdue')->first();
        $this->assertSame('federation_president', $notice->recipient_role);
        $this->assertStringContainsString(\App\Services\ApplicationTracking::number(DB::table('service_applications')->find($late)), $notice->title);

        // Most urgent first: overdue, then due soonest; finished and no-deadline ones after.
        $order = \App\Services\ApplicationDeadlines::prioritize(DB::table('service_applications'))->orderByDesc('id')->pluck('id')->all();
        $this->assertSame([$late, $fresh], array_slice($order, 0, 2));
        $this->assertSame('overdue', \App\Services\ApplicationDeadlines::state(DB::table('service_applications')->find($late))['tone']);
        $this->assertNull(\App\Services\ApplicationDeadlines::state(DB::table('service_applications')->find($done)));

        // The Head gives it more time: open applications follow, and a new miss is told again later.
        // The Head's applicants list puts it on top with a red "Overdue" mark.
        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        $this->asHead()->get(route('admin.head.services.applicants', 'all'))->assertOk()->assertSee('Overdue by 1 day');
        $this->asHead()->post(route('admin.services.update', $serviceId), [
            'subclass_id' => DB::table('osca_services')->where('id', $serviceId)->value('subclass_id'), 'service_type' => 'standard', 'title' => 'Burial Assistance', 'office' => 'OSCA Office',
            'age_rule' => 'all', 'processing_amount' => 5, 'processing_unit' => 'days',
            'requirements' => [['choice' => 'OSCA ID', 'required' => '1', 'copy_type' => 'photocopy', 'copies' => 1]],
        ])->assertSessionHasNoErrors();
        $lateRow = DB::table('service_applications')->find($late);
        $this->assertNull($lateRow->overdue_notified_at);
        $this->assertTrue(\Carbon\Carbon::parse($lateRow->due_at)->isFuture());
        $this->assertNull(\App\Services\ApplicationDeadlines::state(DB::table('service_applications')->find($done)));
    }

    public function test_senior_sees_the_new_service_and_their_saved_osca_id_is_attached(): void
    {
        $this->addService();
        $slug = 'service-' . DB::table('osca_services')->where('title', 'Burial Assistance')->value('id');
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        Storage::disk('senior_files')->put('documents/osca.jpg', 'osca');
        Storage::disk('senior_files')->put('documents/umid.jpg', 'umid');
        $osca = DB::table('senior_documents')->insertGetId(['senior_id' => $seniorId, 'doc_type' => 'OSCA ID', 'file_path' => 'documents/osca.jpg']);
        $umid = DB::table('senior_documents')->insertGetId(['senior_id' => $seniorId, 'doc_type' => 'Valid ID - UMID', 'file_path' => 'documents/umid.jpg']);

        $plan = RequirementDocuments::plan(ServiceCatalog::find($slug)['requirements'], $seniorId);
        // The Death Certificate is a required original: handed in at the office, not uploaded.
        $this->assertSame([], array_column($plan['to_upload'], 'short'));
        $this->assertSame(['Death Certificate'], RequirementDocuments::officeOriginals(ServiceCatalog::find($slug)['requirements']));

        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))
            ->assertOk()->assertSee('Burial Assistance')->assertSee('name="library_doc[0]"', false)
            ->assertSee('Hand in the original at the office');

        $applied = $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->post(route('senior.services'), [
            'service_slug' => $slug,
            'library_doc' => [0 => $osca, 2 => $umid],
        ])->assertOk()->assertSee('ORIHINAL ng: Death Certificate');

        $application = DB::table('service_applications')->first();
        $this->assertSame('Burial Assistance', $application->service_name);
        // The tracking number is in the success message and on the application card, with Copy.
        $tracking = sprintf('OSCA-%d-%05d', now()->year, $application->id);
        $applied->assertSee('Ang iyong tracking number: ' . $tracking)->assertSee('data-sc-copy="' . $tracking . '"', false);
        $this->assertContains('documents/osca.jpg', json_decode($application->requirement_file_path, true));
    }

    public function test_the_head_picks_which_ids_any_valid_id_accepts_and_the_senior_is_held_to_it(): void
    {
        $any = RequirementDocuments::ANY_VALID_ID;
        $primary = ['PhilSys / National ID', 'UMID', 'Passport'];

        // Nothing checked is refused; the list is kept per service.
        $this->addService(['requirements' => [['choice' => $any, 'required' => '1', 'ids_sent' => '1']]])
            ->assertSessionHasErrors('requirements.0.accepted_ids');
        $this->addService(['requirements' => [['choice' => $any, 'required' => '1', 'ids_sent' => '1', 'accepted_ids' => $primary]]])
            ->assertRedirect(route('admin.head.services'));
        $this->addService(['title' => 'Medical Aid', 'requirements' => [['choice' => $any, 'required' => '1']]])
            ->assertRedirect(route('admin.head.services'));

        $strict = ServiceCatalog::find('service-' . DB::table('osca_services')->where('title', 'Burial Assistance')->value('id'));
        $open = ServiceCatalog::find('service-' . DB::table('osca_services')->where('title', 'Medical Aid')->value('id'));
        $this->assertEqualsCanonicalizing($primary, RequirementDocuments::slots($strict['requirements'], $strict['requirement_rows'])[0]['accepted_ids']);
        $this->assertNull(RequirementDocuments::slots($open['requirements'], $open['requirement_rows'])[0]['accepted_ids'], 'Every ID: nothing stored.');

        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        foreach (['Postal ID' => 'postal', 'NBI Clearance' => 'nbi'] as $type => $file) {
            Storage::disk('senior_files')->put("documents/{$file}.jpg", $file);
            DB::table('senior_documents')->insert(['senior_id' => $seniorId, 'doc_type' => 'Valid ID - ' . $type, 'file_path' => "documents/{$file}.jpg"]);
        }

        // Two secondary IDs on file: fine for the open service, not offered where only primary IDs count.
        $this->assertCount(1, RequirementDocuments::plan($open['requirements'], $seniorId, null, $open['requirement_rows'])['slots'][0]['options']);
        $this->assertSame([], RequirementDocuments::plan($strict['requirements'], $seniorId, null, $strict['requirement_rows'])['slots'][0]['options']);

        // A saved PhilSys is attached on its own.
        Storage::disk('senior_files')->put('documents/philsys.jpg', 'philsys');
        $philsys = DB::table('senior_documents')->insertGetId(['senior_id' => $seniorId, 'doc_type' => 'Valid ID - PhilSys / National ID', 'file_path' => 'documents/philsys.jpg']);
        $options = RequirementDocuments::plan($strict['requirements'], $seniorId, null, $strict['requirement_rows'])['slots'][0]['options'];
        $this->assertSame([$philsys], array_map(fn ($option) => (int) $option->id, $options));

        // A new upload of an ID the office does not take is refused.
        $request = \Illuminate\Http\Request::create('/', 'POST', ['requirement_id_type' => [0 => "Driver's License"]], [], [
            'requirement_files' => [0 => UploadedFile::fake()->createWithContent('license.pdf', 'license')],
        ]);
        try {
            RequirementDocuments::collect($request, $seniorId, $strict['requirements'], $strict['requirement_rows']);
            $this->fail('A license should be refused.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertStringContainsString('Hindi tinatanggap', $e->errors()['requirement_id_type.0'][0]);
        }

        // The same through the apply form: only the accepted IDs are listed, and a license is refused.
        $slug = 'service-' . $strict['id'];
        $page = $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))->assertOk()->getContent();
        $dialog = \Illuminate\Support\Str::before(\Illuminate\Support\Str::after($page, 'id="serviceApply-' . $slug . '"'), '</dialog>');
        $this->assertStringContainsString('<option value="UMID"', $dialog);
        $this->assertStringNotContainsString('License', $dialog);
        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->post(route('senior.services'), [
            'service_slug' => $slug,
            'requirement_id_type' => [0 => "Driver's License"],
            'requirement_files' => [0 => UploadedFile::fake()->createWithContent('license.pdf', 'license')],
        ])->assertSessionHasErrors('requirement_id_type.0');
        $this->assertSame(0, DB::table('service_applications')->count());
    }

    public function test_two_services_with_the_same_requirement_keep_their_own_settings(): void
    {
        $certification = fn (string $required, string $copy) => [['choice' => '__other', 'label' => 'Barangay Certification', 'required' => $required, 'copy_type' => $copy]];
        $this->addService(['title' => 'Burial Assistance', 'requirements' => $certification('1', 'original')])->assertRedirect(route('admin.head.services'));
        $this->addService(['title' => 'Medical Aid', 'requirements' => $certification('0', 'photocopy')])->assertRedirect(route('admin.head.services'));

        $slot = function (string $title) {
            $service = ServiceCatalog::find('service-' . DB::table('osca_services')->where('title', $title)->value('id'));

            return RequirementDocuments::slots($service['requirements'], $service['requirement_rows'])[0];
        };
        // Burial: a required original, handed in at the office. Medical Aid: an optional photocopy.
        $this->assertSame([true, true, false], [$slot('Burial Assistance')['original'], $slot('Burial Assistance')['office_original'], $slot('Burial Assistance')['required']]);
        $this->assertSame([false, false, false], [$slot('Medical Aid')['original'], $slot('Medical Aid')['office_original'], $slot('Medical Aid')['required']]);

        $burial = ServiceCatalog::find('service-' . DB::table('osca_services')->where('title', 'Burial Assistance')->value('id'));
        $medical = ServiceCatalog::find('service-' . DB::table('osca_services')->where('title', 'Medical Aid')->value('id'));
        $this->assertSame(['Barangay Certification'], RequirementDocuments::officeOriginals($burial['requirements'], $burial['requirement_rows']));
        $this->assertSame([], RequirementDocuments::officeOriginals($medical['requirements'], $medical['requirement_rows']));
    }

    public function test_services_are_grouped_by_classification_and_the_form_can_be_downloaded(): void
    {
        Storage::fake('local');
        $this->addService([
            'form' => UploadedFile::fake()->create('Burial Form.pdf', 40, 'application/pdf'),
        ])->assertRedirect(route('admin.head.services'));
        $service = DB::table('osca_services')->where('title', 'Burial Assistance')->first();
        $this->assertSame('Burial Form.pdf', $service->form_name);
        Storage::disk('local')->assertExists($service->form_path);

        // The filled-out form is an optional requirement ("kung").
        $this->assertContains(ServiceCatalog::FORM_REQUIREMENT, ServiceCatalog::find('service-' . $service->id)['requirements']);

        $financial = DB::table('service_classifications')->where('name', 'Financial Assistance')->value('id');
        $cash = DB::table('service_classifications')->where('name', 'Financial Incentives')->value('id');
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        $page = $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))->assertOk();
        $page->assertSee('data-sc-open="serviceCategory-' . $financial . '"', false)
            // The age incentives are on their own page (Financial Incentives).
            ->assertDontSee('id="serviceCategory-' . $cash . '"', false)
            ->assertDontSee('Provincial Age Incentive')
            ->assertSee(route('services.form', $service->id), false);

        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.incentives'))->assertOk()
            ->assertSee('Provincial Age Incentive')->assertSee('Municipal Age Incentive')->assertSee('National Cash Gift (ECAP)');

        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('services.form', $service->id))
            ->assertOk()->assertDownload('Burial Form.pdf');
        $this->flushSession();
        $this->withoutMiddleware()->get(route('services.form', $service->id))->assertForbidden();
    }

    public function test_a_closed_service_cannot_be_applied_for(): void
    {
        $this->addService();
        $id = DB::table('osca_services')->where('title', 'Burial Assistance')->value('id');
        $this->asHead()->post(route('admin.services.updateStatus', $id), ['status' => 'Inactive'])->assertSessionHas('success');

        $this->assertArrayNotHasKey('service-' . $id, ServiceCatalog::all());
        $this->assertArrayHasKey('service-' . $id, ServiceCatalog::all(true));
    }

    public function test_head_sets_up_a_cash_incentive_by_age_group_and_services_by_age(): void
    {
        $cashSub = DB::table('service_subclasses')->where('name', 'Municipal')->value('id');
        // A cash incentive with several age groups, entered by hand, all in one service:
        // 70-74 ₱1,000 and 80-84 ₱2,000 (nothing in between).
        $this->asHead()->post(route('admin.services.store'), [
            'subclass_id' => $cashSub, 'service_type' => 'age_incentive', 'title' => 'Birthday Cash Gift', 'age_rule' => 'range',
            'tiers' => [['age_from' => 80, 'age_to' => 84, 'amount' => 2000], ['age_from' => 70, 'age_to' => 74, 'amount' => 1000]],
            'requirements' => [['choice' => 'OSCA ID', 'required' => '1', 'copy_type' => 'photocopy']],
        ])->assertSessionHasNoErrors();
        $program = \App\Services\SeniorIncentives::programs()['birthday_cash_gift'];
        $this->assertSame([70 => 1000.0, 80 => 2000.0], $program['tiers']);
        $this->assertSame([70 => 74, 80 => 84], $program['tier_ends']);
        $this->assertSame('70-74', \App\Services\SeniorIncentives::bracketLabel('birthday_cash_gift', 70));

        $at = fn (int $age) => (object) ['id' => 900 + $age, 'status' => 'Approved', 'active' => 1, 'birthdate' => now()->subYears($age)->subDay()->toDateString()];
        $this->assertSame(70, \App\Services\SeniorIncentives::claimableIn('birthday_cash_gift', $at(72)));
        $this->assertNull(\App\Services\SeniorIncentives::claimableIn('birthday_cash_gift', $at(77)), 'Between the groups.');
        $this->assertSame(80, \App\Services\SeniorIncentives::claimableIn('birthday_cash_gift', $at(83)));
        $this->assertNull(\App\Services\SeniorIncentives::claimableIn('birthday_cash_gift', $at(86)));

        // Overlapping age groups are refused.
        $this->asHead()->post(route('admin.services.store'), [
            'subclass_id' => $cashSub, 'service_type' => 'age_incentive', 'title' => 'Overlap', 'age_rule' => 'range',
            'tiers' => [['age_from' => 70, 'age_to' => 79, 'amount' => 1], ['age_from' => 75, 'age_to' => 80, 'amount' => 1]],
            'requirements' => [['choice' => 'OSCA ID']],
        ])->assertSessionHasErrors('tiers');

        // Brackets need at least one row; "all ages" needs an amount.
        $this->asHead()->post(route('admin.services.store'), [
            'subclass_id' => $cashSub, 'service_type' => 'age_incentive', 'title' => 'Empty brackets', 'age_rule' => 'brackets',
            'requirements' => [['choice' => 'OSCA ID']],
        ])->assertSessionHasErrors('tiers');
        $this->asHead()->post(route('admin.services.store'), [
            'subclass_id' => $cashSub, 'service_type' => 'age_incentive', 'title' => 'No amount', 'age_rule' => 'all',
            'requirements' => [['choice' => 'OSCA ID']],
        ])->assertSessionHasErrors('flat_amount');

        // A regular service only for some ages.
        $this->addService(['title' => 'Centenarian Visit', 'age_rule' => 'specific', 'tiers' => [['age_from' => 100], ['age_from' => 101]]]);
        $slug = 'service-' . DB::table('osca_services')->where('title', 'Centenarian Visit')->value('id');
        $this->assertSame('100, 101', ServiceCatalog::find($slug)['age_label']);
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))
            ->assertOk()->assertSee('Para lang ito sa edad: 100, 101.');

        // A regular service for age groups.
        $this->addService(['title' => 'Group Checkup', 'age_rule' => 'range', 'tiers' => [['age_from' => 60, 'age_to' => 65], ['age_from' => 69, 'age_to' => 72]]]);
        $entry = ServiceCatalog::find('service-' . DB::table('osca_services')->where('title', 'Group Checkup')->value('id'));
        $this->assertSame('60-65, 69-72', $entry['age_label']);
        $this->assertSame([[60, 65], [69, 72]], $entry['age_groups']);
    }

    public function test_how_often_a_service_can_be_availed_and_the_count_on_the_record(): void
    {
        $this->addService(['claim_frequency' => 'yearly']);
        $slug = 'service-' . DB::table('osca_services')->where('title', 'Burial Assistance')->value('id');
        $this->assertSame('yearly', ServiceCatalog::find($slug)['claim_frequency']);
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);

        $this->assertTrue(ServiceCatalog::availability($slug, 'yearly', $seniorId)['allowed']);
        DB::table('service_applications')->insert([
            ['senior_id' => $seniorId, 'service_slug' => $slug, 'service_name' => 'Burial Assistance', 'step_status' => 'Claimed', 'status' => 'Completed', 'applied_at' => now()->subYear()->startOfYear()],
            ['senior_id' => $seniorId, 'service_slug' => $slug, 'service_name' => 'Burial Assistance', 'step_status' => 'Claimed', 'status' => 'Completed', 'applied_at' => now()],
            ['senior_id' => $seniorId, 'service_slug' => $slug, 'service_name' => 'Burial Assistance', 'step_status' => 'Rejected', 'status' => 'Rejected', 'applied_at' => now()],
        ]);
        $yearly = ServiceCatalog::availability($slug, 'yearly', $seniorId);
        $this->assertSame([2, 2, false], [$yearly['times'], $yearly['completed'], $yearly['allowed']], 'Rejected ones do not count.');
        $this->assertSame(now()->addYear()->startOfYear()->toDateString(), $yearly['next']->toDateString());
        $this->assertFalse(ServiceCatalog::availability($slug, 'once', $seniorId)['allowed']);
        $this->assertTrue(ServiceCatalog::availability($slug, 'unlimited', $seniorId)['allowed']);

        // The senior is told, and cannot apply again this year.
        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->get(route('senior.services'))
            ->assertOk()->assertSee('Na-avail mo na ito ngayong taon');
        $this->withoutMiddleware()->withSession(['senior_id' => $seniorId])->post(route('senior.services'), ['service_slug' => $slug])
            ->assertOk()->assertSee('Na-avail mo na ito ngayong taon');
        $this->assertSame(3, DB::table('service_applications')->where('service_slug', $slug)->count());
    }

    public function test_head_edits_and_removes_services_but_not_ones_with_applications(): void
    {
        $this->addService();
        $id = DB::table('osca_services')->where('title', 'Burial Assistance')->value('id');
        $sub = DB::table('osca_services')->where('id', $id)->value('subclass_id');
        $this->asHead()->post(route('admin.services.update', $id), [
            'subclass_id' => $sub, 'service_type' => 'standard', 'title' => 'Burial Aid', 'age_rule' => 'range', 'tiers' => [['age_from' => 60, 'age_to' => 120]],
            'requirements' => [['choice' => 'Death Certificate', 'required' => '1', 'copy_type' => 'original']],
        ])->assertSessionHasNoErrors();
        $this->assertSame('Burial Aid', DB::table('osca_services')->where('id', $id)->value('title'));
        $this->assertSame(['Death Certificate'], DB::table('osca_service_requirements')->where('service_id', $id)->pluck('label')->all());

        DB::table('service_applications')->insert(['senior_id' => 1, 'service_slug' => 'service-' . $id, 'service_name' => 'Burial Aid']);
        $this->asHead()->post(route('admin.services.destroy', $id));
        $this->assertTrue(DB::table('osca_services')->where('id', $id)->exists(), 'Applied for: closed, not removed.');

        // An empty sub-class and classification can be removed; one with services cannot.
        $this->asHead()->post(route('admin.services.subclasses.destroy', $sub));
        $this->assertTrue(DB::table('service_subclasses')->where('id', $sub)->exists());
    }

    public function test_head_applications_show_the_section_and_filter_by_it(): void
    {
        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'birthdate' => now()->subYears(86), 'age' => 86]);
        $incentiveSlug = \App\Services\SeniorIncentives::slug('provincial', 85);
        $incentive = DB::table('service_applications')->insertGetId(['senior_id' => $seniorId, 'service_slug' => $incentiveSlug, 'service_name' => 'Provincial Age Incentive', 'created_at' => now()]);
        $idSlug = collect(ServiceCatalog::all(true))->search(fn ($s) => $s['classification'] === 'IDs & Certificates');
        $this->assertNotFalse($idSlug, 'The migration adds an ID service.');
        DB::table('service_applications')->insert(['senior_id' => $seniorId, 'service_slug' => $idSlug, 'service_name' => 'ID Replacement', 'created_at' => now()]);

        $sections = ServiceCatalog::sections();
        $financial = collect($sections)->firstWhere('name', 'Financial Incentives');
        $this->assertTrue($financial['incentives'], 'The age incentives are in the Financial Incentives section.');
        $this->assertSame('Financial Incentives', ServiceCatalog::sectionOf($incentiveSlug)['name']);

        // One list of every service with its category and counts; incentives are in their own module.
        $this->asHead()->get(route('admin.head.services'))->assertOk()
            ->assertSee('IDs &amp; Certificates', false)
            ->assertSee(route('admin.head.incentive_batches'), false)
            ->assertDontSee(e(route('admin.reports.incentives', ['program' => 'provincial'])), false)
            ->assertSee(e(route('admin.head.services.applicants', $idSlug)), false);

        // View: the applicants of that service only, with Processing / Claimed / Rejected.
        DB::table('service_applications')->insert(['senior_id' => $seniorId, 'service_slug' => $idSlug, 'service_name' => 'ID Replacement', 'step_status' => 'Claimed', 'created_at' => now()]);
        $page = $this->asHead()->get(route('admin.head.services.applicants', $idSlug))->assertOk();
        $page->assertSee('Dela Cruz, Juan')->assertSee('Processing')->assertSee('Claimed')->assertDontSee('Provincial Age Incentive');
        $claimedOnly = $this->asHead()->get(route('admin.head.services.applicants', ['service' => $idSlug, 'stage' => 'claimed']))->assertOk();
        $this->assertSame(1, substr_count($claimedOnly->getContent(), 'data-tone="claimed"'));
        $this->assertSame(0, substr_count($claimedOnly->getContent(), 'data-tone="processing"'));

        // An incentive opens its own applicants page; older senior-search links go to the full list.
        $this->asHead()->get(route('admin.head.services.applicants', 'provincial'))->assertRedirect(route('admin.reports.incentives', ['program' => 'provincial']));
        $this->asHead()->get(route('admin.head.services', ['search' => 'Dela']))->assertRedirect(route('admin.head.services.applicants', ['service' => 'all', 'search' => 'Dela']));
        $this->asHead()->get(route('admin.head.services.applicants', 'no-such-service'))->assertNotFound();
        $this->assertSame([$incentive], ServiceCatalog::applySection(DB::table('service_applications'), $financial['id'], 'service_slug')->pluck('id')->all());
    }

    public function test_dss_priority_order_shows_its_basis_and_who_handles_each_application(): void
    {
        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::table('seniors', function ($table) {
            $table->string('ip_status')->nullable();
            $table->timestamp('ip_verified_at')->nullable();
        });
        Schema::create('beneficiary_priorities', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('program_key');
            $table->unsignedSmallInteger('score')->default(0); $table->string('priority_band', 30);
            $table->timestamp('calculated_at')->nullable(); $table->timestamps();
        });
        $this->addService(['office' => 'MSWDO'])->assertSessionHasNoErrors();
        $slug = 'service-' . DB::table('osca_services')->where('title', 'Burial Assistance')->value('id');
        $this->assertSame('general', \App\Services\ServiceApplicationPriority::programFor($slug));

        $senior = fn (string $name, int $age, array $extra = []) => DB::table('seniors')->insertGetId($extra + [
            'first_name' => $name, 'last_name' => 'Test', 'birthdate' => now()->subYears($age)->subDay()->toDateString(), 'age' => $age,
        ]);
        $plain = $senior('Plain', 70);
        $oldest = $senior('Oldest', 90);
        $ip = $senior('Ipverified', 65, ['ip_status' => 'Yes', 'ip_verified_at' => now()]);
        $scored = $senior('Scored', 70);
        DB::table('beneficiary_priorities')->insert(['senior_id' => $scored, 'program_key' => 'general', 'score' => 80, 'priority_band' => 'high', 'calculated_at' => now()]);
        foreach ([$plain, $oldest, $ip, $scored] as $i => $id) {
            DB::table('service_applications')->insert(['senior_id' => $id, 'service_slug' => $slug, 'service_name' => 'Burial Assistance', 'step_status' => 'Pending', 'created_at' => now()->subMinutes(10 - $i)]);
        }
        $before = DB::table('service_applications')->orderBy('id')->get()->toArray();

        $html = $this->asHead()->get(route('admin.head.services.applicants', ['service' => $slug, 'sort' => 'priority']))->assertOk()
            ->assertSee('DSS priority')
            ->assertSee('IP (verified)')->assertSee('Age 90')->assertSee('DSS 80 · High (General Aid)')->assertSee('No DSS assessment')
            ->assertSee('With: <strong>Federation</strong>', false)->assertSee('Office: MSWDO')
            ->getContent();
        // Verified IP first, then the oldest, then the higher DSS score among the same age.
        $positions = array_map(fn ($name) => strpos($html, "Test, {$name}"), ['Ipverified', 'Oldest', 'Scored', 'Plain']);
        $sorted = $positions;
        sort($sorted);
        $this->assertSame($sorted, $positions);

        // Sorting is advisory: nothing about the applications or the scores changed.
        $this->assertEquals($before, DB::table('service_applications')->orderBy('id')->get()->toArray());
        $this->assertSame(1, DB::table('beneficiary_priorities')->count());
        // The default order is unchanged.
        $this->asHead()->get(route('admin.head.services.applicants', $slug))->assertOk()->assertSee('Deadlines first, then newest');
    }

    public function test_application_steps_are_written_to_the_audit_log(): void
    {
        $seniorId = DB::table('seniors')->insertGetId(['first_name' => 'Ana', 'last_name' => 'Santos', 'birthdate' => now()->subYears(70), 'age' => 70]);
        $id = DB::table('service_applications')->insertGetId(['senior_id' => $seniorId, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement', 'step_status' => 'Pending', 'applied_at' => now(), 'created_at' => now()]);

        \App\Services\ApplicationRouting::audit($id, null, 'Pending');
        DB::table('service_applications')->where('id', $id)->update(['step_status' => 'Received']);
        \App\Services\ApplicationRouting::audit($id, 'Pending', 'Received', 'Papers complete');

        $logs = DB::table('system_activity_logs')->where('target_type', 'service_application')->orderBy('id')->get();
        $this->assertSame(['service_application_submitted', 'service_application_step_changed'], $logs->pluck('action')->all());
        $this->assertStringContainsString('Pending → Received', $logs[1]->description);
        $this->assertStringContainsString('Papers complete', $logs[1]->description);
        $this->assertStringContainsString(\App\Services\ApplicationTracking::number(DB::table('service_applications')->find($id)), $logs[1]->target_name);
    }

    public function test_admin_accounts_are_managed_by_the_system_admin_only(): void
    {
        foreach (['admin.head.accounts', 'admin.head.accounts.create', 'admin.head.accounts.store', 'admin.head.accounts.toggle', 'admin.head.accounts.reset_password'] as $name) {
            $this->assertFalse(\Illuminate\Support\Facades\Route::has($name), $name);
        }
        $this->asHead()->get('/head_admin/accounts')->assertNotFound();
    }

    public function test_messages_carry_the_site_link_and_are_not_repeated_the_same_day(): void
    {
        $this->assertSame(rtrim(url('/'), '/'), SystemSettingsService::siteUrl());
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
        Mail::assertQueued(\App\Mail\SeniorInformationMail::class, 2);
    }
}
