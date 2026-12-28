<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PayoutDayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('senior_files');
        Schema::create('system_activity_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });

        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id'); $table->string('role'); $table->string('status');
            $table->string('brgy_staff_name')->nullable(); $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('osca_id_no')->nullable();
            $table->string('first_name'); $table->string('middle_name')->nullable(); $table->string('last_name');
        });
        Schema::create('senior_documents', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('doc_type'); $table->string('file_path');
        });
        Schema::create('allowance_releases', function ($table) {
            $table->id(); $table->string('title'); $table->date('date_released')->nullable(); $table->boolean('archived')->default(false);
            $table->string('approval_status')->default('approved'); $table->unsignedBigInteger('social_pension_roster_import_id')->nullable();
            $table->timestamp('federation_distributed_at')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id(); $table->unsignedBigInteger('allowance_release_id'); $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 10, 2)->default(0); $table->string('status')->default('Not Yet Claimed');
            $table->string('representative_name')->nullable(); $table->text('proof_notes')->nullable(); $table->string('proof_document_path')->nullable();
            $table->integer('marked_by')->nullable(); $table->timestamp('claimed_at')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_12_24_000001_add_payout_day_fields_to_allowances.php'))->up();
        Schema::create('notifications', function ($table) {
            $table->id(); $table->string('recipient_type'); $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable(); $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable(); $table->string('title')->nullable(); $table->text('message')->nullable();
            $table->text('link')->nullable(); $table->boolean('is_read')->default(false); $table->timestamp('created_at')->nullable();
        });

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'San Isidro']]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 5, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Rosa Reyes'],
            ['id' => 6, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Ben Cruz'],
        ]);
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 1, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'middle_name' => null, 'last_name' => 'Santos'],
            ['id' => 2, 'barangay_id' => 1, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Pedro', 'middle_name' => null, 'last_name' => 'Reyes'],
            ['id' => 3, 'barangay_id' => 2, 'osca_id_no' => 'OSCA-003', 'first_name' => 'Lito', 'middle_name' => null, 'last_name' => 'Garcia'],
        ]);
        DB::table('senior_documents')->insert(['senior_id' => 1, 'doc_type' => 'ID Photo', 'file_path' => 'documents/photos/ana.jpg']);
        DB::table('allowance_releases')->insert(['id' => 1, 'title' => 'Q4 Social Pension', 'date_released' => today()->toDateString()]);
        DB::table('allowances')->insert([
            ['id' => 11, 'allowance_release_id' => 1, 'senior_id' => 1, 'amount' => 3000],
            ['id' => 12, 'allowance_release_id' => 1, 'senior_id' => 2, 'amount' => 3000],
            ['id' => 13, 'allowance_release_id' => 1, 'senior_id' => 3, 'amount' => 3000],
        ]);
    }

    private function officer(int $id = 5)
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => $id, 'account_source' => 'barangay_admin']);
    }

    public function test_the_page_lists_only_this_barangay_with_photos(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        $page = $this->officer()->get(route('barangay.allowances.payout_day', 1))->assertOk();
        $page->assertSee('Q4 Social Pension')->assertSee('Santos, Ana')->assertSee('Reyes, Pedro')->assertDontSee('Garcia');
        $page->assertSee(str_replace('/', '\/', route('files.show', ['path' => 'documents/photos/ana.jpg'])), false);
        // "Scan ID" matches the QR on the digital ID: senior id + its signature.
        $page->assertSee('data-pd-scan', false)->assertSee('"qr":"1\/' . \App\Services\SeniorIdQr::signature(1, 'OSCA-001') . '"', false);
    }

    public function test_seniors_marked_for_a_home_visit_are_flagged(): void
    {
        (require database_path('migrations/2027_01_11_000001_add_home_visit_to_seniors.php'))->up();
        DB::table('seniors')->where('id', 2)->update(['home_visit_at' => now(), 'home_visit_by' => 'Head']);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $page = $this->officer()->get(route('barangay.allowances.payout_day', 1))->assertOk();
        $page->assertSee('"name":"Reyes, Pedro"', false)->assertSee('"home":true', false)->assertSee('"home":false', false);

        // Still flagged in the answer after a claim (the badge hides once claimed).
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 12), ['by' => 'senior'])->assertOk()->assertJsonPath('person.home', true);
    }

    public function test_the_senior_claims_in_person(): void
    {
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 11), ['by' => 'senior'])
            ->assertOk()->assertJsonPath('person.status', 'Claimed')->assertJsonPath('counts', ['claimed' => 1, 'total' => 2]);

        $row = DB::table('allowances')->find(11);
        $this->assertSame(['Claimed', null, 5, 'Rosa Reyes'], [$row->status, $row->representative_name, (int) $row->marked_by, $row->marked_by_name]);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_claim_recorded', 'target_type' => 'senior', 'target_id' => (string) $row->senior_id]);

        // Never twice.
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 11), ['by' => 'senior'])->assertStatus(422)->assertJsonValidationErrors('claim');
    }

    public function test_a_representative_needs_a_name_a_relation_and_the_authorization_letter(): void
    {
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 12), ['by' => 'representative'])
            ->assertStatus(422)->assertJsonValidationErrors(['representative_name', 'representative_relation', 'proof']);
        $this->assertSame('Not Yet Claimed', DB::table('allowances')->where('id', 12)->value('status'));

        $this->officer()->post(route('barangay.allowances.payout_claim', 12), [
            'by' => 'representative',
            'representative_name' => 'Maria Reyes',
            'representative_relation' => 'Daughter',
            'proof' => UploadedFile::fake()->create('letter.jpg', 40, 'image/jpeg'),
            'note' => 'Senior is bedridden',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('person.representative', 'Maria Reyes')->assertJsonPath('person.relation', 'Daughter');

        $row = DB::table('allowances')->find(12);
        $this->assertSame(['Claimed', 'Maria Reyes', 'Daughter', 'Senior is bedridden'], [$row->status, $row->representative_name, $row->representative_relation, $row->proof_notes]);
        $this->assertStringStartsWith('documents/payouts/', $row->proof_document_path);
        Storage::disk('senior_files')->assertExists($row->proof_document_path);

        // A PDF scan works too (from a PC).
        DB::table('allowances')->where('id', 12)->update(['status' => 'Not Yet Claimed']);
        $this->officer()->post(route('barangay.allowances.payout_claim', 12), [
            'by' => 'representative', 'representative_name' => 'Maria Reyes', 'representative_relation' => 'Daughter',
            'proof' => UploadedFile::fake()->create('letter.pdf', 50, 'application/pdf'),
        ], ['Accept' => 'application/json'])->assertOk();
    }

    public function test_only_this_barangay_and_only_from_the_payout_date(): void
    {
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 13), ['by' => 'senior'])->assertNotFound();

        DB::table('allowance_releases')->where('id', 1)->update(['date_released' => today()->addDay()->toDateString()]);
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 11), ['by' => 'senior'])
            ->assertStatus(422)->assertJsonValidationErrors('claim');
        $this->assertSame('Not Yet Claimed', DB::table('allowances')->where('id', 11)->value('status'));

        // A roster list waits for the Federation to send it out.
        DB::table('allowance_releases')->where('id', 1)->update(['date_released' => today()->toDateString(), 'social_pension_roster_import_id' => 9]);
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 11), ['by' => 'senior'])->assertStatus(422);
    }

    public function test_a_mistake_is_undone_by_the_same_officer_within_minutes(): void
    {
        $this->officer()->post(route('barangay.allowances.payout_claim', 12), [
            'by' => 'representative', 'representative_name' => 'Maria Reyes', 'representative_relation' => 'Daughter',
            'proof' => UploadedFile::fake()->create('letter.jpg', 40, 'image/jpeg'),
        ], ['Accept' => 'application/json'])->assertOk();
        $proof = DB::table('allowances')->where('id', 12)->value('proof_document_path');

        // Another officer cannot undo it.
        $this->officer(6)->postJson(route('barangay.allowances.payout_undo', 12))->assertStatus(422);

        $this->officer()->postJson(route('barangay.allowances.payout_undo', 12))->assertOk()->assertJsonPath('person.status', 'Not Yet Claimed');
        $row = DB::table('allowances')->find(12);
        $this->assertSame(['Not Yet Claimed', null, null, null], [$row->status, $row->representative_name, $row->representative_relation, $row->proof_document_path]);
        Storage::disk('senior_files')->assertMissing($proof);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_claim_undone']);

        // Too late after the undo window.
        $this->officer()->postJson(route('barangay.allowances.payout_claim', 11), ['by' => 'senior'])->assertOk();
        $this->travel(11)->minutes();
        $this->officer()->postJson(route('barangay.allowances.payout_undo', 11))->assertStatus(422);
        $this->assertSame('Claimed', DB::table('allowances')->where('id', 11)->value('status'));
    }

    public function test_saved_representatives_are_offered_in_the_claim_pop_up_and_written_on_the_letter(): void
    {
        (require database_path('migrations/2027_01_14_000001_create_senior_representatives_table.php'))->up();
        \App\Services\SeniorRepresentatives::add(1, ['full_name' => 'Maria Santos', 'relation' => 'Daughter', 'phone' => '09170000000', 'address' => 'Purok 3'], 'senior', null);
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());

        $page = $this->officer()->get(route('barangay.allowances.payout_day', 1))->assertOk();
        $page->assertSee('"reps":[{"name":"Maria Santos","relation":"Daughter"}]', false)->assertSee('"reps":[]', false)->assertSee('data-pd-saved', false);

        // "Dadalo ako" from the senior portal shows on the person.
        (require database_path('migrations/2027_01_14_000002_create_senior_rsvps_table.php'))->up();
        \App\Services\SeniorRsvp::answer(2, 'payout', 12, 'going', today()->toDateString());
        $this->officer()->get(route('barangay.allowances.payout_day', 1))->assertSee('"rsvp":"going"', false)->assertSee('1 said they will come');

        // The letter has the main saved representative written in.
        $row = (object) ['id' => 11, 'senior_id' => 1, 'amount' => 3000, 'first_name' => 'Ana', 'middle_name' => null, 'last_name' => 'Santos',
            'osca_id_no' => 'OSCA-001', 'barangay_name' => 'Poblacion', 'release_title' => 'Q4 Social Pension', 'release_date' => today()->toDateString(), 'allowance_date' => null];
        $xml = $this->letterFor($row);
        foreach (['Maria Santos', 'Daughter', 'Purok 3', '09170000000'] as $text) {
            $this->assertStringContainsString($text, $xml);
        }
        // Without a saved one the boxes stay blank.
        $this->assertStringNotContainsString('Maria Santos', $this->letterFor((object) (['senior_id' => 2] + (array) $row)));
    }

    private function letterFor(object $row): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($tmp, \App\Services\RepresentativeAuthorizationForm::build($row));
        $zip = new \ZipArchive();
        $zip->open($tmp);
        $xml = $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmp);

        return $xml;
    }
}
