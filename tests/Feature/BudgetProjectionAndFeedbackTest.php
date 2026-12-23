<?php

namespace Tests\Feature;

use App\Services\BudgetProjection;
use App\Services\ServiceFeedback;
use App\Services\SeniorIncentives;
use Illuminate\Support\Facades\DB;

/** DSS budget projection of age incentives, and senior feedback after a claimed application. */
class BudgetProjectionAndFeedbackTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        SeniorIncentives::flush();
        (require database_path('migrations/2027_01_10_000001_create_service_feedback_table.php'))->up();
    }

    private function turning(int $age, int $year, array $overrides = []): int
    {
        return DB::table('seniors')->insertGetId(array_merge([
            'first_name' => 'Ana', 'last_name' => 'Santos', 'barangay_id' => 1,
            'birthdate' => ($year - $age) . '-06-15',
        ], $overrides));
    }

    public function test_projection_counts_seniors_who_reach_a_milestone_in_the_year(): void
    {
        $year = BudgetProjection::years()[1];
        $this->turning(85, $year);                                   // Provincial, Municipal and ECAP
        $this->turning(80, $year, ['barangay_id' => 2]);             // ECAP only
        $this->turning(101, $year);                                  // Municipal yearly amount
        $this->turning(77, $year);                                   // nothing at 77
        $this->turning(85, $year, ['is_deceased' => true]);          // left out
        $this->turning(85, $year, ['status' => 'Pending']);          // left out
        DB::table('seniors')->insert(['first_name' => 'No', 'last_name' => 'Date', 'barangay_id' => 1]);

        $p = BudgetProjection::for($year);
        $amount = fn ($program, $age) => SeniorIncentives::amount($program, $age);

        $this->assertArrayNotHasKey('social_pension', $p['programs']);
        $this->assertSame(1, $p['programs']['provincial']['count']);
        $this->assertEquals($amount('provincial', 85), $p['programs']['provincial']['amount']);
        $this->assertSame(2, $p['programs']['municipal']['count']);
        $this->assertEquals($amount('municipal', 85) + $amount('municipal', 101), $p['programs']['municipal']['amount']);
        $this->assertSame(2, $p['programs']['national']['count']);
        $this->assertEquals($amount('national', 80) + $amount('national', 85), $p['programs']['national']['amount']);
        $this->assertSame(1, $p['no_birthdate']);
        $this->assertSame(['Manihala', 'Poblacion'], array_keys($p['barangays']));
        $this->assertSame(1, $p['barangays']['Manihala']['national']['count']);
        $this->assertEquals(
            $amount('provincial', 85) + $amount('municipal', 85) + $amount('municipal', 101) + $amount('national', 80) + $amount('national', 85),
            $p['amount']
        );
    }

    public function test_head_opens_the_projection_page_for_a_chosen_year(): void
    {
        $year = BudgetProjection::years()[2];
        $this->turning(80, $year);

        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.head.budget_projection', ['year' => $year]))
            ->assertOk()
            ->assertSee('Budget Projection')
            ->assertSee('Total needed in ' . $year)
            ->assertSee('Poblacion');

        // A year outside the list falls back to next year.
        $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->get(route('admin.head.budget_projection', ['year' => 1990]))
            ->assertOk()
            ->assertSee('Total needed in ' . BudgetProjection::years()[1]);
    }

    private function application(int $seniorId, string $step = 'Claimed', string $name = 'Burial Assistance'): int
    {
        return DB::table('service_applications')->insertGetId([
            'senior_id' => $seniorId, 'service_slug' => 'burial-assistance', 'service_name' => $name,
            'status' => $step, 'step_status' => $step, 'applied_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_senior_rates_a_claimed_application_once(): void
    {
        $senior = $this->senior(70);
        $claimed = $this->application($senior->id);
        $pending = $this->application($senior->id, 'Pending');
        $other = $this->application($this->senior(72)->id);
        $asSenior = fn () => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id]);

        $asSenior()->post(route('senior.applications.feedback', $claimed), ['rating' => 4, 'comment' => '  Mabilis at magalang.  '])
            ->assertRedirect(route('senior.services') . '#application-' . $claimed)
            ->assertSessionHas('success');
        $row = DB::table('service_feedback')->first();
        $this->assertSame(4, (int) $row->rating);
        $this->assertSame('Mabilis at magalang.', $row->comment);
        $this->assertSame('Burial Assistance', $row->service_name);
        $this->assertNotEmpty($row->office);

        // Only once, only when claimed, only the senior's own application.
        $asSenior()->post(route('senior.applications.feedback', $claimed), ['rating' => 1])->assertSessionHas('error');
        $asSenior()->post(route('senior.applications.feedback', $pending), ['rating' => 5])->assertSessionHas('error');
        $asSenior()->post(route('senior.applications.feedback', $other), ['rating' => 5])->assertNotFound();
        $asSenior()->post(route('senior.applications.feedback', $claimed), ['rating' => 9])->assertSessionHasErrors('rating');
        $this->assertSame(1, DB::table('service_feedback')->count());
    }

    public function test_report_groups_ratings_per_service_and_office(): void
    {
        $a = $this->senior(70);
        $b = $this->senior(71, ['barangay_id' => 2]);
        ServiceFeedback::save(DB::table('service_applications')->find($this->application($a->id)), 5, 'Salamat');
        ServiceFeedback::save(DB::table('service_applications')->find($this->application($b->id)), 2, null);
        ServiceFeedback::save(DB::table('service_applications')->find($this->application($b->id, 'Claimed', 'Medical Assistance')), 4, null);

        $all = ServiceFeedback::report(now()->subDay(), now());
        $this->assertSame(3, $all['overall']['count']);
        $this->assertEquals(3.7, $all['overall']['average']);
        $this->assertEquals(67, $all['overall']['satisfied']);
        $burial = collect($all['per_service'])->firstWhere('label', 'Burial Assistance');
        $this->assertSame(2, $burial['count']);
        $this->assertEquals(3.5, $burial['average']);
        $this->assertCount(1, $all['comments']);

        $oneBarangay = ServiceFeedback::report(now()->subDay(), now(), 1);
        $this->assertSame(1, $oneBarangay['overall']['count']);
        $this->assertSame(0, ServiceFeedback::report(now()->subYears(2), now()->subYear())['overall']['count']);
    }
}
