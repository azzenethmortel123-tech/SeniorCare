<?php

namespace Tests\Feature;

use App\Services\UnusedUploads;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UnusedUploadsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('senior_files');
        Storage::fake('public');
        Storage::fake('local');

        Schema::create('senior_documents', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('file_path');
        });
        Schema::create('service_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->text('requirement_file_path')->nullable();
        });
        Schema::create('health_referral_files', function (Blueprint $t) {
            $t->id();
            $t->string('path');
        });
        // Needed by the settings page itself (header bell, settings).
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->string('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('admins', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username')->unique();
            $t->string('full_name')->nullable();
            $t->string('password');
            $t->string('role');
            $t->boolean('active')->default(true);
            $t->timestamp('created_at')->nullable();
        });
        DB::table('admins')->insert(['id' => 4, 'username' => 'sysadmin', 'full_name' => 'System Admin', 'password' => 'x', 'role' => 'system_admin']);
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
    }

    public function test_only_files_no_record_uses_are_found_and_deleted(): void
    {
        $private = Storage::disk('senior_files');
        foreach (['documents/valid_ids/kept.jpg', 'documents/valid_ids/gone.jpg', 'service-applications/one.jpg',
                  'service-applications/two.jpg', 'service-applications/three.jpg'] as $path) {
            $private->put($path, 'x');
        }
        Storage::disk('public')->put('documents/old.jpg', 'x');
        Storage::disk('public')->put('osca/members/officer.jpg', 'x'); // not a senior file: never touched
        Storage::disk('local')->put('health-referrals/1/summary.pdf', 'x');
        Storage::disk('local')->put('health-referrals/2/orphan.pdf', 'x');

        DB::table('senior_documents')->insert(['senior_id' => 9, 'file_path' => 'documents/valid_ids/kept.jpg']);
        DB::table('service_applications')->insert([
            ['senior_id' => 9, 'requirement_file_path' => 'service-applications/one.jpg'],
            ['senior_id' => 9, 'requirement_file_path' => json_encode(['service-applications/two.jpg'])],
        ]);
        DB::table('health_referral_files')->insert(['path' => 'health-referrals/1/summary.pdf']);

        // Just uploaded: not counted yet, because the record may still be on its way.
        $this->assertSame([], UnusedUploads::find());

        $this->travel(2)->days();
        $this->assertEqualsCanonicalizing(
            ['documents/valid_ids/gone.jpg', 'service-applications/three.jpg', 'documents/old.jpg', 'health-referrals/2/orphan.pdf'],
            array_column(UnusedUploads::find(), 'path')
        );

        $this->withSession(['role' => 'system_admin', 'admin_id' => 4, 'account_source' => 'admins', 'full_name' => 'System Admin'])
            ->get(route('admin.system.settings', ['section' => 'backup', 'check_unused' => 1]))
            ->assertOk()->assertSee('4 unused file(s)')->assertSee('service-applications/three.jpg');

        $this->withoutMiddleware()
            ->withSession(['role' => 'system_admin', 'admin_id' => 4, 'account_source' => 'admins'])
            ->post(route('admin.system.settings.unused_uploads.delete'))
            ->assertRedirect()->assertSessionHas('success', '4 unused file(s) deleted (1 KB freed).');

        $this->assertSame([], UnusedUploads::find());
        $private->assertExists(['documents/valid_ids/kept.jpg', 'service-applications/one.jpg', 'service-applications/two.jpg']);
        Storage::disk('public')->assertExists('osca/members/officer.jpg');
        Storage::disk('local')->assertExists('health-referrals/1/summary.pdf');
        $this->assertSame('deleted_unused_uploads', DB::table('system_activity_logs')->value('action'));
    }
}
