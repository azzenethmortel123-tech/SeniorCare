<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** "My Pension" in the senior portal: payout dates, claims and amounts, read only. */
class SeniorMyPensionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach (['seniors', 'barangays', 'pension_no_show_follow_up_claims', 'pension_no_show_schedule_beneficiaries', 'pension_no_show_schedules', 'allowances', 'allowance_releases'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('email')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->boolean('active')->default(true);
            $table->string('status')->default('Approved');
            $table->string('account_claim_status')->default('active');
        });
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Alcadesma']);
        DB::table('seniors')->insert(['id' => 7, 'first_name' => 'Juan', 'last_name' => 'Dela Cruz', 'barangay_id' => 1, 'username' => 'juan', 'password' => 'x']);
        Schema::create('allowance_releases', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date_released');
            $table->string('approval_status')->nullable();
            $table->boolean('archived')->default(false);
            $table->string('release_type');
        });
        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status');
            $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->date('scheduled_date');
            $table->string('scheduled_time')->nullable();
            $table->string('venue');
            $table->timestamp('federation_forwarded_at')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_schedule_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('allowance_id');
            $table->unsignedBigInteger('barangay_id');
            $table->timestamps();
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
            $table->timestamps();
        });

        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Q1 Social Pension', 'date_released' => '2026-03-10', 'approval_status' => 'approved', 'archived' => 1, 'release_type' => 'pension'],
            ['id' => 2, 'title' => 'Q2 Social Pension', 'date_released' => '2026-06-10', 'approval_status' => 'approved', 'archived' => 1, 'release_type' => 'pension'],
            ['id' => 3, 'title' => 'Q4 Social Pension', 'date_released' => today()->addWeek()->toDateString(), 'approval_status' => 'approved', 'archived' => 0, 'release_type' => 'pension'],
            ['id' => 4, 'title' => 'Draft Ayuda', 'date_released' => today()->addWeek()->toDateString(), 'approval_status' => 'pending', 'archived' => 0, 'release_type' => 'aid'],
            ['id' => 6, 'title' => 'Q2b Social Pension', 'date_released' => '2026-11-10', 'approval_status' => 'approved', 'archived' => 1, 'release_type' => 'pension'],
            ['id' => 5, 'title' => 'Q3 Social Pension', 'date_released' => '2026-09-10', 'approval_status' => 'approved', 'archived' => 1, 'release_type' => 'pension'],
        ]);
        DB::table('allowances')->insert([
            ['id' => 1, 'allowance_release_id' => 1, 'senior_id' => 7, 'amount' => 3000, 'status' => 'Claimed', 'claimed_at' => '2026-03-10 09:00:00', 'representative_name' => null],
            ['id' => 2, 'allowance_release_id' => 2, 'senior_id' => 7, 'amount' => 3000, 'status' => 'No Show', 'claimed_at' => null, 'representative_name' => null],
            ['id' => 3, 'allowance_release_id' => 3, 'senior_id' => 7, 'amount' => 3000, 'status' => 'Not Yet Claimed', 'claimed_at' => null, 'representative_name' => null],
            ['id' => 4, 'allowance_release_id' => 4, 'senior_id' => 7, 'amount' => 500, 'status' => 'Not Yet Claimed', 'claimed_at' => null, 'representative_name' => null],
            ['id' => 5, 'allowance_release_id' => 5, 'senior_id' => 7, 'amount' => 3000, 'status' => 'No Show', 'claimed_at' => null, 'representative_name' => null],
            ['id' => 7, 'allowance_release_id' => 6, 'senior_id' => 7, 'amount' => 3000, 'status' => 'No Show', 'claimed_at' => null, 'representative_name' => null],
            ['id' => 6, 'allowance_release_id' => 1, 'senior_id' => 8, 'amount' => 9999, 'status' => 'Claimed', 'claimed_at' => '2026-03-10 09:00:00', 'representative_name' => null],
        ]);
        // Q2: claimed late in the follow-up. Q3: no show with a follow-up next week.
        DB::table('pension_no_show_schedules')->insert([
            ['id' => 1, 'allowance_release_id' => 2, 'scheduled_date' => '2026-06-20', 'venue' => 'OSCA Hall', 'federation_forwarded_at' => now()],
            ['id' => 2, 'allowance_release_id' => 5, 'scheduled_date' => today()->addDays(5)->toDateString(), 'venue' => 'Barangay Hall', 'federation_forwarded_at' => now()],
        ]);
        DB::table('pension_no_show_schedule_beneficiaries')->insert([
            ['schedule_id' => 1, 'allowance_id' => 2, 'barangay_id' => 1],
            ['schedule_id' => 2, 'allowance_id' => 5, 'barangay_id' => 1],
        ]);
        DB::table('pension_no_show_follow_up_claims')->insert([
            'schedule_id' => 1, 'allowance_id' => 2, 'senior_id' => 7, 'barangay_id' => 1, 'amount' => 3000,
            'representative_name' => 'Rosa Cruz', 'claimed_at' => '2026-06-20 10:00:00',
        ]);
    }

    public function test_history_shows_each_payout_with_its_state_and_amount(): void
    {
        $entries = \App\Services\SeniorPensionHistory::for(7)->keyBy('id');

        $this->assertSame(['claimed', 'claimed', 'upcoming', 'follow_up'], [$entries[1]['state'], $entries[2]['state'], $entries[3]['state'], $entries[5]['state']]);
        $this->assertFalse($entries->has(4), 'A release not yet approved is not shown.');
        $this->assertFalse($entries->has(6), 'Only the senior\'s own entries.');
        $this->assertTrue($entries[2]['late']);
        $this->assertSame('Rosa Cruz', $entries[2]['representative']);
        $summary = \App\Services\SeniorPensionHistory::summary($entries->values());
        $this->assertSame(6000.0, $summary['claimed_total']);
        $this->assertSame('no_show', $entries[7]['state']);
        $this->assertSame(3, $summary['waiting'], 'Upcoming, follow-up and the plain No Show are still claimable.');
    }

    public function test_my_pension_page_and_navigation(): void
    {
        // The page also lists the age incentives and their applications.
        Schema::create('service_applications', function ($t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_slug')->nullable();
            $t->string('service_name')->nullable();
            $t->string('step_status')->nullable();
            $t->timestamp('applied_at')->nullable();
            $t->timestamps();
        });
        Schema::create('service_application_status_logs', function ($t) {
            $t->id();
            $t->unsignedBigInteger('application_id');
            $t->timestamp('created_at')->nullable();
        });
        $this->withSession(['senior_id' => 7, 'role' => 'senior'])
            ->get(route('senior.incentives'))
            ->assertOk()
            ->assertSee('Financial Incentives')
            ->assertSee('Q4 Social Pension')
            ->assertSee('Upcoming payout')
            ->assertSee('No Show · may follow-up')
            ->assertSee('Barangay Hall')
            ->assertSee('₱6,000.00')
            ->assertSee('na-claim ng representative')
            ->assertSee('Hindi ka naka-claim sa araw ng payout. Mangyaring maghintay ng anunsyo para sa pag-claim mo nito.')
            ->assertDontSee('Draft Ayuda')
            ->assertDontSee('9,999');

        // English: plain English terms.
        $this->withSession(['senior_id' => 7, 'role' => 'senior', 'portal_locale' => 'en'])
            ->get(route('senior.incentives'))
            ->assertOk()
            ->assertSee('Upcoming payout')
            ->assertSee('No Show · follow-up set')
            ->assertSee('claimed by representative')
            ->assertSee('Claim history');

        // No pension yet: one message only, no empty cards.
        DB::table('allowances')->where('senior_id', 7)->delete();
        $this->withSession(['senior_id' => 7, 'role' => 'senior', 'portal_locale' => 'tl'])
            ->get(route('senior.incentives'))
            ->assertOk()
            ->assertSee('Wala pang anunsyo ng Pension Release')
            ->assertDontSee('Claim history')
            ->assertDontSee('Total na na-claim');

        $this->flushSession();
        $this->get(route('senior.my_pension'))->assertRedirect();
    }
}
