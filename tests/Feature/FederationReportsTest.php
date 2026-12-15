<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class FederationReportsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('seniors', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('barangay_id')]);
        Schema::create('service_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_name');
            $t->string('step_status');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('allowance_releases', fn (Blueprint $t) => [$t->id(), $t->timestamp('federation_distributed_at')->nullable()]);
        Schema::create('allowances', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->unsignedBigInteger('allowance_release_id'), $t->string('status')]);
        Schema::create('senior_archive_requests', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id');
            $t->string('status')->default('Pending');
            $t->timestamp('federation_forwarded_at')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', fn (Blueprint $t) => [$t->id(), $t->string('recipient_type')->nullable(), $t->string('recipient_role')->nullable(), $t->unsignedBigInteger('recipient_barangay_id')->nullable(), $t->unsignedBigInteger('recipient_id')->nullable(), $t->string('type')->nullable(), $t->string('title')->nullable(), $t->text('message')->nullable(), $t->text('link')->nullable(), $t->boolean('is_read')->default(0), $t->timestamp('created_at')->nullable()]);

        DB::table('admins')->insert(['id' => 2, 'username' => 'fed', 'role' => 'federation_president']);
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('seniors')->insert([['id' => 1, 'barangay_id' => 1], ['id' => 2, 'barangay_id' => 2]]);
        DB::table('service_applications')->insert([
            ['senior_id' => 1, 'service_name' => 'Burial Assistance', 'step_status' => 'Pending', 'created_at' => now()],
            ['senior_id' => 1, 'service_name' => 'Burial Assistance', 'step_status' => 'Claimed', 'created_at' => now()],
            ['senior_id' => 2, 'service_name' => 'Medical Aid', 'step_status' => 'Rejected', 'created_at' => now()->subYears(2)],
        ]);
        DB::table('allowance_releases')->insert(['id' => 1, 'federation_distributed_at' => now()]);
        DB::table('allowances')->insert([
            ['senior_id' => 1, 'allowance_release_id' => 1, 'status' => 'Claimed'],
            ['senior_id' => 2, 'allowance_release_id' => 1, 'status' => 'No Show'],
        ]);
        DB::table('senior_archive_requests')->insert(['barangay_id' => 2, 'created_at' => now()]);
    }

    public function test_federation_sees_its_own_reports_for_the_period(): void
    {
        $session = ['admin_id' => 2, 'role' => 'federation_president', 'account_source' => 'admins'];

        $this->withSession($session)->get('/admin/federation/reports')
            ->assertOk()
            ->assertSee('Federation Reports')
            ->assertSee('Burial Assistance')
            ->assertSee('50%')            // 1 of 2 pension beneficiaries claimed
            ->assertSee('Alcadesma')
            ->assertDontSee('Medical Aid'); // filed two years ago, outside "this month"

        $this->withSession($session)->get('/admin/federation/reports?period=all')
            ->assertOk()
            ->assertSee('Medical Aid');
    }

    public function test_reports_are_federation_only(): void
    {
        DB::table('admins')->insert(['id' => 3, 'username' => 'head', 'role' => 'head_admin']);

        $this->withSession(['admin_id' => 3, 'role' => 'head_admin', 'account_source' => 'admins'])
            ->get('/admin/federation/reports')
            ->assertForbidden();
    }

    public function test_federation_announcements_render_when_legacy_rows_have_no_description_column(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->nullable();
            $table->text('purpose')->nullable();
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->string('place')->nullable();
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
        });
        DB::table('announcements')->insert([
            'title' => 'OSCA Service Schedule',
            'category' => 'Services',
            'purpose' => 'Updated service hours for senior citizens.',
            'date' => today()->toDateString(),
            'approval_status' => 'approved',
            'archived' => 0,
        ]);

        $this->withSession(['admin_id' => 2, 'role' => 'federation_president', 'account_source' => 'admins'])
            ->get('/admin/federation/announcements')
            ->assertOk()
            ->assertSee('OSCA Service Schedule')
            ->assertSee('Updated service hours for senior citizens.');
    }
}
