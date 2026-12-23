<?php

namespace Tests\Feature;

use App\Services\DataCompleteness;
use App\Services\HomeVisits;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** DSS: how complete the senior records are, and which seniors need a home visit on payout day. */
class DataCompletenessAndHomeVisitsTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
            $table->unsignedBigInteger('sitio_zone_id')->nullable();
            $table->string('mobility_status')->nullable();
            $table->string('ip_status')->nullable();
            $table->boolean('has_philhealth')->nullable();
            $table->boolean('is_pwd')->default(false);
        });
        (require database_path('migrations/2027_01_11_000001_add_home_visit_to_seniors.php'))->up();
        Schema::create('senior_illnesses', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('illness')->nullable();
        });
        Schema::create('allowance_releases', function ($table) {
            $table->id(); $table->string('title'); $table->date('date_released')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id(); $table->unsignedBigInteger('allowance_release_id'); $table->unsignedBigInteger('senior_id');
            $table->string('status')->default('Not Yet Claimed');
        });
        Schema::create('system_activity_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });
    }

    private function complete(array $overrides = []): array
    {
        return array_merge([
            'phone' => '09171234567', 'osca_id_no' => 'OSCA-1', 'sitio_zone_id' => 1, 'mobility_status' => 'Ambulatory',
            'ip_status' => 'Non-IP', 'has_philhealth' => true,
        ], $overrides);
    }

    public function test_summary_counts_complete_records_and_lists_what_is_missing(): void
    {
        $this->senior(70, $this->complete());
        $this->senior(72, $this->complete(['phone' => '123', 'mobility_status' => null]));      // bad number + no mobility
        $this->senior(75, $this->complete(['barangay_id' => 2, 'has_philhealth' => null]));
        $this->senior(80, ['status' => 'Pending']);                                              // left out
        $this->senior(81, ['is_deceased' => true]);                                              // left out

        $summary = DataCompleteness::summary();
        $this->assertArrayNotHasKey('pension', $summary['fields']);   // no pension columns in this database
        $this->assertSame(3, $summary['total']['members']);
        $this->assertSame(1, $summary['total']['complete']);
        $this->assertSame(['members' => 2, 'complete' => 1], array_intersect_key($summary['rows']['Poblacion'], ['members' => 0, 'complete' => 0]));
        $this->assertSame(1, $summary['rows']['Poblacion']['have']['phone']);
        $this->assertSame(0, $summary['rows']['Manihala']['have']['philhealth']);

        $list = DataCompleteness::incomplete(1);
        $this->assertCount(1, $list);
        $this->assertSame(['phone', 'mobility'], $list[0]->missing);
    }

    public function test_home_visit_suggestions_follow_the_points(): void
    {
        $bedridden = $this->senior(70, ['first_name' => 'Bed', 'mobility_status' => 'Bedridden']);
        $helpPwd = $this->senior(70, ['first_name' => 'Help', 'mobility_status' => 'Needs assistance', 'is_pwd' => true]);
        $helpOnly = $this->senior(70, ['first_name' => 'Walk', 'mobility_status' => 'Needs assistance']);
        $missed = $this->senior(91, ['first_name' => 'Missed']);
        $old = $this->senior(70, ['first_name' => 'Old', 'mobility_status' => 'Bedridden', 'status' => 'Pending']);

        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Q1', 'date_released' => today()->subMonths(2)->toDateString()],
            ['id' => 2, 'title' => 'Q2', 'date_released' => today()->subMonths(5)->toDateString()],
            ['id' => 3, 'title' => 'Q3', 'date_released' => today()->subMonths(8)->toDateString()],
            ['id' => 4, 'title' => 'Old', 'date_released' => today()->subYears(2)->toDateString()],
        ]);
        foreach ([1, 2, 3, 4] as $release) {
            DB::table('allowances')->insert(['allowance_release_id' => $release, 'senior_id' => $missed->id, 'status' => 'No Show']);
        }

        $list = HomeVisits::list()->keyBy('id');
        $this->assertSame([$bedridden->id, $helpPwd->id, $missed->id], $list->keys()->sort()->values()->all());
        $this->assertSame(3, $list[$bedridden->id]->score);
        $this->assertSame(3, $list[$helpPwd->id]->score);
        $this->assertSame(3, $list[$missed->id]->score);            // aged 91 (+1), 3 no-shows this year count as 2
        $this->assertSame(3, $list[$missed->id]->missed);
        $this->assertFalse($list->has($helpOnly->id));
        $this->assertFalse($list->has($old->id));

        // Only one barangay.
        $this->assertCount(0, HomeVisits::list(2));
    }

    public function test_head_marks_and_removes_a_home_visit_with_an_audit_log(): void
    {
        $senior = $this->senior(70, ['mobility_status' => 'Needs assistance']);   // not suggested, but the Head knows better
        $head = fn () => $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1, 'full_name' => 'Head One']);

        $head()->post(route('admin.head.home_visits.mark', $senior->id), ['on' => 1])->assertRedirect()->assertSessionHas('success');
        $row = DB::table('seniors')->find($senior->id);
        $this->assertNotNull($row->home_visit_at);
        $this->assertSame('Head One', $row->home_visit_by);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'home_visit_marked', 'target_id' => (string) $senior->id]);
        $this->assertTrue(HomeVisits::list()->contains('id', $senior->id));   // marked ones stay on the list
        $this->assertSame([$senior->id => true], HomeVisits::markedIds([$senior->id]));

        $head()->post(route('admin.head.home_visits.mark', $senior->id), ['on' => 0])->assertRedirect();
        $this->assertNull(DB::table('seniors')->where('id', $senior->id)->value('home_visit_at'));
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'home_visit_cleared']);

        $head()->post(route('admin.head.home_visits.mark', 999), ['on' => 1])->assertNotFound();
    }

    public function test_head_opens_both_pages(): void
    {
        view()->share('errors', new \Illuminate\Support\ViewErrorBag());
        $this->senior(70, $this->complete(['phone' => null, 'first_name' => 'Nophone']));
        $this->senior(70, ['first_name' => 'Bedridden', 'last_name' => 'Cruz', 'mobility_status' => 'Bedridden']);
        $head = fn () => $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);

        $head()->get(route('admin.head.data_completeness'))->assertOk()->assertSee('Data Completeness')->assertSee('Poblacion');
        $head()->get(route('admin.head.data_completeness', ['barangay' => 1]))->assertOk()->assertSee('Nophone');
        $head()->get(route('admin.head.home_visits'))->assertOk()->assertSee('Home Visits')->assertSee('Cruz')->assertSee('Bedridden (+3)');
    }
}
