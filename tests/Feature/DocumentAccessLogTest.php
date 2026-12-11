<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentAccessLogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('senior_files');
        Storage::fake('public');

        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('admins', function ($table) {
            $table->id(); $table->string('username')->nullable(); $table->string('full_name')->nullable(); $table->string('role'); $table->boolean('active')->default(true);
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id'); $table->string('role'); $table->string('status');
            $table->string('brgy_staff_name')->nullable(); $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('osca_id_no')->nullable();
            $table->string('first_name'); $table->string('last_name');
        });
        Schema::create('senior_documents', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('doc_type'); $table->string('file_path');
        });
        (require database_path('migrations/2026_12_25_000001_create_document_access_logs_table.php'))->up();

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Bago']]);
        DB::table('admins')->insert([
            ['id' => 3, 'full_name' => 'Ella Encoder', 'role' => 'encoder', 'active' => 1],
            ['id' => 9, 'full_name' => 'Sam Sysadmin', 'role' => 'system_admin', 'active' => 1],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 5, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Rosa Reyes'],
            ['id' => 6, 'barangay_id' => 2, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Ben Cruz'],
        ]);
        DB::table('seniors')->insert(['id' => 1, 'barangay_id' => 1, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'last_name' => 'Santos']);
        DB::table('senior_documents')->insert([
            ['senior_id' => 1, 'doc_type' => 'Valid ID - UMID', 'file_path' => 'documents/umid.jpg'],
            ['senior_id' => 1, 'doc_type' => 'Valid ID - UMID' . \App\Services\RequirementDocuments::BACK_SUFFIX, 'file_path' => 'documents/umid-back.jpg'],
            ['senior_id' => 1, 'doc_type' => 'Profile Photo', 'file_path' => 'documents/face.jpg'],
        ]);
        foreach (['documents/umid.jpg', 'documents/umid-back.jpg', 'documents/face.jpg'] as $path) {
            Storage::disk('senior_files')->put($path, 'x');
        }
    }

    private function as(array $session)
    {
        $this->flushSession();

        return $this->withoutMiddleware()->withSession($session);
    }

    public function test_officers_opening_a_senior_document_are_recorded_once_per_half_hour(): void
    {
        $encoder = ['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'];
        $this->as($encoder)->get(route('files.show', ['path' => 'documents/umid.jpg']))->assertOk();
        $this->as($encoder)->get(route('files.show', ['path' => 'documents/umid.jpg']))->assertOk();
        $this->as($encoder)->get(route('files.show', ['path' => 'documents/umid-back.jpg']))->assertOk();

        $logs = DB::table('document_access_logs')->orderBy('id')->get();
        $this->assertSame(['Valid ID - UMID', 'Valid ID - UMID' . \App\Services\RequirementDocuments::BACK_SUFFIX], $logs->pluck('document_label')->all());
        $this->assertSame(['Ella Encoder', 'encoder', 1], [$logs[0]->viewer_name, $logs[0]->viewer_role, (int) $logs[0]->senior_id]);

        // Opened again later: a new record.
        $this->travel(31)->minutes();
        $this->as($encoder)->get(route('files.show', ['path' => 'documents/umid.jpg']))->assertOk();
        $this->assertSame(3, DB::table('document_access_logs')->count());
    }

    public function test_the_senior_themselves_face_photos_and_refused_requests_are_not_recorded(): void
    {
        $this->as(['senior_id' => 1])->get(route('files.show', ['path' => 'documents/umid.jpg']))->assertOk();
        $this->as(['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'])->get(route('files.show', ['path' => 'documents/face.jpg']))->assertOk();
        // Another Barangay may not open it, so nothing is recorded.
        $this->as(['role' => 'barangay_admin', 'admin_id' => 6, 'account_source' => 'barangay_admin'])->get(route('files.show', ['path' => 'documents/umid.jpg']))->assertForbidden();
        $this->assertSame(0, DB::table('document_access_logs')->count());

        // The senior's own Barangay is recorded with the Barangay name.
        $this->as(['role' => 'barangay_admin', 'admin_id' => 5, 'account_source' => 'barangay_admin'])->get(route('files.show', ['path' => 'documents/umid.jpg']))->assertOk();
        $this->assertSame('Rosa Reyes (Brgy. Poblacion)', DB::table('document_access_logs')->value('viewer_name'));
    }

    public function test_the_system_admin_sees_and_filters_the_log_and_old_records_are_removed(): void
    {
        $this->as(['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'])->get(route('files.show', ['path' => 'documents/umid.jpg']));
        $this->as(['role' => 'barangay_admin', 'admin_id' => 5, 'account_source' => 'barangay_admin'])->get(route('files.show', ['path' => 'documents/umid-back.jpg']));
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        Schema::create('notifications', function ($table) {
            $table->id(); $table->string('recipient_type'); $table->string('recipient_role')->nullable(); $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable(); $table->string('type')->nullable(); $table->string('title')->nullable();
            $table->text('message')->nullable(); $table->text('link')->nullable(); $table->boolean('is_read')->default(false); $table->timestamp('created_at')->nullable();
        });
        $admin = ['role' => 'system_admin', 'admin_id' => 9, 'account_source' => 'admins', 'full_name' => 'Sam Sysadmin'];

        $this->as($admin)->get(route('admin.system.document_access'))->assertOk()
            ->assertSee('Santos, Ana')->assertSee('Ella Encoder')->assertSee('Rosa Reyes (Brgy. Poblacion)');
        $this->as($admin)->get(route('admin.system.document_access', ['role' => 'barangay_admin']))->assertOk()
            ->assertSee('Rosa Reyes')->assertDontSee('Ella Encoder');

        DB::table('document_access_logs')->where('viewer_role', 'encoder')->update(['viewed_at' => now()->subYears(3)->subDay()]);
        $this->assertSame(1, \App\Services\DocumentAccessLog::prune());
        $this->assertSame(['barangay_admin'], DB::table('document_access_logs')->pluck('viewer_role')->all());
    }
}
