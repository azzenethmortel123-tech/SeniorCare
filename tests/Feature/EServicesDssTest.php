<?php

namespace Tests\Feature;

use App\Services\ApplicationBottlenecks;
use App\Services\BarangayScorecard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;

/** Public status check (no login), DSS Bottlenecks and the Barangay Scorecard. */
class EServicesDssTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            '2027_01_12_000001_add_submitted_by_to_service_applications.php',
            '2027_01_12_000002_add_pickup_reminders_to_service_applications.php',
            '2027_01_13_000001_add_pickup_schedule_to_service_applications.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('registration_type')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::table('service_applications', function ($table) {
            $table->text('document_request')->nullable();
            $table->timestamp('document_request_fulfilled_at')->nullable();
        });
        Schema::create('senior_status_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('new_status');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('allowance_releases', function ($table) {
            $table->id();
            $table->date('date_released')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id')->nullable();
            $table->unsignedBigInteger('senior_id');
            $table->string('status');
            $table->date('date_released')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
        RateLimiter::clear('public-track:1');
    }

    private function application(object $senior, array $overrides = []): int
    {
        return DB::table('service_applications')->insertGetId($overrides + [
            'senior_id' => $senior->id, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement',
            'step_status' => 'Pending', 'applied_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_public_check_needs_the_birthdate_shows_only_the_steps_and_limits_wrong_tries(): void
    {
        $senior = $this->senior(70, ['first_name' => 'Lourdes', 'last_name' => 'Mendoza', 'birthdate' => '1955-03-14']);
        $id = $this->application($senior, ['step_status' => 'Ready for Pickup', 'pickup_date' => '2027-01-11', 'pickup_slot' => 'PM']);
        $number = 'OSCA-' . now()->year . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);

        $this->get(route('public.track', ['no' => $number]))->assertOk()->assertSee($number)->assertSee('Birthday ng senior');

        $this->post(route('public.track.check'), ['tracking' => $number, 'birthdate' => '1955-03-15'])
            ->assertSessionHasErrors(['tracking' => 'Walang nakitang aplikasyon na tugma sa tracking number at birthday. Tingnan ulit ang papel (slip) o magtanong sa Barangay o OSCA.']);

        $this->post(route('public.track.check'), ['tracking' => strtolower(str_replace('-', ' ', $number)), 'birthdate' => '1955-03-14'])
            ->assertOk()
            ->assertSee('ID Replacement')->assertSee('Handa nang Kunin')
            ->assertSee('Lunes, Enero 11, 2027, hapon')
            ->assertSee('L. M.')->assertDontSee('Mendoza')->assertDontSee('Lourdes');

        // Five wrong birthdays for one tracking number lock it for a while, even with the right one after.
        foreach (range(1, 5) as $try) {
            $this->post(route('public.track.check'), ['tracking' => $number, 'birthdate' => '1950-01-0' . $try]);
        }
        $this->post(route('public.track.check'), ['tracking' => $number, 'birthdate' => '1955-03-14'])
            ->assertSessionHasErrors('tracking');
        $this->assertStringContainsString('Masyadong maraming maling subok', session('errors')->first('tracking'));
    }

    public function test_bottlenecks_show_who_holds_stuck_applications_and_the_slowest_step(): void
    {
        $senior = $this->senior(70);
        // Pending 10 days (stuck), Received 2 days ago, and one claimed after 10 days at "Received".
        $stuck = $this->application($senior, ['applied_at' => now()->subDays(10)]);
        $fresh = $this->application($senior, ['step_status' => 'Received']);
        DB::table('service_application_status_logs')->insert(['application_id' => $fresh, 'from_step_status' => 'Pending', 'to_step_status' => 'Received', 'created_at' => now()->subDays(2)]);
        $done = $this->application($senior, ['step_status' => 'Claimed', 'applied_at' => now()->subDays(20)]);
        DB::table('service_application_status_logs')->insert([
            ['application_id' => $done, 'from_step_status' => 'Pending', 'to_step_status' => 'Received', 'created_at' => now()->subDays(18)],
            ['application_id' => $done, 'from_step_status' => 'Received', 'to_step_status' => 'Ready for Pickup', 'created_at' => now()->subDays(8)],
            ['application_id' => $done, 'from_step_status' => 'Ready for Pickup', 'to_step_status' => 'Claimed', 'created_at' => now()->subDays(7)],
        ]);
        $this->application($senior, ['service_slug' => 'provincial_incentive_85', 'service_name' => 'Provincial', 'applied_at' => now()->subDays(30)]);

        $now = ApplicationBottlenecks::now();
        $this->assertSame([$stuck, $fresh], $now['rows']->pluck('id')->all(), 'Open services only, longest first; incentives apart.');
        $this->assertEqualsWithDelta(10, $now['rows']->first()->days_at_step, 0.1);
        $this->assertEqualsWithDelta(2, $now['rows']->last()->days_at_step, 0.1);
        $this->assertSame(1, $now['by_holder']->sum('stuck'));
        $this->assertSame(1, ApplicationBottlenecks::now('incentives')['rows']->count());

        $past = ApplicationBottlenecks::past();
        $row = $past['services']->firstWhere('service', 'ID Replacement');
        $this->assertSame(['Pending', 'Received', 'Ready for Pickup'], $past['steps']);
        $this->assertSame(10.0, $row->cells['Received']['average']);
        $this->assertSame('Received', $row->slowest);
    }

    public function test_scorecard_ranks_barangays_from_the_measures_that_have_data(): void
    {
        // Poblacion: a registration waiting 10 days (late), no phone; one pension claimed of two.
        $late = $this->senior(70, ['status' => 'Pending', 'created_at' => now()->subDays(10)]);
        $member = $this->senior(70, ['created_at' => now()->subYears(2)]);
        DB::table('allowance_releases')->insert(['id' => 1, 'date_released' => now()->subMonth()->toDateString()]);
        DB::table('allowances')->insert([
            ['allowance_release_id' => 1, 'senior_id' => $member->id, 'status' => 'Claimed', 'claimed_at' => now()->subMonth()],
            ['allowance_release_id' => 1, 'senior_id' => $late->id, 'status' => 'Not Yet Claimed', 'claimed_at' => null],
        ]);
        // Manihala: acted on within 3 days, has a phone, served this year.
        $quick = $this->senior(70, ['barangay_id' => 2, 'phone' => '09171234567', 'created_at' => now()->subDays(20)]);
        DB::table('senior_status_logs')->insert(['senior_id' => $quick->id, 'new_status' => 'Interview', 'created_at' => now()->subDays(17)]);
        $this->application($quick, ['step_status' => 'Claimed']);
        // Approved without any history: left out of "Fast response", not counted late.
        $this->senior(70, ['barangay_id' => 2, 'created_at' => now()->subDays(30)]);

        $rows = BarangayScorecard::rows()->keyBy('barangay');
        $this->assertSame(0, $rows['Poblacion']->values['response']);
        $this->assertSame(50, $rows['Poblacion']->values['pension']);
        $this->assertSame(100, $rows['Manihala']->values['response']);
        $this->assertNull($rows['Manihala']->values['pension'], 'No release there: left out, not 0.');
        $this->assertNull($rows['Poblacion']->values['validation']);
        $this->assertSame('response', $rows['Poblacion']->weakest);
        $this->assertSame(['Manihala', 'Poblacion'], BarangayScorecard::rows()->pluck('barangay')->all());
        $this->assertSame(1, $rows['Manihala']->rank);
    }
}
