<?php

namespace Tests\Feature;

use App\Http\Controllers\AdminPortalController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BarangayAdminReplacementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('osca_members', function (Blueprint $table) {
            $table->increments('id');
            $table->string('group_key');
            $table->string('position');
            $table->string('member_name');
            $table->string('photo_path')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('archived_at')->nullable();
        });

        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('password')->nullable();
            $table->string('role')->default('head_admin');
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->timestamp('login_locked_until')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('barangay_id');
            $table->string('username')->unique();
            $table->string('password');
            $table->string('brgy_staff_name');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->timestamp('login_locked_until')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('archived_at')->nullable()->index();
        });

        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Bansud'],
            ['id' => 2, 'name' => 'Calapan'],
        ]);
    }

    public function test_new_appointment_archives_and_deactivates_the_previous_admin(): void
    {
        $oldAdminId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 1,
            'username' => 'old-bansud-admin',
            'password' => Hash::make('password'),
            'brgy_staff_name' => 'Dating Appointee',
            'status' => 'Active',
            'created_at' => now()->subYear(),
        ]);
        $otherBarangayAdminId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 2,
            'username' => 'calapan-admin',
            'password' => Hash::make('password'),
            'brgy_staff_name' => 'Calapan Admin',
            'status' => 'Active',
            'created_at' => now(),
        ]);
        $otherRoleId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 1,
            'username' => 'bansud-staff-legacy',
            'password' => Hash::make('password'),
            'brgy_staff_name' => 'Bansud Staff',
            'role' => 'staff',
            'status' => 'Active',
            'created_at' => now(),
        ]);

        $request = Request::create('/admin/barangay_admins/1/store', 'POST', [
            'username' => 'new-bansud-admin',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'brgy_staff_name' => 'Bagong Appointee',
            'email' => 'new-admin@example.test',
            'phone' => '09123456789',
        ]);

        $response = app(AdminPortalController::class)->storeBarangayAdmin($request, 1);

        $this->assertSame(route('admin.head.barangay_admin'), $response->getTargetUrl());
        $oldAdmin = DB::table('barangay_admin_accounts')->find($oldAdminId);
        $otherBarangayAdmin = DB::table('barangay_admin_accounts')->find($otherBarangayAdminId);
        $otherRole = DB::table('barangay_admin_accounts')->find($otherRoleId);
        $newAdmin = DB::table('barangay_admin_accounts')->where('username', 'new-bansud-admin')->first();

        $this->assertSame('Inactive', $oldAdmin->status);
        $this->assertNotNull($oldAdmin->archived_at);
        $this->assertNull($otherBarangayAdmin->archived_at);
        $this->assertSame('Active', $otherBarangayAdmin->status);
        $this->assertNull($otherRole->archived_at);
        $this->assertSame('Active', $otherRole->status);
        $this->assertSame('Active', $newAdmin->status);
        $this->assertSame('barangay_admin', $newAdmin->role);
        $this->assertNull($newAdmin->archived_at);
        $this->assertSame(
            'Bagong Appointee',
            DB::table('barangay_admin_accounts')
                ->where('barangay_id', 1)
                ->where('role', 'barangay_admin')
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->value('brgy_staff_name')
        );
    }

    public function test_system_admin_appointment_automatically_uses_the_selected_barangay(): void
    {
        session(['role' => 'system_admin']);
        $previousAdminId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 1,
            'username' => 'existing-bansud-admin',
            'password' => Hash::make('password'),
            'brgy_staff_name' => 'Existing Barangay Admin',
            'status' => 'Active',
            'created_at' => now(),
        ]);

        $request = Request::create('/admin/system/barangay-officers/1/appoint', 'POST', [
            'username' => 'bansud-sysadmin',
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
            'brgy_staff_name' => 'Bagong Barangay Admin',
        ]);

        $response = app(AdminPortalController::class)->storeBarangayAdmin($request, 1);
        $newAdmin = DB::table('barangay_admin_accounts')->where('username', 'bansud-sysadmin')->first();
        $previousAdmin = DB::table('barangay_admin_accounts')->find($previousAdminId);

        $this->assertSame(route('admin.system.barangay_officers'), $response->getTargetUrl());
        $this->assertSame(1, (int) $newAdmin->barangay_id);
        $this->assertSame('barangay_admin', $newAdmin->role);
        $this->assertSame('Bagong Barangay Admin', $newAdmin->brgy_staff_name);
        $this->assertSame('Inactive', $previousAdmin->status);
        $this->assertNotNull($previousAdmin->archived_at);
    }

    public function test_osca_member_archive_keeps_the_member_and_photo_for_restore(): void
    {
        $memberId = DB::table('osca_members')->insertGetId([
            'group_key' => 'office_staff',
            'position' => 'Job Order Staff',
            'member_name' => 'Sample Member',
            'photo_path' => 'osca/members/sample.jpg',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $archiveResponse = app(\App\Http\Controllers\SystemAdminController::class)
            ->archiveOscaMember($memberId);

        $archived = DB::table('osca_members')->find($memberId);
        $this->assertSame(route('admin.system.osca_members'), $archiveResponse->getTargetUrl());
        $this->assertNotNull($archived->archived_at);
        $this->assertSame('osca/members/sample.jpg', $archived->photo_path);

        $restoreResponse = app(\App\Http\Controllers\SystemAdminController::class)
            ->restoreOscaMember($memberId);
        $restored = DB::table('osca_members')->find($memberId);

        $this->assertSame(route('admin.system.osca_members.archived'), $restoreResponse->getTargetUrl());
        $this->assertNull($restored->archived_at);
    }

    public function test_barangay_admin_account_role_cannot_be_switched_to_a_system_role(): void
    {
        $accountId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 1,
            'username' => 'existing-representative',
            'password' => Hash::make('password'),
            'brgy_staff_name' => 'Existing Representative',
            'role' => 'barangay_admin',
            'status' => 'Active',
            'created_at' => now(),
        ]);

        $request = Request::create('/admin/system/accounts/barangay-admin/' . $accountId . '/update', 'POST', [
            'brgy_staff_name' => 'Existing Representative',
            'username' => 'existing-representative',
            'email' => '',
            'phone' => '',
            'role' => 'staff',
        ]);

        $response = app(\App\Http\Controllers\SystemAdminController::class)
            ->updateBarangayAdminAccount($request, $accountId);

        $this->assertSame(route('admin.system.accounts'), $response->getTargetUrl());
        $this->assertSame('barangay_admin', DB::table('barangay_admin_accounts')->where('id', $accountId)->value('role'));
    }
}
