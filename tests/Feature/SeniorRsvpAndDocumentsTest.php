<?php

namespace Tests\Feature;

use App\Services\ApplicationChecklist;
use App\Services\ApplicationRouting;
use App\Services\SeniorRsvp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** "Dadalo ako" for events and payouts, and the office's checklist of documents handed in, with reminders. */
class SeniorRsvpAndDocumentsTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        foreach ([
            '2027_01_14_000002_create_senior_rsvps_table.php',
            '2027_01_12_000001_add_submitted_by_to_service_applications.php',
            '2027_01_14_000003_add_document_reminders_to_service_applications.php',
        ] as $file) {
            (require database_path('migrations/' . $file))->up();
        }
        Schema::table('service_applications', function ($table) {
            $table->text('original_documents')->nullable();
            $table->unsignedSmallInteger('originals_pending')->default(0);
        });
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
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
        Schema::create('event_barangays', function ($table) {
            $table->id(); $table->unsignedBigInteger('event_id'); $table->unsignedBigInteger('barangay_id');
        });
        Schema::create('event_participants', function ($table) {
            $table->id(); $table->unsignedBigInteger('event_id'); $table->unsignedBigInteger('senior_id'); $table->string('status')->default('Registered');
        });
        Schema::create('allowance_releases', function ($table) {
            $table->id(); $table->string('title'); $table->date('date_released')->nullable(); $table->boolean('archived')->default(false);
            $table->string('approval_status')->nullable(); $table->string('release_type')->default('aid');
        });
        Schema::create('allowances', function ($table) {
            $table->id(); $table->unsignedBigInteger('allowance_release_id'); $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 12, 2)->default(0); $table->string('status')->default('Not Yet Claimed'); $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at')->nullable(); $table->timestamps();
        });
    }

    private function asSenior(object $senior)
    {
        return $this->withoutMiddleware()->withSession(['senior_id' => $senior->id]);
    }

    public function test_a_senior_answers_for_events_they_can_see_and_their_own_payouts(): void
    {
        $ana = $this->senior(70);
        $ben = $this->senior(70, ['barangay_id' => 2]);
        DB::table('events')->insert([
            ['id' => 1, 'title' => 'Wellness Day', 'date' => today()->addDays(5)->toDateString()],
            ['id' => 2, 'title' => 'Manihala only', 'date' => today()->addDays(5)->toDateString()],
            ['id' => 3, 'title' => 'Last week', 'date' => today()->subWeek()->toDateString()],
        ]);
        DB::table('event_barangays')->insert(['event_id' => 2, 'barangay_id' => 2]);
        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Christmas Aid', 'date_released' => today()->addDays(3)->toDateString(), 'approval_status' => 'approved'],
            ['id' => 2, 'title' => 'Old Aid', 'date_released' => today()->subMonth()->toDateString(), 'approval_status' => 'approved'],
        ]);
        DB::table('allowances')->insert([
            ['id' => 11, 'allowance_release_id' => 1, 'senior_id' => $ana->id, 'amount' => 1000, 'status' => 'Not Yet Claimed'],
            ['id' => 12, 'allowance_release_id' => 1, 'senior_id' => $ben->id, 'amount' => 1000, 'status' => 'Not Yet Claimed'],
            ['id' => 13, 'allowance_release_id' => 2, 'senior_id' => $ana->id, 'amount' => 1000, 'status' => 'Claimed'],
        ]);
        $post = fn (array $data) => $this->asSenior($ana)->post(route('senior.rsvp'), $data);

        $post(['kind' => 'event', 'ref_id' => 1, 'answer' => 'going'])->assertRedirect()->assertSessionHas('success');
        $post(['kind' => 'payout', 'ref_id' => 11, 'answer' => 'not_going'])->assertRedirect();
        $post(['kind' => 'event', 'ref_id' => 2, 'answer' => 'going'])->assertNotFound(); // another barangay's event
        $post(['kind' => 'event', 'ref_id' => 3, 'answer' => 'going'])->assertNotFound(); // already past
        $post(['kind' => 'payout', 'ref_id' => 12, 'answer' => 'going'])->assertNotFound(); // not hers
        $post(['kind' => 'payout', 'ref_id' => 13, 'answer' => 'going'])->assertNotFound(); // already claimed
        $this->assertSame(2, DB::table('senior_rsvps')->count());

        $this->assertSame(['going' => 1, 'not_going' => 0], SeniorRsvp::counts(SeniorRsvp::forEvent(1, today()->addDays(5)->toDateString())));
        $this->assertSame('not_going', SeniorRsvp::forAllowances([11])->get(11));

        // Changing the answer keeps one row; a moved event asks again.
        $post(['kind' => 'payout', 'ref_id' => 11, 'answer' => 'going']);
        $this->assertSame('going', SeniorRsvp::forAllowances([11])->get(11));
        $dates = ['event:1' => today()->addDays(5)->toDateString()];
        $this->assertSame(['event:1' => 'going'], SeniorRsvp::answersFor($ana->id, $dates));
        $this->assertSame([], SeniorRsvp::answersFor($ana->id, ['event:1' => today()->addDays(6)->toDateString()]));

        // The pages show the question.
        Schema::create('announcements', function ($table) {
            $table->id(); $table->string('title')->nullable(); $table->text('purpose')->nullable(); $table->date('date'); $table->string('time')->nullable();
            $table->string('place')->nullable(); $table->string('audience')->nullable(); $table->text('barangay_ids')->nullable(); $table->unsignedBigInteger('barangay_id')->nullable();
            $table->boolean('archived')->default(false); $table->string('approval_status')->nullable();
        });
        $this->asSenior($ana)->get(route('senior.announcements'))->assertOk()->assertSee('Wellness Day')->assertDontSee('Manihala only')->assertSee('name="answer"', false);
    }

    public function test_those_going_are_reminded_the_day_before_once(): void
    {
        $ana = $this->senior(70);
        DB::table('events')->insert(['id' => 1, 'title' => 'Wellness Day', 'date' => today()->addDay()->toDateString()]);
        DB::table('events')->insert(['id' => 2, 'title' => 'Moved Event', 'date' => today()->addDays(4)->toDateString()]);
        SeniorRsvp::answer($ana->id, 'event', 1, 'going', today()->addDay()->toDateString());
        SeniorRsvp::answer($ana->id, 'event', 2, 'going', today()->addDay()->toDateString()); // answered before the date moved
        $ben = $this->senior(70);
        SeniorRsvp::answer($ben->id, 'event', 1, 'not_going', today()->addDay()->toDateString());

        $this->assertSame(1, SeniorRsvp::remindDue());
        $this->assertSame(1, DB::table('notifications')->where('recipient_id', $ana->id)->where('type', 'reminder')->count());
        $this->assertStringContainsString('Wellness Day', DB::table('notifications')->value('message'));
        $this->assertSame(0, SeniorRsvp::remindDue(), 'Never twice.');

        // On the day, Home says so.
        $this->travel(1)->days();
        $this->assertSame(['Wellness Day'], SeniorRsvp::today($ana)->pluck('title')->all());
    }

    private function idReplacement(object $senior, array $overrides = []): object
    {
        $id = DB::table('service_applications')->insertGetId($overrides + [
            'senior_id' => $senior->id, 'service_slug' => 'id_replacement', 'service_name' => 'ID Replacement', 'step_status' => 'Pending',
            'requirement_file_path' => json_encode(['requirements/pic.jpg']), 'requirement_file_name' => json_encode(['1x1 ID Picture: pic.jpg']),
            'applied_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return DB::table('service_applications')->find($id);
    }

    public function test_the_encoder_ticks_papers_received_and_reminds_the_senior_of_the_rest(): void
    {
        $this->assertTrue(ApplicationRouting::isOscaOffice('id_replacement'));
        $senior = $this->senior(70, ['phone' => '09171234567']);
        $app = $this->idReplacement($senior);

        $items = collect(ApplicationChecklist::items($app))->keyBy('label');
        $this->assertTrue($items['Affidavit of Loss']['original']);
        $this->assertTrue($items['1x1 ID Picture']['uploaded']);
        $this->assertSame(['Affidavit of Loss', 'Barangay Certificate'], ApplicationChecklist::missing($app), 'The uploaded picture is not missing.');

        $encoder = fn () => $this->withoutMiddleware()->withSession(['role' => 'encoder', 'admin_id' => 3]);
        $encoder()->post(route('admin.encoder.service_applications.documents_received', $app->id), ['received' => ['Affidavit of Loss']])
            ->assertRedirect()->assertSessionHas('success', 'Saved. 1 document(s) still to be handed in.');
        $app = DB::table('service_applications')->find($app->id);
        $this->assertSame(1, (int) $app->originals_pending);
        $this->assertSame(['Barangay Certificate'], ApplicationChecklist::missing($app));
        $this->assertSame(1, DB::table('service_application_status_logs')->where('note', 'Received at the office: Affidavit of Loss')->count());

        // The Federation does not handle OSCA Office services.
        $this->withoutMiddleware()->withSession(['role' => 'federation_president', 'admin_id' => 4])
            ->post(route('admin.federation.service_applications.documents_reminder', $app->id))->assertForbidden();

        $encoder()->post(route('admin.encoder.service_applications.documents_reminder', $app->id))->assertSessionHas('success');
        $notice = DB::table('notifications')->where('recipient_id', $senior->id)->first();
        $this->assertSame('Kulang pang dokumento', $notice->title);
        $this->assertStringContainsString('Barangay Certificate', $notice->message);
        $this->assertStringNotContainsString('Affidavit of Loss', $notice->message);
        $app = DB::table('service_applications')->find($app->id);
        $this->assertSame(1, (int) $app->documents_reminders);
        $this->assertNotNull($app->documents_reminded_at);

        // Once a day only; and nothing to remind once everything is in.
        $encoder()->post(route('admin.encoder.service_applications.documents_reminder', $app->id))->assertSessionHas('warning');
        $this->assertSame(1, DB::table('notifications')->where('recipient_id', $senior->id)->count());
        $encoder()->post(route('admin.encoder.service_applications.documents_received', $app->id), ['received' => ['Affidavit of Loss', 'Barangay Certificate']])
            ->assertSessionHas('success', 'Saved. All needed documents are received.');
        $this->travel(1)->days();
        $encoder()->post(route('admin.encoder.service_applications.documents_reminder', $app->id))->assertSessionHas('warning', 'Nothing is missing, so no reminder was sent.');

        // The documents page still lists only the originals and keeps the rest of the checklist.
        $app = DB::table('service_applications')->find($app->id);
        $this->assertSame(['Affidavit of Loss', 'Barangay Certificate'], array_column(\App\Http\Controllers\ApplicationDocumentController::officeOriginals($app), 'label'));
    }
}
