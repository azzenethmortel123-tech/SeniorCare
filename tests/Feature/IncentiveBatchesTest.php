<?php

namespace Tests\Feature;

use App\Services\IncentiveBatches;
use App\Services\SeniorIncentives;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Incentives can only be applied for while the OSCA Head has an open batch. Uses the same tables as SeniorIncentivesTest. */
class IncentiveBatchesTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2027_01_06_000001_create_incentive_application_batches.php'))->up();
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
        IncentiveBatches::flush();
        Storage::fake('local');
        Storage::fake('public');
    }

    private function asHead()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1]);
    }

    private function openBatch(array $overrides = [])
    {
        return $this->asHead()->post(route('admin.head.incentive_batches.store'), array_merge([
            'program' => 'provincial', 'title' => 'Provincial 1st batch', 'brackets' => [85], 'deadline' => today()->addDays(10)->toDateString(),
        ], $overrides));
    }

    private function apply(object $senior, string $slug)
    {
        return $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.services'), [
            'service_slug' => $slug,
            'requirement_files' => [
                0 => UploadedFile::fake()->create('osca-id.pdf', 10, 'application/pdf'),
                1 => UploadedFile::fake()->create('birth.pdf', 10, 'application/pdf'),
                2 => UploadedFile::fake()->create('residency.pdf', 10, 'application/pdf'),
            ],
        ]);
    }

    public function test_senior_sees_the_bracket_but_cannot_apply_until_a_batch_opens(): void
    {
        $senior = $this->senior(87);
        $slug = SeniorIncentives::slug('provincial', 85);

        $this->assertSame(85, SeniorIncentives::claimable($senior)['provincial']);
        $this->assertSame([], SeniorIncentives::openClaimable($senior));
        $this->assertNull(SeniorIncentives::popupFor($senior));
        $this->assertSame('Not yet open', collect(SeniorIncentives::ladderFor($senior)['provincial'])->pluck('state', 'age')['85-89']);
        $this->apply($senior, $slug)->assertOk();
        $this->assertSame(0, DB::table('service_applications')->count());

        $this->openBatch()->assertSessionHas('success');
        $this->assertSame(['provincial' => 85], SeniorIncentives::openClaimable($senior));
        $this->apply($senior, $slug)->assertOk();
        $this->assertSame(DB::table('incentive_application_batches')->value('id'), DB::table('service_applications')->value('application_batch_id'));
    }

    public function test_opening_notifies_only_the_chosen_bracket_and_one_batch_at_a_time(): void
    {
        $inside = $this->senior(86);
        $other = $this->senior(92);
        $this->senior(70);

        $this->openBatch()->assertRedirect(route('admin.head.incentive_batches.show', 1));
        $this->assertSame([$inside->id], DB::table('notifications')->where('recipient_type', 'senior')->pluck('recipient_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame(1, (int) DB::table('incentive_application_batches')->value('notified_count'));
        $this->assertSame([], SeniorIncentives::openClaimable($other));

        $this->openBatch(['title' => 'Again'])->assertSessionHas('error');
        $this->assertSame(1, DB::table('incentive_application_batches')->count());
        // Brackets of another incentive are refused.
        $this->openBatch(['program' => 'national', 'brackets' => [97]])->assertSessionHasErrors('brackets');
    }

    public function test_no_more_applications_after_the_deadline_or_after_closing(): void
    {
        $senior = $this->senior(87);
        $this->openBatch();
        $this->travel(11)->days();
        IncentiveBatches::flush();
        $this->assertSame([], SeniorIncentives::openClaimable($senior));
        $this->asHead()->post(route('admin.head.incentive_batches.deadline', 1), ['deadline' => today()->addDays(5)->toDateString()])->assertSessionHas('error');

        // Whoever missed it can apply in the next batch.
        $this->openBatch(['title' => '2nd batch', 'deadline' => today()->addDays(5)->toDateString()]);
        $this->assertSame(['provincial' => 85], SeniorIncentives::openClaimable($senior));
        $this->asHead()->post(route('admin.head.incentive_batches.close', 2))->assertSessionHas('success');
        $this->assertSame([], SeniorIncentives::openClaimable($senior));
    }

    public function test_yearly_bracket_covers_every_age_from_101(): void
    {
        $this->openBatch(['program' => 'municipal', 'brackets' => [101]]);

        $this->assertSame(['municipal' => 103], SeniorIncentives::openClaimable($this->senior(103)));
        $this->assertSame([], SeniorIncentives::openClaimable($this->senior(86)));
    }

    public function test_financial_incentives_page_has_the_amount_and_services_page_no_longer_lists_them(): void
    {
        $senior = $this->senior(87);
        $page = fn (string $route, array $query = []) => $this->withoutMiddleware()->withSession(['senior_id' => $senior->id, 'portal_locale' => 'en'])->get(route($route, $query));
        $applyDialog = 'serviceApply-' . SeniorIncentives::slug('provincial', 85);

        $page('senior.incentives')->assertOk()->assertSee('Provincial Age Incentive')->assertSee('85-89')->assertSee('₱2,000.00')->assertDontSee($applyDialog);
        $this->openBatch();
        $page('senior.incentives')->assertOk()->assertSee($applyDialog);
        $page('senior.services')->assertOk()->assertDontSee($applyDialog);
        // Older links to an incentive on Services still work.
        $slug = SeniorIncentives::slug('provincial', 85);
        $page('senior.services', ['apply' => $slug])->assertRedirect(route('senior.incentives', ['apply' => $slug]));
    }

    public function test_returned_application_is_corrected_by_the_senior_even_after_the_deadline(): void
    {
        (require database_path('migrations/2026_11_02_000002_add_senior_self_service_tables.php'))->up();
        $senior = $this->senior(87);
        $this->openBatch();
        $this->apply($senior, SeniorIncentives::slug('provincial', 85));
        $id = DB::table('service_applications')->value('id');

        $this->asHead()->post(route('admin.reports.incentives.return', $id), ['reason' => 'Malabo ang Birth Certificate'])->assertSessionHas('success');
        $this->assertSame('returned', SeniorIncentives::report()->firstWhere('application_id', $id)->bucket);
        $this->assertSame(1, DB::table('notifications')->where('type', 'document_requested')->where('recipient_id', $senior->id)->count());

        $this->travel(11)->days();
        IncentiveBatches::flush();
        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->get(route('senior.incentives'))->assertOk()->assertSee('Malabo ang Birth Certificate');
        $this->withoutMiddleware()->withSession(['senior_id' => $senior->id])->post(route('senior.applications.upload_document', $id), [
            'documents' => [UploadedFile::fake()->create('birth-clear.pdf', 10, 'application/pdf')],
        ])->assertSessionHas('success');
        $row = SeniorIncentives::report()->firstWhere('application_id', $id);
        $this->assertSame('pending', $row->bucket);
        $this->assertContains('birth-clear.pdf', $row->files);
        $this->assertSame(1, DB::table('notifications')->where('type', 'requested_document_uploaded')->where('recipient_role', 'head_admin')->count());

        $this->assertTrue(SeniorIncentives::verify($id));
        $this->asHead()->post(route('admin.reports.incentives.return', $id), ['reason' => 'x'])->assertSessionHas('error');
    }

    public function test_progress_counts_by_barangay_and_the_pages_open(): void
    {
        $applied = $this->senior(87);
        $this->senior(88, ['first_name' => 'Berto', 'last_name' => 'Cruz', 'barangay_id' => 2]);
        $this->openBatch();
        $this->apply($applied, SeniorIncentives::slug('provincial', 85));

        $progress = IncentiveBatches::progress(DB::table('incentive_application_batches')->first());
        $this->assertSame([1, 0], [$progress->barangays['Poblacion']->to_verify, $progress->barangays['Poblacion']->waiting]);
        $this->assertSame([0, 1], [$progress->barangays['Manihala']->applied, $progress->barangays['Manihala']->waiting]);

        $this->asHead()->get(route('admin.head.incentive_batches'))->assertOk()->assertSee('Provincial 1st batch');
        $this->asHead()->get(route('admin.head.incentive_batches.show', 1))->assertOk()->assertSee('Cruz, Berto')->assertSee('Close now');
    }
}
