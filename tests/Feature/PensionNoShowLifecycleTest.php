<?php

namespace Tests\Feature;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PensionNoShowLifecycleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::disableForeignKeyConstraints();
        foreach ([
            'pension_no_show_consolidations',
            'pension_no_show_report_items',
            'pension_no_show_barangay_reports',
            'pension_no_show_follow_up_claims',
            'pension_no_show_schedule_beneficiaries',
            'pension_no_show_schedules',
            'pension_release_report_submissions',
            'activity_summaries',
            'system_activity_logs',
            'notifications',
            'allowances',
            'allowance_releases',
            'seniors',
            'senior_birthday_incentives',
            'barangay_admin_accounts',
            'barangays',
            'admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('barangay_id');
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('osca_id_no')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedBigInteger('barangay_id')->nullable();
        });
        Schema::create('senior_birthday_incentives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedSmallInteger('year');
            $table->string('status')->nullable();
        });
        Schema::create('allowance_releases', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date_released');
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
            $table->string('release_type');
            $table->text('remarks')->nullable();
            $table->string('funding_agency')->nullable();
            $table->string('funding_level')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->timestamps();
        });
        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('senior_id');
            $table->date('date_released')->nullable();
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status');
            $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id')->index();
            $table->date('scheduled_date');
            $table->time('scheduled_time')->nullable();
            $table->string('venue');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('federation_forwarded_by')->nullable();
            $table->timestamp('federation_forwarded_at')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_schedule_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('allowance_id');
            $table->unsignedBigInteger('barangay_id');
            $table->timestamps();
            $table->unique(['schedule_id', 'allowance_id']);
            $table->index(['schedule_id', 'barangay_id']);
        });
        Schema::create('pension_no_show_follow_up_claims', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('allowance_id');
            $table->unsignedBigInteger('senior_id');
            $table->unsignedBigInteger('barangay_id');
            $table->decimal('amount', 12, 2);
            $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at');
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
            $table->unique(['schedule_id', 'allowance_id']);
            $table->unique('allowance_id');
        });
        Schema::create('pension_no_show_barangay_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('barangay_id');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
            $table->unique(['schedule_id', 'barangay_id']);
        });
        Schema::create('pension_no_show_report_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('report_id');
            $table->unsignedBigInteger('allowance_id');
            $table->string('outcome', 20);
            $table->timestamps();
            $table->unique(['report_id', 'allowance_id']);
        });
        Schema::create('pension_no_show_consolidations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id')->unique();
            $table->json('included_report_ids');
            $table->json('report_snapshot');
            $table->unsignedBigInteger('consolidated_by')->nullable();
            $table->timestamp('consolidated_at');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('submitted_to_lgu_by')->nullable();
            $table->timestamp('submitted_to_lgu_at')->nullable();
            $table->string('submission_reference')->nullable();
            $table->text('submission_notes')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_release_report_submissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id')->unique();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->unsignedBigInteger('submitted_to_lgu_by')->nullable();
            $table->timestamp('submitted_to_lgu_at')->nullable();
            $table->string('submission_reference')->nullable();
            $table->text('submission_notes')->nullable();
            $table->timestamps();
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
            $table->string('target_name', 150)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at');
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'OSCA Head', 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'federation', 'full_name' => 'Federation President', 'role' => 'federation_president', 'active' => 1],
            ['id' => 3, 'username' => 'staff', 'full_name' => 'Staff', 'role' => 'staff', 'active' => 1],
            ['id' => 4, 'username' => 'lgu', 'full_name' => 'LGU Admin', 'role' => 'lgu_admin', 'active' => 1],
        ]);
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Bato'],
            ['id' => 2, 'name' => 'Poblacion'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 10, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active'],
            ['id' => 11, 'barangay_id' => 2, 'role' => 'barangay_admin', 'status' => 'Active'],
        ]);
    }

    public function test_legacy_allowance_status_column_accepts_no_show_after_migration(): void
    {
        $migration = require base_path('database/migrations/2026_10_16_000003_add_no_show_to_allowance_status.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumn('allowances', 'status'));
        $allowanceId = DB::table('allowances')->insertGetId([
            'allowance_release_id' => 1,
            'senior_id' => 1,
            'status' => 'No Show',
        ]);
        $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
    }

    public function test_head_allowance_listing_is_read_only_and_head_closure_is_single_and_audited(): void
    {
        $releaseId = $this->createRelease();
        $allowanceId = $this->createAllowance($releaseId, 1, 'Not Yet Claimed');

        $this->withSession($this->headSession())
            ->get(route('admin.head.allowances'))
            ->assertOk();
        $this->withSession(['role' => 'staff', 'admin_id' => 3, 'account_source' => 'admins'])
            ->get(route('staff.allowances'))
            ->assertOk();

        $this->assertSame(0, DB::table('allowance_releases')->where('id', $releaseId)->value('archived'));
        $this->assertSame('Not Yet Claimed', DB::table('allowances')->where('id', $allowanceId)->value('status'));

        $this->withSession($this->headSession())
            ->post(route('admin.head.allowances.end', $releaseId))
            ->assertRedirect(route('admin.head.allowances'));

        $this->assertSame(1, DB::table('allowance_releases')->where('id', $releaseId)->value('archived'));
        $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
        $this->assertDatabaseHas('activity_summaries', ['activity_id' => $releaseId, 'ended_by' => 1]);
        $this->assertDatabaseHas('system_activity_logs', [
            'action' => 'allowance_release_closed',
            'target_id' => $releaseId,
            'actor_admin_id' => 1,
        ]);

        $this->withSession($this->headSession())
            ->post(route('admin.head.allowances.end', $releaseId))
            ->assertNotFound();
        $this->withSession(['role' => 'staff', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post(route('admin.head.allowances.end', $releaseId))
            ->assertForbidden();

        $this->assertFalse(Route::has('staff.allowances.end'));
        $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
    }

    public function test_allowance_summary_cards_filter_release_list_and_have_no_icons(): void
    {
        $claimedReleaseId = $this->createRelease();
        $claimedAllowanceId = $this->createAllowance($claimedReleaseId, 1, 'Claimed');
        $unclaimedReleaseId = $this->createRelease();
        $this->createAllowance($unclaimedReleaseId, 2, 'Not Yet Claimed');

        $this->withSession($this->headSession())
            ->get(route('admin.head.allowances', ['claim_status' => 'claimed']))
            ->assertOk()
            ->assertSee('Pension &amp; Allowance Releases', false)
            ->assertSee('Active Releases')
            ->assertSee('Eligible Beneficiaries')
            ->assertSee('Archived Releases')
            ->assertSee('Create Pension / Allowance')
            ->assertSee(route('admin.head.allowances.view', $claimedReleaseId), false)
            ->assertDontSee(route('admin.head.allowances.view', $unclaimedReleaseId), false)
            ->assertDontSee('stat-mini-icon');

        $this->assertNotSame(0, $claimedAllowanceId);
    }

    public function test_follow_up_claim_on_archived_release_preserves_original_no_show_and_barangay_scope(): void
    {
        $releaseId = $this->createRelease('pension', true);
        $scheduleId = $this->createSchedule($releaseId);
        $localAllowanceId = $this->createAllowance($releaseId, 1, 'No Show');
        $otherAllowanceId = $this->createAllowance($releaseId, 2, 'No Show');

        $this->withSession($this->barangaySession(1))
            ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $otherAllowanceId]))
            ->assertNotFound();

        $this->withSession(array_merge($this->barangaySession(1), ['barangay_id' => 2]))
            ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $otherAllowanceId]))
            ->assertNotFound();

        $this->withSession(['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $localAllowanceId]))
            ->assertForbidden();

        $this->withSession(array_merge($this->barangaySession(1), ['barangay_id' => 2]))
            ->get(route('barangay.pension_no_show_schedules'))
            ->assertOk()
            ->assertSee('Cruz, Ana')
            ->assertDontSee('Reyes, Ben');

        $this->withSession($this->barangaySession(1))
            ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $localAllowanceId]), [
                'claimed_by_representative' => '1',
                'representative_name' => 'Juan Cruz',
            ])
            ->assertRedirect();

        $this->assertSame('No Show', DB::table('allowances')->where('id', $localAllowanceId)->value('status'));
        $this->assertSame(1, DB::table('allowance_releases')->where('id', $releaseId)->value('archived'));
        $this->assertDatabaseHas('pension_no_show_follow_up_claims', [
            'schedule_id' => $scheduleId,
            'allowance_id' => $localAllowanceId,
            'amount' => 1000,
            'representative_name' => 'Juan Cruz',
        ]);
        $this->assertDatabaseHas('system_activity_logs', [
            'action' => 'pension_follow_up_claim_recorded',
            'target_id' => $localAllowanceId,
        ]);

        $this->withSession($this->barangaySession(1))
            ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $localAllowanceId]))
            ->assertStatus(409);
    }

    public function test_barangay_reports_federation_consolidation_and_head_lgu_submission_are_sequenced_and_audited(): void
    {
        $releaseId = $this->createRelease('pension', true);
        $scheduleId = $this->createSchedule($releaseId);
        $batoAllowanceId = $this->createAllowance($releaseId, 1, 'No Show');
        $poblacionAllowanceId = $this->createAllowance($releaseId, 2, 'No Show');
        DB::table('seniors')->insert([
            'id' => 3,
            'osca_id_no' => 'OSCA-003',
            'first_name' => 'Lina',
            'middle_name' => null,
            'last_name' => 'Lopez',
            'barangay_id' => 1,
            'active' => 1,
        ]);
        $originalClaimedAllowanceId = DB::table('allowances')->insertGetId([
            'allowance_release_id' => $releaseId,
            'senior_id' => 3,
            'date_released' => today()->subDay()->toDateString(),
            'amount' => 1000,
            'status' => 'Claimed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession($this->barangaySession(1))
            ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $batoAllowanceId]))
            ->assertRedirect();
        $this->withSession($this->barangaySession(1))
            ->post(route('barangay.pension_no_show_schedules.report', $scheduleId), [
                'outcomes' => [$batoAllowanceId => 'claimed'],
            ])
            ->assertRedirect();

        $this->withSession(['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $scheduleId))
            ->assertStatus(409);

        $this->withSession($this->barangaySession(2))
            ->post(route('barangay.pension_no_show_schedules.report', $scheduleId), [
                'outcomes' => [$poblacionAllowanceId => 'not_claimed'],
            ])
            ->assertRedirect();

        $this->withSession(['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $scheduleId))
            ->assertRedirect();

        $this->assertDatabaseHas('pension_no_show_consolidations', [
            'schedule_id' => $scheduleId,
            'consolidated_by' => 2,
        ]);
        $snapshot = json_decode(DB::table('pension_no_show_consolidations')->where('schedule_id', $scheduleId)->value('report_snapshot'), true);
        $this->assertCount(2, $snapshot['barangays']);
        $this->assertSame('claimed', $snapshot['barangays'][0]['items'][0]['outcome']);
        $this->assertSame('No Show', DB::table('allowances')->where('id', $batoAllowanceId)->value('status'));
        $this->assertSame('No Show', DB::table('allowances')->where('id', $poblacionAllowanceId)->value('status'));

        $batoOscaId = DB::table('seniors')
            ->where('id', DB::table('allowances')->where('id', $batoAllowanceId)->value('senior_id'))
            ->value('osca_id_no');
        $poblacionOscaId = DB::table('seniors')
            ->where('id', DB::table('allowances')->where('id', $poblacionAllowanceId)->value('senior_id'))
            ->value('osca_id_no');
        $lguSession = ['role' => 'lgu_admin', 'admin_id' => 4, 'account_source' => 'admins'];
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertOk()
            ->assertSee('Final outcome report will appear here')
            ->assertDontSee('report-beneficiary-row')
            ->assertDontSee($batoOscaId)
            ->assertDontSee($poblacionOscaId)
            ->assertDontSee('OSCA-003');
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertNotFound();

        $this->withSession($this->headSession())
            ->get(route('admin.head.pension_no_show_schedules'))
            ->assertOk()
            ->assertSee('View consolidated outcome report')
            ->assertSee('Claimed during follow-up')
            ->assertSee('Still not claimed');
        $this->withSession($this->headSession())
            ->get(route('admin.head.pension_no_show_schedules.print_report', $scheduleId))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_no_show_schedules.review', $scheduleId))
            ->assertRedirect();
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertOk()
            ->assertDontSee('Cruz, Ana')
            ->assertDontSee($batoOscaId)
            ->assertDontSee($poblacionOscaId)
            ->assertDontSee('OSCA-003');
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertNotFound();
        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_no_show_schedules.submit_to_lgu', $scheduleId), [
                'submission_reference' => 'LGU-REF-42',
                'submission_notes' => 'Submitted for receiving.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('pension_no_show_consolidations', [
            'schedule_id' => $scheduleId,
            'reviewed_by' => 1,
            'submitted_to_lgu_by' => 1,
            'submission_reference' => 'LGU-REF-42',
        ]);
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'lgu_admin', 'type' => 'pension_no_show_report_submitted']);
        $finalHtml = $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertOk()
            ->assertSee('LGU-REF-42')
            ->assertSee('Final Pension Report')
            ->assertSee('Received')
            ->assertSee('Unsettled after follow-up')
            ->assertSee('Claimed in original release')
            ->assertSee('OSCA-003');
        $this->assertSame(3, substr_count($finalHtml->getContent(), 'class="report-beneficiary-row"'));
        $this->assertSame(1, substr_count($finalHtml->getContent(), $batoOscaId));
        $this->assertSame(1, substr_count($finalHtml->getContent(), $poblacionOscaId));
        $this->assertSame(1, substr_count($finalHtml->getContent(), 'OSCA-003'));
        $this->assertSame('Claimed', DB::table('allowances')->where('id', $originalClaimedAllowanceId)->value('status'));
        $staffSession = ['role' => 'staff', 'admin_id' => 3, 'account_source' => 'admins'];
        $this->withSession($staffSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertForbidden();
        $this->withSession($staffSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertForbidden();

        $pdfViewData = null;
        $pdfRenderer = app('dompdf.wrapper');
        Pdf::swap(\Mockery::mock());
        Pdf::shouldReceive('loadView')
            ->once()
            ->with('admin.lgu.pension-report-pdf', \Mockery::on(function (array $data) use (&$pdfViewData) {
                $pdfViewData = $data;
                return true;
            }))
            ->andReturnUsing(fn (string $viewName, array $data) => $pdfRenderer->loadView($viewName, $data));
        $pdfResponse = $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->assertNotEmpty($pdfResponse->getContent());
        $this->assertNotNull($pdfViewData);
        $this->assertCount(3, $pdfViewData['reportRows']);
        $pdfRows = $pdfViewData['reportRows']->keyBy('allowance_id');
        $this->assertEqualsCanonicalizing(
            [$batoAllowanceId, $poblacionAllowanceId, $originalClaimedAllowanceId],
            $pdfRows->keys()->all()
        );
        $this->assertSame('No Show', $pdfRows[$batoAllowanceId]->original_status);
        $this->assertSame('claimed', $pdfRows[$batoAllowanceId]->follow_up_outcome);
        $this->assertSame('Settled in follow-up', $pdfRows[$batoAllowanceId]->settlement_status);
        $this->assertSame('No Show', $pdfRows[$poblacionAllowanceId]->original_status);
        $this->assertSame('not_claimed', $pdfRows[$poblacionAllowanceId]->follow_up_outcome);
        $this->assertSame('Unsettled after follow-up', $pdfRows[$poblacionAllowanceId]->settlement_status);
        $this->assertSame('Claimed', $pdfRows[$originalClaimedAllowanceId]->original_status);
        $this->assertNull($pdfRows[$originalClaimedAllowanceId]->follow_up_outcome);

        $pdfHtml = view('admin.lgu.pension-report-pdf', $pdfViewData)->render();
        foreach ([$batoOscaId, $poblacionOscaId, 'OSCA-003'] as $expectedOscaId) {
            $this->assertSame(1, substr_count($pdfHtml, $expectedOscaId));
        }
        $this->assertStringContainsString('No Show', $pdfHtml);
        $this->assertStringContainsString('Claimed', $pdfHtml);
        $this->assertStringContainsString('Received', $pdfHtml);
        $this->assertStringContainsString('Not claimed in follow-up', $pdfHtml);
        $this->assertStringContainsString('Settled in follow-up', $pdfHtml);
        $this->assertStringContainsString('Unsettled after follow-up', $pdfHtml);
        foreach ([
            'pension_follow_up_claim_recorded',
            'pension_no_show_report_submitted',
            'pension_no_show_reports_consolidated',
            'pension_no_show_report_reviewed',
            'pension_no_show_report_submitted_to_lgu',
        ] as $action) {
            $this->assertDatabaseHas('system_activity_logs', ['action' => $action]);
        }

        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_no_show_schedules.submit_to_lgu', $scheduleId))
            ->assertStatus(409);
        $this->withSession(['role' => 'staff', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post(route('admin.head.pension_no_show_schedules.review', $scheduleId))
            ->assertForbidden();
    }

    public function test_no_show_free_release_can_be_reviewed_and_submitted_without_a_follow_up_schedule(): void
    {
        $releaseId = $this->createRelease('pension', true);
        $allowanceId = $this->createAllowance($releaseId, 1, 'Claimed');
        DB::table('allowances')
            ->where('id', $allowanceId)
            ->update([
                'claimed_at' => now(),
                'representative_name' => 'Self',
            ]);
        $lguSession = ['role' => 'lgu_admin', 'admin_id' => 4, 'account_source' => 'admins'];

        $this->withSession($this->headSession())
            ->get(route('admin.head.pension_no_show_schedules'))
            ->assertOk()
            ->assertSee('No separate follow-up required.')
            ->assertSee(route('admin.head.pension_releases.review', $releaseId), false);
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertOk()
            ->assertSee('Release summaries are available now.')
            ->assertDontSee('Cruz, Ana');
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertNotFound();

        $this->withSession(['role' => 'staff', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post(route('admin.head.pension_releases.review', $releaseId))
            ->assertForbidden();
        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_releases.review', 999))
            ->assertNotFound();
        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_releases.submit_to_lgu', $releaseId))
            ->assertNotFound();
        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_releases.review', $releaseId))
            ->assertRedirect();
        $this->assertDatabaseHas('pension_release_report_submissions', [
            'allowance_release_id' => $releaseId,
            'reviewed_by' => 1,
            'submitted_to_lgu_at' => null,
        ]);

        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertOk()
            ->assertDontSee('Cruz, Ana');
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertNotFound();

        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_releases.submit_to_lgu', $releaseId), [
                'submission_reference' => 'NO-SHOW-FREE-1',
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'lgu_admin', 'type' => 'pension_release_report_submitted']);
        $this->assertSame(0, DB::table('pension_no_show_schedules')->where('allowance_release_id', $releaseId)->count());
        $this->assertSame('Claimed', DB::table('allowances')->where('id', $allowanceId)->value('status'));
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => $releaseId]))
            ->assertOk()
            ->assertSee('Cruz, Ana')
            ->assertSee('Claimed in original release');
        $pdfViewData = null;
        $pdfRenderer = app('dompdf.wrapper');
        Pdf::swap(\Mockery::mock());
        Pdf::shouldReceive('loadView')
            ->once()
            ->with('admin.lgu.pension-report-pdf', \Mockery::on(function (array $data) use (&$pdfViewData) {
                $pdfViewData = $data;
                return true;
            }))
            ->andReturnUsing(fn (string $viewName, array $data) => $pdfRenderer->loadView($viewName, $data));
        $pdfResponse = $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', $releaseId))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertNotEmpty($pdfResponse->getContent());
        $this->assertNotNull($pdfViewData);
        $this->assertCount(1, $pdfViewData['reportRows']);
        $this->assertSame($allowanceId, $pdfViewData['reportRows']->first()->allowance_id);
        $this->assertSame('Claimed', $pdfViewData['reportRows']->first()->original_status);
        $this->assertNull($pdfViewData['reportRows']->first()->follow_up_outcome);
        $this->assertSame('Claimed in original release', $pdfViewData['reportRows']->first()->settlement_status);
        $pdfHtml = view('admin.lgu.pension-report-pdf', $pdfViewData)->render();
        $this->assertSame(1, substr_count($pdfHtml, $pdfViewData['reportRows']->first()->osca_id_no));
        $this->assertStringContainsString('Claimed in original release', $pdfHtml);
    }

    public function test_closing_releases_with_supported_title_lengths_stores_full_audit_target_name(): void
    {
        foreach ([150, 151, 255] as $titleLength) {
            $title = str_repeat('R', $titleLength);
            $releaseId = $this->createRelease();
            DB::table('allowance_releases')->where('id', $releaseId)->update(['title' => $title]);
            $allowanceId = $this->createAllowance($releaseId, 1, 'Not Yet Claimed');

            $this->withSession($this->headSession())
                ->post(route('admin.head.allowances.end', $releaseId))
                ->assertRedirect(route('admin.head.allowances'));

            $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
            $this->assertSame(1, DB::table('allowance_releases')->where('id', $releaseId)->value('archived'));
            $this->assertSame($title, DB::table('system_activity_logs')
                ->where('action', 'allowance_release_closed')
                ->where('target_id', $releaseId)
                ->value('target_name'));
        }
    }

    public function test_follow_up_claims_with_supported_title_lengths_store_full_audit_name_and_preserve_no_show(): void
    {
        foreach ([150, 151, 255] as $titleLength) {
            $title = str_repeat('F', $titleLength);
            $releaseId = $this->createRelease('pension', true);
            DB::table('allowance_releases')->where('id', $releaseId)->update(['title' => $title]);
            $scheduleId = $this->createSchedule($releaseId);
            $allowanceId = $this->createAllowance($releaseId, 1, 'No Show');

            $this->withSession($this->barangaySession(1))
                ->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $allowanceId]))
                ->assertRedirect();

            $this->assertDatabaseHas('pension_no_show_follow_up_claims', [
                'schedule_id' => $scheduleId,
                'allowance_id' => $allowanceId,
                'amount' => 1000,
            ]);
            $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
            $this->assertSame(1, DB::table('allowance_releases')->where('id', $releaseId)->value('archived'));
            $this->assertSame($title, DB::table('system_activity_logs')
                ->where('action', 'pension_follow_up_claim_recorded')
                ->where('target_id', $allowanceId)
                ->value('target_name'));
        }
    }

    public function test_audit_target_name_migration_widens_column_without_changing_existing_logs(): void
    {
        $existingTargetName = str_repeat('A', 150);
        DB::table('system_activity_logs')->insert([
            'actor_name' => 'OSCA Head',
            'action' => 'existing_audit_entry',
            'target_name' => $existingTargetName,
            'created_at' => now(),
        ]);

        $migration = require base_path('database/migrations/2026_10_16_000005_widen_system_activity_log_target_name.php');
        $migration->up();

        $targetNameColumn = collect(DB::select("PRAGMA table_info('system_activity_logs')"))
            ->firstWhere('name', 'target_name');

        $this->assertSame('varchar', strtolower($targetNameColumn->type));
        $this->assertSame($existingTargetName, DB::table('system_activity_logs')
            ->where('action', 'existing_audit_entry')
            ->value('target_name'));
    }

    private function createRelease(string $type = 'pension', bool $archived = false): int
    {
        return DB::table('allowance_releases')->insertGetId([
            'title' => 'Q1 Social Pension',
            'date_released' => today()->subDay()->toDateString(),
            'approval_status' => 'approved',
            'archived' => $archived,
            'release_type' => $type,
            'funding_agency' => 'LGU',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createAllowance(int $releaseId, int $barangayId, string $status): int
    {
        $seniorId = DB::table('seniors')->insertGetId([
            'osca_id_no' => 'OSCA-' . $barangayId . '-' . uniqid(),
            'first_name' => $barangayId === 1 ? 'Ana' : 'Ben',
            'last_name' => $barangayId === 1 ? 'Cruz' : 'Reyes',
            'barangay_id' => $barangayId,
        ]);

        $allowanceId = DB::table('allowances')->insertGetId([
            'allowance_release_id' => $releaseId,
            'senior_id' => $seniorId,
            'date_released' => today()->subDay()->toDateString(),
            'amount' => 1000,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        if ($status === 'No Show') {
            foreach (DB::table('pension_no_show_schedules')->where('allowance_release_id', $releaseId)->get(['id']) as $schedule) {
                DB::table('pension_no_show_schedule_beneficiaries')->insert([
                    'schedule_id' => $schedule->id,
                    'allowance_id' => $allowanceId,
                    'barangay_id' => $barangayId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $allowanceId;
    }

    private function createSchedule(int $releaseId): int
    {
        return DB::table('pension_no_show_schedules')->insertGetId([
            'allowance_release_id' => $releaseId,
            'scheduled_date' => today()->subDay()->toDateString(),
            'venue' => 'OSCA Hall',
            'created_by' => 1,
            'federation_forwarded_by' => 2,
            'federation_forwarded_at' => now()->subDay(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function headSession(): array
    {
        return ['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'];
    }

    private function barangaySession(int $barangayId): array
    {
        return [
            'role' => 'barangay_admin',
            'admin_id' => $barangayId === 1 ? 10 : 11,
            'account_source' => 'barangay_admin',
            'barangay_id' => $barangayId,
        ];
    }
}
