<?php

namespace Tests\Feature;

use App\Services\IncentivePayouts;
use App\Services\SeniorBenefitsReceived;
use App\Services\SeniorIncentives;
use App\Services\SeniorRepresentatives;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Saved representatives (kinatawan) and "Mga Natanggap Ko". */
class SeniorRepresentativesAndBenefitsTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2027_01_14_000001_create_senior_representatives_table.php'))->up();
        Schema::create('system_activity_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangay_admin_accounts')->insert([['id' => 11, 'barangay_id' => 1], ['id' => 12, 'barangay_id' => 2]]);
        Schema::create('allowance_releases', function ($table) {
            $table->id(); $table->string('title'); $table->date('date_released')->nullable(); $table->boolean('archived')->default(true);
            $table->string('approval_status')->nullable(); $table->string('release_type')->default('pension'); $table->string('program_key')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id(); $table->unsignedBigInteger('allowance_release_id'); $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 12, 2)->default(0); $table->string('status'); $table->string('representative_name')->nullable();
            $table->date('date_released')->nullable(); $table->timestamp('claimed_at')->nullable(); $table->timestamps();
        });
    }

    private function asBarangay(int $barangayId)
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 10 + $barangayId, 'full_name' => 'Rosa Reyes']);
    }

    public function test_the_senior_saves_and_removes_representatives_up_to_three(): void
    {
        $senior = $this->senior(70);
        $other = $this->senior(70);
        $as = fn () => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id, 'senior_name' => 'Ana Santos']);

        $as()->post(route('senior.representatives.store'), ['full_name' => 'Maria  Santos', 'relation' => 'Daughter', 'phone' => '0917 123 4567'])
            ->assertRedirect(route('senior.profile') . '#my-representatives')->assertSessionHas('rep_success');
        $rep = SeniorRepresentatives::first($senior->id);
        $this->assertSame(['Maria Santos', 'Daughter', '0917 123 4567', 'senior'], [$rep->full_name, $rep->relation, $rep->phone, $rep->added_by_type]);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'senior_representative_added', 'target_id' => (string) $senior->id]);

        // A relation outside the list and a missing name are refused (in the representative error bag).
        $as()->post(route('senior.representatives.store'), ['full_name' => '', 'relation' => 'Neighbor']);
        $this->assertSame(1, SeniorRepresentatives::for($senior->id)->count());
        $this->assertNotEmpty(session('errors')->getBag('representative')->get('full_name'));

        $as()->post(route('senior.representatives.store'), ['full_name' => 'Jose Santos', 'relation' => 'Son']);
        $as()->post(route('senior.representatives.store'), ['full_name' => 'Lita Cruz', 'relation' => 'Caregiver']);
        $as()->post(route('senior.representatives.store'), ['full_name' => 'Fourth Person', 'relation' => 'Other'])->assertSessionHas('rep_error');
        $this->assertSame(SeniorRepresentatives::MAX, SeniorRepresentatives::for($senior->id)->count());

        // Another senior's representative cannot be removed.
        $foreign = SeniorRepresentatives::add($other->id, ['full_name' => 'Not Yours', 'relation' => 'Son'], 'senior', null);
        $as()->post(route('senior.representatives.remove', $foreign))->assertNotFound();
        $as()->post(route('senior.representatives.remove', $rep->id))->assertSessionHas('rep_success');
        $this->assertSame(['Jose Santos', 'Lita Cruz'], SeniorRepresentatives::for($senior->id)->pluck('full_name')->all());
        $this->assertSame(1, SeniorRepresentatives::for($other->id)->count());
    }

    public function test_the_barangay_adds_a_representative_for_its_own_senior_and_the_senior_is_told(): void
    {
        $own = $this->senior(70);
        $other = $this->senior(70, ['barangay_id' => 2]);

        $this->asBarangay(1)->from('/barangay/seniors/' . $own->id)
            ->post(route('admin.seniors.representatives.store', $own->id), ['full_name' => 'Pedro Santos', 'relation' => 'Spouse', 'address' => 'Purok 2'])
            ->assertRedirect('/barangay/seniors/' . $own->id . '#sp-representatives');
        $rep = SeniorRepresentatives::first($own->id);
        $this->assertSame(['Pedro Santos', 'staff', 'Rosa Reyes', 'Purok 2'], [$rep->full_name, $rep->added_by_type, $rep->added_by_name, $rep->address]);
        $this->assertDatabaseHas('notifications', ['recipient_type' => 'senior', 'recipient_id' => $own->id, 'type' => 'representative']);

        $this->asBarangay(1)->post(route('admin.seniors.representatives.store', $other->id), ['full_name' => 'Someone Else', 'relation' => 'Son'])->assertNotFound();
        $this->asBarangay(2)->post(route('admin.seniors.representatives.remove', [$own->id, $rep->id]))->assertNotFound();
        $this->asBarangay(1)->post(route('admin.seniors.representatives.remove', [$own->id, $rep->id]))->assertSessionHas('rep_success');
        $this->assertSame(0, SeniorRepresentatives::for($own->id)->count());
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'senior_representative_removed', 'target_id' => (string) $own->id]);
    }

    public function test_benefits_received_lists_claims_once_with_totals(): void
    {
        $senior = $this->senior(85);
        $this->assertSame('provincial', SeniorIncentives::programOf('provincial_incentive_85'));
        $incentiveAmount = (float) SeniorIncentives::amount('provincial', 85);

        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Q1 Social Pension', 'date_released' => '2026-03-10', 'approval_status' => 'approved', 'release_type' => 'pension', 'program_key' => null],
            ['id' => 2, 'title' => 'Rice Ayuda', 'date_released' => now()->subMonth()->toDateString(), 'approval_status' => 'approved', 'release_type' => 'aid', 'program_key' => null],
            ['id' => 3, 'title' => 'Provincial Incentive Payout', 'date_released' => now()->subDays(10)->toDateString(), 'approval_status' => 'approved', 'release_type' => IncentivePayouts::TYPE, 'program_key' => IncentivePayouts::key(9)],
            ['id' => 4, 'title' => 'Q4 Social Pension', 'date_released' => now()->addWeek()->toDateString(), 'approval_status' => 'approved', 'release_type' => 'pension', 'program_key' => null],
        ]);
        DB::table('allowances')->insert([
            ['allowance_release_id' => 1, 'senior_id' => $senior->id, 'amount' => 3000, 'status' => 'Claimed', 'representative_name' => 'Maria Santos', 'claimed_at' => '2026-03-10 09:00:00'],
            ['allowance_release_id' => 2, 'senior_id' => $senior->id, 'amount' => 500, 'status' => 'Claimed', 'representative_name' => null, 'claimed_at' => now()->subMonth()],
            ['allowance_release_id' => 3, 'senior_id' => $senior->id, 'amount' => $incentiveAmount, 'status' => 'Claimed', 'representative_name' => null, 'claimed_at' => now()->subDays(10)],
            ['allowance_release_id' => 4, 'senior_id' => $senior->id, 'amount' => 3000, 'status' => 'Not Yet Claimed', 'representative_name' => null, 'claimed_at' => null],
        ]);
        $app = fn (array $row) => DB::table('service_applications')->insertGetId($row + ['senior_id' => $senior->id, 'applied_at' => now(), 'created_at' => now(), 'updated_at' => now()]);
        // Paid through the payout list above: counted once, from the release.
        $app(['service_slug' => 'provincial_incentive_85', 'service_name' => 'Provincial Incentive', 'step_status' => 'Claimed', 'status' => 'Completed', 'payout_batch_id' => 9]);
        $idApp = $app(['service_slug' => 'id_replacement', 'service_name' => 'ID Replacement', 'step_status' => 'Claimed', 'status' => 'Completed']);
        DB::table('service_application_status_logs')->insert(['application_id' => $idApp, 'to_step_status' => 'Claimed', 'created_at' => now()->subDays(2)]);
        $app(['service_slug' => 'id_replacement', 'service_name' => 'Still Processing', 'step_status' => 'Ready for Pickup', 'status' => 'Completed']);
        $app(['service_slug' => 'social_pension_incentive_60', 'service_name' => 'Social Pension', 'step_status' => 'Claimed', 'status' => 'Completed']);

        $items = SeniorBenefitsReceived::for($senior->id);
        $this->assertSame(['ID Replacement', 'Provincial Incentive Payout', 'Rice Ayuda', 'Q1 Social Pension'], $items->pluck('title')->all());
        $this->assertSame(['service', 'incentive', 'aid', 'pension'], $items->pluck('kind')->all());
        $this->assertSame(now()->subDays(2)->toDateString(), substr($items[0]['date'], 0, 10), 'The date it became Claimed.');
        $this->assertSame('Maria Santos', $items[3]['representative']);

        $summary = SeniorBenefitsReceived::summary($items);
        $this->assertSame(3500.0 + $incentiveAmount, $summary['cash_total']);
        $this->assertSame(4, $summary['count']);

        // The senior's page, with the year filter.
        $page = $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->get(route('senior.benefits'));
        $page->assertOk()->assertSee('ID Replacement')->assertSee('Q1 Social Pension')->assertSee('Maria Santos')->assertDontSee('Still Processing')->assertDontSee('Q4 Social Pension');
        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->get(route('senior.benefits', ['year' => 2026]))
            ->assertOk()->assertSee('Q1 Social Pension');
    }

    public function test_an_incentive_claimed_without_a_payout_list_shows_its_amount(): void
    {
        $senior = $this->senior(85);
        DB::table('service_applications')->insert([
            'senior_id' => $senior->id, 'service_slug' => 'provincial_incentive_85', 'service_name' => 'Provincial Incentive', 'step_status' => 'Claimed',
            'status' => 'Completed', 'claimed_at' => now()->subDay(), 'representative_name' => 'Jose Santos', 'applied_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $item = SeniorBenefitsReceived::for($senior->id)->sole();
        $this->assertSame(['incentive', (float) SeniorIncentives::amount('provincial', 85), 'Jose Santos'], [$item['kind'], $item['amount'], $item['representative']]);
    }
}
