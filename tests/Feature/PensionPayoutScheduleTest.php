<?php

namespace Tests\Feature;

use App\Services\PensionPayoutSchedule;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PensionPayoutScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('social_pension_roster_imports', function ($table) {
            $table->id();
            $table->string('file_name')->default('roster.xlsx');
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->unsignedInteger('row_count')->default(2);
            $table->unsignedInteger('matched_count')->default(2);
            $table->timestamp('submitted_at')->nullable();
            $table->string('release_title')->nullable();
            $table->string('funding_level', 40)->nullable();
            $table->string('funding_agency', 150)->nullable();
            $table->decimal('total_budget', 12, 2)->nullable();
            $table->decimal('social_pension_monthly_amount', 10, 2)->nullable();
            $table->unsignedTinyInteger('social_pension_coverage_months')->nullable();
            $table->date('payout_date')->nullable();
            $table->string('payout_time', 20)->nullable();
            $table->string('payout_venue')->nullable();
            $table->string('payout_status', 20)->nullable();
            $table->string('payout_proposed_by_role', 30)->nullable();
            $table->unsignedBigInteger('payout_proposed_by')->nullable();
            $table->timestamp('payout_proposed_at')->nullable();
            $table->text('payout_note')->nullable();
            $table->timestamp('payout_agreed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('allowance_releases', function ($table) {
            $table->id();
            $table->string('title');
            $table->date('date_released')->nullable();
            $table->string('release_type')->nullable();
            $table->string('funding_level', 40)->nullable();
            $table->string('funding_agency', 150)->nullable();
            $table->boolean('archived')->default(false);
            $table->timestamp('funds_released_at')->nullable();
            $table->unsignedBigInteger('funds_released_by')->nullable();
            $table->text('treasurer_note')->nullable();
            $table->timestamps();
        });
        Schema::create('allowances', function ($table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status')->default('Not Yet Claimed');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('osca_id_no')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
        });
        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('notifications', function ($table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function ($table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
        Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->string('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
    }

    private function roster(string $fundingLevel): int
    {
        return DB::table('social_pension_roster_imports')->insertGetId([
            'release_title' => 'Q1 Social Pension',
            'funding_level' => $fundingLevel,
            'total_budget' => 6000,
            'social_pension_monthly_amount' => 1000,
            'social_pension_coverage_months' => 3,
            'submitted_at' => now(),
        ]);
    }

    private function as(string $role)
    {
        return $this->withoutMiddleware()->withSession(['role' => $role, 'admin_id' => 7]);
    }

    public function test_lgu_funded_payout_date_is_set_by_the_mswdo_only_and_never_today(): void
    {
        $id = $this->roster('municipal');

        $this->as('lgu_admin')->post(route('admin.lgu.payouts.propose', $id), ['payout_date' => today()->addDays(5)->toDateString()])
            ->assertForbidden();
        $this->as('mswdo_president')->post(route('admin.mswdo.payouts.propose', $id), ['payout_date' => today()->toDateString()])
            ->assertSessionHasErrors('payout_date');
        $this->as('mswdo_president')->post(route('admin.mswdo.payouts.propose', $id), [
            'payout_date' => today()->addDays(5)->toDateString(), 'payout_time' => '08:00', 'payout_venue' => 'Covered court',
        ])->assertRedirect();

        $batch = DB::table('social_pension_roster_imports')->find($id);
        $this->assertSame('agreed', $batch->payout_status);
        $this->assertSame(today()->addDays(5)->toDateString(), PensionPayoutSchedule::agreedDate($batch));
        $roles = DB::table('notifications')->where('type', 'pension_payout_agreed')->pluck('recipient_role')->all();
        $this->assertContains('head_admin', $roles);
        $this->assertContains('treasurer', $roles);
    }

    public function test_dswd_payout_date_is_proposed_by_one_side_and_accepted_by_the_other(): void
    {
        $id = $this->roster('national');

        $this->as('lgu_admin')->post(route('admin.lgu.payouts.propose', $id), ['payout_date' => today()->addWeek()->toDateString()])
            ->assertRedirect();
        $this->assertSame('proposed', DB::table('social_pension_roster_imports')->where('id', $id)->value('payout_status'));
        $this->assertSame('mswdo_president', DB::table('notifications')->where('type', 'pension_payout_proposed')->value('recipient_role'));
        $this->assertNull(PensionPayoutSchedule::agreedDate(DB::table('social_pension_roster_imports')->find($id)));

        // The LGU cannot accept its own proposal; the MSWDO can.
        $this->as('lgu_admin')->post(route('admin.lgu.payouts.accept', $id))->assertSessionHas('error');
        $this->as('mswdo_president')->post(route('admin.mswdo.payouts.accept', $id))->assertSessionHas('success');

        $batch = DB::table('social_pension_roster_imports')->find($id);
        $this->assertSame('agreed', $batch->payout_status);
        $this->assertSame(today()->addWeek()->toDateString(), PensionPayoutSchedule::agreedDate($batch));
    }

    public function test_the_mswdo_can_answer_a_dswd_proposal_with_another_date(): void
    {
        $id = $this->roster('national');
        $this->as('lgu_admin')->post(route('admin.lgu.payouts.propose', $id), ['payout_date' => today()->addWeek()->toDateString()]);
        $this->as('mswdo_president')->post(route('admin.mswdo.payouts.propose', $id), ['payout_date' => today()->addDays(10)->toDateString()]);

        $batch = DB::table('social_pension_roster_imports')->find($id);
        $this->assertSame('proposed', $batch->payout_status);
        $this->assertSame('mswdo_president', $batch->payout_proposed_by_role);
        $this->assertSame('accept', PensionPayoutSchedule::actionFor($batch, 'lgu_admin'));
    }

    public function test_quarterly_reminder_goes_out_in_the_2nd_week_of_the_month_before_once(): void
    {
        $this->assertStringStartsWith('skipped', PensionPayoutSchedule::quarterlyReminder(Carbon::create(2027, 2, 5)));
        $this->assertStringStartsWith('skipped', PensionPayoutSchedule::quarterlyReminder(Carbon::create(2027, 3, 10)));

        $this->assertStringStartsWith('reminded', PensionPayoutSchedule::quarterlyReminder(Carbon::create(2027, 2, 9)));
        $this->assertStringStartsWith('skipped', PensionPayoutSchedule::quarterlyReminder(Carbon::create(2027, 2, 20)));
        $this->assertSame(['lgu_admin', 'mswdo_president', 'head_admin'], DB::table('notifications')->where('type', 'pension_quarter_reminder')->orderBy('id')->pluck('recipient_role')->all());
        $this->assertStringContainsString('March 2027', DB::table('notifications')->where('recipient_role', 'lgu_admin')->value('title'));

        $this->assertStringStartsWith('reminded', PensionPayoutSchedule::quarterlyReminder(Carbon::create(2027, 5, 8)));
    }

    public function test_treasurer_sees_payouts_prints_the_payroll_and_records_the_funds(): void
    {
        $this->roster('municipal');
        DB::table('social_pension_roster_imports')->update(['payout_status' => 'agreed', 'payout_date' => today()->addDays(3)->toDateString()]);
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('seniors')->insert(['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'osca_id_no' => 'BAN-1', 'barangay_id' => 1]);
        $releaseId = DB::table('allowance_releases')->insertGetId(['title' => 'Q1 Social Pension', 'date_released' => today()->addDays(3), 'release_type' => 'pension', 'funding_level' => 'municipal']);
        DB::table('allowances')->insert(['allowance_release_id' => $releaseId, 'senior_id' => 1, 'amount' => 3000]);

        $this->as('treasurer')->get(route('admin.treasurer.index'))->assertOk()
            ->assertSee('Q1 Social Pension')->assertSee('To release');
        $this->as('treasurer')->get(route('admin.treasurer.payroll', $releaseId))->assertOk()
            ->assertSee('PENSION PAYROLL')->assertSee('Santos, Ana')->assertSee('₱3,000.00');
        $this->as('treasurer')->post(route('admin.treasurer.release_funds', $releaseId), ['treasurer_note' => 'Cash advance OR 123'])
            ->assertSessionHas('success');

        $this->assertNotNull(DB::table('allowance_releases')->where('id', $releaseId)->value('funds_released_at'));
        $this->assertTrue(DB::table('notifications')->where('type', 'pension_funds_released')->where('recipient_role', 'head_admin')->exists());
        $this->as('treasurer')->post(route('admin.treasurer.release_funds', $releaseId))->assertSessionHas('error');

        $this->assertContains('admin.role:treasurer', Route::getRoutes()->getByName('admin.treasurer.index')->gatherMiddleware());
        $this->assertContains('admin.role:mswdo_president', Route::getRoutes()->getByName('admin.mswdo.payouts.propose')->gatherMiddleware());
    }

    public function test_mswdo_and_lgu_pages_show_what_each_side_can_do(): void
    {
        $lguFunded = $this->roster('municipal');
        $dswd = $this->roster('national');

        $this->as('mswdo_president')->get(route('admin.mswdo.payouts'))->assertOk()
            ->assertSee('Set the payout date')->assertSee('Propose a payout date')
            ->assertSee('min="' . today()->addDay()->toDateString() . '"', false);
        $this->as('lgu_admin')->get(route('admin.lgu.payouts'))->assertOk()
            ->assertSee('LGU-funded: the MSWDO sets the payout date.')
            ->assertSee(route('admin.lgu.payouts.propose', $dswd), false)
            ->assertDontSee(route('admin.lgu.payouts.propose', $lguFunded), false);
    }
}
