<?php

namespace Tests\Feature;

use App\Services\RequirementDocuments;
use App\Services\SeniorIncentives;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RequirementDocumentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();
        Storage::fake('senior_files');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('gender')->nullable();
            $table->string('email')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
            $table->date('osca_id_issued_on')->nullable();
            $table->boolean('osca_id_issued_on_to_check')->default(false);
        });
        Schema::create('senior_documents', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->string('id_number', 40)->nullable();
            $table->date('id_expiry')->nullable();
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
            $table->text('original_documents')->nullable();
            $table->unsignedSmallInteger('originals_pending')->default(0);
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
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Manihala']]);
        DB::table('barangay_admin_accounts')->insert([['id' => 21, 'barangay_id' => 1], ['id' => 22, 'barangay_id' => 2]]);

        $this->seedServiceSetup();
    }

    private function senior(int $age): object
    {
        $id = DB::table('seniors')->insertGetId([
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'birthdate' => now()->subYears($age)->subDays(3)->toDateString(),
            'barangay_id' => 1,
        ]);

        return DB::table('seniors')->where('id', $id)->first();
    }

    private function apply(object $senior, string $slug, array $files, array $useLibrary = [])
    {
        return $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug,
            'requirement_files' => $files,
            'use_library' => $useLibrary,
        ]);
    }

    public function test_each_requirement_gets_a_slot_with_its_library_kind_and_rules(): void
    {
        $slots = RequirementDocuments::slots(SeniorIncentives::service(SeniorIncentives::slug('provincial', 85))['requirements']);

        $this->assertSame(['OSCA ID', 'Birth Certificate', null, 'Valid ID'], array_column($slots, 'kind'));
        // Barangay Residency is required as an original with the dry seal: handed in at the office, never uploaded.
        $this->assertSame([true, true, false, false], array_column($slots, 'required'));
        $this->assertSame([false, false, true, false], array_column($slots, 'office_original'));
        $this->assertSame(1, $slots[3]['alternative_to']);
        // "Kung walang Birth Certificate, ... kahit anong dokumento o ID": any one document, no pair rule.
        $this->assertFalse($slots[3]['any_id']);

        $national = RequirementDocuments::slots(SeniorIncentives::service(SeniorIncentives::slug('national', 85))['requirements']);
        $this->assertNull($national[0]['kind']);
        $this->assertTrue($national[2]['photo']);
    }

    public function test_uploads_go_to_the_library_once_and_the_next_application_uses_them(): void
    {
        $senior = $this->senior(85);

        $this->apply($senior, SeniorIncentives::slug('provincial', 85), [
            0 => UploadedFile::fake()->create('osca-id.pdf', 30, 'application/pdf'),
            1 => UploadedFile::fake()->create('birth.pdf', 20, 'application/pdf'),
            2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf'),
        ])->assertOk();

        $first = DB::table('service_applications')->first();
        // The residency is an original for the office: a stray upload of it is not taken nor kept.
        $this->assertCount(2, json_decode($first->requirement_file_path, true));
        $this->assertStringStartsWith('OSCA ID', json_decode($first->requirement_file_name, true)[0]);
        $this->assertSame(['Birth Certificate', 'OSCA ID'], DB::table('senior_documents')->orderBy('doc_type')->pluck('doc_type')->all());

        // The next application needs no new upload for the saved ones.
        $this->apply($senior, SeniorIncentives::slug('municipal', 85), [], [0 => '1', 1 => '1'])->assertOk();

        $second = DB::table('service_applications')->where('service_slug', SeniorIncentives::slug('municipal', 85))->first();
        $this->assertNotNull($second);
        $this->assertSame(json_decode($first->requirement_file_path, true), json_decode($second->requirement_file_path, true));
        $this->assertSame(2, DB::table('senior_documents')->count());
    }

    public function test_the_same_file_is_not_added_to_the_library_twice(): void
    {
        $senior = $this->senior(85);
        $file = UploadedFile::fake()->createWithContent('id.jpg', 'same-bytes');
        $first = \App\Services\SeniorFiles::store($file, 'service-applications');
        RequirementDocuments::addToLibrary($senior->id, 'Valid ID', $first, $file);

        $again = UploadedFile::fake()->createWithContent('id-copy.jpg', 'same-bytes');
        $second = \App\Services\SeniorFiles::store($again, 'service-applications');
        RequirementDocuments::addToLibrary($senior->id, 'Valid ID', $second, $again);

        $this->assertSame(1, DB::table('senior_documents')->where('doc_type', 'Valid ID')->count());
    }

    public function test_a_new_osca_id_upload_on_an_application_needs_its_back(): void
    {
        $senior = $this->senior(85);
        $slug = SeniorIncentives::slug('provincial', 85);
        $files = [0 => UploadedFile::fake()->create('osca-id.jpg', 30, 'image/jpeg'), 1 => UploadedFile::fake()->create('birth.pdf', 20, 'application/pdf'), 2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf')];

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug, 'requirement_files' => $files,
        ])->assertSessionHasErrors('requirement_backs.0');

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug, 'requirement_files' => $files,
            'requirement_backs' => [0 => UploadedFile::fake()->create('osca-back.jpg', 30, 'image/jpeg')],
        ])->assertOk();
        $this->assertCount(3, json_decode(DB::table('service_applications')->value('requirement_file_path'), true));
        $this->assertTrue(DB::table('senior_documents')->where('doc_type', 'OSCA ID (back)')->exists());
    }

    public function test_files_the_upload_check_was_unsure_of_are_flagged_and_admins_flag_their_own(): void
    {
        Schema::table('service_applications', fn ($table) => $table->text('document_flags')->nullable());
        Schema::table('senior_documents', function ($table) {
            $table->string('file_hash', 40)->nullable();
            $table->string('document_category', 50)->nullable();
        });
        $senior = $this->senior(85);
        // Another senior already has the same birth certificate file.
        DB::table('senior_documents')->insert(['senior_id' => 999, 'doc_type' => 'Birth Certificate', 'file_path' => 'x/other.pdf', 'file_hash' => sha1('birth-bytes')]);

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => SeniorIncentives::slug('provincial', 85),
            'requirement_files' => [
                0 => UploadedFile::fake()->createWithContent('osca-id.jpg', 'front-bytes'),
                1 => UploadedFile::fake()->createWithContent('birth.pdf', 'birth-bytes'),
                2 => UploadedFile::fake()->createWithContent('residency.pdf', 'residency-bytes'),
            ],
            // The back is the front again, and it skipped the check.
            'requirement_backs' => [0 => UploadedFile::fake()->createWithContent('osca-back.jpg', 'front-bytes')],
            'requirement_quality' => [0 => 'clear:partial'],
        ])->assertOk();

        $application = DB::table('service_applications')->first();
        $flags = \App\Services\DocumentFlags::of($application);
        $this->assertSame(['partial'], $flags['0']['auto']);
        $this->assertSame(['no_check', 'same_as_front'], $flags['1']['auto']);
        $this->assertSame(['pdf', 'used_by_other'], $flags['2']['auto']);
        // The barangay residency is an original for the office: no file, no flag.
        $this->assertCount(3, json_decode($application->requirement_file_path, true));
        $this->assertSame(3, \App\Services\DocumentFlags::count($application));

        $head = ['role' => 'head_admin', 'admin_id' => 1, 'full_name' => 'Gavina Cay'];
        $this->withoutMiddleware()->withSession($head)->get(route('admin.applications.documents', $application->id))
            ->assertOk()->assertSee('Document check')->assertSee('The back is the same file as the front.')
            ->assertSee('The same file is in another senior');

        // An admin flags the back as not an ID, then removes the flag.
        $this->withoutMiddleware()->withSession($head)
            ->post(route('admin.applications.documents.flag', [$application->id, 1]), ['reason' => 'bad'])
            ->assertSessionHasErrors('reason');
        $this->withoutMiddleware()->withSession($head)
            ->post(route('admin.applications.documents.flag', [$application->id, 1]), ['reason' => 'not_an_id', 'note' => 'Photo of a yard'])
            ->assertSessionHas('success');
        $application = DB::table('service_applications')->first();
        $this->assertSame('not_an_id', \App\Services\DocumentFlags::of($application)['1']['admin']['reason']);
        $this->assertSame('Gavina Cay', \App\Services\DocumentFlags::of($application)['1']['admin']['by']);
        $this->assertTrue(\App\Services\DocumentFlags::hasAdminFlag($application));
        $this->assertDatabaseHas('service_application_status_logs', ['application_id' => $application->id, 'note' => 'File flagged (Does not look like an ID): OSCA ID (likod): osca-back.jpg · Photo of a yard']);
        $this->withoutMiddleware()->withSession($head)->get(route('admin.applications.documents', $application->id))
            ->assertSee('Does not look like an ID')->assertSee('Photo of a yard');

        $this->withoutMiddleware()->withSession($head)
            ->post(route('admin.applications.documents.flag', [$application->id, 1]), ['clear' => '1'])
            ->assertSessionHas('success');
        $this->assertFalse(\App\Services\DocumentFlags::hasAdminFlag(DB::table('service_applications')->first()));
    }

    public function test_missing_required_document_is_refused_but_a_valid_id_can_stand_in_for_the_birth_certificate(): void
    {
        $senior = $this->senior(85);
        $slug = SeniorIncentives::slug('provincial', 85);

        $this->apply($senior, $slug, [0 => UploadedFile::fake()->create('osca-id.pdf', 30, 'application/pdf')])
            ->assertSessionHasErrors('requirement_files.1');
        $this->assertSame(0, DB::table('service_applications')->count());

        $this->apply($senior, $slug, [
            0 => UploadedFile::fake()->create('osca-id.pdf', 30, 'application/pdf'),
            2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf'),
            3 => UploadedFile::fake()->create('drivers-license.jpg', 30, 'image/jpeg'),
        ])->assertOk();
        $this->assertSame(1, DB::table('service_applications')->count());
        $this->assertTrue(DB::table('senior_documents')->where('doc_type', 'Valid ID')->exists());
    }

    public function test_admins_open_the_print_page_and_a_barangay_only_for_its_own_seniors(): void
    {
        $senior = $this->senior(85);
        $this->apply($senior, SeniorIncentives::slug('provincial', 85), [
            0 => UploadedFile::fake()->create('osca-id.pdf', 30, 'application/pdf'),
            1 => UploadedFile::fake()->create('birth.jpg', 30, 'image/jpeg'),
            2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf'),
        ])->assertOk();
        $id = DB::table('service_applications')->value('id');

        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.applications.documents', $id))
            ->assertOk()
            ->assertSee('Requirement documents')
            ->assertSee(str_replace('/', '\/', route('admin.applications.documents.file', ['id' => $id, 'index' => 1])), false);
        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.applications.documents.file', ['id' => $id, 'index' => 0]))
            ->assertOk();

        $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 21])
            ->get(route('admin.applications.documents', $id))->assertOk();
        $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 22])
            ->get(route('admin.applications.documents', $id))->assertForbidden();
    }

    public function test_the_print_page_layout_is_saved_cleaned_and_opened_again(): void
    {
        Schema::create('document_print_layouts', function ($table) {
            $table->id();
            $table->string('owner_type', 20);
            $table->unsignedBigInteger('owner_id');
            $table->longText('layout');
            $table->string('saved_by_name', 150)->nullable();
            $table->timestamps();
            $table->unique(['owner_type', 'owner_id']);
        });
        $senior = $this->senior(85);
        $this->apply($senior, SeniorIncentives::slug('provincial', 85), [
            0 => UploadedFile::fake()->create('osca-id.pdf', 30, 'application/pdf'),
            1 => UploadedFile::fake()->create('birth.jpg', 30, 'image/jpeg'),
            2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf'),
        ])->assertOk();
        $id = (int) DB::table('service_applications')->value('id');
        $head = ['role' => 'head_admin', 'admin_id' => 1, 'full_name' => 'Gavina Cay'];
        $layout = [
            'perPage' => 2, 'paper' => 'long', 'known' => ['f0:a'], 'headings' => ['0' => '<b>Title</b>'],
            'items' => [
                ['kind' => 'image', 'key' => 'f0:a', 'page' => 0, 'scale' => 9, 'rotate' => 45, 'dx' => 12, 'dy' => -4, 'caption' => 'Front',
                    'notes' => [['x' => 150, 'y' => 10, 'w' => 40, 'bg' => 1, 'html' => 'Verified <font color="#b42318">original</font>'], 'bad'],
                    // Copies pasted on the same page: one of a file, one bad.
                    'floats' => [['key' => 'f0:a', 'page' => 0, 'x' => 30, 'y' => 40, 'w' => 500, 'rotate' => 90], ['data' => 'javascript:x']]],
                ['kind' => 'image', 'key' => 'f0:a', 'page' => 0, 'scale' => 0.5, 'rotate' => 90, 'caption' => 'Copy'],
                ['kind' => 'image', 'data' => 'data:image/png;base64,iVBORw0KGgo=', 'caption' => 'Pasted'],
                ['kind' => 'image', 'data' => 'javascript:alert(1)'],
                ['kind' => 'text', 'html' => '', 'floats' => [['data' => 'data:image/png;base64,iVBORw0KGgo=', 'x' => 5, 'y' => 5, 'w' => 30]]],
                ['kind' => 'note', 'html' => 'x'],
            ],
        ];

        $this->withoutMiddleware()->withSession($head)
            ->post(route('admin.applications.documents.layout', $id), ['layout' => json_encode($layout)])
            ->assertOk()->assertJsonStructure(['saved_at']);
        $saved = \App\Services\DocumentPrintLayouts::get('application', $id);
        $this->assertSame('Gavina Cay', $saved['saved_by']);
        $this->assertSame([2, 'long'], [$saved['layout']['perPage'], $saved['layout']['paper']]);
        // Size and turn kept in range; the unsafe "picture" and the note are dropped.
        $this->assertSame(['image', 'image', 'image', 'text'], array_column($saved['layout']['items'], 'kind'));
        $this->assertEquals([4, 0], [$saved['layout']['items'][0]['scale'], $saved['layout']['items'][0]['rotate']]);
        $this->assertSame('data:image/png;base64,iVBORw0KGgo=', $saved['layout']['items'][2]['data']);
        // A text box typed on the picture's page is kept, its place held inside the page.
        $this->assertCount(1, $saved['layout']['items'][0]['notes']);
        $this->assertEquals([95, 10, true], [$saved['layout']['items'][0]['notes'][0]['x'], $saved['layout']['items'][0]['notes'][0]['y'], $saved['layout']['items'][0]['notes'][0]['bg']]);
        $this->assertStringContainsString('original', $saved['layout']['items'][0]['notes'][0]['html']);
        $this->assertEquals([['x' => 30, 'y' => 40, 'w' => 100, 'rotate' => 90, 'key' => 'f0:a', 'page' => 0]], $saved['layout']['items'][0]['floats']);
        $this->assertSame('data:image/png;base64,iVBORw0KGgo=', $saved['layout']['items'][3]['floats'][0]['data']);

        // Saving again replaces it; the page opens with it.
        $layout['perPage'] = 4;
        $this->withoutMiddleware()->withSession($head)
            ->post(route('admin.applications.documents.layout', $id), ['layout' => json_encode($layout)])->assertOk();
        $this->assertSame(1, DB::table('document_print_layouts')->count());
        $this->withoutMiddleware()->withSession($head)->get(route('admin.applications.documents', $id))
            ->assertOk()->assertSee('Saved')->assertSee('"perPage":4', false);

        // Not a layout, or another barangay's senior: refused.
        $this->withoutMiddleware()->withSession($head)
            ->post(route('admin.applications.documents.layout', $id), ['layout' => 'nope'])->assertStatus(422);
        $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 22])
            ->post(route('admin.applications.documents.layout', $id), ['layout' => json_encode($layout)])->assertForbidden();
    }

    public function test_document_types_come_from_the_service_requirements(): void
    {
        $this->assertSame(
            ['ID Photo', 'OSCA ID', 'Birth Certificate', 'Valid ID', '2x2 ID Picture', 'Whole-body Picture'],
            array_keys(RequirementDocuments::libraryTypes())
        );
        $ids = RequirementDocuments::idTypes();
        $this->assertContains("Driver's License", $ids);
        $this->assertContains('PhilSys / National ID', $ids);
        $this->assertNotContains('o ibang government ID', $ids);
    }

    public function test_senior_saves_a_typed_id_in_the_profile_and_the_next_application_uses_it(): void
    {
        $senior = $this->senior(85);
        $upload = fn (array $data) => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])
            ->post(route('senior.documents.upload'), $data);

        $upload(['doc_kind' => 'Valid ID', 'document' => UploadedFile::fake()->create('passport.jpg', 30, 'image/jpeg')])
            ->assertSessionHasErrors('id_type');
        $upload(['doc_kind' => 'Valid ID', 'id_type' => 'Passport', 'document' => UploadedFile::fake()->createWithContent('passport.jpg', 'passport-bytes')])
            ->assertRedirect(route('senior.profile'));
        $upload(['doc_kind' => 'Valid ID', 'id_type' => 'Passport', 'document' => UploadedFile::fake()->createWithContent('again.jpg', 'passport-bytes')])
            ->assertRedirect(route('senior.profile'))
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'hindi na inulit'));
        // The OSCA ID is a card: the back is needed. A passport has one side.
        $upload(['doc_kind' => 'OSCA ID', 'document' => UploadedFile::fake()->create('osca.jpg', 20, 'image/jpeg')])
            ->assertSessionHasErrors('document_back');
        $upload([
            'doc_kind' => 'OSCA ID',
            'document' => UploadedFile::fake()->createWithContent('osca-front.jpg', 'osca-front'),
            'document_back' => UploadedFile::fake()->createWithContent('osca-back.jpg', 'osca-back'),
            'document_quality' => 'clear:matched',
        ])->assertRedirect(route('senior.profile'));

        $this->assertSame(['OSCA ID', 'OSCA ID (back)', 'Valid ID - Passport'], DB::table('senior_documents')->orderBy('doc_type')->pluck('doc_type')->all());
        $this->assertCount(3, Storage::disk('senior_files')->allFiles('documents'));
        $library = RequirementDocuments::library($senior->id);
        $this->assertArrayHasKey('Valid ID', $library);
        $this->assertNotNull($library['OSCA ID']->back_path);

        // OSCA ID (front and back) from the library, the passport stands in for the birth certificate: no upload.
        $this->apply($senior, SeniorIncentives::slug('provincial', 85), [], [0 => '1', 3 => '1'])->assertOk();
        $application = DB::table('service_applications')->first();
        $this->assertCount(3, json_decode($application->requirement_file_path, true));
        $this->assertContains('OSCA ID (likod): from library', json_decode($application->requirement_file_name, true));
    }

    private function saved(object $senior, string $docType, string $content): int
    {
        $path = 'documents/' . md5($docType . $content) . '.jpg';
        Storage::disk('senior_files')->put($path, $content);

        return DB::table('senior_documents')->insertGetId([
            'senior_id' => $senior->id, 'doc_type' => $docType, 'file_path' => $path, 'uploaded_at' => now(),
        ]);
    }

    public function test_an_expired_saved_id_is_not_offered_for_an_application(): void
    {
        $senior = $this->senior(85);
        $expired = $this->saved($senior, 'Valid ID - UMID', 'umid-old');
        DB::table('senior_documents')->where('id', $expired)->update(['id_expiry' => now()->subDay()->toDateString()]);
        $this->assertSame([], RequirementDocuments::plan(['UMID'], $senior->id)['slots'][0]['options']);

        $renewed = $this->saved($senior, 'Valid ID - UMID', 'umid-new');
        DB::table('senior_documents')->where('id', $renewed)->update(['id_expiry' => now()->addYear()->toDateString()]);
        $this->assertSame([$renewed], array_map(fn ($o) => (int) $o->id, RequirementDocuments::plan(['UMID'], $senior->id)['slots'][0]['options']));
    }

    public function test_plan_reuses_saved_documents_and_alternatives_and_asks_only_for_the_rest(): void
    {
        $senior = $this->senior(85);
        $requirements = SeniorIncentives::service(SeniorIncentives::slug('provincial', 85))['requirements'];

        $plan = RequirementDocuments::plan($requirements, $senior->id);
        $this->assertSame(['OSCA ID', 'Birth Certificate'], array_column($plan['to_upload'], 'short'));

        $this->saved($senior, 'OSCA ID', 'osca');
        $this->saved($senior, 'Valid ID - Passport', 'passport');
        $plan = RequirementDocuments::plan($requirements, $senior->id);

        $this->assertSame([], array_column($plan['to_upload'], 'short'));
        $this->assertSame(['OSCA ID', 'Valid ID'], array_column($plan['reused'], 'kind'));
        $this->assertSame(3, $plan['slots'][1]['covered_by'], 'The passport stands in for the birth certificate.');
    }

    public function test_a_national_id_on_file_counts_for_the_ecap_birth_certificate_requirement(): void
    {
        $senior = $this->senior(85);
        $requirements = SeniorIncentives::service(SeniorIncentives::slug('national', 85))['requirements'];

        $this->saved($senior, 'Valid ID - Passport', 'passport');
        $this->assertSame([], RequirementDocuments::plan($requirements, $senior->id)['slots'][1]['options']);

        $this->saved($senior, 'Valid ID - PhilSys / National ID', 'philsys');
        $options = RequirementDocuments::plan($requirements, $senior->id)['slots'][1]['options'];
        $this->assertSame(['Valid ID - PhilSys / National ID'], array_column($options, 'doc_type'));
    }

    public function test_senior_picks_which_saved_id_goes_with_the_application(): void
    {
        $senior = $this->senior(85);
        $slug = SeniorIncentives::slug('provincial', 85);
        $osca = $this->saved($senior, 'OSCA ID', 'osca');
        $umid = $this->saved($senior, 'Valid ID - UMID', 'umid');
        $passport = $this->saved($senior, 'Valid ID - Passport', 'passport');

        // A saved document that does not fit the requirement is not accepted.
        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug, 'library_doc' => [0 => $osca, 3 => $osca], 'requirement_files' => [2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf')],
        ])->assertSessionHasErrors('requirement_files.1');

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug, 'library_doc' => [0 => $osca, 3 => $umid], 'requirement_files' => [2 => UploadedFile::fake()->create('residency.pdf', 20, 'application/pdf')],
        ])->assertOk();

        $paths = json_decode(DB::table('service_applications')->value('requirement_file_path'), true);
        $this->assertCount(2, $paths);
        $this->assertContains(DB::table('senior_documents')->where('id', $osca)->value('file_path'), $paths);
        $this->assertContains(DB::table('senior_documents')->where('id', $umid)->value('file_path'), $paths);
        $this->assertNotContains(DB::table('senior_documents')->where('id', $passport)->value('file_path'), $paths);
        $this->assertSame(3, DB::table('senior_documents')->count(), 'Nothing new is stored: the residency is never kept.');
    }

    public function test_apply_form_lists_the_saved_documents_to_pick(): void
    {
        $senior = $this->senior(85);
        $this->saved($senior, 'OSCA ID', 'osca');
        $this->saved($senior, 'Valid ID - Passport', 'passport');

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->get(route('senior.incentives'))
            ->assertOk()
            ->assertSee('name="library_doc[0]"', false)
            ->assertSee('name="library_doc[3]"', false)
            ->assertSee('data-doc-covered-by="3"', false);
    }

    public function test_an_id_number_on_another_account_or_an_expired_id_is_refused(): void
    {
        $ana = $this->senior(80);
        $ben = $this->senior(75);
        $upload = fn (object $senior, array $data) => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])
            ->post(route('senior.documents.upload'), ['doc_kind' => 'Valid ID', 'id_type' => 'Passport'] + $data);

        // Saved in letters and digits only.
        $upload($ana, ['id_number' => 'p-1234567 a', 'document' => UploadedFile::fake()->createWithContent('ana.jpg', 'ana-passport')])
            ->assertRedirect(route('senior.profile'))->assertSessionHasNoErrors();
        $this->assertSame('P1234567A', DB::table('senior_documents')->where('senior_id', $ana->id)->value('id_number'));

        // The same number, written another way, on another account.
        $upload($ben, ['id_number' => 'P1234567A', 'document' => UploadedFile::fake()->createWithContent('ben.jpg', 'ben-passport')])
            ->assertSessionHasErrors(['id_number' => 'Naka-save na ang ID number na ito sa ibang account. Kung sa iyo talaga ang ID, pumunta sa OSCA office para maayos ito.']);
        // An expired ID.
        $upload($ben, ['id_number' => 'P7654321B', 'id_expiry' => now()->subDay()->toDateString(), 'document' => UploadedFile::fake()->createWithContent('ben.jpg', 'ben-passport')])
            ->assertSessionHasErrors('id_number');
        $this->assertSame(0, DB::table('senior_documents')->where('senior_id', $ben->id)->count());

        // His own, valid ID is saved; Ana may save her own number again.
        $upload($ben, ['id_number' => 'P7654321B', 'id_expiry' => now()->addYear()->toDateString(), 'document' => UploadedFile::fake()->createWithContent('ben.jpg', 'ben-passport')]);
        $upload($ana, ['id_number' => 'P1234567A', 'document' => UploadedFile::fake()->createWithContent('ana2.jpg', 'ana-passport-2')]);
        $this->assertSame(now()->addYear()->toDateString(), substr((string) DB::table('senior_documents')->where('senior_id', $ben->id)->value('id_expiry'), 0, 10));
        $this->assertSame(2, DB::table('senior_documents')->where('senior_id', $ana->id)->where('id_number', 'P1234567A')->count());

        // Applying for a service: the same check.
        RequirementDocuments::addToLibrary($ana->id, 'Valid ID - UMID', 'documents/ana-umid.jpg', null, null, '0111-2345678-9');
        try {
            $this->collect($ben, ['UMID'], ['requirement_id_number' => [0 => '011123456789']], [
                'requirement_files' => [0 => UploadedFile::fake()->createWithContent('ben-umid.jpg', 'ben-umid')],
            ]);
            $this->fail('The UMID number of another senior was accepted.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('requirement_id_number.0', $e->errors());
        }

        // A rejected registration does not hold the number.
        DB::table('seniors')->where('id', $ana->id)->update(['status' => 'Rejected']);
        $this->assertNull(\App\Services\IdNumbers::holder('P1234567A', 'Passport', $ben->id));
    }

    private function collect(object $senior, array $requirements, array $input, array $files = []): array
    {
        $request = \Illuminate\Http\Request::create('/', 'POST', $input, [], $files);

        return RequirementDocuments::collect($request, $senior->id, $requirements);
    }

    public function test_a_named_id_requirement_takes_only_that_id(): void
    {
        $senior = $this->senior(85);
        $this->saved($senior, "Valid ID - Driver's License", 'license');
        $this->saved($senior, 'Valid ID - UMID', 'umid');
        $national = $this->saved($senior, 'Valid ID - PhilSys / National ID', 'philsys');

        $slots = RequirementDocuments::slots(['National ID', 'UMID']);
        $this->assertSame(['PhilSys / National ID', 'UMID'], array_column($slots, 'id_type'));
        $this->assertSame([false, false], array_column($slots, 'any_id'));

        $plan = RequirementDocuments::plan(['National ID', 'UMID'], $senior->id);
        $this->assertSame(['Valid ID - PhilSys / National ID'], array_column($plan['slots'][0]['options'], 'doc_type'));
        $this->assertSame(['Valid ID - UMID'], array_column($plan['slots'][1]['options'], 'doc_type'));

        // A new upload for "UMID" is saved as a UMID, without asking which ID it is.
        [$paths] = $this->collect($senior, ['National ID', 'UMID'], ['library_doc' => [0 => $national]], [
            'requirement_files' => [1 => UploadedFile::fake()->createWithContent('umid-new.pdf', 'umid-new')],
        ]);
        $this->assertCount(2, $paths);
        $this->assertSame(2, DB::table('senior_documents')->where('doc_type', 'Valid ID - UMID')->count());
    }

    public function test_any_valid_id_needs_one_primary_or_two_different_secondary_ids(): void
    {
        $senior = $this->senior(85);
        $requirements = [RequirementDocuments::ANY_VALID_ID];
        $this->assertTrue(RequirementDocuments::slots($requirements)[0]['any_id']);

        // One secondary ID on file is not enough.
        $passport = $this->saved($senior, 'Valid ID - Passport', 'passport');
        $this->assertSame([], RequirementDocuments::plan($requirements, $senior->id)['slots'][0]['options']);

        // Two different secondary IDs make one pick; a primary ID is a pick on its own.
        $nbi = $this->saved($senior, 'Valid ID - NBI Clearance', 'nbi');
        $umid = $this->saved($senior, 'Valid ID - UMID', 'umid');
        $options = RequirementDocuments::plan($requirements, $senior->id)['slots'][0]['options'];
        $this->assertSame('Valid ID - UMID', $options[0]->doc_type);
        $this->assertCount(2, $options);
        $this->assertStringStartsWith('pair-', (string) $options[1]->id);

        [$paths] = $this->collect($senior, $requirements, ['library_doc' => [0 => $options[1]->id]]);
        $this->assertEqualsCanonicalizing([
            DB::table('senior_documents')->where('id', $passport)->value('file_path'),
            DB::table('senior_documents')->where('id', $nbi)->value('file_path'),
        ], $paths);
        $this->assertNotContains(DB::table('senior_documents')->where('id', $umid)->value('file_path'), $paths);
    }

    public function test_a_new_secondary_id_upload_asks_for_its_type_and_a_second_id(): void
    {
        $senior = $this->senior(85);
        $requirements = [RequirementDocuments::ANY_VALID_ID];
        $front = fn () => ['requirement_files' => [0 => UploadedFile::fake()->createWithContent('id.pdf', 'passport')]];
        $refused = function (array $input, array $files, string $field) use ($senior, $requirements) {
            try {
                $this->collect($senior, $requirements, $input, $files);
                $this->fail("Expected an error on {$field}.");
            } catch (\Illuminate\Validation\ValidationException $e) {
                $this->assertArrayHasKey($field, $e->errors());
            }
        };

        $refused([], $front(), 'requirement_id_type.0');
        $refused(['requirement_id_type' => [0 => 'Passport']], $front(), 'requirement_second.0');
        $refused(
            ['requirement_id_type' => [0 => 'Passport'], 'requirement_second_type' => [0 => 'Passport']],
            $front() + ['requirement_second' => [0 => UploadedFile::fake()->createWithContent('nbi.pdf', 'nbi')]],
            'requirement_second_type.0'
        );
        $this->assertSame(0, DB::table('senior_documents')->count());

        [$paths] = $this->collect(
            $senior, $requirements,
            ['requirement_id_type' => [0 => 'Passport'], 'requirement_second_type' => [0 => 'NBI Clearance']],
            $front() + ['requirement_second' => [0 => UploadedFile::fake()->createWithContent('nbi.pdf', 'nbi')]]
        );
        $this->assertCount(2, $paths);
        $this->assertSame(['Valid ID - NBI Clearance', 'Valid ID - Passport'], DB::table('senior_documents')->orderBy('doc_type')->pluck('doc_type')->all());

        // A primary ID alone is enough.
        [$paths] = $this->collect($senior, $requirements, ['requirement_id_type' => [0 => 'UMID']], [
            'requirement_files' => [0 => UploadedFile::fake()->createWithContent('umid.pdf', 'umid')],
        ]);
        $this->assertCount(1, $paths);
    }

    public function test_a_barangay_residency_is_never_kept_and_is_followed_up_until_the_office_receives_it(): void
    {
        $senior = $this->senior(85);
        $requirements = SeniorIncentives::service(SeniorIncentives::slug('provincial', 85))['requirements'];
        $this->saved($senior, 'Certificate of Residency', 'old-residency');
        $this->assertSame([], RequirementDocuments::plan($requirements, $senior->id)['slots'][2]['options'], 'An old residency is never offered.');
        $this->assertSame([$requirements[2]], RequirementDocuments::officeOriginals($requirements));

        $this->apply($senior, SeniorIncentives::slug('provincial', 85), [
            0 => UploadedFile::fake()->create('osca-id.pdf', 30, 'application/pdf'),
            1 => UploadedFile::fake()->create('birth.pdf', 20, 'application/pdf'),
        ])->assertOk();
        $application = DB::table('service_applications')->first();
        $this->assertSame(1, (int) $application->originals_pending);
        $this->assertSame([['label' => $requirements[2], 'received_at' => null, 'received_by' => null]], json_decode($application->original_documents, true));

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->get(route('senior.services'))->assertOk();
        $head = fn () => $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
        $head()->get(route('admin.applications.documents', $application->id))
            ->assertOk()->assertSee('Originals Handed In at the Office')->assertSee('To follow up');

        $head()->post(route('admin.applications.originals', $application->id), ['received' => [$requirements[2]]])
            ->assertRedirect()->assertSessionHas('success', 'All originals have been received.');
        $application = DB::table('service_applications')->first();
        $this->assertSame(0, (int) $application->originals_pending);
        $this->assertNotNull(json_decode($application->original_documents, true)[0]['received_at']);
        $this->assertSame(1, DB::table('service_application_status_logs')->where('note', 'like', 'Original received at the office:%')->count());

        // Unticking puts it back on the follow-up list; saving again does not log twice.
        $head()->post(route('admin.applications.originals', $application->id), ['received' => []])->assertRedirect();
        $this->assertSame(1, (int) DB::table('service_applications')->value('originals_pending'));
        $this->assertSame(1, DB::table('service_application_status_logs')->where('note', 'like', 'Original received at the office:%')->count());
    }

    public function test_senior_gives_the_date_issued_with_the_osca_id_copy(): void
    {
        $senior = $this->senior(80);
        DB::table('seniors')->where('id', $senior->id)->update(['osca_id_no' => '5608']);
        $upload = fn (array $data) => $this->flushSession()->withoutMiddleware()->withSession(['senior_id' => $senior->id])
            ->post(route('senior.documents.upload'), ['doc_kind' => 'OSCA ID',
                'document' => UploadedFile::fake()->createWithContent('osca-front.jpg', 'front-' . uniqid()),
                'document_back' => UploadedFile::fake()->createWithContent('osca-back.jpg', 'back-' . uniqid())] + $data);

        $upload([])->assertSessionHasErrors('osca_id_issued_on');
        $upload(['osca_id_issued_on' => '2026-02-20'])->assertRedirect(route('senior.profile'))->assertSessionHasNoErrors();
        $this->assertSame('2026-02-20', substr((string) DB::table('seniors')->where('id', $senior->id)->value('osca_id_issued_on'), 0, 10));
        $this->assertSame(2, DB::table('senior_documents')->where('senior_id', $senior->id)->where('doc_type', 'like', 'OSCA ID%')->count());
        $this->assertSame(1, (int) DB::table('seniors')->where('id', $senior->id)->value('osca_id_issued_on_to_check'), 'Waits for the Encoder or Barangay to compare it with the copy.');

        // Once recorded, the senior cannot change it; OSCA or the Barangay corrects it.
        $upload(['osca_id_issued_on' => '2025-01-01'])->assertSessionHasNoErrors();
        $this->assertSame('2026-02-20', substr((string) DB::table('seniors')->where('id', $senior->id)->value('osca_id_issued_on'), 0, 10));
    }

    public function test_a_saved_card_shows_both_sides_and_a_second_id_keeps_its_back(): void
    {
        $senior = $this->senior(85);
        $front = $this->saved($senior, 'OSCA ID', 'osca-front');
        $back = $this->saved($senior, 'OSCA ID (back)', 'osca-back');
        $backPath = DB::table('senior_documents')->where('id', $back)->value('file_path');

        // Picking the saved card on an application: "Harap" and "Likod" both open, not the front only.
        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->get(route('senior.incentives'))
            ->assertOk()
            ->assertSee(\App\Services\SeniorFiles::url(DB::table('senior_documents')->where('id', $front)->value('file_path')), false)
            ->assertSee(\App\Services\SeniorFiles::url($backPath), false);

        // Two secondary IDs uploaded new: the back of the second one is sent and kept too.
        [$paths, $names] = $this->collect(
            $senior, [RequirementDocuments::ANY_VALID_ID],
            ['requirement_id_type' => [0 => 'Passport'], 'requirement_second_type' => [0 => 'NBI Clearance']],
            [
                'requirement_files' => [0 => UploadedFile::fake()->createWithContent('passport.pdf', 'passport')],
                'requirement_second' => [0 => UploadedFile::fake()->createWithContent('nbi.jpg', 'nbi-front')],
                'requirement_second_backs' => [0 => UploadedFile::fake()->createWithContent('nbi-back.jpg', 'nbi-back')],
            ]
        );
        $this->assertCount(3, $paths);
        $this->assertSame('Any valid ID (2nd ID, likod): nbi-back.jpg', $names[2]);
        $this->assertTrue(DB::table('senior_documents')->where('doc_type', 'Valid ID - NBI Clearance (back)')->exists());

        // Next time the pair is picked from the library the second ID's back goes with it.
        $pair = collect(RequirementDocuments::plan([RequirementDocuments::ANY_VALID_ID], $senior->id)['slots'][0]['options'])
            ->first(fn ($option) => str_starts_with((string) $option->id, 'pair-'));
        $nbiBack = DB::table('senior_documents')->where('doc_type', 'Valid ID - NBI Clearance (back)')->value('file_path');
        $this->assertContains($nbiBack, array_filter([$pair->back_path, $pair->second->back_path ?? null]));
        [$paths] = $this->collect($senior, [RequirementDocuments::ANY_VALID_ID], ['library_doc' => [0 => $pair->id]]);
        $this->assertCount(3, $paths);
        $this->assertContains($nbiBack, $paths);
    }
}
