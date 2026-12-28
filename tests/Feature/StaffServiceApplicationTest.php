<?php

namespace Tests\Feature;

use App\Services\IncentiveBatches;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Barangay (its own seniors) and the Encoder (any senior) apply for a senior who has no online account,
 * so the request is still tracked: same service rules, tracking number, steps and notices.
 */
class StaffServiceApplicationTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2027_01_06_000001_create_incentive_application_batches.php'))->up();
        (require database_path('migrations/2026_11_02_000002_add_senior_self_service_tables.php'))->up();
        (require database_path('migrations/2027_01_12_000001_add_submitted_by_to_service_applications.php'))->up();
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
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->string('brgy_staff_name')->nullable();
            $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangay_admin_accounts')->insert([['id' => 11, 'barangay_id' => 1], ['id' => 12, 'barangay_id' => 2]]);
        IncentiveBatches::flush();
    }

    private function asBarangay(int $barangayId)
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 10 + $barangayId, 'barangay_id' => $barangayId]);
    }

    private function asEncoder()
    {
        return $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 2]);
    }

    private function files(): array
    {
        return ['requirement_files' => [
            0 => UploadedFile::fake()->create('affidavit.pdf', 10, 'application/pdf'),
            1 => UploadedFile::fake()->create('certificate.pdf', 10, 'application/pdf'),
            2 => UploadedFile::fake()->create('photo.jpg', 10, 'image/jpeg'),
        ]];
    }

    public function test_the_barangay_applies_for_its_own_senior_without_an_account_and_it_is_tracked(): void
    {
        $own = $this->senior(70);
        $other = $this->senior(71, ['barangay_id' => 2, 'first_name' => 'Rosa']);

        $this->asBarangay(1)->get(route('barangay.seniors.apply', $own->id))
            ->assertOk()->assertSee('ID Replacement')->assertSee('No online account');
        $this->asBarangay(1)->get(route('barangay.seniors.apply.form', [$own->id, 'id_replacement']))
            ->assertOk()->assertSee('Send application');
        $this->asBarangay(1)->get(route('barangay.seniors.apply', $other->id))->assertNotFound();
        $this->asBarangay(1)->post(route('barangay.seniors.apply.store', [$other->id, 'id_replacement']), $this->files() + ['consent' => 1])->assertNotFound();

        // The senior must agree.
        $this->asBarangay(1)->post(route('barangay.seniors.apply.store', [$own->id, 'id_replacement']), $this->files())
            ->assertSessionHasErrors('consent');
        $this->assertSame(0, DB::table('service_applications')->count());

        $this->asBarangay(1)->post(route('barangay.seniors.apply.store', [$own->id, 'id_replacement']), $this->files() + ['consent' => 1])
            ->assertRedirect(route('barangay.seniors.apply', $own->id))->assertSessionHas('success');
        $row = DB::table('service_applications')->first();
        $this->assertSame([$own->id, 'id_replacement', 'Pending', 'Barangay Poblacion'], [(int) $row->senior_id, $row->service_slug, $row->step_status, $row->submitted_by]);
        $this->assertSame('Submitted by Barangay Poblacion for the senior', DB::table('service_application_status_logs')->value('note'));
        $this->assertTrue(DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', $own->id)->where('message', 'like', '%Barangay Poblacion%')->exists());
        $this->assertTrue(DB::table('system_activity_logs')->where('action', 'application_submitted_for_senior')->exists());

        // One active application per service, the same rule as in the senior portal.
        $this->asBarangay(1)->post(route('barangay.seniors.apply.store', [$own->id, 'id_replacement']), $this->files() + ['consent' => 1])
            ->assertSessionHas('error');
        $this->assertSame(1, DB::table('service_applications')->count());
        $this->asBarangay(1)->get(route('barangay.seniors.apply', $own->id))->assertOk()->assertSee('Active application')->assertSee('Barangay Poblacion');
    }

    public function test_the_encoder_applies_for_a_senior_of_any_barangay(): void
    {
        $senior = $this->senior(72, ['barangay_id' => 2]);

        $this->asEncoder()->get(route('admin.encoder.seniors.apply', $senior->id))->assertOk()->assertSee('ID Replacement');
        $this->asEncoder()->post(route('admin.encoder.seniors.apply.store', [$senior->id, 'id_replacement']), $this->files() + ['consent' => 1])
            ->assertSessionHas('success');
        $this->assertSame('OSCA Office', DB::table('service_applications')->value('submitted_by'));
    }

    public function test_only_approved_living_seniors_and_open_services_can_be_applied_for(): void
    {
        $pending = $this->senior(70, ['status' => 'Pending']);
        $deceased = $this->senior(70, ['is_deceased' => 1]);
        $senior = $this->senior(85);

        $this->asEncoder()->get(route('admin.encoder.seniors.apply', $pending->id))->assertNotFound();
        $this->asEncoder()->get(route('admin.encoder.seniors.apply', $deceased->id))->assertNotFound();

        // An incentive with no open batch cannot be sent.
        $this->asEncoder()->post(route('admin.encoder.seniors.apply.store', [$senior->id, 'provincial_85']), $this->files() + ['consent' => 1])
            ->assertRedirect(route('admin.encoder.seniors.apply', $senior->id))->assertSessionHas('error');
        $this->asEncoder()->get(route('admin.encoder.seniors.apply.form', [$senior->id, 'no_such_service']))
            ->assertRedirect(route('admin.encoder.seniors.apply', $senior->id));
        $this->assertSame(0, DB::table('service_applications')->count());
    }
}
