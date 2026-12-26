<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class PresidentRoleWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);

        Schema::disableForeignKeyConstraints();
        foreach ([
            'senior_archive_requests',
            'federation_broadcasts',
            'federation_broadcast_recipients',
            'senior_list_reports',
            'senior_birthday_incentives',
            'allowances',
            'allowance_releases',
            'pension_no_show_consolidations',
            'pension_no_show_schedules',
            'pension_release_report_submissions',
            'system_activity_logs',
            'social_pension_roster_entry_edits',
            'social_pension_roster_entries',
            'social_pension_roster_imports',
            'announcements',
            'events',
            'senior_status_logs',
            'senior_id_handoffs',
            'event_participants',
            'event_barangays',
            'notifications',
            'seniors',
            'barangays',
            'barangay_admin_accounts',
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
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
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
            $table->string('osca_id_normalized')->nullable()->unique();
            $table->boolean('has_osca_id')->nullable()->default(false);
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->date('birthdate')->nullable();
            $table->unsignedBigInteger('barangay_id');
            $table->string('status');
            $table->timestamp('interview_at')->nullable();
            $table->text('reject_reason')->nullable();
            $table->string('reject_stage', 20)->nullable();
            $table->boolean('resubmission_allowed')->default(false);
            $table->boolean('active')->default(true);
            $table->boolean('is_validated')->default(false);
            $table->boolean('is_deceased')->default(false);
            $table->string('deactivation_reason')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });
        Schema::create('social_pension_roster_imports', function (Blueprint $table) {
            $table->id();
            $table->string('file_name');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status', 20)->default('preview')->index();
            $table->unsignedInteger('row_count');
            $table->unsignedInteger('matched_count');
            $table->timestamp('submitted_at')->nullable();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->string('release_title')->nullable();
            $table->string('funding_level', 40)->nullable();
            $table->string('funding_agency', 150)->nullable();
            $table->decimal('total_budget', 12, 2)->nullable();
            $table->decimal('social_pension_monthly_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('social_pension_coverage_months')->nullable();
            $table->timestamps();
        });
        Schema::create('social_pension_roster_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('import_id');
            $table->unsignedInteger('row_number');
            $table->unsignedBigInteger('senior_id')->nullable();
            $table->string('provided_osca_id', 80)->nullable();
            $table->string('first_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('match_method', 30)->nullable();
            $table->string('status', 20)->index();
            $table->text('reason')->nullable();
            $table->json('source_snapshot')->nullable();
            $table->timestamps();
            $table->unique(['import_id', 'row_number']);
        });
        Schema::create('social_pension_roster_entry_edits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('entry_id')->constrained('social_pension_roster_entries');
            $table->unsignedBigInteger('edited_by');
            $table->json('before_values');
            $table->json('after_values');
            $table->timestamps();
            $table->index(['entry_id', 'created_at']);
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type', 20);
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type', 40);
            $table->string('title', 150);
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('senior_birthday_incentives', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedSmallInteger('year');
            $table->string('status')->nullable();
            $table->string('proof_document_name')->nullable();
        });
        Schema::create('allowance_releases', function (Blueprint $table) {
            $table->id();
            $table->string('release_type');
            $table->string('program_key')->nullable();
            $table->string('funding_level')->nullable();
            $table->string('funding_agency')->nullable();
            $table->string('title');
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->boolean('archived')->default(false);
            $table->decimal('total_budget', 12, 2)->default(0);
            $table->unsignedInteger('beneficiary_slots')->default(0);
            $table->decimal('equal_amount', 12, 2)->default(0);
            $table->decimal('social_pension_monthly_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('social_pension_coverage_months')->nullable();
            $table->unsignedBigInteger('social_pension_roster_import_id')->nullable()->unique();
            $table->unsignedBigInteger('federation_distributed_by')->nullable();
            $table->timestamp('federation_distributed_at')->nullable();
            $table->string('approval_status');
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('selection_override_reason')->nullable();
            $table->string('ruleset_version', 50)->nullable();
            $table->string('ruleset_hash', 64)->nullable();
            $table->date('date_released')->nullable();
            $table->timestamps();
        });
        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id')->nullable();
            $table->unsignedBigInteger('senior_id')->nullable();
            $table->date('date_released')->nullable();
            $table->string('assistance_type')->nullable();
            $table->string('status');
            $table->decimal('amount', 12, 2)->default(0);
            $table->text('remarks')->nullable();
            $table->decimal('priority_score', 8, 2)->nullable();
            $table->json('priority_reasons')->nullable();
            $table->unsignedInteger('priority_rank')->nullable();
            $table->json('data_quality_flags')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->string('representative_name')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id')->index();
            $table->date('scheduled_date');
            $table->time('scheduled_time')->nullable();
            $table->string('venue');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_consolidations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id')->unique();
            $table->json('report_snapshot');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('submitted_to_lgu_at')->nullable();
            $table->string('submission_reference')->nullable();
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
        Schema::create('beneficiary_selection_audits', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 40);
            $table->text('reason')->nullable();
            $table->json('selection_snapshot');
            $table->string('ruleset_version', 50);
            $table->string('ruleset_hash', 64);
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->nullable();
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('venue')->nullable();
            $table->string('target_audience')->nullable();
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
            $table->unsignedBigInteger('federation_forwarded_by')->nullable();
            $table->timestamp('federation_forwarded_at')->nullable();
            $table->timestamps();
        });
        Schema::create('event_barangays', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('barangay_id');
            $table->timestamps();
        });
        Schema::create('event_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_id');
            $table->unsignedBigInteger('senior_id');
            $table->string('status')->default('Registered');
            $table->timestamp('marked_at')->nullable();
            $table->timestamps();
            $table->unique(['event_id', 'senior_id']);
        });
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('category')->nullable();
            $table->string('audience')->nullable();
            $table->json('barangay_ids')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->date('date')->nullable();
            $table->time('time')->nullable();
            $table->text('purpose')->nullable();
            $table->text('description')->nullable();
            $table->string('place')->nullable();
            $table->string('approval_status');
            $table->boolean('archived')->default(false);
            $table->timestamps();
        });
        Schema::create('senior_id_handoffs', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('senior_id')->nullable()->unique();
            $table->timestamp('federation_notified_at')->nullable();
            $table->timestamp('barangay_notified_at')->nullable();
            $table->timestamp('senior_notified_at')->nullable();
            $table->timestamp('id_ready_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->unsignedBigInteger('collected_by')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_status_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('old_status')->nullable();
            $table->string('new_status');
            $table->text('reason')->nullable();
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('senior_archive_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('request_type', 20)->default('archive');
            $table->unsignedBigInteger('barangay_id');
            $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('reason');
            $table->string('notes')->nullable();
            $table->date('event_date')->nullable();
            $table->string('status');
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_notes')->nullable();
            $table->unsignedBigInteger('federation_forwarded_by')->nullable();
            $table->timestamp('federation_forwarded_at')->nullable();
            $table->string('proof_document_path')->nullable();
            $table->timestamps();
        });
        Schema::create('federation_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->string('purpose', 40)->nullable();
            $table->string('title', 150);
            $table->text('message');
            $table->date('event_date')->nullable();
            $table->time('event_time')->nullable();
            $table->string('venue', 150)->nullable();
            $table->unsignedInteger('recipient_count')->default(0);
            $table->string('recipient_scope', 20)->default('all');
            $table->text('minutes')->nullable();
            $table->unsignedBigInteger('minutes_recorded_by')->nullable();
            $table->timestamp('minutes_recorded_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('federation_broadcast_recipients', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('broadcast_id');
            $table->unsignedBigInteger('barangay_id');
            $table->unsignedBigInteger('notification_id')->nullable();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->unique(['broadcast_id', 'barangay_id']);
        });
        Schema::create('senior_list_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('submitted_by')->nullable();
            $table->string('submitted_by_name', 150);
            $table->string('title', 150);
            $table->unsignedInteger('senior_count');
            $table->json('filters')->nullable();
            $table->json('senior_snapshot');
            $table->timestamps();
        });

        $this->seedServiceSetup();
    }

    public function test_president_migration_creates_the_senior_list_report_table(): void
    {
        Schema::dropIfExists('senior_list_reports');

        $migration = require base_path('database/migrations/2026_10_14_000001_add_president_roles_and_senior_list_reports.php');
        $migration->up();

        $this->assertTrue(Schema::hasTable('senior_list_reports'));
        $this->assertTrue(Schema::hasColumns('senior_list_reports', [
            'submitted_by',
            'submitted_by_name',
            'title',
            'senior_count',
            'filters',
            'senior_snapshot',
        ]));
    }

    public function test_federation_migration_creates_forwarding_and_broadcast_schema(): void
    {
        Schema::dropIfExists('federation_broadcasts');
        Schema::table('senior_archive_requests', function (Blueprint $table) {
            $table->dropColumn(['federation_forwarded_by', 'federation_forwarded_at']);
        });

        $migration = require base_path('database/migrations/2026_10_14_000003_add_federation_workspace_workflows.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumns('senior_archive_requests', [
            'federation_forwarded_by',
            'federation_forwarded_at',
        ]));
        $this->assertTrue(Schema::hasColumns('federation_broadcasts', [
            'sent_by',
            'title',
            'message',
            'recipient_count',
            'created_at',
        ]));

        Schema::table('senior_archive_requests', function (Blueprint $table) {
            $table->dropColumn('request_type');
        });
        $archiveTypeMigration = require base_path('database/migrations/2026_10_15_000001_add_request_type_to_senior_archive_requests.php');
        $archiveTypeMigration->up();
        $this->assertTrue(Schema::hasColumn('senior_archive_requests', 'request_type'));
    }

    public function test_allowance_funding_migration_adds_funding_source_fields(): void
    {
        Schema::table('allowance_releases', function (Blueprint $table) {
            $table->dropColumn(['funding_level', 'funding_agency']);
        });
        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn(['federation_forwarded_by', 'federation_forwarded_at']);
        });
        DB::table('events')->insert([
            'title' => 'Existing published event',
            'approval_status' => 'approved',
            'archived' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $migration = require base_path('database/migrations/2026_10_14_000004_add_funding_source_to_allowance_releases.php');
        $migration->up();

        $this->assertTrue(Schema::hasColumns('allowance_releases', [
            'funding_level',
            'funding_agency',
        ]));
        $this->assertTrue(Schema::hasColumns('events', [
            'federation_forwarded_by',
            'federation_forwarded_at',
        ]));
        $this->assertNotNull(DB::table('events')->value('federation_forwarded_at'));
    }

    public function test_allowance_release_requires_agency_name_for_agency_funding(): void
    {
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'head',
            'full_name' => 'OSCA Head',
            'password' => Hash::make('password'),
            'role' => 'head_admin',
            'active' => 1,
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'barangay_id' => 1,
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_id' => 1, 'account_source' => 'admins', 'role' => 'head_admin'])
            ->post('http://localhost/admin/allowances/store', [
                'title' => 'Medical assistance',
                'release_type' => 'aid',
                'funding_level' => 'government_agency',
                'program_key' => 'general',
                'total_budget' => 1000,
                'beneficiary_slots' => 1,
                'selected_senior_ids' => [1],
                'selection_reviewed' => '1',
                'date_released' => today()->toDateString(),
            ])
            ->assertSessionHasErrors(['funding_agency']);
    }

    public function test_president_roles_can_log_in_to_their_portals(): void
    {
        $password = Hash::make('secret-password');
        DB::table('admins')->insert([
            ['id' => 2, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => $password, 'role' => 'federation_president', 'active' => 1],
        ]);

        $this->post('http://localhost/admin/login', [
            'role' => 'federation_president',
            'username' => 'federation',
            'password' => 'secret-password',
        ])->assertRedirect(route('admin.federation.dashboard'));
    }

    public function test_head_can_open_allowance_release_creation_without_dss_setup(): void
    {
        $view = app(\App\Http\Controllers\AdminPortalController::class)
            ->createAllowance(Request::create('/admin/allowances/create'), app(\App\Services\SocialPensionRosterService::class));
        $html = $view->with('errors', new ViewErrorBag())->render();

        $this->assertStringContainsString('Allowance', $html);
        $this->assertStringContainsString('Social Pension', $html);
        $this->assertStringContainsString('Allowance / Ayuda Release Preview', $html);
        $this->assertStringNotContainsString('selected_senior_ids[]', $html);
        $this->assertStringNotContainsString('beneficiary_slots', $html);
        $this->assertStringNotContainsString('Filter manual Aid / Ayuda', $html);
        $this->assertStringNotContainsString('DSS', $html);
        $this->assertStringNotContainsString('Beneficiary Ranking', $html);
        $this->assertStringNotContainsString('Policy &amp; Analysis', $html);
        $this->assertTrue(Route::has('admin.head.beneficiary_ranking'));
        $this->assertTrue(Route::has('admin.head.dss_policy'));
        $this->assertTrue(Route::has('admin.head.dss_reports'));
    }

    public function test_head_automatically_includes_all_eligible_seniors_in_allowance_release(): void
    {
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Poblacion'],
            ['id' => 2, 'name' => 'Bato'],
        ]);
        DB::table('seniors')->insert([
            [
                'id' => 1, 'first_name' => 'Amelia', 'last_name' => 'Reyes',
                'birthdate' => '1940-04-20', 'barangay_id' => 1,
                'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 2, 'first_name' => 'Jose', 'last_name' => 'Cruz',
                'birthdate' => '1942-08-11', 'barangay_id' => 2,
                'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $request = Request::create('/admin/allowances/store', 'POST', [
            'title' => 'Municipal Cash Assistance',
            'release_type' => 'aid',
            'funding_level' => 'municipal',
            'total_budget' => 100,
            'beneficiary_slots' => 1,
            'selected_senior_ids' => [1],
            'selection_reviewed' => '1',
            'date_released' => now()->addDay()->toDateString(),
            'barangay_id' => 1,
        ]);

        $response = app(\App\Http\Controllers\AdminPortalController::class)
            ->storeAllowance($request, app(\App\Services\AllowanceBudgetAllocator::class), app(\App\Services\SocialPensionRosterService::class));

        $this->assertSame(route('admin.head.allowances'), $response->getTargetUrl());
        $this->assertSame('approved', DB::table('allowance_releases')->value('approval_status'));
        $this->assertNull(DB::table('allowance_releases')->value('barangay_id'));
        $this->assertSame(2, (int) DB::table('allowance_releases')->value('beneficiary_slots'));
        $this->assertNull(DB::table('allowance_releases')->value('program_key'));
        $this->assertSame(2, DB::table('allowances')->count());
        $this->assertSame([50.0], DB::table('allowances')->pluck('amount')->map(fn ($amount) => (float) $amount)->unique()->values()->all());
        $this->assertSame('Allowance', DB::table('allowances')->value('assistance_type'));
        $this->assertSame('allowance_release_approved', DB::table('beneficiary_selection_audits')->value('action'));
    }

    public function test_limited_and_ip_only_ayuda_pick_recipients_by_priority(): void
    {
        Mail::fake();
        if (!Schema::hasColumn('seniors', 'ip_verified_at')) {
            Schema::table('seniors', fn (Blueprint $table) => [$table->string('ip_status')->nullable(), $table->timestamp('ip_verified_at')->nullable()]);
        }
        if (!Schema::hasColumn('allowance_releases', 'selection_mode')) {
            Schema::table('allowance_releases', fn (Blueprint $table) => [$table->string('selection_mode', 20)->nullable()]);
        }
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Alcantara']);
        foreach ([[1, 'Oldest', '1930-01-01', 'No', null], [2, 'Claimed', '1935-01-01', 'Yes', null], [3, 'Verified', '1960-01-01', 'Yes', now()]] as [$id, $name, $birthdate, $ip, $verified]) {
            DB::table('seniors')->insert([
                'id' => $id, 'first_name' => $name, 'last_name' => 'Senior', 'birthdate' => $birthdate, 'barangay_id' => 1,
                'ip_status' => $ip, 'ip_verified_at' => $verified, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
            ]);
        }
        $store = function (array $selection) {
            $request = Request::create('/admin/allowances/store', 'POST', $selection + [
                'title' => 'Cash Assistance', 'release_type' => 'aid', 'funding_level' => 'municipal', 'total_budget' => 300,
                'selection_reviewed' => '1', 'date_released' => now()->addDay()->toDateString(),
            ]);

            return app(\App\Http\Controllers\AdminPortalController::class)
                ->storeAllowance($request, app(\App\Services\AllowanceBudgetAllocator::class), app(\App\Services\SocialPensionRosterService::class));
        };

        $store(['selection_mode' => 'limited', 'slot_limit' => 2]);
        $this->assertEqualsCanonicalizing([3, 1], DB::table('allowances')->pluck('senior_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(150.0, (float) DB::table('allowances')->value('amount'));
        $this->assertSame('limited', DB::table('allowance_releases')->value('selection_mode'));
        $this->assertStringContainsString('Limited slots', DB::table('beneficiary_selection_audits')->value('reason'));

        DB::table('allowances')->delete();
        $store(['selection_mode' => 'ip_only']);
        $this->assertSame([3], DB::table('allowances')->pluck('senior_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(300.0, (float) DB::table('allowances')->value('amount'));
    }

    public function test_pension_release_includes_all_active_roster_barangays_and_notifies_admins_and_seniors(): void
    {
        Mail::fake();
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Alcantara'],
            ['id' => 2, 'name' => 'Bago'],
        ]);
        DB::table('seniors')->insert([
            [
                'id' => 1, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'last_name' => 'Able',
                'email' => 'ana@example.test', 'birthdate' => '1940-01-01', 'barangay_id' => 1,
                'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
            ],
            [
                'id' => 2, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Mia', 'last_name' => 'Brown',
                'email' => 'mia@example.test', 'birthdate' => '1941-01-01', 'barangay_id' => 2,
                'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
            ],
        ]);
        $rosterId = DB::table('social_pension_roster_imports')->insertGetId([
            'file_name' => 'social-pension-roster.xlsx',
            'created_by' => 3,
            'status' => 'submitted',
            'row_count' => 2,
            'matched_count' => 2,
            'release_title' => 'October Social Pension',
            'funding_level' => 'government_agency',
            'funding_agency' => 'DSWD',
            'total_budget' => 2000,
            'social_pension_monthly_amount' => 1000,
            'social_pension_coverage_months' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('social_pension_roster_entries')->insert([
            ['import_id' => $rosterId, 'row_number' => 2, 'senior_id' => 1, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
            ['import_id' => $rosterId, 'row_number' => 3, 'senior_id' => 2, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
        ]);
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => Hash::make('secret'), 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'sysadmin', 'full_name' => 'System Admin', 'password' => Hash::make('secret'), 'role' => 'system_admin', 'active' => 1],
            ['id' => 3, 'username' => 'encoder', 'full_name' => 'Encoder', 'password' => Hash::make('secret'), 'role' => 'encoder', 'active' => 1],
            ['id' => 4, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => Hash::make('secret'), 'role' => 'federation_president', 'active' => 1],
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin']);
        $response = app(\App\Http\Controllers\AdminPortalController::class)->scheduleSocialPensionRelease(
            Request::create('/admin/allowances/social-pension-roster/' . $rosterId . '/release', 'POST', [
                'date_released' => today()->addDays(7)->toDateString(),
                'head_reviewed' => '1',
            ]),
            $rosterId,
            app(\App\Services\SocialPensionRosterService::class),
            app(\App\Services\AllowanceBudgetAllocator::class)
        );

        $releaseId = DB::table('allowance_releases')->value('id');
        $this->assertSame(route('admin.head.allowances.view', $releaseId), $response->getTargetUrl());
        $this->assertSame($rosterId, (int) DB::table('allowance_releases')->value('social_pension_roster_import_id'));
        $this->assertNull(DB::table('allowance_releases')->value('barangay_id'));
        $this->assertSame(2, DB::table('allowances')->count());
        $this->assertSame('active', DB::table('social_pension_roster_imports')->where('id', $rosterId)->value('status'));
        // Sent straight to the Federation (sorted per Barangay) and to each Barangay Admin: no separate step.
        $this->assertNotNull(DB::table('allowance_releases')->where('id', $releaseId)->value('federation_distributed_at'));
        $this->assertSame(1, DB::table('notifications')->where('recipient_role', 'federation_president')->count());
        $this->assertSame(2, DB::table('notifications')->where('recipient_role', 'barangay_admin')->count());
        \Illuminate\Support\Facades\Mail::assertQueued(\App\Mail\SeniorInformationMail::class, 2);

        // The old Federation button refuses a list that was already sent.
        $this->withSession(['admin_id' => 4, 'role' => 'federation_president', 'account_source' => 'admins'])
            ->post(route('admin.federation.pension_releases.distribute', $releaseId))
            ->assertStatus(409);
    }

    public function test_head_uploads_the_roster_and_the_total_must_balance_before_the_payout_is_sent(): void
    {
        Mail::fake();
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcantara'], ['id' => 2, 'name' => 'Bago']]);
        DB::table('seniors')->insert([
            ['id' => 1, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'last_name' => 'Able', 'email' => 'ana@example.test',
                'birthdate' => '1940-01-01', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0],
            ['id' => 2, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Mia', 'last_name' => 'Brown', 'email' => 'mia@example.test',
                'birthdate' => '1941-01-01', 'barangay_id' => 2, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0],
        ]);
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => Hash::make('secret'), 'role' => 'head_admin', 'active' => 1],
            ['id' => 4, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => Hash::make('secret'), 'role' => 'federation_president', 'active' => 1],
        ]);
        // What the upload leaves behind: the Head's own list, counted and matched.
        $rosterId = DB::table('social_pension_roster_imports')->insertGetId([
            'file_name' => 'q1-social-pension.xlsx', 'created_by' => 1, 'status' => 'preview',
            'row_count' => 2, 'matched_count' => 2, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('social_pension_roster_entries')->insert([
            ['import_id' => $rosterId, 'row_number' => 2, 'senior_id' => 1, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
            ['import_id' => $rosterId, 'row_number' => 3, 'senior_id' => 2, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $details = [
            'release_title' => 'Q1 Social Pension',
            'funding_level' => 'government_agency',
            'funding_agency' => 'DSWD',
            'social_pension_coverage_months' => 3,
            'social_pension_monthly_amount' => 1000,
            'date_released' => today()->addDays(7)->toDateString(),
        ];
        $head = fn () => $this->withSession(['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins']);

        // Quarterly: 2 seniors x ₱3,000 = ₱6,000. Any other total is refused and nothing is sent.
        $head()->post(route('admin.head.pension_roster.release', $rosterId), $details + ['total_budget' => 7000])
            ->assertSessionHasErrors('total_budget');
        $this->assertSame(0, DB::table('allowance_releases')->count());
        $this->assertSame('preview', DB::table('social_pension_roster_imports')->where('id', $rosterId)->value('status'));

        $releaseId = null;
        $head()->post(route('admin.head.pension_roster.release', $rosterId), $details + ['total_budget' => 6000])
            ->assertRedirect();
        $releaseId = DB::table('allowance_releases')->value('id');
        $this->assertNotNull($releaseId);
        $this->assertSame([3000.0, 3000.0], DB::table('allowances')->pluck('amount')->map(fn ($amount) => (float) $amount)->all());
        $this->assertNotNull(DB::table('allowance_releases')->value('federation_distributed_at'));
        $this->assertSame('active', DB::table('social_pension_roster_imports')->where('id', $rosterId)->value('status'));
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_release_scheduled', 'target_type' => 'allowance_release', 'target_id' => (string) $releaseId]);
        $this->assertSame(1, DB::table('notifications')->where('recipient_role', 'federation_president')->count());
        $this->assertSame(2, DB::table('notifications')->where('recipient_role', 'barangay_admin')->count());

        // The Head's release page sums up claiming per Barangay from the recorded claims.
        foreach (['age' => 'integer', 'gender' => 'string', 'contact_number' => 'string'] as $column => $type) {
            if (!Schema::hasColumn('seniors', $column)) {
                Schema::table('seniors', fn (Blueprint $table) => $table->{$type}($column)->nullable());
            }
        }
        foreach (['proof_document_path', 'proof_notes', 'representative_relation', 'marked_by_name', 'remarks'] as $column) {
            if (!Schema::hasColumn('allowances', $column)) {
                Schema::table('allowances', fn (Blueprint $table) => $table->string($column)->nullable());
            }
        }
        DB::table('allowances')->where('id', DB::table('allowances')->min('id'))->update(['status' => 'Claimed', 'representative_name' => 'Juan Able', 'claimed_at' => now()]);
        $html = $head()->get(route('admin.head.allowances.view', $releaseId))->assertOk()->getContent();
        $this->assertStringContainsString('Distribution and claiming by barangay', $html);
        $this->assertMatchesRegularExpression('/<tfoot[^>]*>\s*<tr>\s*<td>Total<\/td>\s*<td class="text-end">2<\/td>\s*<td class="text-end">1<\/td>\s*<td class="text-end">1<\/td>\s*<td class="text-end">1<\/td>\s*<td class="text-end">0<\/td>/', $html);
        $this->assertStringContainsString('₱6,000.00', $html);
        $this->assertStringContainsString('₱3,000.00', $html);
    }

    public function test_only_seniors_on_the_release_list_are_told_and_a_moved_date_and_reminder_reach_the_unclaimed(): void
    {
        Mail::fake();
        if (!Schema::hasColumn('allowance_releases', 'reminder_sent_at')) {
            Schema::table('allowance_releases', fn (Blueprint $table) => $table->timestamp('reminder_sent_at')->nullable());
        }
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcantara'], ['id' => 2, 'name' => 'Bago']]);
        $senior = fn (int $id, string $name, int $barangay) => ['id' => $id, 'osca_id_no' => 'OSCA-00' . $id, 'first_name' => $name, 'last_name' => 'Test',
            'email' => strtolower($name) . '@example.test', 'birthdate' => '1940-01-01', 'barangay_id' => $barangay, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0];
        // Senior 3 is approved and active but NOT on the roster.
        DB::table('seniors')->insert([$senior(1, 'Ana', 1), $senior(2, 'Mia', 2), $senior(3, 'Lou', 1)]);
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => Hash::make('secret'), 'role' => 'head_admin', 'active' => 1],
        ]);
        $rosterId = DB::table('social_pension_roster_imports')->insertGetId([
            'file_name' => 'q1.xlsx', 'created_by' => 1, 'status' => 'preview',
            'row_count' => 2, 'matched_count' => 2, 'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('social_pension_roster_entries')->insert([
            ['import_id' => $rosterId, 'row_number' => 2, 'senior_id' => 1, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
            ['import_id' => $rosterId, 'row_number' => 3, 'senior_id' => 2, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
        ]);
        $head = fn () => $this->withSession(['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins']);
        $head()->post(route('admin.head.pension_roster.release', $rosterId), [
            'release_title' => 'Q1 Social Pension', 'funding_level' => 'government_agency', 'funding_agency' => 'DSWD',
            'social_pension_coverage_months' => 3, 'social_pension_monthly_amount' => 1000, 'total_budget' => 6000,
            'date_released' => today()->addDays(7)->toDateString(),
        ])->assertRedirect();
        $releaseId = (int) DB::table('allowance_releases')->value('id');
        $seniorNotices = fn () => DB::table('notifications')->where('recipient_type', 'senior')->where('type', 'allowance_release')
            ->orderBy('id')->pluck('recipient_id')->map(fn ($id) => (int) $id)->all();

        // Bell notice and email only to the two on the list.
        $this->assertSame([1, 2], $seniorNotices());
        \Illuminate\Support\Facades\Mail::assertQueued(\App\Mail\SeniorInformationMail::class, 2);
        \Illuminate\Support\Facades\Mail::assertNotQueued(\App\Mail\SeniorInformationMail::class, fn ($mail) => $mail->hasTo('lou@example.test'));

        // Ana claimed early: a moved date reaches only Mia. A reason is required.
        DB::table('allowances')->where('senior_id', 1)->update(['status' => 'Claimed']);
        DB::table('notifications')->delete();
        $newDate = today()->addDays(10)->toDateString();
        $head()->post(route('admin.head.allowances.payout_date', $releaseId), ['date_released' => $newDate, 'reason' => ''])
            ->assertSessionHasErrors('reason');
        $head()->post(route('admin.head.allowances.payout_date', $releaseId), ['date_released' => today()->toDateString(), 'reason' => 'Funds are late'])
            ->assertSessionHasErrors('date_released');
        $head()->post(route('admin.head.allowances.payout_date', $releaseId), ['date_released' => $newDate, 'reason' => 'Funds are late'])
            ->assertRedirect(route('admin.head.allowances.view', $releaseId));
        $this->assertSame($newDate, substr((string) DB::table('allowance_releases')->where('id', $releaseId)->value('date_released'), 0, 10));
        $this->assertSame($newDate, substr((string) DB::table('allowances')->where('senior_id', 2)->value('date_released'), 0, 10));
        $this->assertSame([2], $seniorNotices());
        $this->assertSame(1, DB::table('notifications')->where('recipient_role', 'federation_president')->where('title', 'Payout date moved')->count());
        $this->assertSame([2], DB::table('notifications')->where('recipient_role', 'barangay_admin')->where('title', 'Payout date moved')
            ->pluck('recipient_barangay_id')->map(fn ($id) => (int) $id)->all());

        // The day-before reminder: not yet, then once, to the unclaimed on the list only.
        $notices = app(\App\Services\AllowanceReleaseNotices::class);
        DB::table('notifications')->delete();
        $this->assertSame(0, $notices->remindDue());
        $this->travelTo(\Illuminate\Support\Carbon::parse($newDate)->subDay()->setTime(8, 0));
        $this->assertSame(1, $notices->remindDue());
        $this->assertSame(0, $notices->remindDue());
        $this->assertSame([2], $seniorNotices());
    }

    public function test_head_cannot_upload_or_create_a_pension_release_without_an_lgu_submission(): void
    {
        $this->assertFalse(Route::has('admin.head.allowances.pension_roster.preview'));
        $this->assertFalse(Route::has('admin.head.allowances.pension_roster.activate'));
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'head',
            'full_name' => 'Head Admin',
            'password' => Hash::make('secret'),
            'role' => 'head_admin',
            'active' => 1,
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins'])
            ->post(route('admin.head.allowances.store'), [
                'title' => 'Forged Pension Release',
                'release_type' => 'pension',
                'funding_level' => 'government_agency',
                'funding_agency' => 'DSWD',
                'total_budget' => 1000,
                'date_released' => today()->toDateString(),
            ])
            ->assertForbidden();

        $this->assertSame(0, DB::table('allowance_releases')->count());
    }

    public function test_a_ticked_list_reaches_each_barangay_with_only_its_own_seniors(): void
    {
        Mail::fake();
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcantara'], ['id' => 2, 'name' => 'Bago'], ['id' => 3, 'name' => 'Cuta']]);
        $senior = fn (int $id, string $osca, string $first, string $last, int $barangay, array $extra = []) => $extra + [
            'id' => $id, 'osca_id_no' => $osca, 'first_name' => $first, 'last_name' => $last, 'birthdate' => '1940-01-0' . $id,
            'barangay_id' => $barangay, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
        ];
        DB::table('seniors')->insert([
            $senior(1, 'OSCA-001', 'Ana', 'Zulu', 1),
            $senior(2, 'OSCA-002', 'Ben', 'Able', 1),
            $senior(3, 'OSCA-003', 'Mia', 'Brown', 2),
            $senior(4, 'OSCA-004', 'Tess', 'Cruz', 3),
            $senior(5, 'OSCA-005', 'Lito', 'Dee', 2, ['is_deceased' => 1]),
        ]);
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => Hash::make('secret'), 'role' => 'head_admin', 'active' => 1],
            ['id' => 4, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => Hash::make('secret'), 'role' => 'federation_president', 'active' => 1],
        ]);
        foreach ([1, 2, 3] as $barangay) {
            DB::table('barangay_admin_accounts')->insert(['id' => 10 + $barangay, 'barangay_id' => $barangay, 'role' => 'barangay_admin', 'status' => 'Active']);
        }
        $head = fn () => $this->withSession(['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins']);

        // The picker offers approved, active, living seniors only, in the roster columns.
        $offered = $head()->getJson(route('admin.head.pension_roster.pick_list'))->assertOk()->json('seniors');
        $this->assertSame(['Able', 'Brown', 'Cruz', 'Zulu'], array_column($offered, 'last'));
        $this->assertSame(['id', 'osca', 'first', 'middle', 'last', 'birthdate', 'barangay', 'pensioner', 'new'], array_keys($offered[0]));

        // Ticked little by little: Ana and Ben (Alcantara), Mia (Bago). Cuta has no one.
        $head()->post(route('admin.head.pension_roster.pick'), ['senior_ids' => '2,1,3'])->assertRedirect()->assertSessionHas('success');
        $batch = DB::table('social_pension_roster_imports')->latest('id')->first();
        $this->assertSame(['preview', 3, 3, 1], [$batch->status, (int) $batch->row_count, (int) $batch->matched_count, (int) $batch->created_by]);
        // Same rows a file gives: OSCA ID, names and birthdate, matched by OSCA ID.
        $entries = DB::table('social_pension_roster_entries')->where('import_id', $batch->id)->orderBy('row_number')->get();
        $this->assertSame(['OSCA-002', 'OSCA-003', 'OSCA-001'], $entries->pluck('provided_osca_id')->all());
        $this->assertSame(['osca_id', 'osca_id', 'osca_id'], $entries->pluck('match_method')->all());

        $head()->post(route('admin.head.pension_roster.release', $batch->id), [
            'release_title' => 'Q1 Social Pension', 'funding_level' => 'government_agency', 'funding_agency' => 'DSWD',
            'social_pension_coverage_months' => 3, 'social_pension_monthly_amount' => 1000, 'total_budget' => 9000,
            'date_released' => today()->addDays(7)->toDateString(),
        ])->assertRedirect();
        $releaseId = (int) DB::table('allowance_releases')->value('id');
        $this->assertSame([1, 2, 3], DB::table('allowances')->where('allowance_release_id', $releaseId)->orderBy('senior_id')->pluck('senior_id')->map(fn ($id) => (int) $id)->all());

        // Each Barangay is told its own count; Cuta is not told at all.
        $told = DB::table('notifications')->where('recipient_role', 'barangay_admin')->pluck('message', 'recipient_barangay_id');
        $this->assertSame([1, 2], $told->keys()->map(fn ($id) => (int) $id)->sort()->values()->all());
        $this->assertStringContainsString('2 senior(s)', $told[1]);
        $this->assertStringContainsString('1 senior(s)', $told[2]);

        // Each Barangay Admin sees only its own seniors; Cuta does not see the list.
        $list = function (int $barangay) use ($releaseId) {
            $this->withSession(['role' => 'barangay_admin', 'admin_id' => 10 + $barangay, 'account_source' => 'barangay_admin']);
            $data = app(\App\Http\Controllers\BarangayController::class)
                ->allowances(Request::create('/barangay/allowances', 'GET'), app(\App\Services\SocialPensionRosterService::class))->getData();

            return [collect($data['releases']->items())->pluck('id')->map(fn ($id) => (int) $id)->all(), collect($data['releases']->items())->pluck('eligible_count')->map(fn ($n) => (int) $n)->all()];
        };
        $this->assertSame([[$releaseId], [2]], $list(1));
        $this->assertSame([[$releaseId], [1]], $list(2));
        $this->assertSame([[], []], $list(3));
        $this->withSession(['role' => 'barangay_admin', 'admin_id' => 11, 'account_source' => 'barangay_admin']);
        $own = app(\App\Http\Controllers\BarangayController::class)
            ->allowances(Request::create('/barangay/allowances', 'GET', ['release_id' => $releaseId]), app(\App\Services\SocialPensionRosterService::class))->getData();
        $this->assertSame(['Able', 'Zulu'], $own['beneficiaries']->pluck('last_name')->all());

        // The Federation gets the whole list, grouped per Barangay.
        $this->withSession(['admin_id' => 4, 'role' => 'federation_president', 'account_source' => 'admins']);
        $grouped = app(\App\Http\Controllers\FederationPresidentController::class)->pensionReleases()->getData()['beneficiariesByRelease'][$releaseId];
        $this->assertSame(['Alcantara' => ['Able', 'Zulu'], 'Bago' => ['Brown']], $grouped->map(fn ($rows) => $rows->pluck('last_name')->all())->all());
    }

    public function test_barangay_allowance_beneficiary_list_is_scoped_and_sorted_for_its_barangay(): void
    {
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Alcantara'],
            ['id' => 2, 'name' => 'Bago'],
        ]);
        DB::table('seniors')->insert([
            [
                'id' => 1, 'osca_id_no' => 'OSCA-003', 'first_name' => 'Lina', 'last_name' => 'Zulu',
                'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 2, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'last_name' => 'Able',
                'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 3, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Mia', 'last_name' => 'Brown',
                'barangay_id' => 2, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);
        $rosterId = DB::table('social_pension_roster_imports')->insertGetId([
            'file_name' => 'lgu-roster.xlsx',
            'status' => 'active',
            'row_count' => 3,
            'matched_count' => 3,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('social_pension_roster_entries')->insert([
            ['import_id' => $rosterId, 'row_number' => 2, 'senior_id' => 1, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
            ['import_id' => $rosterId, 'row_number' => 3, 'senior_id' => 2, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
            ['import_id' => $rosterId, 'row_number' => 4, 'senior_id' => 3, 'status' => 'matched', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $releaseId = DB::table('allowance_releases')->insertGetId([
            'release_type' => 'pension',
            'title' => 'Social Pension October',
            'approval_status' => 'approved',
            'archived' => 0,
            'date_released' => today()->addDays(7)->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('allowances')->insert([
            ['allowance_release_id' => $releaseId, 'senior_id' => 1, 'status' => 'Not Yet Claimed', 'amount' => 1000, 'created_at' => now(), 'updated_at' => now()],
            ['allowance_release_id' => $releaseId, 'senior_id' => 2, 'status' => 'Not Yet Claimed', 'amount' => 1000, 'created_at' => now(), 'updated_at' => now()],
            ['allowance_release_id' => $releaseId, 'senior_id' => 3, 'status' => 'Not Yet Claimed', 'amount' => 1000, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $barangayAdminId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        $this->withSession([
            'barangay_id' => 1,
            'barangay_name' => 'Alcantara',
            'role' => 'barangay_admin',
            'admin_id' => $barangayAdminId,
        ]);
        $response = app(\App\Http\Controllers\BarangayController::class)
            ->allowances(
                Request::create('/barangay/allowances', 'GET', ['release_id' => $releaseId]),
                app(\App\Services\SocialPensionRosterService::class)
            );
        $beneficiaries = $response->getData()['beneficiaries'];
        $rosterBeneficiaries = $response->getData()['activePensionRoster']['seniors'];

        $this->assertFalse($response->getData()['claimWindowOpen']);
        $this->assertSame(['OSCA-001', 'OSCA-003'], $beneficiaries->pluck('osca_id_no')->all());
        $this->assertSame(['Able', 'Zulu'], $beneficiaries->pluck('last_name')->all());
        $this->assertSame(['OSCA-001', 'OSCA-003'], $rosterBeneficiaries->pluck('osca_id_no')->all());
    }

    public function test_barangay_admin_can_mark_claimed_by_representative_and_staff_cannot_use_claim_routes(): void
    {
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Alcantara']);
        $barangayAdminId = DB::table('barangay_admin_accounts')->insertGetId([
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Ana',
            'last_name' => 'Able',
            'barangay_id' => 1,
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);
        $releaseId = DB::table('allowance_releases')->insertGetId([
            'release_type' => 'pension',
            'title' => 'Social Pension',
            'approval_status' => 'approved',
            'archived' => 0,
            'date_released' => now()->subDay()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $allowanceId = DB::table('allowances')->insertGetId([
            'allowance_release_id' => $releaseId,
            'senior_id' => 1,
            'date_released' => now()->subDay()->toDateString(),
            'status' => 'Not Yet Claimed',
            'amount' => 1000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue(Route::has('barangay.allowances.claim_status'));
        $this->assertFalse(Route::has('staff.allowances.release'));
        $this->assertFalse(Route::has('staff.allowances.unclaim'));
        DB::table('allowances')->where('id', $allowanceId)->update(['status' => 'No Show']);

        $this->withSession([
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'admin_id' => $barangayAdminId,
            'account_source' => 'barangay_admin',
        ])
            ->post(route('barangay.allowances.claim_status', $allowanceId), [
                'status' => 'Claimed',
                'claimed_by_representative' => '1',
                'representative_name' => 'Juan Able',
            ])
            ->assertStatus(409);
        $this->assertSame('No Show', DB::table('allowances')->where('id', $allowanceId)->value('status'));
        $this->assertNull(DB::table('allowances')->where('id', $allowanceId)->value('representative_name'));
        $this->assertNull(DB::table('allowances')->where('id', $allowanceId)->value('claimed_at'));

        DB::table('allowances')->where('id', $allowanceId)->update(['status' => 'Not Yet Claimed']);
        $this->withSession([
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'admin_id' => $barangayAdminId,
            'account_source' => 'barangay_admin',
        ])
            ->post(route('barangay.allowances.claim_status', $allowanceId), [
                'status' => 'Claimed',
                'claimed_by_representative' => '1',
                'representative_name' => 'Juan Able',
            ])
            ->assertRedirect();
        $this->assertSame('Claimed', DB::table('allowances')->where('id', $allowanceId)->value('status'));
        $this->assertSame('Juan Able', DB::table('allowances')->where('id', $allowanceId)->value('representative_name'));
        $this->assertNotNull(DB::table('allowances')->where('id', $allowanceId)->value('claimed_at'));
        $log = DB::table('system_activity_logs')->where('action', 'pension_claim_recorded')->first();
        $this->assertNotNull($log, 'The claim is in the audit trail');
        $this->assertSame('1', (string) $log->target_id);
        $this->assertStringContainsString('by representative Juan Able', $log->description);
    }

    public function test_all_barangay_senior_report_groups_and_displays_barangay_names(): void
    {
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Alcantara'],
            ['id' => 2, 'name' => 'Bago'],
        ]);
        DB::table('seniors')->insert([
            [
                'id' => 1, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Zenaida', 'last_name' => 'Zulu',
                'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 2, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'last_name' => 'Able',
                'barangay_id' => 1, 'status' => 'Pending', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
            [
                'id' => 3, 'osca_id_no' => 'OSCA-003', 'first_name' => 'Mia', 'last_name' => 'Brown',
                'barangay_id' => 2, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
                'created_at' => now(), 'updated_at' => now(),
            ],
        ]);

        $view = app(\App\Http\Controllers\AdminPortalController::class)
            ->reportSeniors(Request::create('/admin/reports/seniors'));
        $data = $view->getData();

        $this->assertSame(['Alcantara', 'Bago'], $data['seniorsByBarangay']->keys()->all());
        $this->assertSame(['Able', 'Zulu'], $data['seniorsByBarangay']['Alcantara']->pluck('last_name')->all());
        $this->assertSame('Alcantara', $data['seniors']->first()->barangay_name);

        $filteredView = app(\App\Http\Controllers\AdminPortalController::class)
            ->reportSeniors(Request::create('/admin/reports/seniors', 'GET', ['barangay' => 'Bago']));
        $this->assertSame(['OSCA-003'], $filteredView->getData()['seniors']->pluck('osca_id_no')->all());
    }

    public function test_federation_president_receives_barangay_archive_reports_but_not_head_admin_access(): void
    {
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'federation',
            'full_name' => 'Federation President',
            'password' => Hash::make('password'),
            'role' => 'federation_president',
            'active' => 1,
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('seniors')->insert([
            'id' => 1,
            'osca_id_no' => 'OSCA-101',
            'first_name' => 'Lina',
            'last_name' => 'Cruz',
            'birthdate' => '1940-01-01',
            'barangay_id' => 1,
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('senior_archive_requests')->insert([
            'id' => 1,
            'senior_id' => 1,
            'barangay_id' => 1,
            'reason' => 'Transferred',
            'notes' => 'Lumipat sa ibang municipality',
            'status' => 'Pending',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('notifications')->insert([
            'recipient_type' => 'admin',
            'recipient_role' => 'federation_president',
            'recipient_id' => null,
            'type' => 'federation_update',
            'title' => 'New Barangay Update',
            'message' => 'A Barangay submitted a new report.',
            'link' => 'http://localhost/admin/federation/barangay-archive-reports',
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->get('http://localhost/admin/federation/dashboard')
            ->assertOk()
            ->assertSee('Federation Dashboard')
            ->assertSee('New Barangay Update')
            ->assertSee('data-osca-toast')
            ->assertSee('setTimeout(dismiss, 7000')
            ->assertSee('floatChatBtn')
            ->assertDontSee('href="http://localhost/admin/messages"');

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->get('http://localhost/admin/federation/barangay-archive-reports')
            ->assertOk()
            ->assertSee('Lina')
            ->assertSee('Transferred')
            ->assertSee('Lumipat sa ibang municipality');

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->post('http://localhost/admin/federation/barangay-archive-reports/1/forward')
            ->assertRedirect(route('admin.federation.archive_reports'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('senior_archive_requests', [
            'id' => 1,
            'status' => 'Pending',
            'federation_forwarded_by' => 1,
        ]);
        // Federation only marks the report as reviewed; the Encoder already got the Barangay's report, so no second notice.
        $this->assertDatabaseMissing('notifications', [
            'recipient_role' => 'encoder',
            'type' => 'federation_archive_report_forwarded',
        ]);

        Route::get('/test/federation-head-access', static fn () => response('allowed'))
            ->middleware('admin.role:head_admin');

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->get('http://localhost/test/federation-head-access')
            ->assertForbidden();

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->get('http://localhost/head_admin/archive-requests')
            ->assertForbidden();
    }

    public function test_federation_broadcast_notifies_barangays_without_changing_senior_records(): void
    {
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'federation',
            'full_name' => 'Federation President',
            'password' => Hash::make('password'),
            'role' => 'federation_president',
            'active' => 1,
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'San Roque']);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 10,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->post('http://localhost/admin/federation/broadcasts', [
                'recipient_scope' => 'all',
                'purpose' => 'meeting',
                'title' => 'Coordination Meeting',
                'message' => 'Please attend the meeting.',
            ])
            ->assertSessionHasErrors('event_date');

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->post('http://localhost/admin/federation/broadcasts', [
                'recipient_scope' => 'all',
                'purpose' => 'meeting',
                'title' => 'Coordination Meeting',
                'message' => 'Please attend the meeting.',
                'event_date' => now()->addDays(3)->toDateString(),
                'event_time' => '09:30',
                'venue' => 'OSCA Office',
            ])
            ->assertRedirect(route('admin.federation.broadcasts'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('federation_broadcasts', [
            'sent_by' => 1,
            'purpose' => 'meeting',
            'title' => 'Coordination Meeting',
            'venue' => 'OSCA Office',
            'recipient_count' => 1,
        ]);
        $this->assertStringContainsString(
            'Time: 9:30 AM',
            (string) DB::table('notifications')->where('type', 'federation_broadcast')->value('message')
        );
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 1,
            'type' => 'federation_broadcast',
            'title' => 'Coordination Meeting',
        ]);
        $this->assertDatabaseHas('federation_broadcast_recipients', [
            'broadcast_id' => 1,
            'barangay_id' => 1,
        ]);

        $notificationId = DB::table('notifications')
            ->where('recipient_barangay_id', 1)
            ->where('type', 'federation_broadcast')
            ->where('title', 'Coordination Meeting')
            ->value('id');
        $secondNotificationId = DB::table('notifications')->insertGetId([
            'recipient_type' => 'admin',
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 1,
            'type' => 'federation_broadcast',
            'title' => 'Second Coordination Meeting',
            'message' => 'A separate message.',
            'is_read' => 0,
            'created_at' => now(),
        ]);
        DB::table('barangays')->insert(['id' => 2, 'name' => 'Maligaya']);
        $otherBarangayNotificationId = DB::table('notifications')->insertGetId([
            'recipient_type' => 'admin',
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 2,
            'type' => 'federation_broadcast',
            'title' => 'Maligaya Coordination Meeting',
            'message' => 'A Barangay-specific message.',
            'is_read' => 0,
            'created_at' => now(),
        ]);

        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->get('http://localhost/barangay/broadcasts')
            ->assertOk()
            ->assertSee('Coordination Meeting')
            ->assertSee('Second Coordination Meeting')
            ->assertSee('Unread')
            ->assertSee('Mark read');
        $this->assertDatabaseHas('notifications', ['id' => $notificationId, 'is_read' => 0]);
        $this->assertDatabaseHas('notifications', ['id' => $secondNotificationId, 'is_read' => 0]);

        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post("http://localhost/barangay/broadcasts/notifications/{$notificationId}/read")
            ->assertRedirect(route('barangay.broadcasts'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('notifications', ['id' => $notificationId, 'is_read' => 1]);
        $this->assertDatabaseHas('notifications', ['id' => $secondNotificationId, 'is_read' => 0]);

        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post("http://localhost/barangay/broadcasts/notifications/{$notificationId}/read")
            ->assertRedirect(route('barangay.broadcasts'));
        $this->assertDatabaseHas('notifications', ['id' => $secondNotificationId, 'is_read' => 0]);
        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post('http://localhost/barangay/broadcasts/notifications/999999/read')
            ->assertNotFound();
        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post("http://localhost/barangay/broadcasts/notifications/{$otherBarangayNotificationId}/read")
            ->assertNotFound();
        $this->withSession(['admin_id' => 1, 'account_source' => 'admins', 'role' => 'federation_president'])
            ->post("http://localhost/barangay/broadcasts/notifications/{$notificationId}/read")
            ->assertForbidden();

        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post('http://localhost/barangay/broadcasts/1/acknowledge')
            ->assertRedirect(route('barangay.broadcasts'))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('federation_broadcast_recipients', [
            'broadcast_id' => 1,
            'barangay_id' => 1,
        ]);
        $this->assertNotNull(DB::table('federation_broadcast_recipients')
            ->where('broadcast_id', 1)
            ->where('barangay_id', 1)
            ->value('acknowledged_at'));

        $this->withSession(['admin_id' => 1, 'account_source' => 'admins', 'role' => 'federation_president'])
            ->get('http://localhost/admin/federation/broadcasts')
            ->assertOk()
            ->assertSee('1 acknowledged')
            ->assertSee('San Roque');
        $this->assertSame(0, DB::table('seniors')->count());

        DB::table('barangay_admin_accounts')->where('id', 10)->update(['barangay_id' => 2]);
        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post("http://localhost/barangay/broadcasts/notifications/{$secondNotificationId}/read")
            ->assertNotFound();
        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->post("http://localhost/barangay/broadcasts/notifications/{$otherBarangayNotificationId}/read")
            ->assertRedirect(route('barangay.broadcasts'));
        $this->assertDatabaseHas('notifications', ['id' => $otherBarangayNotificationId, 'is_read' => 1]);
    }

    public function test_federation_can_only_view_published_announcements_and_events(): void
    {
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'federation',
            'full_name' => 'Federation President',
            'password' => Hash::make('password'),
            'role' => 'federation_president',
            'active' => 1,
        ]);
        DB::table('announcements')->insert([
            ['title' => 'Published Notice', 'category' => 'General', 'date' => today(), 'time' => '09:00:00', 'purpose' => 'Read-only notice', 'description' => 'Current information', 'place' => 'OSCA', 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Pending Notice', 'category' => 'General', 'date' => today(), 'time' => '09:00:00', 'purpose' => 'Not yet public', 'description' => null, 'place' => 'OSCA', 'approval_status' => 'pending', 'archived' => 0],
        ]);
        DB::table('events')->insert([
            ['title' => 'Published Event', 'category' => 'Meeting', 'date' => today(), 'time' => '10:00:00', 'description' => 'Read-only event', 'location' => 'Hall', 'venue' => 'Hall', 'target_audience' => 'Barangays', 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Pending Event', 'category' => 'Meeting', 'date' => today(), 'time' => '10:00:00', 'description' => 'Not yet public', 'location' => 'Hall', 'venue' => 'Hall', 'target_audience' => 'Barangays', 'approval_status' => 'pending', 'archived' => 0],
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'San Roque']);

        $federationSession = ['admin_id' => 1, 'role' => 'federation_president'];

        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/announcements')
            ->assertOk()
            ->assertSee('Published Notice')
            ->assertDontSee('Pending Notice');

        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/events')
            ->assertOk()
            ->assertSee('Published Event')
            ->assertSee('All Barangays (no specific Barangay assignment)')
            ->assertDontSee('Pending Event');
    }

    public function test_federation_events_page_opens_when_events_have_no_time_or_venue_columns(): void
    {
        // The live events table has a date only (no time, location or venue columns).
        Schema::table('events', fn (Blueprint $table) => $table->dropColumn(['time', 'location', 'venue']));
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'federation',
            'full_name' => 'Federation President',
            'password' => Hash::make('password'),
            'role' => 'federation_president',
            'active' => 1,
        ]);
        DB::table('events')->insert([
            'title' => 'Wellness Day', 'category' => 'Health', 'date' => today(), 'description' => 'Free check-up',
            'target_audience' => 'Panglahatan', 'approval_status' => 'approved', 'archived' => 0,
        ]);

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->get('http://localhost/admin/federation/events')
            ->assertOk()
            ->assertSee('Wellness Day')
            ->assertSee('Forward to Barangays');
    }

    public function test_head_event_summary_cards_filter_incoming_today_and_archived_events(): void
    {
        DB::table('events')->insert([
            ['title' => 'Incoming event', 'category' => 'assembly', 'date' => today()->addDay(), 'time' => '10:00:00', 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Today event', 'category' => 'assembly', 'date' => today(), 'time' => '10:00:00', 'approval_status' => 'approved', 'archived' => 0],
            ['title' => 'Archived event', 'category' => 'assembly', 'date' => today()->subDay(), 'time' => '10:00:00', 'approval_status' => 'approved', 'archived' => 1],
        ]);

        $incoming = app(\App\Http\Controllers\AdminPortalController::class)->events(
            Request::create('/head_admin/events', 'GET', ['period' => 'incoming'])
        );
        $todayEvents = app(\App\Http\Controllers\AdminPortalController::class)->events(
            Request::create('/head_admin/events', 'GET', ['period' => 'today'])
        );
        $archived = app(\App\Http\Controllers\AdminPortalController::class)->events(
            Request::create('/head_admin/events', 'GET', ['archived' => 1])
        );

        $this->assertSame(1, $incoming->getData()['stats']['upcoming']);
        $this->assertSame(['Incoming event'], $incoming->getData()['events']->getCollection()->pluck('title')->all());
        $this->assertSame(1, $todayEvents->getData()['stats']['today']);
        $this->assertSame(['Today event'], $todayEvents->getData()['events']->getCollection()->pluck('title')->all());
        $this->assertSame(1, $archived->getData()['stats']['archived']);
        $this->assertSame(['Archived event'], $archived->getData()['events']->getCollection()->pluck('title')->all());
    }

    public function test_head_admin_can_create_an_event_from_the_events_page(): void
    {
        Schema::table('events', function (Blueprint $table) {
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
        });
        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'head',
            'full_name' => 'Head Admin',
            'password' => Hash::make('secret'),
            'role' => 'head_admin',
            'active' => 1,
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bansud Proper']);
        $session = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'head_admin'];

        $this->withSession($session)
            ->get(route('admin.head.events'))
            ->assertOk()
            ->assertSee('class="dh-stats is-three"', false)
            ->assertSee(route('admin.head.events.create'))
            ->assertSee('Add Program / Event');

        $this->withSession($session)
            ->get(route('admin.head.events.create'))
            ->assertOk()
            ->assertSee('action="' . route('admin.head.events.store') . '"', false);

        $this->withSession($session)
            ->post(route('admin.head.events.store'), [
                'title' => 'Senior Citizens Assembly',
                'category' => 'assembly',
                'date' => today()->addDay()->toDateString(),
                'description' => 'Monthly gathering',
                'target_audience' => ['Officers'],
                'barangay_ids' => [1],
            ])
            ->assertRedirect(route('admin.head.events'))
            ->assertSessionHas('success', 'Event created.');

        $this->assertDatabaseHas('events', [
            'title' => 'Senior Citizens Assembly',
            'approval_status' => 'approved',
            'reviewed_by' => 1,
        ]);
        $this->assertDatabaseHas('event_barangays', ['event_id' => 1, 'barangay_id' => 1]);
    }

    public function test_barangay_announcements_are_limited_to_their_barangay_scope(): void
    {
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'San Roque'],
            ['id' => 2, 'name' => 'Maligaya'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 10,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('announcements')->insert([
            ['title' => 'Global Notice', 'audience' => 'Seniors', 'barangay_ids' => null, 'barangay_id' => null, 'date' => today(), 'approval_status' => 'approved', 'archived' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'San Roque Notice', 'audience' => 'Seniors', 'barangay_ids' => json_encode([1]), 'barangay_id' => null, 'date' => today(), 'approval_status' => 'approved', 'archived' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Maligaya Notice', 'audience' => 'Seniors', 'barangay_ids' => json_encode([2]), 'barangay_id' => null, 'date' => today(), 'approval_status' => 'approved', 'archived' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['title' => 'Legacy San Roque Notice', 'audience' => 'Seniors', 'barangay_ids' => null, 'barangay_id' => 1, 'date' => today(), 'approval_status' => 'approved', 'archived' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withSession([
            'admin_id' => 10,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->get('http://localhost/barangay/announcements')
            ->assertOk()
            ->assertSee('Global Notice')
            ->assertSee('San Roque Notice')
            ->assertSee('Legacy San Roque Notice')
            ->assertDontSee('Maligaya Notice');
    }

    public function test_federation_forwards_events_and_barangay_admin_records_local_attendance(): void
    {
        $this->assertFalse(Route::has('staff.attendance.present'));
        $this->assertFalse(Route::has('staff.attendance.absent'));

        DB::table('admins')->insert([
            'id' => 1,
            'username' => 'federation',
            'full_name' => 'Federation President',
            'password' => Hash::make('password'),
            'role' => 'federation_president',
            'active' => 1,
        ]);
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'San Roque'],
            ['id' => 2, 'name' => 'Maligaya'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 10, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'archived_at' => null],
            ['id' => 20, 'barangay_id' => 2, 'role' => 'barangay_admin', 'status' => 'Active', 'archived_at' => null],
        ]);
        DB::table('events')->insert([
            'id' => 1,
            'title' => 'Barangay Assembly',
            'category' => 'assembly',
            'date' => today()->toDateString(),
            'time' => '00:00:00',
            'description' => 'Assembly for seniors',
            'location' => 'Barangay Hall',
            'venue' => 'Barangay Hall',
            'target_audience' => 'Seniors',
            'approval_status' => 'approved',
            'archived' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('event_barangays')->insert([
            'event_id' => 1,
            'barangay_id' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'first_name' => 'Ben', 'last_name' => 'Cruz', 'barangay_id' => 1, 'status' => 'Pending', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'first_name' => 'Cara', 'last_name' => 'Reyes', 'barangay_id' => 2, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->get('http://localhost/barangay/events')
            ->assertOk()
            ->assertDontSee('Barangay Assembly');

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->get('http://localhost/admin/federation/events')
            ->assertOk()
            ->assertSee('San Roque')
            ->assertDontSee('All Barangays (no specific Barangay assignment)');

        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->post('http://localhost/admin/federation/events/1/forward')
            ->assertRedirect(route('admin.federation.events'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('events', ['id' => 1, 'federation_forwarded_by' => 1]);
        $this->assertDatabaseHas('event_participants', ['event_id' => 1, 'senior_id' => 1, 'status' => 'Registered']);
        $this->assertDatabaseMissing('event_participants', ['event_id' => 1, 'senior_id' => 2]);
        $this->assertDatabaseMissing('event_participants', ['event_id' => 1, 'senior_id' => 3]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 1,
            'type' => 'federation_event_forwarded',
        ]);

        DB::table('seniors')->insert([
            ['id' => 4, 'first_name' => 'Dina', 'last_name' => 'Garcia', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 5, 'first_name' => 'Emil', 'last_name' => 'Lopez', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 6, 'first_name' => 'Faye', 'last_name' => 'Perez', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 0, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 7, 'first_name' => 'Gino', 'last_name' => 'Ramos', 'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 1, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->get('http://localhost/barangay/events/1/attendance')
            ->assertOk()
            ->assertSee('<h5 class="fw-bold mb-0">Attendance Summary</h5>', false)
            ->assertSee('Sync eligible seniors')
            ->assertSee('Ana')
            ->assertDontSee('Cruz') // Ben Cruz ("Ben" alone also matches "Benefits" in the menu)
            ->assertDontSee('Cara')
            ->assertDontSee('Dina');
        $this->assertSame(1, DB::table('event_participants')->where('event_id', 1)->count());

        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->post('http://localhost/barangay/events/1/attendance/sync')
            ->assertRedirect(route('barangay.events.attendance', 1))
            ->assertSessionHas('success');
        $this->assertDatabaseHas('event_participants', ['event_id' => 1, 'senior_id' => 4, 'status' => 'Registered']);
        $this->assertDatabaseHas('event_participants', ['event_id' => 1, 'senior_id' => 5, 'status' => 'Registered']);
        $this->assertDatabaseMissing('event_participants', ['event_id' => 1, 'senior_id' => 2]);
        $this->assertDatabaseMissing('event_participants', ['event_id' => 1, 'senior_id' => 3]);
        $this->assertDatabaseMissing('event_participants', ['event_id' => 1, 'senior_id' => 6]);
        $this->assertDatabaseMissing('event_participants', ['event_id' => 1, 'senior_id' => 7]);
        $this->assertSame(3, DB::table('event_participants')->where('event_id', 1)->count());
        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->post('http://localhost/barangay/events/1/attendance/sync')
            ->assertRedirect(route('barangay.events.attendance', 1));
        $this->assertSame(3, DB::table('event_participants')->where('event_id', 1)->count());

        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->post('http://localhost/barangay/events/999999/attendance/sync')
            ->assertNotFound();
        $this->withSession(['admin_id' => 1, 'role' => 'federation_president'])
            ->post('http://localhost/barangay/events/1/attendance/sync')
            ->assertForbidden();

        $participantId = DB::table('event_participants')->where('event_id', 1)->where('senior_id', 1)->value('id');
        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->post("http://localhost/barangay/events/1/attendance/{$participantId}/present")
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertDatabaseHas('event_participants', [
            'id' => $participantId,
            'status' => 'Present',
        ]);

        $this->withSession(['admin_id' => 20, 'role' => 'barangay_admin', 'barangay_id' => 2])
            ->get('http://localhost/barangay/events/1/attendance')
            ->assertForbidden();
        $this->withSession(['admin_id' => 20, 'role' => 'barangay_admin', 'barangay_id' => 2])
            ->post('http://localhost/barangay/events/1/attendance/sync')
            ->assertForbidden();

        DB::table('barangay_admin_accounts')->where('id', 10)->update(['barangay_id' => 2]);
        $this->withSession(['admin_id' => 10, 'role' => 'barangay_admin', 'barangay_id' => 1])
            ->post('http://localhost/barangay/events/1/attendance/sync')
            ->assertForbidden();
    }

    public function test_barangay_archive_submission_notifies_federation_without_encoder_decision(): void
    {
        DB::table('barangay_admin_accounts')->insert([
            'id' => 1,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('seniors')->insert([
            'id' => 1,
            'osca_id_no' => 'OSCA-202',
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'birthdate' => '1940-01-01',
            'barangay_id' => 1,
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::dropIfExists('senior_documents');
        Schema::create('senior_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->timestamp('uploaded_at')->nullable();
        });
        \Illuminate\Support\Facades\Storage::fake('senior_files');
        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
            'barangay_name' => 'Bato',
        ])->post('http://localhost/barangay/seniors/archive-requests', [
            'senior_ids' => [1],
            'reason' => 'Transferred',
            'notes' => 'Lumipat sa ibang municipality',
            'event_date' => '2026-10-01',
            'proof' => \Illuminate\Http\UploadedFile::fake()->create('transfer.jpg', 40, 'image/jpeg'),
        ])->assertSessionHas('success');

        // The photo of the document is kept with the report and in the senior's records.
        $proofPath = DB::table('senior_archive_requests')->value('proof_document_path');
        $this->assertNotNull($proofPath);
        \Illuminate\Support\Facades\Storage::disk('senior_files')->assertExists($proofPath);
        $this->assertDatabaseHas('senior_documents', ['senior_id' => 1, 'doc_type' => 'Transfer Document', 'file_path' => $proofPath]);

        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'barangay_archive_report',
        ]);
        $this->assertDatabaseMissing('notifications', [
            'recipient_role' => 'encoder',
            'type' => 'archive_request',
        ]);
        $this->assertDatabaseHas('senior_archive_requests', [
            'senior_id' => 1,
            'request_type' => 'archive',
            'reason' => 'Transferred',
            'status' => 'Pending',
        ]);
    }

    public function test_encoder_implements_barangay_archive_and_restore_reports_and_head_only_monitors(): void
    {
        DB::table('admins')->insert([
            'id' => 10,
            'username' => 'encoder',
            'full_name' => 'OSCA Encoder',
            'password' => Hash::make('password'),
            'role' => 'encoder',
            'active' => 1,
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 20,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            [
                'id' => 1,
                'osca_id_no' => 'OSCA-301',
                'first_name' => 'Ana',
                'last_name' => 'Santos',
                'birthdate' => '1940-01-01',
                'barangay_id' => 1,
                'status' => 'Approved',
                'active' => 1,
                'is_validated' => 1,
                'is_deceased' => 0,
                'deactivation_reason' => null,
                'deactivated_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'osca_id_no' => 'OSCA-302',
                'first_name' => 'Nora',
                'last_name' => 'Reyes',
                'birthdate' => '1942-01-01',
                'barangay_id' => 1,
                'status' => 'Deceased',
                'active' => 0,
                'is_validated' => 1,
                'is_deceased' => 1,
                'deactivation_reason' => 'Deceased',
                'deactivated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 3,
                'osca_id_no' => 'OSCA-303',
                'first_name' => 'Rosa',
                'last_name' => 'Garcia',
                'birthdate' => '1945-01-01',
                'barangay_id' => 1,
                'status' => 'Approved',
                'active' => 1,
                'is_validated' => 1,
                'is_deceased' => 0,
                'deactivation_reason' => null,
                'deactivated_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
        DB::table('senior_archive_requests')->insert([
            [
                'id' => 1,
                'senior_id' => 1,
                'request_type' => 'archive',
                'barangay_id' => 1,
                'reason' => 'Deceased',
                'status' => 'Pending',
                'federation_forwarded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 2,
                'senior_id' => 2,
                'request_type' => 'restore',
                'barangay_id' => 1,
                'reason' => 'Restore',
                'status' => 'Pending',
                'federation_forwarded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'id' => 6,
                'senior_id' => 3,
                'request_type' => 'archive',
                'barangay_id' => 1,
                'reason' => 'Transferred',
                'status' => 'Pending',
                'federation_forwarded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $encoder = ['admin_id' => 10, 'account_source' => 'admins', 'role' => 'encoder'];
        $this->withSession($encoder)
            ->get('http://localhost/admin/encoder/archive-requests')
            ->assertOk()
            ->assertSee('Barangay Reports')
            ->assertSee('Santos, Ana')
            ->assertSee('Implement');

        $this->withSession($encoder)
            ->post('http://localhost/admin/encoder/archive-requests/1/approve')
            ->assertRedirect(route('admin.encoder.archive_requests'));
        $this->withSession($encoder)
            ->post('http://localhost/admin/encoder/archive-requests/2/approve')
            ->assertRedirect(route('admin.encoder.archive_requests'));
        $this->withSession($encoder)
            ->post('http://localhost/admin/encoder/archive-requests/6/reject', ['review_notes' => 'Please verify the transfer document.'])
            ->assertRedirect(route('admin.encoder.archive_requests'));

        $this->assertDatabaseHas('seniors', [
            'id' => 1,
            'active' => 0,
            'is_deceased' => 1,
            'status' => 'Approved', // the status enum has no "Deceased"; is_deceased records it
        ]);
        $this->assertDatabaseHas('seniors', [
            'id' => 2,
            'active' => 1,
            'is_deceased' => 0,
            'status' => 'Approved',
            'deactivation_reason' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 1,
            'type' => 'senior_archive_request_decided',
            'title' => 'Archive / Restore Request Rejected',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'senior_archive_request_decided',
        ]);
        $this->assertTrue(DB::table('notifications')
            ->where('recipient_role', 'federation_president')
            ->where('type', 'senior_archive_request_decided')
            ->where('message', 'like', '%Please verify the transfer document.%')
            ->exists());
        $this->withSession([
            'admin_id' => 20,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
        ])->get('http://localhost/barangay/seniors/archive-requests')
            ->assertOk()
            ->assertSee('Request History')
            ->assertSee('Approved')
            ->assertSee('Rejected')
            ->assertSee('Please verify the transfer document.');
        $this->assertDatabaseHas('senior_archive_requests', [
            'id' => 1,
            'status' => 'Approved',
            'reviewed_by' => 10,
        ]);

        DB::table('senior_archive_requests')->insert([
            ['id' => 3, 'senior_id' => 1, 'request_type' => 'archive', 'barangay_id' => 1, 'reason' => 'Transferred', 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'senior_id' => 2, 'request_type' => 'archive', 'barangay_id' => 1, 'reason' => 'Transferred', 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()],
        ]);
        // Senior 1 is already archived: the report cannot be applied twice.
        $this->withSession($encoder)
            ->post('http://localhost/admin/encoder/archive-requests/3/approve')
            ->assertStatus(409);
        $this->assertDatabaseHas('senior_archive_requests', ['id' => 3, 'status' => 'Pending']);
        // No Federation review needed before the Encoder decides.
        $this->withSession($encoder)
            ->post('http://localhost/admin/encoder/archive-requests/4/reject', ['review_notes' => 'Report details need correction.'])
            ->assertRedirect(route('admin.encoder.archive_requests'));
        $this->assertDatabaseHas('senior_archive_requests', [
            'id' => 4,
            'status' => 'Rejected',
            'reviewed_by' => 10,
            'review_notes' => 'Report details need correction.',
        ]);

        // The Head Admin can still see every report, but only to monitor.
        DB::table('admins')->insert(['id' => 11, 'username' => 'head', 'full_name' => 'OSCA Head', 'password' => Hash::make('password'), 'role' => 'head_admin', 'active' => 1]);
        $this->withSession(['admin_id' => 11, 'account_source' => 'admins', 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/archive-requests')
            ->assertOk()
            ->assertSee('Santos, Ana')
            ->assertDontSee('archive-requests/3/approve');
        $this->withSession(['admin_id' => 11, 'account_source' => 'admins', 'role' => 'head_admin'])
            ->post('http://localhost/admin/encoder/archive-requests/3/approve')
            ->assertForbidden();
        $this->assertDatabaseHas('seniors', ['id' => 2, 'active' => 1, 'status' => 'Approved']);
    }

    public function test_barangay_restore_request_is_not_applied_until_the_encoder_implements_it(): void
    {
        DB::table('admins')->insert([
            [
                'id' => 2,
                'username' => 'federation',
                'full_name' => 'Federation President',
                'password' => Hash::make('password'),
                'role' => 'federation_president',
                'active' => 1,
            ],
            [
                'id' => 3,
                'username' => 'encoder',
                'full_name' => 'OSCA Encoder',
                'password' => Hash::make('password'),
                'role' => 'encoder',
                'active' => 1,
            ],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 1,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('seniors')->insert([
            'id' => 1,
            'osca_id_no' => 'OSCA-401',
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'birthdate' => '1942-01-01',
            'barangay_id' => 1,
            'status' => 'Deceased',
            'active' => 0,
            'is_validated' => 1,
            'is_deceased' => 1,
            'deactivation_reason' => 'Deceased',
            'deactivated_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession([
            'admin_id' => 1,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
            'barangay_name' => 'Bato',
        ])->post('http://localhost/barangay/seniors/1/restore')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('senior_archive_requests', [
            'senior_id' => 1,
            'request_type' => 'restore',
            'status' => 'Pending',
        ]);
        $this->assertDatabaseHas('seniors', ['id' => 1, 'active' => 0, 'is_deceased' => 1]);

        $this->withSession(['admin_id' => 2, 'account_source' => 'admins', 'role' => 'federation_president'])
            ->post('http://localhost/admin/federation/barangay-archive-reports/1/forward')
            ->assertRedirect(route('admin.federation.archive_reports'));

        $this->withSession(['admin_id' => 3, 'account_source' => 'admins', 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/archive-requests/1/approve')
            ->assertRedirect(route('admin.encoder.archive_requests'));

        $this->assertDatabaseHas('seniors', [
            'id' => 1,
            'active' => 1,
            'is_deceased' => 0,
            'status' => 'Approved',
            'deactivation_reason' => null,
        ]);
    }

    public function test_barangay_validation_notifies_leadership_and_tracks_id_through_pickup(): void
    {
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Bato'],
            ['id' => 2, 'name' => 'Poblacion'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 5, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active'],
            ['id' => 8, 'barangay_id' => 2, 'role' => 'barangay_admin', 'status' => 'Active'],
        ]);
        if (!Schema::hasColumn('seniors', 'gender')) {
            Schema::table('seniors', fn (Blueprint $table) => $table->string('gender')->nullable());
        }
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'birthdate' => '1940-01-01',
            'gender' => 'Female',
            'barangay_id' => 1,
            'status' => 'Pending',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $barangaySession = [
            'admin_id' => 5,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
            'barangay_name' => 'Bato',
        ];
        $this->withSession($barangaySession)
            ->post('http://localhost/barangay/seniors/1/status', ['status' => 'Interview'])
            ->assertSessionHas('success');

        $this->withSession($barangaySession)
            ->post('http://localhost/barangay/seniors/1/status', [
                'status' => 'Approved',
                'remarks' => 'Interview completed; documents verified.',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('seniors', [
            'id' => 1,
            'status' => 'Approved',
            'is_validated' => 1,
            'has_osca_id' => 0,
            'osca_id_no' => null,
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'head_admin',
            'type' => 'senior_ready_for_id',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'senior_registration_approved',
        ]);
        $this->assertDatabaseHas('senior_status_logs', [
            'senior_id' => 1,
            'new_status' => 'Approved',
            'reason' => 'Interview completed; documents verified.',
        ]);

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => Hash::make('password'), 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => Hash::make('password'), 'role' => 'federation_president', 'active' => 1],
        ]);

        $headSession = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'head_admin'];
        DB::table('seniors')->insert([
            'id' => 2,
            'first_name' => 'Lina',
            'last_name' => 'Santos',
            'birthdate' => '1941-01-01',
            'barangay_id' => 1,
            'status' => 'Approved',
            'is_validated' => 0,
            'has_osca_id' => 0,
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->withSession($headSession)
            ->get('http://localhost/head_admin/senior-id-issuance')
            ->assertOk()
            ->assertSee('Issue OSCA IDs')
            ->assertDontSee('Lina');

        $this->withSession(['admin_id' => 2, 'account_source' => 'admins', 'role' => 'federation_president'])
            ->post('http://localhost/head_admin/seniors/1/issue-id')
            ->assertForbidden();

        $this->withSession($headSession)
            ->post('http://localhost/head_admin/seniors/2/issue-id')
            ->assertUnprocessable();

        $this->assertDatabaseMissing('senior_id_handoffs', ['senior_id' => 2]);

        $this->withSession($headSession)
            ->post('http://localhost/head_admin/seniors/1/issue-id')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('seniors', [
            'id' => 1,
            'has_osca_id' => 1,
            'osca_id_no' => '1',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'senior_id_issued',
        ]);
        $this->withSession($headSession)
            ->get('http://localhost/head_admin/senior-id-issuance')
            ->assertOk()
            ->assertSee('Generated IDs: mark ready for pickup')
            ->assertSee('Mark Ready for Pickup');

        $federationSession = ['admin_id' => 2, 'account_source' => 'admins', 'role' => 'federation_president'];
        $this->withSession($federationSession)
            ->get('http://localhost/admin/federation/senior-id-handoffs')
            ->assertOk()
            ->assertSee('OSCA ID Generation and Pickup Status');

        $this->withSession($headSession)
            ->post('http://localhost/head_admin/seniors/1/id-ready-for-pickup')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'barangay_admin',
            'recipient_barangay_id' => 1,
            'type' => 'senior_id_ready',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_type' => 'senior',
            'recipient_id' => 1,
            'type' => 'osca_id_ready',
        ]);
        $barangayNotificationId = DB::table('notifications')
            ->where('type', 'senior_id_ready')
            ->value('id');
        $this->withSession([
            'admin_id' => 8,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 2,
        ])->get("http://localhost/admin/notifications/{$barangayNotificationId}/open")
            ->assertNotFound();
        $this->assertDatabaseHas('notifications', [
            'id' => $barangayNotificationId,
            'is_read' => 0,
        ]);

        $this->withSession($barangaySession)
            ->get('http://localhost/barangay/id-notifications')
            ->assertOk()
            ->assertSee('IDs Ready for Pickup')
            ->assertSee('Mark Collected');

        $this->withSession($barangaySession)
            ->post('http://localhost/barangay/seniors/1/mark-id-collected')
            ->assertSessionHas('success');

        $this->assertDatabaseHas('notifications', [
            'recipient_type' => 'senior',
            'recipient_id' => 1,
            'type' => 'osca_id_collected',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'senior_id_collected',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'head_admin',
            'type' => 'senior_id_collected',
        ]);
        $this->assertNotNull(DB::table('senior_id_handoffs')->where('senior_id', 1)->value('id_ready_at'));
        $this->assertNotNull(DB::table('senior_id_handoffs')->where('senior_id', 1)->value('collected_at'));
    }

    public function test_only_new_and_transfer_seniors_wait_for_an_id_and_the_head_can_issue_and_release_many_at_once(): void
    {
        if (!Schema::hasColumn('seniors', 'registration_type')) {
            Schema::table('seniors', fn (Blueprint $table) => $table->string('registration_type')->nullable());
        }
        DB::table('admins')->insert(['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => 'x', 'role' => 'head_admin', 'active' => 1]);
        $senior = fn (int $id, string $first, ?string $type) => [
            'id' => $id, 'first_name' => $first, 'last_name' => 'Cruz', 'birthdate' => '1950-01-01', 'barangay_id' => 1,
            'status' => 'Approved', 'is_validated' => 1, 'has_osca_id' => 0, 'active' => 1, 'is_deceased' => 0,
            'registration_type' => $type, 'created_at' => now(), 'updated_at' => now(),
        ];
        DB::table('seniors')->insert([
            $senior(11, 'Nena', 'new'),
            $senior(12, 'Toni', 'transfer'),
            $senior(13, 'Imelda', 'import'),
        ]);
        // OSCA IDs already on record: the highest number-only one is 5678 (older IDs with letters are not counted).
        DB::table('seniors')->insert([
            ['id' => 14, 'first_name' => 'Ana', 'last_name' => 'Old', 'birthdate' => '1940-01-01', 'barangay_id' => 1, 'status' => 'Approved',
                'is_validated' => 1, 'has_osca_id' => 1, 'osca_id_no' => '5678', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 15, 'first_name' => 'Ben', 'last_name' => 'Old', 'birthdate' => '1940-01-01', 'barangay_id' => 1, 'status' => 'Approved',
                'is_validated' => 1, 'has_osca_id' => 1, 'osca_id_no' => '999', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 16, 'first_name' => 'Cora', 'last_name' => 'Old', 'birthdate' => '1940-01-01', 'barangay_id' => 1, 'status' => 'Approved',
                'is_validated' => 1, 'has_osca_id' => 1, 'osca_id_no' => 'OSCA-99999', 'active' => 1, 'is_deceased' => 0, 'created_at' => now(), 'updated_at' => now()],
        ]);
        $head = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'head_admin'];

        $this->withSession($head)->get('http://localhost/head_admin/senior-id-issuance')
            ->assertOk()->assertSee('Nena')->assertSee('Toni')->assertSee('Transfer')->assertDontSee('Imelda');

        $this->withSession($head)->post(route('admin.head.seniors.issue_ids'), ['senior_ids' => [11, 12, 13]])
            ->assertSessionHas('success', fn ($message) => str_contains($message, '2 OSCA ID(s) generated') && str_contains($message, '1 senior(s) were skipped'));
        // The next numbers after the highest on record, one after the other.
        $this->assertEqualsCanonicalizing(['5679', '5680'], DB::table('seniors')->whereIn('id', [11, 12])->pluck('osca_id_no')->all());
        $this->assertDatabaseMissing('senior_id_handoffs', ['senior_id' => 13]);
        $this->assertSame(1, DB::table('notifications')->where('type', 'senior_id_issued')->count());

        $this->withSession($head)->post(route('admin.head.seniors.ids_ready'), ['senior_ids' => [11, 12]])
            ->assertSessionHas('success', fn ($message) => str_contains($message, '2 OSCA ID(s) marked ready'));
        $this->assertSame(2, DB::table('notifications')->where('recipient_type', 'senior')->where('type', 'osca_id_ready')->count());
        $this->assertSame(0, DB::table('senior_id_handoffs')->whereNull('id_ready_at')->count());
    }

    public function test_barangay_rejection_requires_remarks_and_appears_in_head_and_federation_activity(): void
    {
        Schema::create('senior_illnesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('illness_name')->nullable();
            $table->string('treatment_status')->nullable();
            $table->boolean('contagious_if_untreated')->default(false);
            $table->text('contagious_note')->nullable();
        });
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'password' => Hash::make('password'), 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => Hash::make('password'), 'role' => 'federation_president', 'active' => 1],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 5,
            'barangay_id' => 1,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Rosa',
            'last_name' => 'Dela Cruz',
            'barangay_id' => 1,
            'status' => 'Interview',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $barangaySession = [
            'admin_id' => 5,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 1,
            'barangay_name' => 'Bato',
        ];
        $this->withSession($barangaySession)
            ->post('http://localhost/barangay/seniors/1/status', ['status' => 'Rejected'])
            ->assertSessionHasErrors('remarks');

        $this->withSession($barangaySession)
            ->post('http://localhost/barangay/seniors/1/status', [
                'status' => 'Rejected',
                'remarks' => 'Proof of age is incomplete.',
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('senior_status_logs', [
            'senior_id' => 1,
            'new_status' => 'Rejected',
            'reason' => 'Proof of age is incomplete.',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'head_admin',
            'type' => 'senior_registration_rejected',
        ]);
        $this->assertDatabaseHas('notifications', [
            'recipient_role' => 'federation_president',
            'type' => 'senior_registration_rejected',
        ]);

        $this->withSession(['admin_id' => 1, 'account_source' => 'admins', 'role' => 'head_admin'])
            ->get('http://localhost/head_admin/dashboard')
            ->assertOk()
            ->assertSee('Recent Registration Activities')
            ->assertSee('Proof of age is incomplete.');
        $this->withSession(['admin_id' => 2, 'account_source' => 'admins', 'role' => 'federation_president'])
            ->get('http://localhost/admin/federation/dashboard')
            ->assertOk()
            ->assertSee('Recent Registration Activities')
            ->assertSee('Proof of age is incomplete.');
    }

    public function test_encoder_cannot_change_registration_status(): void
    {
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'birthdate' => '1940-01-01',
            'barangay_id' => 1,
            'status' => 'Pending',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_id' => 3, 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/senior_management/update-status/1', ['status' => 'Interview'])
            ->assertNotFound();

        $this->assertDatabaseHas('seniors', ['id' => 1, 'status' => 'Pending']);
    }

    public function test_encoder_record_corrections_cannot_approve_or_assign_ids(): void
    {
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        Schema::table('seniors', function (Blueprint $table) {
            $table->string('birthplace')->nullable();
            $table->string('gender')->nullable();
            $table->string('civil_status')->nullable();
            $table->string('spouse_name')->nullable();
            $table->string('education_level')->nullable();
            $table->string('annual_income')->nullable();
            $table->string('phone')->nullable();
            $table->string('ip_status')->nullable();
            $table->string('social_pensioner')->nullable();
            $table->string('sss_gsis_pvao')->nullable();
            $table->boolean('is_pwd')->nullable();
            $table->string('remarks')->nullable();
            $table->unsignedTinyInteger('age')->nullable();
        });
        DB::table('admins')->insert([
            'id' => 3,
            'username' => 'encoder',
            'full_name' => 'Encoder',
            'password' => Hash::make('password'),
            'role' => 'encoder',
            'active' => 1,
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'middle_name' => 'A',
            'birthdate' => '1940-01-01',
            'birthplace' => 'Bansud',
            'gender' => 'Female',
            'civil_status' => 'Widowed',
            'barangay_id' => 1,
            'status' => 'Pending',
            'has_osca_id' => 0,
            'osca_id_no' => null,
            'is_validated' => 0,
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_id' => 3, 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/senior_management/edit-pending/1', [
                'first_name' => 'Nora Updated',
                'last_name' => 'Reyes',
                'middle_name' => 'A',
                'birthdate' => '1940-01-01',
                'birthplace' => 'Bansud',
                'gender' => 'Female',
                'civil_status' => 'Widowed',
                'barangay_id' => 1,
                'status' => 'Approved',
                'is_validated' => 1,
                'has_osca_id' => 1,
                'osca_id_no' => '999999',
                'active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('seniors', [
            'id' => 1,
            'first_name' => 'Nora Updated',
            'status' => 'Pending',
            'is_validated' => 0,
            'has_osca_id' => 0,
            'osca_id_no' => null,
        ]);

        $this->withSession(['admin_id' => 3, 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/senior_management/senior/1/activate')
            ->assertNotFound();
        $this->assertDatabaseHas('seniors', ['id' => 1, 'status' => 'Pending']);
    }

    public function test_barangay_can_only_interview_seniors_assigned_to_its_own_barangay(): void
    {
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Bato'],
            ['id' => 2, 'name' => 'Poblacion'],
        ]);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 8,
            'barangay_id' => 2,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'birthdate' => '1940-01-01',
            'barangay_id' => 1,
            'status' => 'Pending',
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession([
            'admin_id' => 8,
            'account_source' => 'barangay_admin',
            'role' => 'barangay_admin',
            'barangay_id' => 2,
        ])->post('http://localhost/barangay/seniors/1/status', ['status' => 'Interview'])
            ->assertNotFound();

        $this->assertDatabaseHas('seniors', ['id' => 1, 'status' => 'Pending']);
    }

    public function test_numeric_id_handoff_sequence_advances_past_existing_numeric_ids(): void
    {
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Bato']);
        DB::table('seniors')->insert([
            'id' => 1,
            'osca_id_no' => '000127',
            'first_name' => 'Nora',
            'last_name' => 'Reyes',
            'birthdate' => '1940-01-01',
            'barangay_id' => 1,
            'status' => 'Approved',
            'has_osca_id' => 1,
            'active' => 1,
            'is_deceased' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::dropIfExists('senior_id_handoffs');
        Schema::table('notifications', function (Blueprint $table) {
            $table->dropColumn('recipient_barangay_id');
        });
        $migration = require base_path('database/migrations/2026_10_14_000002_create_senior_approval_and_id_handoffs.php');
        $migration->up();

        $nextId = DB::table('senior_id_handoffs')->insertGetId([
            'senior_id' => 99,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(128, (int) $nextId);
        $this->assertTrue(Schema::hasColumn('notifications', 'recipient_barangay_id'));
    }

    public function test_roster_routes_belong_to_the_head(): void
    {
        $this->assertFalse(Route::has('admin.encoder.pension_roster'));
        $this->assertFalse(Route::has('admin.encoder.pension_roster.submit'));
        foreach (['admin.head.pension_roster.upload', 'admin.head.pension_roster.template', 'admin.head.pension_roster.entries.update', 'admin.head.pension_roster.release'] as $name) {
            $this->assertContains('admin.role:head_admin', Route::getRoutes()->getByName($name)->gatherMiddleware(), $name);
        }

        $encoderId = DB::table('admins')->insertGetId([
            'username' => 'encoder-one', 'full_name' => 'Encoder One', 'password' => Hash::make('password'), 'role' => 'encoder', 'active' => 1,
        ]);
        $this->withSession(['admin_id' => $encoderId, 'account_source' => 'admins', 'role' => 'encoder'])
            ->post(route('admin.head.pension_roster.release', 1), [])
            ->assertForbidden();
    }

    public function test_federation_pension_release_list_is_role_protected(): void
    {
        $federationAdminId = DB::table('admins')->insertGetId([
            'username' => 'federation-one',
            'full_name' => 'Federation One',
            'password' => Hash::make('password'),
            'role' => 'federation_president',
            'active' => 1,
        ]);
        $encoderId = DB::table('admins')->insertGetId([
            'username' => 'encoder-one',
            'full_name' => 'Encoder One',
            'password' => Hash::make('password'),
            'role' => 'encoder',
            'active' => 1,
        ]);

        $this->withSession([
            'admin_id' => $federationAdminId,
            'account_source' => 'admins',
            'role' => 'federation_president',
        ])->get(route('admin.federation.pension_releases'))
            ->assertOk()
            ->assertSee('Pensions & Allowances')
            ->assertSee('No-Show Follow-up');

        $this->withSession([
            'admin_id' => $encoderId,
            'account_source' => 'admins',
            'role' => 'encoder',
        ])->get(route('admin.federation.pension_releases'))
            ->assertForbidden();
    }
}
