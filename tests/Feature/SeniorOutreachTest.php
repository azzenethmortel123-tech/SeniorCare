<?php

namespace Tests\Feature;

use App\Services\NotYetReached;
use App\Services\PickupReminders;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** The printed slip, the "ready for pickup, not claimed" reminders and the DSS Not Yet Reached list. */
class SeniorOutreachTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            '2027_01_06_000001_create_incentive_application_batches.php',
            '2027_01_12_000001_add_submitted_by_to_service_applications.php',
            '2027_01_12_000002_add_pickup_reminders_to_service_applications.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->boolean('is_pwd')->default(false);
        });
        Schema::table('service_applications', function ($table) {
            $table->text('original_documents')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('status');
            $table->date('date_released')->nullable();
            $table->timestamp('claimed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangay_admin_accounts')->insert([['id' => 11, 'barangay_id' => 1], ['id' => 12, 'barangay_id' => 2]]);
    }

    private function asBarangay(int $barangayId)
    {
        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 10 + $barangayId, 'barangay_id' => $barangayId]);
    }

    private function application(object $senior, array $overrides = []): int
    {
        return DB::table('service_applications')->insertGetId($overrides + [
            'senior_id' => $senior->id, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement',
            'step_status' => 'Pending', 'applied_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_the_slip_shows_the_tracking_number_and_the_originals_to_bring_to_the_right_barangay_only(): void
    {
        $own = $this->senior(70, ['phone' => '09171234567']);
        $other = $this->senior(70, ['barangay_id' => 2]);
        $id = $this->application($own, [
            'submitted_by' => 'Barangay Poblacion',
            'original_documents' => json_encode([['label' => 'Affidavit of Loss', 'received_at' => null], ['label' => 'Barangay Certificate', 'received_at' => now()->toDateTimeString()]]),
        ]);
        $otherId = $this->application($other);

        $this->asBarangay(1)->get(route('admin.applications.slip', $id))->assertOk()
            ->assertSee('Katibayan ng Aplikasyon')
            ->assertSee('OSCA-' . now()->year . '-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT))
            ->assertSee('Barangay Poblacion')
            ->assertSee('Affidavit of Loss')
            ->assertDontSee('Barangay Certificate</li>', false) // already received
            ->assertSee('0917')->assertDontSee('09171234567'); // only part of the number
        $this->asBarangay(1)->get(route('admin.applications.slip', $otherId))->assertNotFound();
        $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 2])
            ->get(route('admin.applications.slip', $otherId))->assertOk();
    }

    public function test_a_ready_application_not_claimed_is_reminded_after_3_and_10_days_only(): void
    {
        $senior = $this->senior(70);
        $ready = function (int $id, int $daysAgo) {
            DB::table('service_application_status_logs')->insert([
                'application_id' => $id, 'from_step_status' => 'Received', 'to_step_status' => 'Ready for Pickup', 'created_at' => now()->subDays($daysAgo),
            ]);
        };
        $id = $this->application($senior, ['step_status' => 'Ready for Pickup']);
        $ready($id, 2);
        $incentive = $this->application($senior, ['service_slug' => 'provincial_incentive_85', 'service_name' => 'Provincial', 'step_status' => 'Ready for Pickup']);
        $ready($incentive, 30);

        $this->assertSame(0, PickupReminders::sendDue(), 'Not yet 3 days; incentives have their own payout notices.');

        $this->travel(1)->days();
        $this->assertSame(1, PickupReminders::sendDue());
        $this->assertSame(0, PickupReminders::sendDue(), 'Once a day at most.');
        $this->assertSame(1, (int) DB::table('service_applications')->where('id', $id)->value('pickup_reminders'));
        $this->assertTrue(DB::table('notifications')->where('recipient_id', $senior->id)->where('title', 'Handa nang kunin')->exists());

        $this->travel(5)->days();
        $this->assertSame(0, PickupReminders::sendDue(), 'The 2nd reminder waits for day 10.');
        $this->travel(2)->days();
        $this->assertSame(1, PickupReminders::sendDue());
        $this->travel(10)->days();
        $this->assertSame(0, PickupReminders::sendDue(), 'Two reminders at most; then the Barangay tells the senior in person.');
        $this->assertSame(1, PickupReminders::waiting(1)->where('days_waiting', '>=', 10)->count());

        DB::table('service_applications')->where('id', $id)->update(['step_status' => 'Claimed']);
        $this->assertSame(0, PickupReminders::waiting(1)->count());
    }

    public function test_not_yet_reached_lists_seniors_not_served_in_12_months_hardest_to_reach_first(): void
    {
        $served = $this->senior(70, ['first_name' => 'Served', 'phone' => '0917']);
        $this->application($served);
        $paid = $this->senior(70, ['first_name' => 'Paid', 'phone' => '0917']);
        DB::table('allowances')->insert(['senior_id' => $paid->id, 'status' => 'Claimed', 'claimed_at' => now()->subMonths(2)]);
        $old = $this->senior(75, ['first_name' => 'Old', 'phone' => '0917', 'username' => 'old', 'password' => 'x']);
        $this->application($old, ['applied_at' => now()->subMonths(14)]);
        $rejected = $this->senior(92, ['first_name' => 'Rejected']);
        $this->application($rejected, ['step_status' => 'Rejected']);
        $this->senior(70, ['first_name' => 'Elsewhere', 'barangay_id' => 2]);
        $this->senior(70, ['first_name' => 'Pending', 'status' => 'Pending']);

        $list = NotYetReached::list(1);
        $this->assertSame(['Rejected', 'Old'], $list->pluck('first_name')->all(), 'A rejected application does not count; most points first.');
        $this->assertSame(5, $list->first()->score, 'No phone (+2), no account (+1), age 90+ (+2).');
        $this->assertNull($list->first()->last_reached);
        $this->assertSame(0, $list->last()->score);
        $this->assertNotNull($list->last()->last_reached);

        $poblacion = NotYetReached::summary()->firstWhere('barangay_id', 1);
        $this->assertSame([4, 2, 50], [$poblacion->total, $poblacion->not_reached, (int) $poblacion->percent]);

        $this->asBarangay(1)->get(route('barangay.not_reached'))->assertOk()
            ->assertSee('Rejected')->assertDontSee('Elsewhere')->assertSee(route('barangay.seniors.apply', $rejected->id), false);
    }
}
