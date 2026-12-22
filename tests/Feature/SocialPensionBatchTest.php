<?php

namespace Tests\Feature;

use App\Services\IncentiveBatches;
use App\Services\PensionConditions;
use App\Services\SeniorIncentives;
use App\Services\SocialPension;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** DSWD Social Pension as a batch program: 4 conditions, slots, ranking, waiting list and the DSWD's answer. */
class SocialPensionBatchTest extends SeniorIncentivesTestCase
{
    private const SLUG = 'social_pension_incentive_60';

    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('seniors', function ($table) {
            foreach (PensionConditions::QUESTIONS as $question) {
                $table->boolean($question[0])->nullable();
            }
            $table->unsignedBigInteger('social_pension_verified_by')->nullable();
            $table->timestamp('social_pension_verified_at')->nullable();
            $table->string('social_pensioner')->nullable();
            $table->string('sss_gsis_pvao')->nullable();
            $table->boolean('is_pwd')->default(false);
        });
        foreach (['2027_01_06_000001_create_incentive_application_batches', '2027_01_07_000001_add_social_pension_program'] as $file) {
            (require database_path("migrations/{$file}.php"))->up();
        }
        Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            foreach (['actor_name', 'action', 'target_type', 'target_name'] as $column) {
                $table->string($column)->nullable();
            }
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        SeniorIncentives::flush();
        IncentiveBatches::flush();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function pensionSenior(int $age, array $overrides = [], int $met = 4): object
    {
        $columns = array_column(PensionConditions::QUESTIONS, 0);

        return $this->senior($age, array_combine($columns, array_map(fn ($i) => $i < $met, array_keys($columns))) + $overrides);
    }

    private function asHead()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
    }

    private function open(array $overrides = [])
    {
        return $this->asHead()->post(route('admin.head.incentive_batches.store'), array_merge([
            'program' => 'social_pension', 'title' => 'Social Pension 1', 'brackets' => [60], 'slots' => 1, 'deadline' => today()->addDays(10)->toDateString(),
        ], $overrides));
    }

    private function applied(object $senior, int $batch, string $step = 'Verified', int $monthsAgo = 0): int
    {
        return DB::table('service_applications')->insertGetId([
            'senior_id' => $senior->id, 'service_slug' => self::SLUG, 'service_name' => 'DSWD Social Pension', 'step_status' => $step,
            'application_batch_id' => $batch, 'applied_at' => now()->subMonths($monthsAgo)->subDay(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    private function step(int $id): string
    {
        return DB::table('service_applications')->where('id', $id)->value('step_status');
    }

    public function test_only_seniors_who_meet_all_four_conditions_can_apply(): void
    {
        $qualified = $this->pensionSenior(66);
        $notAsked = $this->senior(70);
        $three = $this->pensionSenior(80, [], 3);
        $pensioner = $this->pensionSenior(75, ['social_pensioner' => 'Yes']);
        $young = $this->pensionSenior(59);

        $this->assertSame(['qualified', 'unasked', 'unqualified', 'pensioner'], array_map([SocialPension::class, 'standing'], [$qualified, $notAsked, $three, $pensioner]));
        $this->open(['slots' => null])->assertSessionHasErrors('slots');
        $this->open()->assertSessionHas('success');
        $batch = DB::table('incentive_application_batches')->first();
        $this->assertSame(1, (int) $batch->slots);
        $this->assertSame([$qualified->id], IncentiveBatches::notYetApplied($batch)->pluck('id')->all());
        foreach ([$notAsked, $three, $pensioner, $young] as $senior) {
            $this->assertArrayNotHasKey('social_pension', SeniorIncentives::openClaimable($senior));
        }
        $this->assertSame(1, SocialPension::notAsked(1));
        // A senior of 80 is still offered the age incentives; only the pension is refused.
        $this->assertArrayHasKey('national', SeniorIncentives::claimable($three));

        $page = fn ($senior) => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id, 'portal_locale' => 'en'])->get(route('senior.incentives'))->assertOk();
        $page($qualified)->assertSee('DSWD Social Pension')->assertSee('₱1,000.00 a month')->assertSee('serviceApply-' . self::SLUG);
        $page($notAsked)->assertSee('For interview by the Barangay')->assertDontSee('serviceApply-' . self::SLUG);
        $page($three)->assertSee('Not qualified for now');
        $page($pensioner)->assertSee('Already a pensioner');

        $this->withoutMiddleware()->withSession(['senior_id' => $qualified->id])->post(route('senior.services'), [
            'service_slug' => self::SLUG,
            'requirement_files' => [0 => UploadedFile::fake()->create('osca-id.pdf', 10, 'application/pdf'), 1 => UploadedFile::fake()->create('indigency.pdf', 10, 'application/pdf'), 2 => UploadedFile::fake()->create('calendar.pdf', 10, 'application/pdf')],
        ])->assertOk();
        $this->assertSame((int) $batch->id, (int) DB::table('service_applications')->value('application_batch_id'));
    }

    public function test_ranking_puts_age_condition_and_waiting_together_and_flags_changes(): void
    {
        $this->open();
        $young = $this->pensionSenior(62, ['first_name' => 'Bata']);
        $pwd = $this->pensionSenior(65, ['first_name' => 'Pwd', 'is_pwd' => true]);
        $old = $this->pensionSenior(82, ['first_name' => 'Matanda']);
        $waiting = $this->pensionSenior(62, ['first_name' => 'Tagal']);
        $changed = $this->pensionSenior(95, ['first_name' => 'Nagbago']);
        foreach ([[$young, 0], [$pwd, 0], [$old, 0], [$waiting, 10], [$changed, 0]] as [$senior, $months]) {
            $this->applied($senior, 1, 'Verified', $months);
        }
        DB::table('seniors')->where('id', $changed->id)->update(['social_pension_no_permanent_income' => false]);

        $ranking = SocialPension::ranking(1);
        $this->assertSame(['Pwd', 'Matanda', 'Tagal', 'Bata', 'Nagbago'], $ranking->pluck('first_name')->all());
        $this->assertSame([25, 22, 12, 2], $ranking->take(4)->pluck('points')->all());
        $this->assertSame('No longer meets the 4 conditions', $ranking->last()->problem);
        $this->assertSame([2], SocialPension::suggested(DB::table('incentive_application_batches')->first()));
    }

    public function test_slots_dswd_answer_and_waiting_list_until_the_next_batch(): void
    {
        $this->open(['slots' => 2]);
        $seniors = collect([85, 75, 65])->map(fn ($age) => $this->pensionSenior($age, ['first_name' => "Edad{$age}"]));
        $ids = $seniors->map(fn ($senior) => $this->applied($senior, 1))->all();
        $submit = fn (array $data) => $this->asHead()->post(route('admin.head.incentive_batches.submit', 1), $data);

        $submit(['applications' => [$ids[0], $ids[1]]])->assertSessionHas('error'); // still open
        $this->asHead()->post(route('admin.head.incentive_batches.close', 1));
        $this->asHead()->get(route('admin.head.incentive_batches.show', 1))->assertOk()->assertSee('Priority ranking')->assertSee('Edad85')->assertSee('Submit list to the DSWD');
        $submit(['applications' => $ids])->assertSessionHasErrors('applications'); // more than the slots
        $submit(['applications' => [$ids[0], $ids[2]]])->assertSessionHasErrors('reason'); // not the suggested list
        $submit(['applications' => [$ids[0], $ids[1], 999]])->assertSessionHasErrors('applications');
        $this->assertSame(['Verified', 'Verified', 'Verified'], array_map([$this, 'step'], $ids));
        $submit(['applications' => [$ids[0], $ids[2]], 'reason' => 'Mas kailangan ayon sa social worker'])->assertSessionHas('success');
        $this->assertSame(['Endorsed', 'Verified', 'Endorsed'], array_map([$this, 'step'], $ids));
        $this->assertStringContainsString('Mas kailangan', DB::table('system_activity_logs')->where('action', 'social_pension_list_submitted')->value('description'));
        $this->assertSame([0, 1], [IncentiveBatches::inStage('ready'), IncentiveBatches::inStage('submitted')]);
        $this->asHead()->get(route('admin.head.incentive_batches.show', 1))->assertOk()->assertSee('With the DSWD')->assertSee('Waiting list');
        $this->asHead()->post(route('admin.head.incentive_batches.payout', 1), [])->assertNotFound();

        // Approved by the DSWD: a pensioner now. The other one keeps their place.
        $answer = fn (array $data) => $this->asHead()->post(route('admin.head.incentive_batches.approve', 1), $data);
        $answer(['approved' => [$ids[0]]])->assertSessionHasErrors('go_signal');
        $answer(['approved' => [$ids[0]], 'go_signal' => 1])->assertSessionHas('success');
        $this->assertSame(['Claimed', 'Verified', 'Verified'], array_map([$this, 'step'], $ids));
        $this->assertSame(['Yes', null, null], $seniors->map(fn ($senior) => DB::table('seniors')->find($senior->id)->social_pensioner)->all());
        $batch = DB::table('incentive_application_batches')->first();
        $this->assertSame('done', IncentiveBatches::stage($batch, IncentiveBatches::progress($batch)->total));
        $this->assertSame([0, 0], [(int) SeniorIncentives::outcomes()->claimed_amount, SeniorIncentives::outcomes()->claimed]);
        $this->asHead()->get(route('admin.head.incentive_batches.show', 1))->assertOk()->assertSee('Approved by the DSWD (1)')
            ->assertSee('not on the pension roster yet')->assertSee(route('admin.head.allowances.create', ['kind' => 'pension']), false);
        // Not on a pension roster yet: the Head is reminded to add them to the next one.
        $this->assertSame([(int) $seniors[0]->id], \App\Services\SocialPension::notOnRoster());
        $this->withoutMiddleware()->withSession(['senior_id' => $seniors[1]->id, 'portal_locale' => 'en'])->get(route('senior.incentives'))->assertOk()->assertSee('Waiting list');

        // The waiting list joins the next batch with the date they first applied.
        $since = DB::table('service_applications')->where('id', $ids[1])->value('applied_at');
        $this->open(['title' => 'Social Pension 2'])->assertSessionHas('success');
        $this->assertSame([1, 2, 2], array_map(fn ($id) => (int) DB::table('service_applications')->where('id', $id)->value('application_batch_id'), $ids));
        $this->assertSame($since, DB::table('service_applications')->where('id', $ids[1])->value('applied_at'));
        $this->assertSame(0, (int) DB::table('incentive_application_batches')->where('id', 2)->value('notified_count'));
    }

    public function test_other_pages_open_with_the_program(): void
    {
        $this->open();
        $this->applied($this->pensionSenior(70), 1, 'Claimed');
        $this->pensionSenior(64, ['first_name' => 'Berto']);

        $this->asHead()->get(route('admin.head.incentive_batches'))->assertOk()->assertSee('Slots from the DSWD');
        $report = SeniorIncentives::report(['program' => 'social_pension']);
        $this->assertSame(['available', 'claimed'], $report->pluck('bucket')->sort()->values()->all());
        $this->assertFalse($report->contains('ending_soon', true));
        $this->assertSame('Approved by DSWD', $report->firstWhere('bucket', 'claimed')->step_label);
        $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 2])->get(route('admin.encoder.incentives', ['status' => 'all']))->assertOk()->assertSee('Approved by DSWD');
        // Running the migration again does not add the program twice.
        (require database_path('migrations/2027_01_07_000001_add_social_pension_program.php'))->up();
        $this->assertSame(1, DB::table('osca_services')->where('program_key', 'social_pension')->count());
    }
}
