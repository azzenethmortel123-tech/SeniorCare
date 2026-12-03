<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeniorSelfServiceTest extends TestCase
{
    private array $senior = ['senior_id' => 1, 'senior_name' => 'Ana Santos'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('sitio_zones', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id'), $t->string('name')]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->string('first_name')->default('Ana');
            $t->string('last_name')->default('Santos');
            $t->string('email')->nullable();
            $t->string('phone')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->unsignedBigInteger('sitio_zone_id')->nullable();
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(1);
            $t->string('account_claim_status')->default('active');
            $t->decimal('weight_kg', 6, 2)->nullable();
            $t->decimal('height_in', 6, 2)->nullable();
            $t->string('skills')->nullable();
            $t->string('language_used')->nullable();
            $t->string('receives_pension')->nullable();
            $t->string('pension_source')->nullable();
            $t->string('org_affiliated')->nullable();
            $t->string('org_position')->nullable();
            $t->string('password')->nullable();
            $t->timestamps();
        });
        Schema::create('senior_profile_change_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->json('changes');
            $t->string('status', 20)->default('pending');
            $t->unsignedBigInteger('reviewed_by')->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_notes', 500)->nullable();
            $t->timestamps();
        });
        Schema::create('service_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_slug')->default('burial_assistance');
            $t->string('service_name')->default('Burial Assistance');
            $t->string('step_status')->default('Received');
            $t->string('requirement_file_path')->nullable();
            $t->string('requirement_file_name')->nullable();
            $t->text('document_request')->nullable();
            $t->timestamp('document_requested_at')->nullable();
            $t->timestamp('document_request_fulfilled_at')->nullable();
            $t->timestamps();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');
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
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('system_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action');
            $t->string('target_type')->nullable();
            $t->string('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([['id' => 2, 'username' => 'enc', 'role' => 'encoder'], ['id' => 3, 'username' => 'fed', 'role' => 'federation_president']]);
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('sitio_zones')->insert([['id' => 1, 'barangay_id' => 1, 'name' => 'Zone 1'], ['id' => 2, 'barangay_id' => 2, 'name' => 'Purok 2']]);
        DB::table('seniors')->insert(['id' => 1, 'email' => 'ana@example.test', 'phone' => '0917', 'barangay_id' => 1, 'sitio_zone_id' => 1]);
    }

    private function profileForm(array $overrides = []): array
    {
        return $overrides + [
            'email' => 'ana@example.test', 'phone' => '0917', 'barangay_id' => 1, 'sitio_zone_id' => 1,
            'skills' => 'Sewing',
        ];
    }

    public function test_contact_changes_wait_for_encoder_approval_while_other_fields_save(): void
    {
        $this->withSession($this->senior)->post('/senior/profile/edit', $this->profileForm(['phone' => '0999', 'barangay_id' => 2, 'sitio_zone_id' => 2]))
            ->assertRedirect(route('senior.profile'));

        $senior = DB::table('seniors')->find(1);
        $this->assertSame(['0917', 1, 'Sewing'], [$senior->phone, (int) $senior->barangay_id, $senior->skills]);
        $this->assertSame(1, DB::table('senior_profile_change_requests')->where('status', 'pending')->count());
        $this->assertSame(1, DB::table('notifications')->where('recipient_role', 'encoder')->where('type', 'profile_change_request')->count());

        $encoder = ['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins'];
        $this->withSession($encoder)->get('/admin/encoder/profile-changes')->assertOk()->assertSee('0999')->assertSee('Bato');
        $this->withSession($encoder)->post('/admin/encoder/profile-changes/1/approve')->assertSessionHas('success');

        $senior = DB::table('seniors')->find(1);
        $this->assertSame(['0999', 2, 2], [$senior->phone, (int) $senior->barangay_id, (int) $senior->sitio_zone_id]);
        $this->assertSame(1, DB::table('notifications')->where('type', 'profile_change_approved')->count());
        // Moving barangay tells the old and new Barangay and Federation.
        $movedOut = DB::table('notifications')->where('type', 'senior_moved_out')->first();
        $this->assertSame([1, 'barangay_admin'], [(int) $movedOut->recipient_barangay_id, $movedOut->recipient_role]);
        $this->assertStringContainsString('Ana Santos moved from Poblacion to Bato', $movedOut->message);
        $movedIn = DB::table('notifications')->where('type', 'senior_moved_in')->first();
        $this->assertSame(2, (int) $movedIn->recipient_barangay_id);
        $this->assertStringContainsString('(Purok 2)', $movedIn->message);
        $this->assertSame('federation_president', DB::table('notifications')->where('type', 'senior_moved_barangay')->value('recipient_role'));
    }

    public function test_a_new_sitio_in_the_same_barangay_tells_that_barangay(): void
    {
        DB::table('sitio_zones')->insert(['id' => 3, 'barangay_id' => 1, 'name' => 'Zone 3']);
        $this->withSession($this->senior)->post('/senior/profile/edit', $this->profileForm(['sitio_zone_id' => 3]));
        $this->withSession(['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins'])
            ->post('/admin/encoder/profile-changes/1/approve')->assertSessionHas('success');

        $notice = DB::table('notifications')->where('type', 'senior_sitio_changed')->first();
        $this->assertSame(1, (int) $notice->recipient_barangay_id);
        $this->assertStringContainsString('from Zone 1 to Zone 3', $notice->message);
        $this->assertSame(0, DB::table('notifications')->whereIn('type', ['senior_moved_out', 'senior_moved_in'])->count());
    }

    public function test_encoder_can_reject_a_change_with_a_reason(): void
    {
        $this->withSession($this->senior)->post('/senior/profile/edit', $this->profileForm(['email' => 'new@example.test']));
        $encoder = ['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins'];

        $this->withSession($encoder)->post('/admin/encoder/profile-changes/1/reject')->assertSessionHasErrors('review_notes');
        $this->withSession($encoder)->post('/admin/encoder/profile-changes/1/reject', ['review_notes' => 'Please call the office to confirm.'])->assertSessionHas('success');

        $this->assertSame('ana@example.test', DB::table('seniors')->value('email'));
        $this->assertSame('rejected', DB::table('senior_profile_change_requests')->value('status'));
    }

    public function test_federation_requests_a_document_and_the_senior_uploads_it(): void
    {
        DB::table('service_applications')->insert(['id' => 7, 'senior_id' => 1, 'requirement_file_path' => 'service-applications/first.pdf', 'requirement_file_name' => 'first.pdf']);

        $federation = ['admin_id' => 3, 'role' => 'federation_president', 'account_source' => 'admins'];
        $this->withSession($federation)->post('/admin/federation/service-applications/7/request-document', ['document_request' => 'Clear copy of the death certificate'])
            ->assertSessionHas('success');
        $this->assertSame(1, DB::table('notifications')->where('recipient_type', 'senior')->where('type', 'document_requested')->count());

        $this->withSession($this->senior)->post('/senior/my-applications/7/requested-document', ['documents' => [UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf')]])
            ->assertSessionHas('success');

        $application = DB::table('service_applications')->find(7);
        $this->assertNotNull($application->document_request_fulfilled_at);
        $this->assertSame(['first.pdf', 'cert.pdf'], json_decode($application->requirement_file_name, true));
        $this->assertCount(2, json_decode($application->requirement_file_path, true));
        $this->assertSame(1, DB::table('notifications')->where('recipient_role', 'federation_president')->where('type', 'requested_document_uploaded')->count());

        // A second upload is refused once the request is fulfilled.
        $this->withSession($this->senior)->post('/senior/my-applications/7/requested-document', ['documents' => [UploadedFile::fake()->create('again.pdf', 10, 'application/pdf')]])
            ->assertSessionHas('error');
    }

    public function test_seniors_cannot_upload_to_someone_elses_application(): void
    {
        DB::table('seniors')->insert(['id' => 2, 'email' => 'b@example.test']);
        DB::table('service_applications')->insert(['id' => 8, 'senior_id' => 2, 'document_request' => 'ID', 'document_requested_at' => now()]);

        $this->withSession($this->senior)->post('/senior/my-applications/8/requested-document', ['documents' => [UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')]])
            ->assertNotFound();
    }

    public function test_language_switch_changes_the_senior_portal_text_but_not_admin_pages(): void
    {
        $this->post('/language', ['locale' => 'en'])->assertRedirect();
        $this->assertSame('en', session('portal_locale'));

        app()->setLocale('tl');
        $this->assertSame('Mag-sign Out', __('Sign Out'));
        // Titles and menu names stay in English even in Tagalog.
        $this->assertSame('My Applications', __('My Applications'));
        app()->setLocale('en');
        $this->assertSame('Sign Out', __('Sign Out'));

        $this->post('/language', ['locale' => 'fr']);
        $this->assertSame('en', session('portal_locale'), 'Unknown languages are ignored');

        session(['senior_id' => 1]);
        app()->setLocale('tl');
        $html = Blade::render("@include('partials.senior_sidebar')");
        $this->assertStringContainsString('Mag-sign Out', $html);
        $this->assertStringContainsString('name="locale" value="en"', $html);
    }
}
