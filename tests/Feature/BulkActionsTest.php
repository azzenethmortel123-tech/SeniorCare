<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BulkActionsTest extends TestCase
{
    private array $head = ['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins'];
    private array $federation = ['admin_id' => 2, 'role' => 'federation_president', 'account_source' => 'admins'];
    private array $barangay = ['admin_id' => 5, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin'];

    protected function setUp(): void
    {
        parent::setUp();
        Schema::create('system_activity_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });

        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id');
            $t->string('username')->default('brgy');
            $t->string('role')->default('barangay_admin');
            $t->string('status')->default('Active');
            $t->timestamp('archived_at')->nullable();
        });
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        foreach (['announcements', 'events'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->date('date');
                $t->string('audience')->nullable();
                $t->string('target_audience')->nullable();
                $t->boolean('archived')->default(0);
                $t->string('approval_status')->default('pending');
                $t->unsignedBigInteger('reviewed_by')->nullable();
                $t->timestamp('reviewed_at')->nullable();
                $t->timestamp('updated_at')->nullable();
            });
        }
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('first_name')->default('Juan');
            $t->string('last_name')->default('Cruz');
            $t->string('email')->nullable();
            $t->string('status')->default('Pending');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->default(0);
            $t->timestamp('interview_at')->nullable();
            $t->timestamps();
        });
        Schema::create('senior_status_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('old_status')->nullable();
            $t->string('new_status')->nullable();
            $t->text('reason')->nullable();
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('allowance_releases', function (Blueprint $t) {
            $t->id();
            $t->string('approval_status')->default('approved');
            $t->boolean('archived')->default(0);
            $t->date('date_released')->nullable();
            $t->unsignedBigInteger('social_pension_roster_import_id')->nullable();
            $t->timestamp('federation_distributed_at')->nullable();
        });
        Schema::create('allowances', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->unsignedBigInteger('allowance_release_id');
            $t->string('status')->default('Not Yet Claimed');
            $t->string('representative_name')->nullable();
            $t->timestamp('claimed_at')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('service_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_slug');
            $t->string('service_name')->default('Burial Assistance');
            $t->string('step_status')->default('Pending');
            $t->string('status')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('service_application_status_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('application_id');
            $t->string('from_step_status')->nullable();
            $t->string('to_step_status')->nullable();
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->text('note')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'role' => 'head_admin'],
            ['id' => 2, 'username' => 'fed', 'role' => 'federation_president'],
        ]);
        DB::table('barangays')->insert([['id' => 8, 'name' => 'Poblacion'], ['id' => 9, 'name' => 'Bato']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 8]);
    }

    public function test_head_admin_can_approve_or_reject_many_pending_items_at_once(): void
    {
        DB::table('announcements')->insert([
            ['id' => 1, 'title' => 'A', 'date' => today()->addDays(3), 'audience' => 'Officers', 'approval_status' => 'pending'],
            ['id' => 2, 'title' => 'B', 'date' => today()->addDays(3), 'audience' => 'Officers', 'approval_status' => 'pending'],
            ['id' => 3, 'title' => 'C', 'date' => today()->addDays(3), 'audience' => 'Officers', 'approval_status' => 'approved'],
        ]);

        $this->withSession($this->head)->post('/head_admin/announcements/bulk-review', ['ids' => [1, 2, 3], 'decision' => 'approve'])
            ->assertRedirect(route('admin.head.announcements', ['status' => 'pending']))
            ->assertSessionHas('success', '2 announcement(s) approved. 1 skipped because they are no longer awaiting review.');
        $this->assertSame(['approved', 'approved', 'approved'], DB::table('announcements')->orderBy('id')->pluck('approval_status')->all());

        DB::table('events')->insert([
            ['id' => 1, 'title' => 'E1', 'date' => today()->addDay(), 'target_audience' => 'Officers'],
            ['id' => 2, 'title' => 'E2', 'date' => today()->addDay(), 'target_audience' => 'Officers'],
        ]);
        // A reason is required to reject, so the Encoder knows what to fix.
        $this->withSession($this->head)->post('/head_admin/events/bulk-review', ['ids' => [1, 2], 'decision' => 'reject'])
            ->assertSessionHasErrors('review_note');
        $this->assertSame(0, DB::table('events')->where('approval_status', 'rejected')->count());
        $this->withSession($this->head)->post('/head_admin/events/bulk-review', ['ids' => [1, 2], 'decision' => 'reject', 'review_note' => 'Dates overlap.'])
            ->assertSessionHas('success', '2 event(s) rejected.');
        $this->assertSame(['rejected', 'rejected'], DB::table('events')->orderBy('id')->pluck('approval_status')->all());
    }

    public function test_barangay_can_move_many_pending_registrations_to_interview(): void
    {
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 8, 'status' => 'Pending'],
            ['id' => 2, 'barangay_id' => 8, 'status' => 'Pending'],
            ['id' => 3, 'barangay_id' => 8, 'status' => 'Approved'],
            ['id' => 4, 'barangay_id' => 9, 'status' => 'Pending'], // other barangay
        ]);
        $when = today()->addDays(2)->setTime(9, 0);

        $this->withSession($this->barangay)->post('/barangay/seniors/bulk-interview', [
            'senior_ids' => [1, 2, 3, 4],
            'interview_at' => $when->format('Y-m-d\TH:i'),
            'interview_place' => 'Barangay Hall',
        ])->assertSessionHas('success', '2 registration(s) moved to Interview. 2 skipped because they are no longer Pending.');

        $this->assertSame(['Interview', 'Interview', 'Approved', 'Pending'], DB::table('seniors')->orderBy('id')->pluck('status')->all());
        $this->assertSame(2, DB::table('senior_status_logs')->where('new_status', 'Interview')->count());
        $this->assertSame(2, DB::table('notifications')->where('type', 'interview_scheduled')->count());
        $this->assertStringContainsString('Barangay Hall', DB::table('notifications')->value('message'));
    }

    public function test_barangay_can_mark_many_beneficiaries_claimed_only_when_claims_are_open(): void
    {
        DB::table('seniors')->insert([['id' => 1, 'barangay_id' => 8], ['id' => 2, 'barangay_id' => 8], ['id' => 3, 'barangay_id' => 9]]);
        DB::table('allowance_releases')->insert([
            ['id' => 1, 'date_released' => today()->subDay()],
            ['id' => 2, 'date_released' => today()->addWeek()], // not open yet
        ]);
        DB::table('allowances')->insert([
            ['id' => 10, 'senior_id' => 1, 'allowance_release_id' => 1],
            ['id' => 11, 'senior_id' => 2, 'allowance_release_id' => 1],
            ['id' => 12, 'senior_id' => 2, 'allowance_release_id' => 2],
            ['id' => 13, 'senior_id' => 3, 'allowance_release_id' => 1], // other barangay
        ]);

        $this->withSession($this->barangay)->post('/barangay/allowances/bulk-claim', ['ids' => [10, 11, 12, 13]])
            ->assertSessionHas('success', '2 beneficiary(ies) marked as Claimed. 2 skipped (already claimed, or claiming is not open yet).');

        $this->assertSame(
            ['Claimed', 'Claimed', 'Not Yet Claimed', 'Not Yet Claimed'],
            DB::table('allowances')->orderBy('id')->pluck('status')->all()
        );
        $log = DB::table('system_activity_logs')->where('action', 'pension_claims_bulk_recorded')->first();
        $this->assertNotNull($log, 'Bulk claims are in the audit trail');
        $this->assertStringContainsString('2 beneficiary(ies)', $log->description);
        $this->assertStringContainsString('10, 11', $log->description);
    }

    public function test_federation_can_advance_many_applications_following_stage_rules(): void
    {
        DB::table('seniors')->insert(['id' => 1, 'barangay_id' => 8]);
        DB::table('service_applications')->insert([
            ['id' => 1, 'senior_id' => 1, 'service_slug' => 'burial_assistance', 'step_status' => 'Pending'],
            ['id' => 2, 'senior_id' => 1, 'service_slug' => 'burial_assistance', 'step_status' => 'Pending'],
            ['id' => 3, 'senior_id' => 1, 'service_slug' => 'provincial_incentive_80', 'step_status' => 'Pending'], // must go to Mayor first
        ]);

        $this->withSession($this->federation)->post('/admin/federation/service-applications/bulk-advance', ['ids' => [1, 2, 3], 'stage' => 'Received'])
            ->assertSessionHas('success', '2 application(s) moved to "Received". 1 skipped because they cannot move to that stage.');

        $this->assertSame(['Received', 'Received', 'Pending'], DB::table('service_applications')->orderBy('id')->pluck('step_status')->all());
        $this->assertSame(2, DB::table('service_application_status_logs')->count());
        $this->assertSame(2, DB::table('notifications')->where('recipient_type', 'senior')->count());
    }
}
