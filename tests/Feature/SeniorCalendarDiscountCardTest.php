<?php

namespace Tests\Feature;

use App\Services\SeniorCalendar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/** Aking Kalendaryo (with the .ics file), discount reports (RA 9994) and the emergency card. */
class SeniorCalendarDiscountCardTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
            $table->string('philhealth_no')->nullable();
            $table->unsignedBigInteger('sitio_zone_id')->nullable();
        });
        Schema::create('senior_health_profiles', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id')->unique(); $table->string('blood_type', 10)->nullable();
            $table->text('maintenance_medicines')->nullable(); $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_relationship')->nullable(); $table->string('emergency_contact_phone')->nullable(); $table->timestamps();
        });
        Schema::create('senior_illnesses', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('illness_name'); $table->string('treatment_status')->nullable(); $table->timestamps();
        });
        Schema::create('system_activity_logs', function ($table) {
            $table->id(); $table->unsignedBigInteger('actor_admin_id')->nullable(); $table->string('actor_name')->nullable();
            $table->string('action'); $table->string('target_type')->nullable(); $table->string('target_id')->nullable();
            $table->string('target_name')->nullable(); $table->text('description')->nullable(); $table->timestamp('created_at')->nullable();
        });
        Schema::create('events', function ($table) {
            $table->id(); $table->string('title'); $table->date('date'); $table->text('description')->nullable();
            $table->string('target_audience')->default('Seniors'); $table->boolean('archived')->default(false); $table->string('approval_status')->nullable();
        });
        Schema::create('event_participants', function ($table) {
            $table->id(); $table->unsignedBigInteger('event_id'); $table->unsignedBigInteger('senior_id'); $table->string('status')->default('Registered');
        });
        Schema::create('senior_documents', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('doc_type'); $table->string('file_path'); $table->timestamps();
        });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active'); $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangay_admin_accounts')->insert([['id' => 1, 'barangay_id' => 1], ['id' => 2, 'barangay_id' => 2]]);
        foreach ([
            '2027_01_13_000001_add_pickup_schedule_to_service_applications.php',
            '2027_01_15_000001_create_discount_reports_and_add_allergies.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
    }

    public function test_the_calendar_gathers_events_pickups_and_the_birthday_and_writes_an_ics_file(): void
    {
        Carbon::setTestNow('2027-03-10 09:00:00');
        $ana = $this->senior(70, ['birthdate' => '1957-03-20', 'barangay_id' => 1]);
        DB::table('events')->insert([
            ['title' => 'Wellness Day', 'date' => '2027-03-15', 'archived' => false],
            ['title' => 'Old archived', 'date' => '2027-03-16', 'archived' => true],
        ]);
        DB::table('service_applications')->insert([
            ['senior_id' => $ana->id, 'service_slug' => 'id_replacement', 'service_name' => 'OSCA ID Replacement', 'step_status' => 'Ready for Pickup', 'pickup_date' => '2027-03-12', 'pickup_slot' => 'PM'],
            ['senior_id' => $ana->id, 'service_slug' => 'medical', 'service_name' => 'Already claimed', 'step_status' => 'Claimed', 'pickup_date' => '2027-03-11', 'pickup_slot' => 'AM'],
        ]);

        $entries = SeniorCalendar::entries($ana, Carbon::parse('2027-03-01'), Carbon::parse('2027-03-31'));
        $this->assertSame(['pickup', 'event', 'birthday'], $entries->pluck('kind')->all());
        $this->assertSame('2027-03-20', $entries->last()['date']);
        $this->assertStringContainsString('70', $entries->last()['title']);
        $this->assertStringContainsString('1:00', (string) $entries->first()['time']);

        $weeks = SeniorCalendar::month(Carbon::parse('2027-03-01'), $entries);
        $this->assertSame(0, $weeks[0][0]['date']->dayOfWeek); // weeks start on Sunday
        $this->assertCount(1, collect($weeks)->flatten(1)->firstWhere(fn ($day) => $day['date']->toDateString() === '2027-03-15')['entries']);

        $ics = SeniorCalendar::ics($entries, 'OSCA SeniorCare');
        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $ics);
        $this->assertSame(3, substr_count($ics, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20270315', $ics);
        $this->assertStringContainsString('SUMMARY:Wellness Day', $ics);
        $this->assertStringNotContainsString('Old archived', $ics);
        foreach (explode("\r\n", $ics) as $line) {
            $this->assertLessThanOrEqual(75, strlen($line));
        }

        $this->withoutMiddleware()->withSession(['senior_id' => $ana->id])->get(route('senior.calendar.ics'))
            ->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
        Carbon::setTestNow();
    }

    public function test_a_senior_reports_a_refused_discount_and_the_osca_writes_back(): void
    {
        Storage::fake('senior_files');
        $ana = $this->senior(70);
        $asSenior = fn () => $this->withoutMiddleware()->withSession(['senior_id' => $ana->id]);
        $report = [
            'business_name' => 'ABC Pharmacy', 'business_type' => 'pharmacy', 'incident_date' => today()->toDateString(),
            'issue' => 'no_discount', 'amount' => '850.50',
            'receipt' => UploadedFile::fake()->create('resibo.jpg', 200, 'image/jpeg'),
        ];

        $asSenior()->post(route('senior.discount_reports.store'), ['issue' => 'other'] + $report)->assertSessionHasErrors('details', null, 'report');
        $asSenior()->post(route('senior.discount_reports.store'), ['incident_date' => today()->subYears(2)->toDateString()] + $report)->assertSessionHasErrors('incident_date', null, 'report');
        $asSenior()->post(route('senior.discount_reports.store'), $report)->assertRedirect(route('senior.discount_reports.index'))->assertSessionHas('success');

        $row = DB::table('discount_reports')->first();
        $this->assertSame('DR-' . now()->format('Y') . '-00001', $row->tracking_no);
        $this->assertSame('submitted', $row->status);
        Storage::disk('senior_files')->assertExists($row->receipt_path);
        $this->assertSame($ana->id, \App\Services\SeniorFiles::ownerOf($row->receipt_path));
        $this->assertSame(2, DB::table('notifications')->where('type', 'discount_report')->whereIn('recipient_role', ['encoder', 'head_admin'])->count());

        $asStaff = fn () => $this->withoutMiddleware()->withSession(['admin_id' => 5, 'role' => 'encoder', 'full_name' => 'Enc One']);
        $asStaff()->get(route('admin.discount_reports.index'))->assertOk()->assertSee('ABC Pharmacy')->assertSee('₱850.50', false);
        $asStaff()->post(route('admin.discount_reports.update', $row->id), ['status' => 'resolved'])->assertSessionHasErrors('office_note');
        $asStaff()->post(route('admin.discount_reports.update', $row->id), ['status' => 'resolved', 'office_note' => 'Tinawagan namin ang botika.'])->assertSessionHas('success');

        $row = DB::table('discount_reports')->first();
        $this->assertSame('resolved', $row->status);
        $this->assertSame('Enc One', $row->handled_by_name);
        $this->assertTrue(DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', $ana->id)->where('message', 'like', '%Tinawagan namin%')->exists());
    }

    public function test_the_emergency_card_shows_the_health_details_and_staff_see_only_their_barangay(): void
    {
        $ana = $this->senior(70, ['osca_id_no' => 'OSCA-1', 'philhealth_no' => '12-345678901-2']);
        DB::table('senior_health_profiles')->insert([
            'senior_id' => $ana->id, 'blood_type' => 'O+', 'maintenance_medicines' => "Losartan 50mg\nMetformin", 'allergies' => 'Penicillin',
            'emergency_contact_name' => 'Maria Santos', 'emergency_contact_relationship' => 'Daughter', 'emergency_contact_phone' => '09171234567',
        ]);
        DB::table('senior_illnesses')->insert(['senior_id' => $ana->id, 'illness_name' => 'Hypertension']);

        $this->withoutMiddleware()->withSession(['senior_id' => $ana->id])->get(route('senior.emergency_card'))
            ->assertOk()->assertSee('O+')->assertSee('Maria Santos')->assertSee('09171234567')
            ->assertSee('Penicillin')->assertSee('Losartan 50mg; Metformin')->assertSee('Hypertension')->assertSee('12-345678901-2')
            ->assertDontSee('Not yet in your Health Profile');

        $this->withoutMiddleware()->withSession(['admin_id' => 2, 'role' => 'barangay_admin'])->get(route('admin.seniors.emergency_card', $ana->id))->assertNotFound();
        $this->withoutMiddleware()->withSession(['admin_id' => 1, 'role' => 'barangay_admin'])->get(route('admin.seniors.emergency_card', $ana->id))->assertOk()->assertSee('Maria Santos');

        // Missing details are pointed out to the senior.
        $ben = $this->senior(66, ['first_name' => 'Ben']);
        $this->withoutMiddleware()->withSession(['senior_id' => $ben->id])->get(route('senior.emergency_card'))->assertOk()->assertSee('blood type');
    }
}
