<?php

namespace Tests\Feature;

use App\Http\Controllers\StaffController;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class StaffPensionNoShowReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'head',
            'full_name' => 'OSCA Head',
            'role' => 'head_admin',
            'active' => 1,
        ]);

        Schema::create('allowance_releases', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date_released');
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
            $table->string('release_type');
            $table->string('funding_agency')->nullable();
            $table->timestamps();
        });

        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('allowance_release_id');
            $table->foreignId('senior_id');
            $table->date('date_released');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status');
            $table->timestamps();
        });

        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('osca_id_no')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->unsignedBigInteger('barangay_id')->nullable();
        });

        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        Schema::create('activity_summaries', function (Blueprint $table) {
            $table->id();
            $table->string('activity_type', 30);
            $table->unsignedBigInteger('activity_id');
            $table->string('title');
            $table->date('activity_date')->nullable();
            $table->json('summary');
            $table->timestamp('ended_at');
            $table->unsignedBigInteger('ended_by')->nullable();
            $table->timestamps();
            $table->unique(['activity_type', 'activity_id']);
        });
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name');
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at');
        });
    }

    public function test_osca_head_closing_a_pension_release_marks_only_unclaimed_beneficiaries_as_no_show(): void
    {
        $releaseId = $this->createRelease('pension');
        $claimedId = $this->createAllowance($releaseId, 'Claimed');
        $unclaimedId = $this->createAllowance($releaseId, 'Not Yet Claimed');

        $this->withSession(['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'])
            ->post(route('admin.head.allowances.end', $releaseId))
            ->assertRedirect(route('admin.head.allowances'));

        $this->assertSame('Claimed', DB::table('allowances')->where('id', $claimedId)->value('status'));
        $this->assertSame('No Show', DB::table('allowances')->where('id', $unclaimedId)->value('status'));
        $this->assertSame(1, DB::table('allowance_releases')->where('id', $releaseId)->value('archived'));

        $summary = json_decode(DB::table('activity_summaries')->where('activity_id', $releaseId)->value('summary'), true);
        $this->assertSame(1, $summary['no_show']);
    }

    public function test_osca_head_closing_an_allowance_release_does_not_change_unclaimed_aid_status(): void
    {
        $releaseId = $this->createRelease('ayuda');
        $allowanceId = $this->createAllowance($releaseId, 'Not Yet Claimed');

        $this->withSession(['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'])
            ->post(route('admin.head.allowances.end', $releaseId))
            ->assertRedirect(route('admin.head.allowances'));

        $this->assertSame('Not Yet Claimed', DB::table('allowances')->where('id', $allowanceId)->value('status'));
    }

    public function test_no_show_report_lists_only_explicit_no_show_social_pension_records(): void
    {
        $barangayId = DB::table('barangays')->insertGetId(['name' => 'Poblacion']);
        $seniorId = DB::table('seniors')->insertGetId([
            'osca_id_no' => 'OSCA-001',
            'first_name' => 'Juan',
            'middle_name' => 'Dela',
            'last_name' => 'Cruz',
            'barangay_id' => $barangayId,
        ]);

        $closedPensionId = $this->createRelease('pension', true, now()->subDay()->toDateString());
        $this->createAllowance($closedPensionId, 'No Show', $seniorId);

        $legacyPensionId = $this->createRelease('pension', false, now()->subDay()->toDateString());
        $this->createAllowance($legacyPensionId, 'Not Yet Claimed', $seniorId);

        $ayudaId = $this->createRelease('ayuda', true, now()->subDay()->toDateString());
        $this->createAllowance($ayudaId, 'No Show', $seniorId);

        $dssId = $this->createRelease('dss', true, now()->subDay()->toDateString());
        $this->createAllowance($dssId, 'No Show', $seniorId);

        $activePensionId = $this->createRelease('pension', false, today()->toDateString());
        $this->createAllowance($activePensionId, 'Not Yet Claimed', $seniorId);

        $reportView = app(StaffController::class)->pensionNoShowReport();
        $report = $reportView->getData();

        $this->assertSame(1, $report['summary']['count']);
        $this->assertSame(['OSCA-001'], $report['allowances']->pluck('osca_id_no')->all());
        $this->assertSame(1, $report['allowances']->count());
        $this->assertStringContainsString(
            'LIST OF SOCIAL PENSION BENEFICIARIES WHO DID NOT CLAIM',
            $reportView->with('errors', new ViewErrorBag())->render()
        );
    }

    private function createRelease(string $type, bool $archived = false, ?string $date = null): int
    {
        return DB::table('allowance_releases')->insertGetId([
            'title' => ucfirst($type) . ' Release',
            'date_released' => $date ?? today()->toDateString(),
            'approval_status' => 'approved',
            'archived' => $archived,
            'release_type' => $type,
            'funding_agency' => 'DSWD',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAllowance(int $releaseId, string $status, ?int $seniorId = null): int
    {
        return DB::table('allowances')->insertGetId([
            'allowance_release_id' => $releaseId,
            'senior_id' => $seniorId ?? 1,
            'date_released' => today()->toDateString(),
            'amount' => 1000,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
