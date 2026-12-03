<?php

namespace Tests\Feature;

use App\Services\AdminProfileCard;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProfileTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Storage::fake('local');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('admins', function ($table) {
            $table->id();
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('password')->nullable();
            $table->string('role');
            $table->string('position')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('username');
            $table->string('brgy_staff_name')->nullable();
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('contact_number')->nullable();
            $table->timestamp('archived_at')->nullable();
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
        (require database_path('migrations/2026_12_07_000001_add_contact_details_to_admin_accounts.php'))->up();

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'sysadmin', 'full_name' => 'System Admin', 'role' => 'system_admin', 'position' => 'it_admin', 'password' => 'x'],
            ['id' => 2, 'username' => 'head', 'full_name' => 'Maria Santos', 'role' => 'head_admin', 'position' => 'osca_head', 'password' => 'x'],
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Alcadesma']);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 1, 'username' => 'alca', 'brgy_staff_name' => 'Dolores M.', 'phone' => '0918 000 1111']);
    }

    public function test_system_admin_keeps_the_contact_details_shown_in_the_profile_box(): void
    {
        $this->withoutMiddleware()->withSession(['role' => 'system_admin', 'admin_id' => 1])
            ->post(route('admin.system.accounts.update', 2), [
                'full_name' => 'Maria Santos', 'username' => 'head', 'position' => 'osca_head',
                'contact_number' => '0917 123 4567', 'email' => 'maria@example.com', 'address' => 'OSCA Office, Bansud',
            ])->assertRedirect(route('admin.system.accounts'));

        session(['role' => 'head_admin', 'admin_id' => 2, 'account_source' => 'admins']);
        $card = AdminProfileCard::current();
        $this->assertSame(['Maria Santos', '0917 123 4567', 'maria@example.com', 'OSCA Office, Bansud', null],
            [$card['name'], $card['contact'], $card['email'], $card['address'], $card['photo']]);

        session(['role' => 'barangay_admin', 'admin_id' => 5, 'account_source' => 'barangay_admin']);
        $card = AdminProfileCard::current();
        $this->assertSame(['Dolores M.', 'Barangay Admin · Alcadesma', '0918 000 1111'], [$card['name'], $card['position'], $card['contact']]);
    }

    public function test_each_admin_uploads_and_removes_their_own_photo(): void
    {
        $head = $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 2, 'account_source' => 'admins']);
        $head->postJson(route('admin.profile.photo.store'), ['photo' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertStatus(422);
        $url = $head->postJson(route('admin.profile.photo.store'), ['photo' => UploadedFile::fake()->create('me.png', 20, 'image/png')])
            ->assertOk()->json('url');
        $path = DB::table('admins')->where('id', 2)->value('photo_path');
        Storage::disk('local')->assertExists($path);
        $this->assertStringStartsWith('/admin/profile/photo/admin/2', $url);
        $head->get($url)->assertOk();

        // A Barangay Admin's photo goes to their own account.
        $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 5, 'account_source' => 'barangay_admin'])
            ->postJson(route('admin.profile.photo.store'), ['photo' => UploadedFile::fake()->create('brgy.jpg', 20, 'image/jpeg')])->assertOk();
        $this->assertNotNull(DB::table('barangay_admin_accounts')->where('id', 5)->value('photo_path'));
        $this->assertNotNull(DB::table('admins')->where('id', 2)->value('photo_path'), 'The head photo is untouched.');

        $this->withSession(['role' => 'head_admin', 'admin_id' => 2, 'account_source' => 'admins'])->postJson(route('admin.profile.photo.destroy'))->assertOk();
        $this->assertNull(DB::table('admins')->where('id', 2)->value('photo_path'));
        Storage::disk('local')->assertMissing($path);
    }
}
