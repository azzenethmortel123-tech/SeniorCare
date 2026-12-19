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

    private function asEncoder()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 2]);
    }

    private function asBarangay(int $barangayId)
    {
        if (!Schema::hasTable('barangay_admin_accounts')) {
            Schema::create('barangay_admin_accounts', function ($table) {
                $table->id();
                $table->unsignedBigInteger('barangay_id');
                $table->string('role')->default('barangay_admin');
                $table->string('status')->default('Active');
                $table->string('brgy_staff_name')->nullable();
                $table->timestamp('archived_at')->nullable();
            });
        }
        DB::table('barangay_admin_accounts')->insertOrIgnore(['id' => 10 + $barangayId, 'barangay_id' => $barangayId]);

        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 10 + $barangayId, 'barangay_id' => $barangayId]);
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

        $this->asEncoder()->post(route('admin.encoder.incentives.return', $id), ['reason' => 'Malabo ang Birth Certificate'])->assertSessionHas('success');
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
        $this->assertSame(1, DB::table('notifications')->where('type', 'requested_document_uploaded')->where('recipient_role', 'encoder')->count());

        $this->assertTrue(SeniorIncentives::verify($id));
        $this->asEncoder()->post(route('admin.encoder.incentives.return', $id), ['reason' => 'x'])->assertSessionHas('error');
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

    public function test_encoder_verifies_and_the_head_only_rejects_after_that(): void
    {
        $senior = $this->senior(87);
        $this->openBatch();
        $this->apply($senior, SeniorIncentives::slug('provincial', 85));
        $id = DB::table('service_applications')->value('id');
        $this->assertSame(1, DB::table('notifications')->where('type', 'new_application')->where('recipient_role', 'encoder')->count());
        $this->assertSame(1, SeniorIncentives::toVerifyCount());

        $this->asEncoder()->get(route('admin.encoder.incentives'))->assertOk()->assertSee('Santos, Ana')->assertSee(route('admin.encoder.incentives.verify', $id), false);
        $this->asHead()->get(route('admin.reports.incentives'))->assertOk()->assertSee('With the Encoder')->assertDontSee(route('admin.reports.incentives.reject', $id), false);
        $this->asHead()->post(route('admin.reports.incentives.reject', $id), ['reason' => 'x'])->assertSessionHas('error');

        $this->asEncoder()->post(route('admin.encoder.incentives.verify', $id))->assertSessionHas('success');
        $this->assertSame(SeniorIncentives::VERIFIED, DB::table('service_applications')->value('step_status'));
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'incentive_verified')->count());
        // Once verified, it is with the OSCA Head.
        $this->asEncoder()->post(route('admin.encoder.incentives.reject', $id), ['reason' => 'x'])->assertSessionHas('error');
        $this->asHead()->post(route('admin.reports.incentives.reject', $id), ['reason' => 'Not qualified'])->assertSessionHas('success');
    }

    public function test_barangay_sees_and_reminds_only_its_own_seniors_once_a_day(): void
    {
        (require database_path('migrations/2026_11_02_000002_add_senior_self_service_tables.php'))->up();
        $own = $this->senior(87);
        $other = $this->senior(88, ['first_name' => 'Berto', 'last_name' => 'Cruz', 'barangay_id' => 2]);
        $this->asBarangay(1)->get(route('barangay.incentives'))->assertOk()->assertDontSee('Santos, Ana')->assertSee('No incentive is open');

        $this->openBatch();
        $this->assertSame(route('barangay.incentives'), DB::table('notifications')->where('recipient_barangay_id', 1)->value('link'));
        $this->asBarangay(1)->get(route('barangay.incentives'))->assertOk()->assertSee('Santos, Ana')->assertDontSee('Cruz, Berto');

        $reminders = fn ($id) => DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', $id)->where('title', 'like', 'Paalala:%')->count();
        $this->asBarangay(1)->post(route('barangay.incentives.remind', 1))->assertSessionHas('success');
        $this->asBarangay(1)->post(route('barangay.incentives.remind', 1))->assertSessionHas('error');
        $this->assertSame([1, 0], [$reminders($own->id), $reminders($other->id)]);

        $this->apply($own, SeniorIncentives::slug('provincial', 85));
        $this->asEncoder()->post(route('admin.encoder.incentives.return', DB::table('service_applications')->value('id')), ['reason' => 'Malabo ang ID'])->assertSessionHas('success');
        $this->assertSame(0, SeniorIncentives::toVerifyCount());
        $this->asBarangay(1)->get(route('barangay.incentives', ['status' => 'returned']))->assertOk()->assertSee('Malabo ang ID');
        $this->asBarangay(2)->get(route('barangay.incentives', ['status' => 'returned']))->assertOk()->assertDontSee('Malabo ang ID');
    }

    public function test_federation_sees_counts_per_barangay_without_names_or_actions(): void
    {
        $this->senior(87);
        $federation = fn () => $this->withoutMiddleware()->withSession(['role' => 'federation_president', 'admin_id' => 7]);
        $federation()->get(route('admin.federation.incentives'))->assertOk()->assertSee('No incentive batch yet');

        $this->openBatch();
        $federation()->get(route('admin.federation.incentives'))->assertOk()
            ->assertSee('Provincial 1st batch')->assertSee('Poblacion')->assertSee('0 of 1')->assertDontSee('Santos');
    }

    public function test_each_page_is_closed_to_the_other_roles(): void
    {
        $routes = app('router')->getRoutes();
        foreach ([
            'admin.encoder.incentives' => 'encoder', 'admin.encoder.incentives.verify' => 'encoder', 'admin.encoder.incentives.return' => 'encoder',
            'admin.encoder.incentives.reject' => 'encoder', 'barangay.incentives' => 'barangay_admin', 'barangay.incentives.remind' => 'barangay_admin',
            'admin.federation.incentives' => 'federation_president',
            'barangay.allowances.payout_claim' => 'barangay_admin', 'barangay.incentives.store' => 'barangay_admin', 'barangay.incentives.upload' => 'barangay_admin',
        ] as $name => $role) {
            $this->assertContains("admin.role:{$role}", $routes->getByName($name)->gatherMiddleware(), $name);
        }
        // Verifying is no longer done on the OSCA Head's page.
        $this->assertNull($routes->getByName('admin.reports.incentives.verify'));
        // Payouts are recorded by the Barangay, not the Encoder.
        $this->assertNull($routes->getByName('admin.encoder.incentives.claims'));
    }

    public function test_masterlist_and_payout_given_by_the_barangay(): void
    {
        (require database_path('migrations/2026_11_02_000002_add_senior_self_service_tables.php'))->up();
        $this->payoutTables();
        $slug = SeniorIncentives::slug('provincial', 85);
        $complete = $this->senior(87);
        $incomplete = $this->senior(88, ['first_name' => 'Berto', 'last_name' => 'Cruz']);
        $this->openBatch();
        $this->apply($complete, $slug);
        $this->apply($incomplete, $slug);
        $idOf = fn ($senior) => (int) DB::table('service_applications')->where('senior_id', $senior->id)->value('id');
        $submit = fn () => $this->asHead()->post(route('admin.head.incentive_batches.submit', 1));
        $this->asEncoder()->post(route('admin.encoder.incentives.verify', $idOf($complete)));

        // Not while open, and not while the Encoder still has something to check.
        $submit()->assertSessionHas('error');
        $this->asHead()->post(route('admin.head.incentive_batches.close', 1));
        $submit()->assertSessionHas('error');
        $this->asEncoder()->post(route('admin.encoder.incentives.return', $idOf($incomplete)), ['reason' => 'Kulang ang residency']);
        $this->assertSame(1, IncentiveBatches::inStage('ready'));
        $submit()->assertSessionHas('success');

        $this->assertSame(['Endorsed', 'Rejected'], [DB::table('service_applications')->find($idOf($complete))->step_status, DB::table('service_applications')->find($idOf($incomplete))->step_status]);
        Schema::create('osca_members', function ($table) {
            $table->id();
            foreach (['group_key', 'position', 'member_name'] as $column) {
                $table->string($column)->nullable();
            }
            $table->timestamp('archived_at')->nullable();
        });
        // The one left out may apply in the next batch.
        $this->assertSame(85, SeniorIncentives::claimableIn('provincial', $incomplete));
        $this->asHead()->get(route('admin.reports.incentives.list', ['application_batch' => 1]))->assertOk()->assertSee('Santos, Ana')->assertDontSee('Cruz, Berto');

        $payout = ['title' => '1st payout', 'payout_date' => today()->addDays(3)->toDateString(), 'venue' => 'Municipal Gym', 'mode' => 'onsite'];
        $this->asHead()->post(route('admin.head.incentive_batches.payout', 1), $payout)->assertSessionHasErrors('go_signal');
        $this->asHead()->post(route('admin.head.incentive_batches.payout', 1), $payout + ['go_signal' => 1])->assertSessionHas('success');
        $this->asHead()->get(route('admin.head.incentive_batches.show', 1))->assertOk()->assertSee('1st payout')->assertSee('0 of 1');
        $this->asHead()->get(route('admin.head.incentive_batches'))->assertOk()->assertSee('Payout scheduled');
        $ready = DB::table('notifications')->where('type', 'incentive_ready');
        $this->assertSame([1, 0], [(clone $ready)->where('recipient_barangay_id', 1)->count(), (clone $ready)->where('recipient_role', 'encoder')->count()]);

        // The payout is a release the Barangay gives, with the amount of the bracket.
        $release = DB::table('allowance_releases')->first();
        $allowance = DB::table('allowances')->first();
        $this->assertSame(['incentive', 1, $complete->id, 2000.0], [$release->release_type, DB::table('allowances')->count(), (int) $allowance->senior_id, (float) $allowance->amount]);
        $claim = fn (int $barangayId = 1, array $data = ['by' => 'senior']) => $this->asBarangay($barangayId)->postJson(route('barangay.allowances.payout_claim', $allowance->id), $data);
        $step = fn () => DB::table('service_applications')->where('id', $idOf($complete))->value('step_status');

        // Received only from the payout day on, and only by its own barangay.
        $claim()->assertStatus(422);
        $this->travel(3)->days();
        $claim(2)->assertNotFound();
        $this->asBarangay(1)->get(route('barangay.allowances.payout_day', $release->id))->assertOk()->assertSee('Santos, Ana');
        $this->asEncoder()->get(route('admin.encoder.incentives', ['status' => 'payout']))->assertOk()->assertSee('Santos, Ana')->assertDontSee('Record received');
        $claim()->assertOk();
        $this->assertSame('Claimed', $step());
        $this->asBarangay(1)->postJson(route('barangay.allowances.payout_undo', $allowance->id))->assertOk();
        $this->assertSame(['Scheduled', null], [$step(), DB::table('service_applications')->where('id', $idOf($complete))->value('claimed_at')]);
        $claim()->assertOk();

        $batch = DB::table('incentive_application_batches')->find(1);
        $this->assertSame('done', IncentiveBatches::stage($batch, IncentiveBatches::progress($batch)->total));
        foreach (['incentive_batch_submitted', 'incentive_payout_approved'] as $action) {
            $this->assertSame(1, DB::table('system_activity_logs')->where('action', $action)->count(), $action);
        }
    }

    public function test_incentive_no_show_gets_a_new_date_from_the_head_like_the_pension(): void
    {
        $this->payoutTables();
        $this->asBarangay(1);
        $seniors = [$this->senior(87), $this->senior(92, ['first_name' => 'Berto', 'last_name' => 'Cruz'])];
        foreach ($seniors as $index => $senior) {
            DB::table('service_applications')->insert(['senior_id' => $senior->id, 'service_slug' => SeniorIncentives::slug('provincial', [85, 90][$index]),
                'service_name' => 'Provincial Incentive', 'step_status' => 'Endorsed', 'created_at' => now(), 'updated_at' => now()]);
        }
        [, $count] = SeniorIncentives::schedulePayout(['program' => 'provincial', 'title' => 'Payout', 'payout_date' => today()->addDay()->toDateString(), 'venue' => 'Gym', 'mode' => 'onsite']);
        $this->assertSame([2, 0.0], [$count, (float) DB::table('allowance_releases')->value('equal_amount')]);
        $steps = fn () => DB::table('service_applications')->orderBy('id')->pluck('step_status')->all();

        // Nobody came: closing makes them No Show, and the application keeps waiting.
        $this->travel(1)->days();
        $this->asHead()->post(route('admin.head.allowances.end', 1))->assertSessionHas('success');
        $this->assertSame(['No Show', 'No Show'], DB::table('allowances')->pluck('status')->all());
        $this->assertSame(['Scheduled', 'Scheduled'], $steps());
        $this->assertSame(1, \App\Services\PensionModuleCounts::forHead()['follow_up']);

        $this->withoutExceptionHandling();
        // The Head sets the next date, the Federation forwards it, the Barangay gives it.
        $this->asHead()->post(route('admin.head.pension_no_show_schedules.create'), ['allowance_release_id' => 1, 'scheduled_date' => today()->addDays(2)->toDateString(), 'venue' => 'Barangay Hall'])->assertSessionHasNoErrors();
        $this->withSession(['role' => 'federation_president', 'admin_id' => 7])->post(route('admin.federation.pension_no_show_schedules.notify_barangays', 1))->assertSessionHasNoErrors();
        $this->travel(2)->days();
        $this->asBarangay(1)->post(route('barangay.pension_no_show_schedules.claim', [1, 1]))->assertSessionHas('success');
        $this->assertSame(['Claimed', 'Scheduled'], $steps());

        // The other one is held at the office after the review, and the Encoder records that claim.
        $this->asBarangay(1)->post(route('barangay.pension_no_show_schedules.report', 1), ['outcomes' => [1 => 'claimed', 2 => 'not_claimed']])->assertSessionHasNoErrors();
        $this->withSession(['role' => 'federation_president', 'admin_id' => 7])->post(route('admin.federation.pension_no_show_schedules.consolidate', 1));
        $this->asHead()->post(route('admin.head.pension_no_show_schedules.review', 1));
        $this->assertSame(1, \App\Services\PensionHeldAtOffice::count());
        $this->asEncoder()->post(route('admin.encoder.pension_held.claim', 2))->assertSessionHas('success');
        $this->assertSame(['Claimed', 'Claimed'], $steps());
        $this->assertSame(['No Show', 'No Show'], DB::table('allowances')->pluck('status')->all());
    }

    /** The tables every payout uses (pension, allowance, incentive). */
    private function payoutTables(): void
    {
        Schema::create('allowance_releases', function ($table) {
            $table->id();
            $table->string('title');
            $table->text('remarks')->nullable();
            $table->date('date_released');
            foreach (['barangay_id', 'created_by', 'beneficiary_slots', 'approved_by', 'social_pension_roster_import_id', 'federation_distributed_by'] as $column) {
                $table->unsignedBigInteger($column)->nullable();
            }
            foreach (['release_type', 'program_key', 'funding_level', 'funding_agency', 'approval_status'] as $column) {
                $table->string($column)->nullable();
            }
            $table->boolean('archived')->default(false);
            $table->decimal('total_budget', 12, 2)->default(0);
            $table->decimal('equal_amount', 12, 2)->default(0);
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('federation_distributed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('allowances', function ($table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('senior_id');
            $table->date('date_released')->nullable();
            foreach (['assistance_type', 'representative_name', 'representative_relation', 'proof_notes', 'proof_document_path', 'marked_by_name'] as $column) {
                $table->string($column)->nullable();
            }
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status')->default('Not Yet Claimed');
            $table->unsignedBigInteger('marked_by')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_documents', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
        });
        Schema::create('activity_summaries', function ($table) {
            $table->id();
            $table->string('activity_type');
            $table->unsignedBigInteger('activity_id');
            $table->string('title');
            $table->date('activity_date')->nullable();
            $table->json('summary')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->unsignedBigInteger('ended_by')->nullable();
            $table->timestamps();
        });
        foreach (['2026_10_16_000001_create_pension_no_show_schedules_table', '2026_10_16_000004_create_pension_no_show_workflow_tables',
            '2026_10_26_000003_enable_repeated_pension_no_show_cycles', '2026_12_31_000001_add_representative_details_to_pension_follow_up_claims'] as $migration) {
            (require database_path("migrations/{$migration}.php"))->up();
        }
    }

    public function test_barangay_applies_and_corrects_for_its_own_senior_only(): void
    {
        (require database_path('migrations/2026_11_02_000002_add_senior_self_service_tables.php'))->up();
        $own = $this->senior(87);
        $other = $this->senior(88, ['barangay_id' => 2]);
        $files = ['requirement_files' => [
            0 => UploadedFile::fake()->create('osca-id.pdf', 10, 'application/pdf'),
            1 => UploadedFile::fake()->create('birth.pdf', 10, 'application/pdf'),
            2 => UploadedFile::fake()->create('residency.pdf', 10, 'application/pdf'),
        ]];
        $send = fn ($senior, array $data) => $this->asBarangay(1)->post(route('barangay.incentives.store', [$senior->id, 'provincial']), $data);

        // Closed: nothing can be sent.
        $send($own, $files + ['consent' => 1])->assertSessionHas('error');
        $this->openBatch();
        $this->asBarangay(1)->get(route('barangay.incentives.apply', [$own->id, 'provincial']))->assertOk()->assertSee('Send application');
        $this->asBarangay(1)->get(route('barangay.incentives.apply', [$other->id, 'provincial']))->assertNotFound();
        $send($other, $files + ['consent' => 1])->assertNotFound();
        $send($own, $files)->assertSessionHasErrors('consent');
        $send($own, ['consent' => 1])->assertSessionHasErrors();
        $this->assertSame(0, DB::table('service_applications')->count());

        $send($own, $files + ['consent' => 1])->assertSessionHas('success');
        $send($own, $files + ['consent' => 1])->assertSessionHas('error');
        $row = DB::table('service_applications')->first();
        $this->assertSame([1, $own->id, 1], [DB::table('service_applications')->count(), (int) $row->senior_id, (int) $row->application_batch_id]);
        $this->assertStringContainsString('Barangay Poblacion', DB::table('service_application_status_logs')->value('note'));

        $this->asEncoder()->post(route('admin.encoder.incentives.return', $row->id), ['reason' => 'Malabo']);
        $clear = fn () => ['documents' => [UploadedFile::fake()->create('clear.pdf', 10, 'application/pdf')]];
        $this->asBarangay(2)->post(route('barangay.incentives.upload', $row->id), $clear())->assertNotFound();
        $this->asBarangay(1)->post(route('barangay.incentives.upload', $row->id), $clear())->assertSessionHas('success');
        $this->assertSame(1, SeniorIncentives::toVerifyCount());
    }
}
