<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The Encoder and the Barangay (own seniors only) add documents, also for imported seniors without an account. */
class SeniorDocumentUploadTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(\App\Services\SeniorFiles::DISK);

        Schema::create('barangays', fn (Blueprint $table) => [$table->id(), $table->string('name')]);
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('status')->default('Approved');
            $table->timestamps();
        });
        Schema::create('senior_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('document_category')->nullable();
            $table->string('service_slug')->nullable();
            $table->string('service_name')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamp('uploaded_at')->nullable();
        });
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        DB::table('barangays')->insert([['id' => 8, 'name' => 'Conrazon'], ['id' => 9, 'name' => 'Alcadesma']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 8, 'role' => 'barangay_admin', 'status' => 'Active']);
        // Both imported: no username or password yet.
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 8, 'first_name' => 'Minda', 'last_name' => 'Nisperos'],
            ['id' => 2, 'barangay_id' => 9, 'first_name' => 'Pedro', 'last_name' => 'Juarez'],
        ]);

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAdminRole::class);
    }

    private function form(array $overrides = []): array
    {
        return array_merge([
            'document_category' => 'photocopy',
            'doc_type' => 'Valid ID',
            'document' => UploadedFile::fake()->create('id.pdf', 50, 'application/pdf'),
        ], $overrides);
    }

    public function test_barangay_uploads_for_its_own_senior_without_an_account(): void
    {
        $this->withSession(['admin_id' => 5, 'role' => 'barangay_admin', 'full_name' => 'Brgy Conrazon'])
            ->post(route('barangay.seniors.documents.upload', 1), $this->form())
            ->assertRedirect(route('barangay.seniors.show', 1))
            ->assertSessionHas('success', 'Valid ID (photocopy) uploaded for Minda.');

        $doc = DB::table('senior_documents')->where('senior_id', 1)->first();
        $this->assertSame('Valid ID', $doc->doc_type);
        Storage::disk(\App\Services\SeniorFiles::DISK)->assertExists($doc->file_path);

        $log = DB::table('system_activity_logs')->where('action', 'uploaded_senior_document')->first();
        $this->assertSame('Brgy Conrazon', $log->actor_name);
        $this->assertSame(1, (int) $log->target_id);
        $this->assertStringStartsWith('The Barangay uploaded Valid ID', $log->description);
    }

    public function test_barangay_cannot_upload_for_another_barangays_senior(): void
    {
        $this->withSession(['admin_id' => 5, 'role' => 'barangay_admin'])
            ->post(route('barangay.seniors.documents.upload', 2), $this->form())
            ->assertNotFound();

        $this->assertSame(0, DB::table('senior_documents')->count());
    }

    public function test_a_wrong_file_type_is_refused(): void
    {
        $this->withSession(['admin_id' => 5, 'role' => 'barangay_admin'])
            ->post(route('barangay.seniors.documents.upload', 1), $this->form(['document' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain')]))
            ->assertSessionHasErrors('document');

        $this->assertSame(0, DB::table('senior_documents')->count());
    }

    public function test_encoder_uploads_for_any_senior_and_it_is_logged(): void
    {
        $this->withSession(['admin_id' => 2, 'role' => 'encoder', 'full_name' => 'Ana Encoder'])
            ->post(route('admin.encoder.senior_management.upload.documents.submit', 2), $this->form(['doc_type' => 'Barangay Certificate', 'document_category' => 'registration']))
            ->assertRedirect(route('admin.encoder.senior_management.show', 2))
            ->assertSessionHas('success', 'Barangay Certificate (registration) uploaded for Pedro.');

        $this->assertSame(1, DB::table('senior_documents')->where('senior_id', 2)->count());
        $this->assertSame('Ana Encoder', DB::table('system_activity_logs')->value('actor_name'));
    }
}
