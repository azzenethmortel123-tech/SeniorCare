<?php

namespace Tests\Feature;

use App\Models\SeniorHealthUpdate;
use App\Models\SeniorIllness;
use App\Services\SeniorHealthFlags;
use App\Services\SeniorHealthUpdateService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorHealthFlagsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
            $table->string('has_illnesses')->nullable();
            $table->timestamp('health_check_at')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_illnesses', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('illness_name');
            $table->string('treatment_status')->nullable();
            $table->boolean('contagious_if_untreated')->nullable();
            $table->text('contagious_note')->nullable();
            $table->timestamps();
        });

        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
    }

    private function senior(string $last, array $attributes = []): int
    {
        return DB::table('seniors')->insertGetId($attributes + [
            'first_name' => 'Maria',
            'last_name' => $last,
            'birthdate' => now()->subYears(70)->toDateString(),
            'barangay_id' => 1,
        ]);
    }

    private function illness(int $seniorId, string $name, string $status): void
    {
        $assessment = SeniorIllness::contagionAssessment($name);
        DB::table('senior_illnesses')->insert([
            'senior_id' => $seniorId,
            'illness_name' => $name,
            'treatment_status' => $status,
            'contagious_if_untreated' => $assessment['contagious_if_untreated'],
        ]);
    }

    public function test_only_untreated_illnesses_are_flagged_with_priority_first(): void
    {
        $treated = $this->senior('Treated');
        $this->illness($treated, 'Hypertension', 'Oo');
        $checkUp = $this->senior('Checkup', ['birthdate' => now()->subYears(90)->toDateString()]);
        $this->illness($checkUp, 'Arthritis', 'Hindi');
        $contagious = $this->senior('Contagious');
        $this->illness($contagious, 'Pulmonary Tuberculosis', 'Hindi');
        $unknown = $this->senior('Unknown', ['birthdate' => now()->subYears(65)->toDateString()]);
        $this->illness($unknown, 'Something Else', 'Hindi');

        $flagged = app(SeniorHealthFlags::class)->flagged();

        $this->assertSame([$contagious, $unknown, $checkUp], $flagged->pluck('senior_id')->all());
        $this->assertSame(['Pulmonary Tuberculosis'], $flagged[0]->contagious->all());
        $this->assertTrue($flagged[1]->contagious->isEmpty());
        $this->assertSame(['Something Else'], $flagged[1]->to_assess->all());
        $this->assertSame(SeniorHealthFlags::CHECK_UP, $flagged[2]->level);
    }

    public function test_inactive_deceased_and_rejected_seniors_are_not_flagged(): void
    {
        foreach ([['active' => 0], ['is_deceased' => 1], ['status' => 'Rejected']] as $i => $attributes) {
            $this->illness($this->senior("Out{$i}", $attributes), 'Arthritis', 'Hindi');
        }
        $this->illness($pending = $this->senior('Pending', ['status' => 'Pending']), 'Arthritis', 'Hindi');

        $this->assertSame([$pending], app(SeniorHealthFlags::class)->flagged()->pluck('senior_id')->all());
    }

    public function test_filters_by_illness_including_others(): void
    {
        $listed = $this->senior('Listed');
        $this->illness($listed, 'Arthritis', 'Hindi');
        $other = $this->senior('Other');
        $this->illness($other, 'Gout', 'Hindi');
        $flags = app(SeniorHealthFlags::class);

        $this->assertSame([$other], $flags->flagged(['illness' => 'others'])->pluck('senior_id')->all());
        $this->assertSame([$listed], $flags->flagged(['illness' => 'Arthritis'])->pluck('senior_id')->all());
    }

    public function test_letter_never_names_hiv(): void
    {
        $seniorId = $this->senior('Private');
        $this->illness($seniorId, 'HIV', 'Hindi');
        $this->illness($seniorId, 'Arthritis', 'Hindi');
        $flags = app(SeniorHealthFlags::class);

        $this->assertSame(['Arthritis'], $flags->letterConditions($flags->forSenior($seniorId))->all());
    }

    public function test_health_check_is_due_until_answered_this_quarter(): void
    {
        $this->assertTrue(SeniorHealthFlags::checkIsDue((object) ['health_check_at' => null]));
        $this->assertTrue(SeniorHealthFlags::checkIsDue((object) ['health_check_at' => now()->subMonths(4)]));
        $this->assertFalse(SeniorHealthFlags::checkIsDue((object) ['health_check_at' => now()]));
    }

    public function test_senior_answers_the_health_check_verified_or_not(): void
    {
        $seniorId = $this->senior('Waiting', ['status' => 'Pending']);
        $this->illness($seniorId, 'Arthritis', 'Oo');

        $this->seniorPost($seniorId, [
            'illnesses' => [
                ['name' => 'Arthritis', 'selected' => 1, 'treatment_status' => 'Hindi'],
                ['name' => 'Hypertension'],
            ],
            'other_illness_name' => 'Gout',
            'other_illness_treatment' => 'Oo',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Arthritis' => 'Hindi', 'Gout' => 'Oo'],
            DB::table('senior_illnesses')->where('senior_id', $seniorId)->orderBy('illness_name')->pluck('treatment_status', 'illness_name')->all());
        $this->assertNotNull(DB::table('seniors')->where('id', $seniorId)->value('health_check_at'));
        $this->assertSame('Yes', DB::table('seniors')->where('id', $seniorId)->value('has_illnesses'));
    }

    public function test_health_check_needs_an_answer(): void
    {
        $seniorId = $this->senior('Blank');

        $this->seniorPost($seniorId, ['illnesses' => []])->assertSessionHasErrors('illnesses');
        $this->seniorPost($seniorId, ['illnesses' => [['name' => 'Arthritis', 'selected' => 1]]])->assertSessionHasErrors('illnesses');
        $this->assertNull(DB::table('seniors')->where('id', $seniorId)->value('health_check_at'));

        session()->forget('errors');
        $this->seniorPost($seniorId, ['no_illness' => 1])->assertSessionHasNoErrors();
        $this->assertSame('No', DB::table('seniors')->where('id', $seniorId)->value('has_illnesses'));
    }

    private function seniorPost(int $seniorId, array $data)
    {
        DB::table('seniors')->where('id', $seniorId)->update(['status' => DB::table('seniors')->where('id', $seniorId)->value('status')]);

        return $this->withoutMiddleware()
            ->withSession(['senior_id' => $seniorId])
            ->post(route('senior.health_profile.check'), $data);
    }

    private function letterResponse(int $seniorId)
    {
        Schema::create('osca_members', function ($table) {
            $table->id();
            $table->string('group_key');
            $table->string('member_name');
            $table->string('position');
            $table->timestamp('archived_at')->nullable();
        });
        DB::table('osca_members')->insert([
            ['group_key' => 'office_leader', 'member_name' => 'First Listed', 'position' => 'Municipal Social Welfare and Development Officer'],
            ['group_key' => 'office_leader', 'member_name' => 'The Signatory', 'position' => 'OSCA Head'],
        ]);
        $audit = $this->createMock(\App\Services\AuditLogService::class);
        $this->app->instance(\App\Services\AuditLogService::class, $audit);

        return $this->withoutMiddleware()
            ->withSession(['admin_id' => 1, 'role' => 'head_admin', 'full_name' => 'Head'])
            ->get(route('admin.reports.health.letter', $seniorId));
    }

    public function test_letter_carries_the_senior_and_is_signed_by_the_osca_head(): void
    {
        $seniorId = $this->senior('Santos', ['first_name' => 'Ana']);
        $this->illness($seniorId, 'Pulmonary Tuberculosis', 'Hindi');

        $this->letterResponse($seniorId)->assertOk()
            ->assertSee('Ana Santos')
            ->assertSee('Barangay Poblacion')
            ->assertSee('Pulmonary Tuberculosis')
            ->assertSee('as soon as possible')
            ->assertSee('The Signatory')
            ->assertDontSee('First Listed');
    }

    public function test_letter_for_hiv_alone_does_not_reveal_it(): void
    {
        $seniorId = $this->senior('Private');
        $this->illness($seniorId, 'HIV', 'Hindi');

        $this->letterResponse($seniorId)->assertOk()
            ->assertSee('a health concern that needs assessment')
            ->assertDontSee('HIV');
    }

    public function test_no_letter_when_everything_is_treated(): void
    {
        $seniorId = $this->senior('Fine');
        $this->illness($seniorId, 'Arthritis', 'Oo');

        $this->letterResponse($seniorId)->assertRedirect(route('admin.reports.health'));
    }

    public function test_unticked_illness_in_health_update_stops_flagging(): void
    {
        $this->assertFalse(Schema::hasTable('senior_health_updates'));
        Schema::create('senior_health_updates', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            foreach (['quarter', 'year'] as $column) {
                $table->integer($column);
            }
            foreach (['weight_kg', 'height_in', 'general_condition', 'notes', 'annual_income', 'receives_pension', 'pension_source',
                'org_affiliated', 'org_position', 'medication', 'other_health_concerns', 'assistance_received', 'assistance_needed',
                'review_status', 'recorded_by_type', 'recorded_by_id', 'submitted_at'] as $column) {
                $table->text($column)->nullable();
            }
            $table->timestamps();
        });
        Schema::create('senior_health_update_illnesses', function ($table) {
            $table->id();
            $table->unsignedBigInteger('health_update_id');
            $table->string('illness_name');
            $table->string('treatment_status')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        $seniorId = $this->senior('Recovered');
        $this->illness($seniorId, 'Arthritis', 'Hindi');

        app(SeniorHealthUpdateService::class)->submit($seniorId, ['illnesses' => ['Arthritis' => ['name' => 'Arthritis', 'treatment_status' => 'Hindi']]]);

        $this->assertInstanceOf(SeniorHealthUpdate::class, SeniorHealthUpdate::first());
        $this->assertTrue(app(SeniorHealthFlags::class)->flagged()->isEmpty());
    }

    public function test_senior_changes_the_treatment_of_own_illnesses_only(): void
    {
        $this->activityLogTable();
        $mine = $this->senior('Mine');
        $other = $this->senior('Other');
        $this->illness($mine, 'Arthritis', 'Hindi');
        $this->illness($other, 'Gout', 'Hindi');
        $myIllness = DB::table('senior_illnesses')->where('senior_id', $mine)->value('id');
        $otherIllness = DB::table('senior_illnesses')->where('senior_id', $other)->value('id');

        $this->withoutMiddleware()->withSession(['senior_id' => $mine])
            ->post(route('senior.health_update.illnesses'), ['treatment' => [$myIllness => 'Oo', $otherIllness => 'Oo']])
            ->assertRedirect(route('senior.health_update'))
            ->assertSessionHasNoErrors();

        $this->assertSame('Oo', DB::table('senior_illnesses')->where('id', $myIllness)->value('treatment_status'));
        $this->assertSame('Hindi', DB::table('senior_illnesses')->where('id', $otherIllness)->value('treatment_status'));
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'illness_treatment_updated')->count());

        $this->withoutMiddleware()->withSession(['senior_id' => $mine])
            ->post(route('senior.health_update.illnesses'), ['treatment' => [$myIllness => 'Maybe']])
            ->assertSessionHasErrors('treatment.' . $myIllness);
    }

    public function test_illness_trends_count_each_senior_once_by_period_and_barangay(): void
    {
        DB::table('barangays')->insert(['id' => 2, 'name' => 'Other']);
        $a = $this->senior('A');
        $b = $this->senior('B');
        $c = $this->senior('C', ['barangay_id' => 2]);
        $gone = $this->senior('Gone', ['is_deceased' => 1]);
        $thisYear = now()->startOfYear()->addDays(5);
        $lastYear = $thisYear->copy()->subYear();
        foreach ([
            [$a, 'HIV', 'Oo', $thisYear], [$a, 'hiv ', 'Oo', $thisYear], [$b, 'Hiv', 'Hindi', $thisYear],
            [$c, 'high  blood', 'Hindi', $thisYear], [$gone, 'HIV', 'Hindi', $thisYear], [$b, 'Gout', 'Hindi', $lastYear],
        ] as [$senior, $name, $status, $at]) {
            DB::table('senior_illnesses')->insert(['senior_id' => $senior, 'illness_name' => $name, 'treatment_status' => $status, 'created_at' => $at]);
        }

        $year = \App\Services\IllnessTrends::build(request()->duplicate(['trend' => 'year']));
        $rows = collect($year['rows'])->keyBy('name');
        $this->assertSame(2, $rows['HIV']['count']);
        $this->assertSame(1, $rows['HIV']['treated']);
        $this->assertSame(2, $rows['HIV']['change']);
        $this->assertSame(1, $rows['High Blood']['count']);
        $this->assertFalse($rows->has('Gout'));
        $this->assertSame(3, $year['seniors']);

        $barangay = \App\Services\IllnessTrends::build(request()->duplicate(['trend' => 'all']), 2);
        $this->assertSame(['High Blood'], collect($barangay['rows'])->pluck('name')->all());
    }

    private function activityLogTable(): void
    {
        Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }
}
