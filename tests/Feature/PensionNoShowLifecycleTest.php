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
            ['id' => 3, 'username' => 'encoder', 'full_name' => 'Encoder', 'role' => 'encoder', 'active' => 1],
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
        $this->withSession(['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post(route('admin.head.allowances.end', $releaseId))
            ->assertForbidden();

        $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
    }

    public function test_release_list_filters_by_type_and_counts_only_active_releases(): void
    {
        $pensionId = $this->createRelease('pension');
        $this->createAllowance($pensionId, 1, 'Claimed');
        $this->createAllowance($pensionId, 2, 'Not Yet Claimed');
        $aidId = $this->createRelease('aid');
        $this->createAllowance($aidId, 2, 'Not Yet Claimed');
        // A closed release is not counted with the active ones.
        $closedId = $this->createRelease('aid', true);
        $this->createAllowance($closedId, 1, 'Claimed');

        $this->withSession($this->headSession())
            ->get(route('admin.head.allowances', ['type' => 'pension']))
            ->assertOk()
            ->assertSee('Pensions &amp; Allowances', false)
            ->assertSee('2. Releases &amp; Claims', false)
            ->assertSee('Active releases')
            ->assertSee('1 / 3')
            ->assertSee('Payout day passed')
            ->assertSee('Create Pension / Allowance')
            ->assertSee(route('admin.head.allowances.view', $pensionId), false)
            ->assertDontSee(route('admin.head.allowances.view', $aidId), false)
            ->assertDontSee(route('admin.head.allowances.view', $closedId), false);

        $this->withSession($this->headSession())
            ->get(route('admin.head.allowances', ['type' => 'aid']))
            ->assertOk()
            ->assertSee(route('admin.head.allowances.view', $aidId), false)
            ->assertDontSee(route('admin.head.allowances.view', $pensionId), false);

        $money = \App\Services\ReleaseMoney::forRelease($pensionId);
        $this->assertSame([2, 1, 1, 50], [$money->count, $money->claimed, $money->waiting, $money->rate]);
    }

    public function test_encoder_release_list_filters_and_shows_claims_per_barangay(): void
    {
        $pensionId = $this->createRelease('pension');
        $this->createAllowance($pensionId, 1, 'Claimed');
        $this->createAllowance($pensionId, 2, 'Not Yet Claimed');
        $aidId = $this->createRelease('aid');
        DB::table('allowance_releases')->where('id', $aidId)->update(['title' => 'Bigas Ayuda']);
        $closedId = $this->createRelease('aid', true);
        $this->createAllowance($closedId, 1, 'Claimed');
        $encoder = fn (array $query = []) => $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 2, 'account_source' => 'admins'])
            ->get(route('admin.encoder.allowances', $query));

        $encoder()->assertOk()->assertSee('Allowance Releases')->assertSee('1 / 2')->assertSee('Per barangay')->assertSee('Bato')
            ->assertSee('Q1 Social Pension')->assertSee('Bigas Ayuda');
        $encoder(['search' => 'Bigas'])->assertOk()->assertSee('Bigas Ayuda')->assertDontSee('Q1 Social Pension');
        $encoder(['type' => 'pension'])->assertOk()->assertSee('Q1 Social Pension')->assertDontSee('Bigas Ayuda');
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

    public function test_barangay_reports_federation_consolidation_and_head_review_are_sequenced_and_audited(): void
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
        $this->assertDatabaseHas('pension_no_show_consolidations', ['schedule_id' => $scheduleId, 'reviewed_by' => 1]);
        $this->assertSame('Claimed', DB::table('allowances')->where('id', $originalClaimedAllowanceId)->value('status'));
        foreach ([
            'pension_follow_up_claim_recorded',
            'pension_no_show_report_submitted',
            'pension_no_show_reports_consolidated',
            'pension_no_show_report_reviewed',
        ] as $action) {
            $this->assertDatabaseHas('system_activity_logs', ['action' => $action]);
        }

        $this->withSession(['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post(route('admin.head.pension_no_show_schedules.review', $scheduleId))
            ->assertForbidden();
    }

    public function test_no_show_free_release_can_be_reviewed_without_a_follow_up_schedule(): void
    {
        $releaseId = $this->createRelease('pension', true);
        $allowanceId = $this->createAllowance($releaseId, 1, 'Claimed');
        DB::table('allowances')
            ->where('id', $allowanceId)
            ->update([
                'claimed_at' => now(),
                'representative_name' => 'Self',
            ]);

        $this->withSession($this->headSession())
            ->get(route('admin.head.pension_no_show_schedules'))
            ->assertOk()
            ->assertSee('No separate follow-up required.')
            ->assertSee(route('admin.head.pension_releases.review', $releaseId), false);

        $this->withSession(['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post(route('admin.head.pension_releases.review', $releaseId))
            ->assertForbidden();
        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_releases.review', 999))
            ->assertNotFound();
        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_releases.review', $releaseId))
            ->assertRedirect();
        $this->assertDatabaseHas('pension_release_report_submissions', [
            'allowance_release_id' => $releaseId,
            'reviewed_by' => 1,
        ]);
        $this->withSession($this->headSession())
            ->get(route('admin.head.pension_no_show_schedules'))
            ->assertOk()
            ->assertSee('Reviewed');
        $this->assertSame(0, DB::table('pension_no_show_schedules')->where('allowance_release_id', $releaseId)->count());
        $this->assertSame('Claimed', DB::table('allowances')->where('id', $allowanceId)->value('status'));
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

    public function test_unclaimed_after_reviewed_follow_up_is_held_at_office_until_the_encoder_records_the_claim(): void
    {
        $releaseId = $this->createRelease('pension', true);
        $scheduleId = $this->createSchedule($releaseId);
        $claimedLate = $this->createAllowance($releaseId, 1, 'No Show');
        $stillUnclaimed = $this->createAllowance($releaseId, 2, 'No Show');
        $encoder = ['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'];

        $this->withSession($this->barangaySession(1))->post(route('barangay.pension_no_show_schedules.claim', [$scheduleId, $claimedLate]));
        $this->withSession($this->barangaySession(1))->post(route('barangay.pension_no_show_schedules.report', $scheduleId), ['outcomes' => [$claimedLate => 'claimed']]);
        $this->withSession($this->barangaySession(2))->post(route('barangay.pension_no_show_schedules.report', $scheduleId), ['outcomes' => [$stillUnclaimed => 'not_claimed']]);
        $this->withSession(['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $scheduleId));

        // Not held while the Head has not reviewed the follow-up yet.
        $this->assertSame(0, \App\Services\PensionHeldAtOffice::count());

        $this->withSession($this->headSession())
            ->post(route('admin.head.pension_no_show_schedules.review', $scheduleId))
            ->assertSessionHas('success', fn ($m) => str_contains($m, '1 unclaimed pension(s) are now held at the OSCA Office'));
        $this->assertSame([$stillUnclaimed], \App\Services\PensionHeldAtOffice::query()->pluck('allowances.id')->map(fn ($id) => (int) $id)->all());
        $heldSenior = (int) DB::table('allowances')->where('id', $stillUnclaimed)->value('senior_id');
        $this->assertDatabaseHas('notifications', ['recipient_type' => 'senior', 'recipient_id' => $heldSenior, 'type' => 'pension_held_at_office']);
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'encoder', 'type' => 'pension_held_at_office']);

        // The Head sees it (view only) in Follow-up & Review.
        $this->withSession($this->headSession())->get(route('admin.head.pension_no_show_schedules'))
            ->assertOk()->assertSee('Held at Office')->assertSee('1 held');

        // Only the Encoder records the claim.
        $this->withSession($this->headSession())->post(route('admin.encoder.pension_held.claim', $stillUnclaimed))->assertForbidden();
        $this->withSession($this->barangaySession(2))->post(route('admin.encoder.pension_held.claim', $stillUnclaimed))->assertForbidden();
        $this->withSession($encoder)->get(route('admin.encoder.pension_held'))
            ->assertOk()->assertSee('Reyes, Ben')->assertDontSee('Cruz, Ana');
        // Already settled in the follow-up: not held, cannot be claimed again.
        $this->withSession($encoder)->post(route('admin.encoder.pension_held.claim', $claimedLate))->assertStatus(409);

        $this->travel(1)->days();
        $this->withSession($encoder)->post(route('admin.encoder.pension_held.claim', $stillUnclaimed), [
            'claimed_by_representative' => 1,
            'representative_name' => 'Rosa Reyes',
            'representative_relation' => 'Daughter',
        ])->assertSessionHas('success');
        $this->assertDatabaseHas('pension_no_show_follow_up_claims', [
            'allowance_id' => $stillUnclaimed, 'schedule_id' => $scheduleId, 'representative_name' => 'Rosa Reyes', 'recorded_by' => 3,
        ]);
        $this->assertSame('No Show', DB::table('allowances')->where('id', $stillUnclaimed)->value('status'), 'The original record is kept.');
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_office_claim_recorded', 'target_id' => $stillUnclaimed]);
        $this->assertDatabaseHas('notifications', ['recipient_id' => $heldSenior, 'type' => 'pension_office_claimed']);
        $this->assertSame(0, \App\Services\PensionHeldAtOffice::count());
        $this->withSession($encoder)->get(route('admin.encoder.pension_held'))
            ->assertOk()->assertSee('No payout is held at the office right now.')->assertSee('By representative Rosa Reyes');
        $this->withSession($encoder)->post(route('admin.encoder.pension_held.claim', $stillUnclaimed))->assertStatus(409);
    }

    public function test_a_new_follow_up_cycle_takes_held_pensions_back_from_the_office(): void
    {
        $releaseId = $this->createRelease('pension', true);
        $scheduleId = $this->createSchedule($releaseId);
        $allowanceId = $this->createAllowance($releaseId, 2, 'No Show');
        $this->withSession($this->barangaySession(2))->post(route('barangay.pension_no_show_schedules.report', $scheduleId), ['outcomes' => [$allowanceId => 'not_claimed']]);
        $this->withSession(['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $scheduleId));
        $this->withSession($this->headSession())->post(route('admin.head.pension_no_show_schedules.review', $scheduleId));
        $this->assertSame(1, \App\Services\PensionHeldAtOffice::count());

        $this->withSession($this->headSession())->post(route('admin.head.pension_no_show_schedules.create'), [
            'allowance_release_id' => $releaseId,
            'scheduled_date' => today()->addWeek()->toDateString(),
            'venue' => 'OSCA Hall',
        ])->assertRedirect();
        $this->assertSame(0, \App\Services\PensionHeldAtOffice::count());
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
