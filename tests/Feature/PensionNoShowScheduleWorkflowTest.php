<?php

namespace Tests\Feature;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PensionNoShowScheduleWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);

        Schema::disableForeignKeyConstraints();
        foreach ([
            'pension_no_show_consolidations',
            'pension_no_show_report_items',
            'pension_no_show_barangay_reports',
            'pension_no_show_follow_up_claims',
            'pension_no_show_schedule_beneficiaries',
            'pension_no_show_schedules',
            'pension_release_report_submissions',
            'allowances',
            'allowance_releases',
            'seniors',
            'senior_birthday_incentives',
            'system_activity_logs',
            'barangays',
            'barangay_admin_accounts',
            'notifications',
            'admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedBigInteger('barangay_id');
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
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
            $table->string('release_type');
            $table->string('funding_agency')->nullable();
            $table->boolean('archived')->default(false);
        });
        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status');
            $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at')->nullable();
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
            $table->index(['schedule_id', 'barangay_id']);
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
            ['id' => 1, 'username' => 'head', 'full_name' => 'OSCA Head', 'password' => Hash::make('password'), 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => Hash::make('password'), 'role' => 'federation_president', 'active' => 1],
            ['id' => 3, 'username' => 'encoder', 'full_name' => 'Encoder', 'password' => Hash::make('password'), 'role' => 'encoder', 'active' => 1],
            ['id' => 4, 'username' => 'lgu', 'full_name' => 'LGU Admin', 'password' => Hash::make('password'), 'role' => 'lgu_admin', 'active' => 1],
        ]);
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Bato'],
            ['id' => 2, 'name' => 'Poblacion'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 1, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active'],
            ['id' => 2, 'barangay_id' => 2, 'role' => 'barangay_admin', 'status' => 'Active'],
        ]);
        DB::table('seniors')->insert([
            ['id' => 1, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'middle_name' => 'M', 'last_name' => 'Cruz', 'barangay_id' => 1],
            ['id' => 2, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Ben', 'middle_name' => null, 'last_name' => 'Reyes', 'barangay_id' => 2],
        ]);
        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Q1 Social Pension', 'date_released' => '2026-01-15', 'release_type' => 'pension', 'funding_agency' => 'DSWD', 'archived' => 1],
        ]);
        DB::table('allowances')->insert([
            ['id' => 1, 'allowance_release_id' => 1, 'senior_id' => 1, 'amount' => 1000, 'status' => 'No Show'],
            ['id' => 2, 'allowance_release_id' => 1, 'senior_id' => 2, 'amount' => 1000, 'status' => 'No Show'],
        ]);
    }

    public function test_lgu_sets_schedule_then_federation_notifies_only_affected_barangays(): void
    {
        $headSession = ['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'];
        $federationSession = ['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'];
        $lguSession = ['role' => 'lgu_admin', 'admin_id' => 4, 'account_source' => 'admins'];

        $this->withSession($headSession)
            ->get('http://localhost/head_admin/pension-no-show-schedules')
            ->assertOk()
            ->assertSee('Q1 Social Pension');

        $this->withSession($lguSession)
            ->post(route('admin.lgu.pension_no_show_schedules.create'), [
                'allowance_release_id' => 1,
                'scheduled_date' => now()->addDays(8)->toDateString(),
                'scheduled_time' => '09:30',
                'venue' => 'OSCA Hall',
                'notes' => 'Bring OSCA ID.',
            ])
            ->assertRedirect(route('admin.lgu.pension_reports', ['release_id' => 1]));

        $this->assertDatabaseHas('pension_no_show_schedules', [
            'allowance_release_id' => 1,
            'scheduled_date' => now()->addDays(8)->toDateString(),
            'venue' => 'OSCA Hall',
            'created_by' => 4,
            'federation_forwarded_at' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'pension_no_show_schedule',
            'link' => route('admin.federation.pension_no_show_schedules'),
        ]);
        $this->assertSame(0, DB::table('notifications')->where('recipient_role', 'barangay_admin')->count());

        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/pension-no-show-schedules')
            ->assertOk()
            ->assertSee('Bato')
            ->assertSee('Poblacion')
            ->assertSee('Notify Barangays');

        $this->withSession($federationSession)
            ->post('http://localhost/admin/federation/pension-no-show-schedules/1/notify-barangays')
            ->assertRedirect(route('admin.federation.pension_no_show_schedules'));

        $this->assertDatabaseHas('pension_no_show_schedules', [
            'id' => 1,
            'federation_forwarded_by' => 2,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 1,
            'type' => 'pension_no_show_schedule',
            'link' => route('barangay.pension_no_show_schedules'),
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 2,
            'type' => 'pension_no_show_schedule',
        ]);

        $this->withSession([
            'role' => 'barangay_admin',
            'admin_id' => 1,
            'account_source' => 'barangay_admin',
            'barangay_id' => 1,
        ])->get('http://localhost/barangay/pension-no-show-schedules')
            ->assertOk()
            ->assertSee('Cruz, Ana')
            ->assertDontSee('Reyes, Ben');

        $this->withSession($federationSession)
            ->post('http://localhost/admin/federation/pension-no-show-schedules/1/notify-barangays')
            ->assertStatus(409);
        $this->assertSame(2, DB::table('notifications')->where('recipient_role', 'barangay_admin')->count());
    }

    public function test_only_lgu_can_create_follow_up_schedule_and_encoder_has_no_notification_action(): void
    {
        $this->assertFalse(Route::has('staff.reports.pension-no-shows.notify-schedule'));
        $headScheduleRoute = Route::getRoutes()->getByName('admin.head.pension_no_show_schedules');
        $this->assertSame(['GET', 'HEAD'], $headScheduleRoute->methods());
        $this->assertContains('admin.role:head_admin', $headScheduleRoute->gatherMiddleware());
        $this->assertFalse(Route::has('admin.head.pension_no_show_schedules.create'));

        $this->withSession(['role' => 'encoder', 'admin_id' => 3, 'account_source' => 'admins'])
            ->post('http://localhost/head_admin/pension-no-show-schedules', [
                'allowance_release_id' => 1,
                'scheduled_date' => now()->addDays(8)->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertStatus(405);

        $this->withSession(['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'])
            ->post('http://localhost/head_admin/pension-no-show-schedules', [
                'allowance_release_id' => 1,
                'scheduled_date' => now()->addDays(8)->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertStatus(405);

        $this->withSession(['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'])
            ->post(route('admin.lgu.pension_no_show_schedules.create'), [
                'allowance_release_id' => 1,
                'scheduled_date' => now()->addDays(8)->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertForbidden();
    }

    public function test_non_federation_and_non_head_roles_cannot_manage_cycle_consolidation(): void
    {
        $scheduleId = DB::table('pension_no_show_schedules')->insertGetId([
            'allowance_release_id' => 1,
            'scheduled_date' => now()->addDays(8)->toDateString(),
            'venue' => 'OSCA Hall',
            'created_by' => 4,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pension_no_show_consolidations')->insert([
            'schedule_id' => $scheduleId,
            'included_report_ids' => json_encode([]),
            'report_snapshot' => json_encode(['barangays' => []]),
            'consolidated_by' => 2,
            'consolidated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'])
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $scheduleId))
            ->assertForbidden();

        $federationSession = ['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'];
        $this->withSession($federationSession)
            ->post(route('admin.head.pension_no_show_schedules.review', $scheduleId))
            ->assertForbidden();
        $this->withSession($federationSession)
            ->post(route('admin.head.pension_no_show_schedules.submit_to_lgu', $scheduleId))
            ->assertForbidden();

        $this->assertDatabaseHas('pension_no_show_consolidations', [
            'schedule_id' => $scheduleId,
            'reviewed_at' => null,
            'submitted_to_lgu_at' => null,
        ]);
    }

    public function test_next_cycle_carries_forward_only_unsettled_members_after_head_submission(): void
    {
        $lguSession = ['role' => 'lgu_admin', 'admin_id' => 4, 'account_source' => 'admins'];
        $federationSession = ['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'];
        $headSession = ['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins'];
        $batoSession = ['role' => 'barangay_admin', 'admin_id' => 1, 'account_source' => 'barangay_admin'];
        $poblacionSession = ['role' => 'barangay_admin', 'admin_id' => 2, 'account_source' => 'barangay_admin'];

        $this->withSession($lguSession)
            ->post(route('admin.lgu.pension_no_show_schedules.create'), [
                'allowance_release_id' => 1,
                'scheduled_date' => today()->addDay()->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertRedirect();
        $firstScheduleId = (int) DB::table('pension_no_show_schedules')
            ->where('allowance_release_id', 1)
            ->value('id');
        $firstCycleMembers = DB::table('pension_no_show_schedule_beneficiaries')
            ->where('schedule_id', $firstScheduleId)
            ->orderBy('allowance_id')
            ->get();
        $this->assertCount(2, $firstCycleMembers);
        $this->assertSame([1, 2], $firstCycleMembers->pluck('barangay_id')->map(fn ($id) => (int) $id)->all());

        $this->withSession($lguSession)
            ->post(route('admin.lgu.pension_no_show_schedules.create'), [
                'allowance_release_id' => 1,
                'scheduled_date' => today()->addDay()->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertStatus(409);

        DB::table('seniors')->where('id', 1)->update(['barangay_id' => 2]);
        $this->withSession($federationSession)
            ->post(route('admin.federation.pension_no_show_schedules.notify_barangays', $firstScheduleId))
            ->assertRedirect();
        // Schedules start tomorrow at the earliest; the claim is recorded on the schedule day.
        $this->travel(1)->days();

        $this->withSession($batoSession)
            ->post(route('barangay.pension_no_show_schedules.claim', [$firstScheduleId, 1]))
            ->assertRedirect();
        $this->withSession($batoSession)
            ->post(route('barangay.pension_no_show_schedules.report', $firstScheduleId), [
                'outcomes' => [1 => 'claimed'],
            ])
            ->assertRedirect();
        $this->withSession($poblacionSession)
            ->post(route('barangay.pension_no_show_schedules.report', $firstScheduleId), [
                'outcomes' => [2 => 'not_claimed'],
            ])
            ->assertRedirect();
        $this->withSession($federationSession)
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $firstScheduleId))
            ->assertRedirect();
        $this->withSession($headSession)
            ->post(route('admin.head.pension_no_show_schedules.review', $firstScheduleId))
            ->assertRedirect();
        $this->withSession($lguSession)
            ->post(route('admin.lgu.pension_no_show_schedules.create'), [
                'allowance_release_id' => 1,
                'scheduled_date' => today()->addDay()->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertStatus(409);
        $this->assertSame(1, DB::table('pension_no_show_schedules')->where('allowance_release_id', 1)->count());
        $this->withSession($headSession)
            ->post(route('admin.head.pension_no_show_schedules.submit_to_lgu', $firstScheduleId))
            ->assertRedirect();

        $this->assertDatabaseHas('pension_no_show_follow_up_claims', [
            'schedule_id' => $firstScheduleId,
            'allowance_id' => 1,
            'barangay_id' => 1,
        ]);
        $this->assertSame('No Show', DB::table('allowances')->where('id', 1)->value('status'));
        $this->assertDatabaseHas('pension_no_show_report_items', [
            'report_id' => DB::table('pension_no_show_barangay_reports')
                ->where('schedule_id', $firstScheduleId)
                ->where('barangay_id', 1)
                ->value('id'),
            'allowance_id' => 1,
            'outcome' => 'claimed',
        ]);
        $firstConsolidation = DB::table('pension_no_show_consolidations')
            ->where('schedule_id', $firstScheduleId)
            ->first();
        $this->assertNotNull($firstConsolidation->reviewed_at);
        $this->assertNotNull($firstConsolidation->submitted_to_lgu_at);

        $this->withSession($lguSession)
            ->post(route('admin.lgu.pension_no_show_schedules.create'), [
                'allowance_release_id' => 1,
                'scheduled_date' => today()->addDay()->toDateString(),
                'venue' => 'OSCA Hall',
            ])
            ->assertRedirect();
        $secondScheduleId = (int) DB::table('pension_no_show_schedules')
            ->where('allowance_release_id', 1)
            ->where('id', '>', $firstScheduleId)
            ->value('id');
        $secondCycleMembers = DB::table('pension_no_show_schedule_beneficiaries')
            ->where('schedule_id', $secondScheduleId)
            ->get();

        $this->assertCount(1, $secondCycleMembers);
        $this->assertSame(2, (int) $secondCycleMembers->first()->allowance_id);
        $this->assertSame(2, (int) $secondCycleMembers->first()->barangay_id);
        $this->assertSame(2, DB::table('pension_no_show_schedules')->where('allowance_release_id', 1)->count());
        $this->assertSame(1, DB::table('pension_no_show_follow_up_claims')->where('allowance_id', 1)->count());
        $this->assertSame(2, DB::table('pension_no_show_report_items')->whereIn('report_id', function ($query) use ($firstScheduleId) {
            $query->select('id')->from('pension_no_show_barangay_reports')->where('schedule_id', $firstScheduleId);
        })->count());
        $this->assertSame(
            $firstConsolidation->report_snapshot,
            DB::table('pension_no_show_consolidations')->where('schedule_id', $firstScheduleId)->value('report_snapshot')
        );
        $this->assertSame(2, DB::table('pension_no_show_barangay_reports')->where('schedule_id', $firstScheduleId)->count());
        $this->assertSame(2, DB::table('notifications')->where('recipient_role', 'barangay_admin')->count());
        $this->assertSame('No Show', DB::table('allowances')->where('id', 1)->value('status'));

        $pendingReport = $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => 1]))
            ->assertOk()
            ->assertSee('Original no-shows: 2')
            ->assertDontSee('report-beneficiary-row')
            ->assertDontSee('OSCA-001')
            ->assertDontSee('OSCA-002');
        $this->assertStringContainsString('Only release summaries are available before then.', $pendingReport->getContent());
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', 1))
            ->assertNotFound();

        $this->withSession($federationSession)
            ->post(route('admin.federation.pension_no_show_schedules.notify_barangays', $secondScheduleId))
            ->assertRedirect();
        $this->travel(1)->days();
        $this->withSession($batoSession)
            ->post(route('barangay.pension_no_show_schedules.claim', [$secondScheduleId, 1]))
            ->assertNotFound();
        $this->withSession($poblacionSession)
            ->post(route('barangay.pension_no_show_schedules.claim', [$secondScheduleId, 2]))
            ->assertRedirect();
        $this->withSession($poblacionSession)
            ->post(route('barangay.pension_no_show_schedules.report', $secondScheduleId), [
                'outcomes' => [2 => 'claimed'],
            ])
            ->assertRedirect();
        $this->withSession($federationSession)
            ->post(route('admin.federation.pension_no_show_schedules.consolidate', $secondScheduleId))
            ->assertRedirect();
        $this->withSession($headSession)
            ->post(route('admin.head.pension_no_show_schedules.review', $secondScheduleId))
            ->assertRedirect();
        $this->withSession($headSession)
            ->post(route('admin.head.pension_no_show_schedules.submit_to_lgu', $secondScheduleId))
            ->assertRedirect();

        $finalReport = $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports', ['release_id' => 1]))
            ->assertOk()
            ->assertSee('Cycle 1 · Captured Barangay:')
            ->assertSee('Cycle 2 · Captured Barangay:')
            ->assertSee('Not claimed in follow-up')
            ->assertSee('Received')
            ->assertSee('Settled in follow-up')
            ->assertSee('Current Barangay')
            ->assertSee('Captured Barangay: Bato')
            ->assertSee('Captured Barangay: Poblacion');
        $this->assertSame(2, substr_count($finalReport->getContent(), 'class="report-beneficiary-row"'));
        $this->assertSame(1, substr_count($finalReport->getContent(), 'OSCA-001'));
        $this->assertSame(1, substr_count($finalReport->getContent(), 'OSCA-002'));
        $this->assertSame('No Show', DB::table('allowances')->where('id', 1)->value('status'));
        $this->assertSame('No Show', DB::table('allowances')->where('id', 2)->value('status'));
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
        $this->withSession($lguSession)
            ->get(route('admin.lgu.pension_reports.pdf', 1))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
        $this->assertNotNull($pdfViewData);
        $pdfHtml = view('admin.lgu.pension-report-pdf', $pdfViewData)->render();
        foreach (['OSCA-001', 'OSCA-002'] as $expectedOscaId) {
            $this->assertSame(1, substr_count($pdfHtml, $expectedOscaId));
        }
        $this->assertStringContainsString('Cycle 1 · Captured Barangay:', $pdfHtml);
        $this->assertStringContainsString('Cycle 2 · Captured Barangay:', $pdfHtml);
        $this->assertStringContainsString('Not claimed in follow-up', $pdfHtml);
        $this->assertStringContainsString('Received', $pdfHtml);
        $this->assertStringContainsString('Current Barangay', $pdfHtml);
        $this->assertStringContainsString('Captured Barangay: Bato', $pdfHtml);
        $this->assertStringContainsString('Captured Barangay: Poblacion', $pdfHtml);
    }
}
