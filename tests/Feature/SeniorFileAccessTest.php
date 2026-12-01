<?php

namespace Tests\Feature;

use App\Services\SeniorFiles;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeniorFileAccessTest extends TestCase
{
    private const VALID_ID = 'documents/valid_ids/id.jpg';
    private const PHOTO = 'documents/photos/face.jpg';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('seniors', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id')->nullable(), $t->string('status')->default('Approved')]);
        Schema::create('senior_documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('doc_type'), $t->string('file_path')->nullable()]);
        Schema::create('service_applications', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->text('requirement_file_path')->nullable()]);
        Schema::create('admins', fn (Blueprint $t) => [$t->id(), $t->string('role'), $t->boolean('active')->default(1)]);
        Schema::create('barangay_admin_accounts', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id'), $t->string('role'), $t->string('status'), $t->timestamp('archived_at')->nullable()]);

        DB::table('seniors')->insert([['id' => 1, 'barangay_id' => 8], ['id' => 2, 'barangay_id' => 9]]);
        DB::table('senior_documents')->insert([
            ['senior_id' => 1, 'doc_type' => 'Valid ID', 'file_path' => self::VALID_ID],
            ['senior_id' => 1, 'doc_type' => 'ID Photo', 'file_path' => self::PHOTO],
        ]);
        DB::table('admins')->insert([
            ['id' => 1, 'role' => 'head_admin', 'active' => 1], ['id' => 2, 'role' => 'system_admin', 'active' => 1], ['id' => 3, 'role' => 'encoder', 'active' => 0],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 5, 'barangay_id' => 8, 'role' => 'barangay_admin', 'status' => 'Active'],
            ['id' => 6, 'barangay_id' => 9, 'role' => 'barangay_admin', 'status' => 'Active'],
        ]);
        Storage::disk(SeniorFiles::DISK)->put(self::VALID_ID, 'valid id');
        Storage::disk(SeniorFiles::DISK)->put(self::PHOTO, 'photo');
    }

    private function open(array $session, string $path = self::VALID_ID)
    {
        return $this->withSession($session)->get('/files/' . $path);
    }

    public function test_guests_and_other_seniors_cannot_open_a_valid_id(): void
    {
        $this->open([])->assertForbidden();
        $this->open(['senior_id' => 2])->assertForbidden();
    }

    public function test_the_owner_and_the_right_admins_can_open_it(): void
    {
        $this->open(['senior_id' => 1])->assertOk();
        $this->open(['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins'])->assertOk();
        $this->open(['admin_id' => 5, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin'])->assertOk();
    }

    public function test_other_barangays_and_unrelated_admins_cannot(): void
    {
        $this->open(['admin_id' => 6, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin'])->assertForbidden();
        $this->open(['admin_id' => 2, 'role' => 'system_admin', 'account_source' => 'admins'])->assertForbidden();
        $this->open(['admin_id' => 3, 'role' => 'encoder', 'account_source' => 'admins'])->assertForbidden();
        // System Admin still sees profile photos in lists, not the ID.
        $this->open(['admin_id' => 2, 'role' => 'system_admin', 'account_source' => 'admins'], self::PHOTO)->assertOk();
    }

    public function test_paths_outside_personal_folders_and_unknown_files_are_not_served(): void
    {
        $this->open(['senior_id' => 1], '../../.env')->assertNotFound();
        $this->open(['senior_id' => 1], 'events/photo.jpg')->assertNotFound();
        $this->open(['senior_id' => 1], 'documents/photos/nobody.jpg')->assertNotFound();
    }

    public function test_requirement_files_in_a_list_belong_to_their_senior(): void
    {
        DB::table('service_applications')->insert(['senior_id' => 2, 'requirement_file_path' => json_encode(['service-applications/a.pdf', 'service-applications/b.pdf'])]);
        $this->assertSame(2, SeniorFiles::ownerOf('service-applications/b.pdf'));
    }

    public function test_old_uploads_move_out_of_the_public_folder_and_still_open(): void
    {
        DB::table('senior_documents')->insert(['senior_id' => 1, 'doc_type' => 'Valid ID', 'file_path' => 'documents/valid_ids/old.jpg']);
        Storage::disk('public')->put('documents/valid_ids/old.jpg', 'old id');
        Storage::disk('public')->put('events/party.jpg', 'event photo');

        $this->open(['senior_id' => 1], 'documents/valid_ids/old.jpg')->assertOk();

        $this->assertSame(1, SeniorFiles::oldFilesLeft());
        $this->assertSame(1, SeniorFiles::moveOldFiles());
        Storage::disk('public')->assertMissing('documents/valid_ids/old.jpg');
        Storage::disk(SeniorFiles::DISK)->assertExists('documents/valid_ids/old.jpg');
        Storage::disk('public')->assertExists('events/party.jpg');
        $this->open(['senior_id' => 1], 'documents/valid_ids/old.jpg')->assertOk();
    }
}
