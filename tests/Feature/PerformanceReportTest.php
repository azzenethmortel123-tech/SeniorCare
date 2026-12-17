<?php

namespace Tests\Feature;

use App\Services\PerformanceReport;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PerformanceReportTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-06-30 12:00:00');

        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('status')->default('Approved');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->default(0);
            $t->string('username')->nullable();
            $t->string('registered_by_type')->nullable();
            $t->string('registration_type')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('senior_status_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('old_status')->nullable();
            $t->string('new_status')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('service_applications', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('service_name')->nullable();
            $t->string('step_status');
            $t->timestamp('applied_at')->nullable();
            $t->timestamp('claimed_at')->nullable();
            $t->timestamps();
        });
        Schema::create('service_application_status_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('application_id');
            $t->string('from_step_status')->nullable();
            $t->string('to_step_status');
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('senior_id_handoffs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->timestamp('id_ready_at')->nullable();
            $t->timestamp('collected_at')->nullable();
            $t->timestamps();
        });
        Schema::create('allowance_releases', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->date('date_released');
            $t->unsignedBigInteger('social_pension_roster_import_id')->nullable();
        });
        Schema::create('allowances', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('allowance_release_id');
            $t->unsignedBigInteger('senior_id');
            $t->string('status');
            $t->string('representative_name')->nullable();
            $t->date('date_released')->nullable();
            $t->timestamp('claimed_at')->nullable();
        });
        Schema::create('pension_no_show_follow_up_claims', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('allowance_id');
            $t->string('representative_name')->nullable();
            $t->timestamp('claimed_at')->nullable();
        });

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('seniors')->insert([
            // Online registrations approved in the period: 10 and 20 days in total.
            ['id' => 1, 'barangay_id' => 1, 'username' => 'ana', 'registered_by_type' => 'senior', 'registration_type' => 'new', 'created_at' => '2026-03-01 08:00:00'],
            ['id' => 2, 'barangay_id' => 1, 'username' => null, 'registered_by_type' => 'encoder', 'registration_type' => 'new', 'created_at' => '2026-03-01 08:00:00'],
            // A masterlist import: a member, but not a new registration and no registration history.
            ['id' => 3, 'barangay_id' => 2, 'username' => 'lito', 'registered_by_type' => 'encoder', 'registration_type' => 'import', 'created_at' => '2026-04-01 08:00:00'],
            // Deceased: not a member.
            ['id' => 4, 'barangay_id' => 2, 'username' => null, 'registered_by_type' => 'senior', 'registration_type' => 'new', 'created_at' => '2025-01-01 08:00:00'],
        ]);
        DB::table('seniors')->where('id', 4)->update(['is_deceased' => 1, 'active' => 0]);
        DB::table('senior_status_logs')->insert([
            ['senior_id' => 1, 'new_status' => 'Interview', 'created_at' => '2026-03-04 08:00:00'],
            ['senior_id' => 1, 'new_status' => 'Approved', 'created_at' => '2026-03-11 08:00:00'],
            ['senior_id' => 2, 'new_status' => 'Interview', 'created_at' => '2026-03-06 08:00:00'],
            ['senior_id' => 2, 'new_status' => 'Approved', 'created_at' => '2026-03-21 08:00:00'],
            ['senior_id' => 3, 'new_status' => 'Approved', 'created_at' => '2026-04-01 08:00:00'],
        ]);

        // Applied May 1; Forwarded May 3; At Mayor's Office May 4; Claimed May 9.
        DB::table('service_applications')->insert([
            ['id' => 1, 'senior_id' => 1, 'service_name' => 'Burial Assistance', 'step_status' => 'Claimed', 'applied_at' => '2026-05-01 08:00:00', 'claimed_at' => '2026-05-09 08:00:00'],
            ['id' => 2, 'senior_id' => 2, 'service_name' => 'Medical Assistance', 'step_status' => 'Pending', 'applied_at' => '2026-05-01 08:00:00', 'claimed_at' => null],
            // Claimed last year: outside the period.
            ['id' => 3, 'senior_id' => 2, 'service_name' => 'Medical Assistance', 'step_status' => 'Claimed', 'applied_at' => '2025-05-01 08:00:00', 'claimed_at' => '2025-05-05 08:00:00'],
        ]);
        DB::table('service_application_status_logs')->insert([
            ['application_id' => 1, 'to_step_status' => 'Forwarded', 'created_at' => '2026-05-03 08:00:00'],
            ['application_id' => 1, 'to_step_status' => "At Mayor's Office", 'created_at' => '2026-05-04 08:00:00'],
            ['application_id' => 1, 'to_step_status' => 'Claimed', 'created_at' => '2026-05-09 08:00:00'],
        ]);
        DB::table('senior_id_handoffs')->insert([
            ['senior_id' => 1, 'created_at' => '2026-03-12 08:00:00', 'id_ready_at' => '2026-03-19 08:00:00', 'collected_at' => '2026-03-21 08:00:00'],
        ]);

        // A pension payout: 4 on the list; 1 on the day, 1 at the follow-up (by a representative), 1 not claimed... and 1 in Bato.
        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Social Pension Q2', 'date_released' => '2026-06-10', 'social_pension_roster_import_id' => 5],
            ['id' => 2, 'title' => 'Medical aid', 'date_released' => '2026-06-10', 'social_pension_roster_import_id' => null],
        ]);
        DB::table('allowances')->insert([
            ['id' => 1, 'allowance_release_id' => 1, 'senior_id' => 1, 'status' => 'Claimed', 'representative_name' => null, 'date_released' => '2026-06-10', 'claimed_at' => '2026-06-10 09:00:00'],
            ['id' => 2, 'allowance_release_id' => 1, 'senior_id' => 2, 'status' => 'Claimed', 'representative_name' => null, 'date_released' => '2026-06-10', 'claimed_at' => '2026-06-20 09:00:00'],
            ['id' => 3, 'allowance_release_id' => 1, 'senior_id' => 2, 'status' => 'No Show', 'representative_name' => null, 'date_released' => '2026-06-10', 'claimed_at' => null],
            ['id' => 4, 'allowance_release_id' => 1, 'senior_id' => 3, 'status' => 'Claimed', 'representative_name' => 'Maria (daughter)', 'date_released' => '2026-06-10', 'claimed_at' => '2026-06-10 10:00:00'],
            ['id' => 5, 'allowance_release_id' => 2, 'senior_id' => 3, 'status' => 'Claimed', 'representative_name' => null, 'date_released' => '2026-06-10', 'claimed_at' => '2026-06-10 10:00:00'],
        ]);
        DB::table('pension_no_show_follow_up_claims')->insert([
            ['allowance_id' => 2, 'representative_name' => 'Jose (son)', 'claimed_at' => '2026-06-20 09:00:00'],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function report(?int $barangayId = null): array
    {
        $period = PerformanceReport::period('year', null, null);

        return (new PerformanceReport($period['from'], $period['to'], $barangayId))->build();
    }

    public function test_processing_times_count_only_records_with_history_in_the_period(): void
    {
        $report = $this->report();
        $registration = collect($report['registration']['rows'])->keyBy('label');
        $this->assertSame(['count' => 2, 'average' => 4.0, 'median' => 4.0], array_intersect_key($registration['Submitted → Interview'], array_flip(['count', 'average', 'median'])));
        $this->assertSame(['count' => 2, 'average' => 15.0, 'longest' => 20.0], array_intersect_key($registration['Submitted → Approved (whole process)'], array_flip(['count', 'average', 'longest'])));

        $this->assertSame(1, $report['services']['whole']['count'], 'Last year\'s claim and the pending one are left out.');
        $this->assertSame(8.0, $report['services']['whole']['average']);
        $steps = collect($report['services']['per_step'])->pluck('average', 'label')->all();
        $this->assertSame(['Pending' => 2.0, 'Forwarded' => 1.0, "At Mayor's Office" => 5.0], $steps);

        $ids = collect($report['ids']['rows'])->pluck('average', 'label')->all();
        $this->assertSame([7.0, 2.0], array_values($ids));
    }

    public function test_reach_and_pension_claim_rates(): void
    {
        $report = $this->report();
        $reach = collect($report['reach']['rows'])->keyBy('barangay');
        $this->assertSame(['members' => 2, 'with_account' => 1, 'registered_online' => 1, 'registered_by_staff' => 1, 'served' => 2], array_diff_key($reach['Alcadesma'], ['barangay' => 1]));
        // The import is a member with an account but not a new registration; the deceased senior is not counted.
        $this->assertSame(['members' => 1, 'with_account' => 1, 'registered_online' => 0, 'registered_by_staff' => 0, 'served' => 1], array_diff_key($reach['Bato'], ['barangay' => 1]));

        $this->assertCount(1, $report['pension']['rows'], 'Only Social Pension payouts.');
        $this->assertSame(['listed' => 4, 'on_the_day' => 2, 'at_follow_up' => 1, 'not_claimed' => 1, 'by_representative' => 2, 'claim_rate' => 75.0],
            array_diff_key($report['pension']['rows'][0], ['title' => 1, 'date' => 1]));

        // One barangay only.
        $bato = $this->report(2);
        $this->assertSame([1, 1, 0], [$bato['pension']['rows'][0]['listed'], $bato['pension']['rows'][0]['on_the_day'], $bato['registration']['rows'][2]['count']]);
    }

    public function test_period_presets(): void
    {
        $this->assertSame(['2026-04-01', '2026-06-30'], [PerformanceReport::period('quarter', null, null)['from']->toDateString(), PerformanceReport::period('quarter', null, null)['to']->toDateString()]);
        $custom = PerformanceReport::period('custom', '2026-05-31', '2026-05-01');
        $this->assertSame(['2026-05-01', '2026-05-31'], [$custom['from']->toDateString(), $custom['to']->toDateString()], 'Swapped when entered backwards.');
        $this->assertSame('2025', PerformanceReport::period('last_year', null, null)['label']);
    }

    public function test_only_the_osca_head_opens_the_page(): void
    {
        $route = app('router')->getRoutes()->getByName('admin.reports.performance');
        $this->assertContains('admin.role:head_admin', $route->gatherMiddleware());
    }
}
