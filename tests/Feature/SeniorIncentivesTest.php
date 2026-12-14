<?php

namespace Tests\Feature;

use App\Services\SeniorIncentives;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorIncentivesTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Mail::fake();
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('gender')->nullable();
            $table->string('email')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
        });
        Schema::create('service_applications', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('service_slug');
            $table->string('service_name');
            $table->string('status')->default('Pending');
            $table->string('step_status')->default('Pending');
            $table->string('reject_reason')->nullable();
            $table->text('requirement_file_path')->nullable();
            $table->text('requirement_file_name')->nullable();
            $table->timestamp('applied_at')->nullable();
            $table->unsignedBigInteger('payout_batch_id')->nullable();
            $table->timestamp('endorsed_at')->nullable();
            $table->string('endorsement_period')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->string('claimed_by')->nullable();
            $table->string('representative_name')->nullable();
            $table->string('representative_relation')->nullable();
            $table->timestamps();
        });
        Schema::create('incentive_payout_batches', function ($table) {
            $table->id();
            $table->string('program');
            $table->string('title');
            $table->date('payout_date');
            $table->string('payout_time')->nullable();
            $table->string('venue');
            $table->string('mode');
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
        });
        Schema::create('service_application_status_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('application_id');
            $table->string('from_step_status')->nullable();
            $table->string('to_step_status');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->text('note')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function ($table) {
            $table->id();
            $table->string('recipient_type');
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('recipient_role')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
        Schema::create('system_settings', function ($table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
            $table->timestamps();
        });
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Manihala']]);

        $this->seedServiceSetup();
    }

    /** A senior whose birthday was 3 days ago (or $daysToBirthday days away when given). */
    private function senior(int $age, array $overrides = [], ?int $daysToBirthday = null): object
    {
        $birthdate = $daysToBirthday === null
            ? now()->subYears($age)->subDays(3)
            : now()->subYears($age + 1)->addDays($daysToBirthday);
        $id = DB::table('seniors')->insertGetId(array_merge([
            'first_name' => 'Ana',
            'last_name' => 'Santos',
            'birthdate' => $birthdate->toDateString(),
            'barangay_id' => 1,
        ], $overrides));

        return DB::table('seniors')->where('id', $id)->first();
    }

    private function application(object $senior, string $program, int $milestone, string $stepStatus): int
    {
        $slug = SeniorIncentives::slug($program, $milestone);

        return DB::table('service_applications')->insertGetId([
            'senior_id' => $senior->id,
            'service_slug' => $slug,
            'service_name' => SeniorIncentives::service($slug)['title'],
            'step_status' => $stepStatus,
            'applied_at' => now(),
        ]);
    }

    public function test_amounts_follow_each_program_table(): void
    {
        // As posted at the OSCA office: Provincial 85-89 2,000; 90-94 3,000; 95-99 10,000; 100 50,000.
        $this->assertSame('₱2,000.00', SeniorIncentives::amountLabel('provincial', 85));
        $this->assertSame('₱3,000.00', SeniorIncentives::amountLabel('provincial', 90));
        $this->assertSame('₱10,000.00', SeniorIncentives::amountLabel('provincial', 95));
        $this->assertSame('₱50,000.00', SeniorIncentives::amountLabel('provincial', 100));
        $this->assertNull(SeniorIncentives::bracketFor('provincial', 104), 'No yearly Provincial grant after 100.');
        $this->assertNull(SeniorIncentives::bracketFor('provincial', 80), 'Provincial starts at 85.');
        $this->assertSame('₱1,000.00', SeniorIncentives::amountLabel('municipal', 85));
        $this->assertSame('₱6,000.00', SeniorIncentives::amountLabel('municipal', 98));
        $this->assertSame('₱20,000.00', SeniorIncentives::amountLabel('municipal', 100));
        $this->assertSame('₱2,000.00', SeniorIncentives::amountLabel('municipal', 103));
        $this->assertSame('₱10,000.00', SeniorIncentives::amountLabel('national', 85));
        $this->assertSame('₱100,000.00', SeniorIncentives::amountLabel('national', 100));
    }

    public function test_brackets_follow_each_program_table(): void
    {
        $this->assertSame('85-89', SeniorIncentives::bracketLabel('provincial', 85));
        $this->assertSame('95-99', SeniorIncentives::bracketLabel('provincial', 95));
        $this->assertSame('100', SeniorIncentives::bracketLabel('provincial', 100));
        $this->assertSame('85-89', SeniorIncentives::bracketLabel('municipal', 85));
        $this->assertSame('95', SeniorIncentives::bracketLabel('municipal', 95));
        $this->assertSame('80', SeniorIncentives::bracketLabel('national', 80));
    }

    public function test_a_senior_can_apply_to_every_program_for_the_current_bracket(): void
    {
        $this->assertSame([], SeniorIncentives::claimable($this->senior(74)));
        $this->assertSame([], SeniorIncentives::claimable($this->senior(77)), 'Provincial starts at 85 now.');
        $this->assertSame(['provincial' => 85, 'municipal' => 85, 'national' => 85], SeniorIncentives::claimable($this->senior(85)));
        $this->assertSame(['provincial' => 85, 'municipal' => 85], SeniorIncentives::claimable($this->senior(86)));
        $this->assertSame(['municipal' => 103], SeniorIncentives::claimable($this->senior(103)));
    }

    public function test_ecap_can_be_applied_for_six_months_before_the_birthday(): void
    {
        $this->assertSame(80, SeniorIncentives::claimableIn('national', $this->senior(79, [], 120)));
        $this->assertNull(SeniorIncentives::claimableIn('national', $this->senior(79, [], 250)));
        $this->assertTrue(SeniorIncentives::popupFor($this->senior(79, [], 120))['items'][0]['upcoming']);
    }

    public function test_age_comes_from_the_birthdate_not_the_stored_age(): void
    {
        $this->assertSame(85, SeniorIncentives::claimableIn('provincial', $this->senior(85, ['age' => 70])));
    }

    public function test_an_unapproved_or_deceased_senior_cannot_apply(): void
    {
        $this->assertSame([], SeniorIncentives::claimable($this->senior(85, ['status' => 'Pending'])));
        $this->assertSame([], SeniorIncentives::claimable($this->senior(85, ['is_deceased' => 1])));
        $this->assertSame([], SeniorIncentives::claimable($this->senior(85, ['active' => 0])));
    }

    public function test_each_bracket_is_claimed_once_per_program_and_rejected_can_apply_again(): void
    {
        $senior = $this->senior(86);
        $this->application($senior, 'provincial', 85, 'Claimed');
        $this->assertSame(['municipal' => 85], SeniorIncentives::claimable($senior));

        $rejected = $this->senior(92);
        $this->application($rejected, 'provincial', 90, 'Rejected');
        $this->assertSame(90, SeniorIncentives::claimableIn('provincial', $rejected));
    }

    public function test_senior_applies_with_requirements_but_only_once_and_osca_is_told(): void
    {
        $senior = $this->senior(87);
        $slug = SeniorIncentives::slug('provincial', 85);
        $post = fn () => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug,
            'requirement_files' => [
                0 => UploadedFile::fake()->create('osca-id.pdf', 10, 'application/pdf'),
                1 => UploadedFile::fake()->create('birth.pdf', 10, 'application/pdf'),
                2 => UploadedFile::fake()->create('residency.pdf', 10, 'application/pdf'),
            ],
        ]);

        $post()->assertOk();
        $post()->assertOk();

        $this->assertSame(1, DB::table('service_applications')->where('service_slug', $slug)->count());
        $this->assertSame('head_admin', DB::table('notifications')->where('type', 'new_application')->value('recipient_role'));
    }

    public function test_senior_cannot_apply_for_a_bracket_not_reached(): void
    {
        $senior = $this->senior(76);

        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => SeniorIncentives::slug('provincial', 100),
            'requirement_files' => [UploadedFile::fake()->create('id.pdf', 10, 'application/pdf')],
        ])->assertOk();

        $this->assertSame(0, DB::table('service_applications')->count());
    }

    public function test_full_flow_verify_endorse_schedule_and_receive_by_a_representative(): void
    {
        $senior = $this->senior(87);
        $id = $this->application($senior, 'provincial', 85, 'Pending');

        $this->assertFalse(SeniorIncentives::recordClaim($id, 'OSCA Office'));
        $this->assertTrue(SeniorIncentives::verify($id));
        $this->assertSame(1, SeniorIncentives::endorse('provincial'));
        $this->assertSame(SeniorIncentives::quarterLabel(), DB::table('service_applications')->where('id', $id)->value('endorsement_period'));

        [$batchId, $count] = SeniorIncentives::schedulePayout([
            'program' => 'provincial', 'title' => 'Q4 payout', 'payout_date' => now()->addWeek()->toDateString(),
            'venue' => 'Municipal Gym', 'mode' => 'onsite',
        ]);
        $this->assertSame(1, $count);
        $this->assertSame($batchId, (int) DB::table('service_applications')->where('id', $id)->value('payout_batch_id'));
        $this->assertSame(1, DB::table('notifications')->where('recipient_barangay_id', 1)->where('type', 'incentive_ready')->count());

        $this->assertTrue(SeniorIncentives::recordClaim($id, 'OSCA Office', 'representative', 'Maria Santos', 'Daughter'));
        $row = DB::table('service_applications')->where('id', $id)->first();
        $this->assertSame('Claimed', $row->step_status);
        $this->assertSame('Maria Santos', $row->representative_name);
        $this->assertSame(['Verified', 'Endorsed', 'Scheduled', 'Claimed'], DB::table('service_application_status_logs')->orderBy('id')->pluck('to_step_status')->all());
    }

    public function test_schedule_only_takes_endorsed_applications_of_that_program_and_barangay(): void
    {
        $here = $this->application($this->senior(87, ['barangay_id' => 1]), 'provincial', 85, 'Endorsed');
        $there = $this->application($this->senior(87, ['barangay_id' => 2]), 'provincial', 85, 'Endorsed');
        $other = $this->application($this->senior(86), 'municipal', 85, 'Endorsed');

        [, $count] = SeniorIncentives::schedulePayout([
            'program' => 'provincial', 'title' => 'Poblacion', 'payout_date' => now()->toDateString(),
            'venue' => 'Barangay Hall', 'mode' => 'house_to_house', 'barangay_id' => 1,
        ]);

        $this->assertSame(1, $count);
        $this->assertSame(['Scheduled', 'Endorsed', 'Endorsed'], DB::table('service_applications')->whereIn('id', [$here, $there, $other])->orderBy('id')->pluck('step_status')->all());
    }

    public function test_a_barangay_only_records_its_own_senior(): void
    {
        $id = $this->application($this->senior(87, ['barangay_id' => 1]), 'provincial', 85, 'Scheduled');

        $this->assertFalse(SeniorIncentives::recordClaim($id, 'Barangay Manihala', 'senior', null, null, 2));
        $this->assertTrue(SeniorIncentives::recordClaim($id, 'Barangay Poblacion', 'senior', null, null, 1));
    }

    public function test_reject_tells_the_reason_and_another_service_is_not_touched(): void
    {
        $id = $this->application($this->senior(87), 'provincial', 85, 'Pending');
        $this->assertTrue(SeniorIncentives::reject($id, 'Malabo ang birth certificate.'));
        $this->assertSame('Malabo ang birth certificate.', DB::table('service_applications')->where('id', $id)->value('reject_reason'));

        $service = DB::table('service_applications')->insertGetId([
            'senior_id' => 1, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement', 'step_status' => 'Pending',
        ]);
        $this->assertFalse(SeniorIncentives::verify($service));
    }

    public function test_past_claim_stops_the_senior_from_being_asked(): void
    {
        $senior = $this->senior(86);

        SeniorIncentives::recordPastClaim($senior, 'municipal', 85);

        $this->assertNull(SeniorIncentives::claimableIn('municipal', $senior));
        $this->assertSame(1000, SeniorIncentives::outcomes()->claimed_amount);
        $this->assertSame(1, SeniorIncentives::outcomes()->by_program['municipal']->claimed);
    }

    public function test_report_lists_who_can_apply_ending_soon_and_each_application(): void
    {
        $this->senior(89, ['last_name' => 'EndingSoon'], 20);
        $this->senior(85, ['last_name' => 'Available']);
        $this->application($this->senior(90, ['last_name' => 'Pending']), 'provincial', 90, 'Pending');
        $this->senior(80, ['last_name' => 'Young']);

        $rows = SeniorIncentives::report(['program' => 'provincial']);

        $this->assertSame(['Pending', 'EndingSoon', 'Available'], $rows->pluck('last_name')->all());
        $this->assertTrue($rows->firstWhere('last_name', 'EndingSoon')->ending_soon);
        $this->assertFalse($rows->firstWhere('last_name', 'Available')->ending_soon);
        $this->assertSame(1, SeniorIncentives::report(['program' => 'provincial', 'search' => 'avail'])->count());
    }

    public function test_federation_lists_leave_incentives_out(): void
    {
        $this->application($this->senior(87), 'provincial', 85, 'Pending');
        DB::table('service_applications')->insert(['senior_id' => 1, 'service_slug' => 'id_replacement', 'service_name' => 'ID', 'step_status' => 'Pending']);

        $this->assertSame(['id_replacement'], SeniorIncentives::excludeFrom(DB::table('service_applications'))->pluck('service_slug')->all());
    }

    public function test_ladder_shows_where_the_senior_stands_in_each_program(): void
    {
        $senior = $this->senior(90);
        $this->application($senior, 'provincial', 85, 'Claimed');

        $ladders = SeniorIncentives::ladderFor($senior);
        $provincial = collect($ladders['provincial'])->pluck('state', 'age');

        $this->assertSame('Claimed', $provincial['85-89']);
        $this->assertSame('Available', $provincial['90-94']);
        $this->assertSame('Not eligible', $provincial['100']);
        $this->assertArrayNotHasKey('101+', $provincial->all());
        $this->assertSame('Available', collect($ladders['national'])->pluck('state', 'age')['90']);
        $this->assertSame('Available', collect($ladders['municipal'])->pluck('state', 'age')['90-94']);
    }

    public function test_month_list_has_new_brackets_and_ecap_six_months_ahead(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 1));
        $this->senior(0, ['birthdate' => '1936-11-14', 'last_name' => 'Turning90']);
        $this->senior(0, ['birthdate' => '1935-11-14', 'last_name' => 'Turning91']);
        $this->senior(0, ['birthdate' => '1947-05-10', 'last_name' => 'Turning80InMay']);

        $rows = SeniorIncentives::reachingThisMonth();

        $this->assertEqualsCanonicalizing(
            [['provincial', 90], ['municipal', 90], ['national', 80]],
            $rows->map(fn ($row) => [$row->program, $row->milestone])->all()
        );
    }

    public function test_printed_lists_show_the_quarter_and_the_payout(): void
    {
        $senior = $this->senior(87, ['osca_id_no' => 'BAN-1']);
        $id = $this->application($senior, 'provincial', 85, 'Verified');
        SeniorIncentives::endorse('provincial');

        $rows = SeniorIncentives::listRows(['program' => 'provincial', 'period' => SeniorIncentives::quarterLabel()]);
        $this->assertSame(['BAN-1'], $rows->pluck('osca_id_no')->all());
        $this->assertSame(2000, $rows->sum('amount'));
        $this->assertSame($id, $rows->first()->id);
    }
}
