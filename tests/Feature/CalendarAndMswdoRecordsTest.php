<?php

namespace Tests\Feature;

use App\Services\CalendarFeed;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CalendarAndMswdoRecordsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        \Illuminate\Support\Facades\View::share('errors', new \Illuminate\Support\ViewErrorBag());

        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('osca_id_no')->nullable();
            $table->string('gender')->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('age')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->boolean('is_deceased')->default(false);
            $table->string('social_pensioner')->nullable();
            $table->dateTime('interview_at')->nullable();
            $table->timestamps();
        });
        Schema::create('events', function ($table) {
            $table->id();
            $table->string('title');
            $table->date('date');
            $table->text('description')->nullable();
            $table->string('target_audience')->nullable();
            $table->string('approval_status')->nullable();
            $table->boolean('archived')->default(false);
        });
        Schema::create('event_barangays', function ($table) { $table->id(); $table->unsignedBigInteger('event_id'); $table->unsignedBigInteger('barangay_id'); });
        Schema::create('event_participants', function ($table) { $table->id(); $table->unsignedBigInteger('event_id'); $table->unsignedBigInteger('senior_id'); });
        Schema::create('announcements', function ($table) {
            $table->id();
            $table->string('title');
            $table->text('purpose')->nullable();
            $table->string('place')->nullable();
            $table->date('date');
            $table->time('time')->nullable();
            $table->string('audience');
            $table->text('barangay_ids')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->boolean('archived')->default(false);
            $table->string('approval_status')->nullable();
        });
        Schema::create('notifications', function ($t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('masterlist_submissions', function ($table) {
            $table->id();
            $table->string('reference_no');
            $table->string('title');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->string('submitted_by_name')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->text('filters')->nullable();
            $table->unsignedInteger('senior_count')->default(0);
            $table->longText('senior_snapshot')->nullable();
            $table->string('file_path')->nullable();
            $table->string('status')->default('submitted');
            $table->text('encoder_remarks')->nullable();
            $table->text('lgu_remarks')->nullable();
            $table->timestamps();
        });

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Alcadesma'], ['id' => 2, 'name' => 'Bato']]);
        $d = fn (int $day) => now()->startOfMonth()->addDays($day - 1)->toDateString();
        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Ana', 'last_name' => 'Cruz', 'barangay_id' => 1, 'birthdate' => now()->startOfMonth()->addDays(4)->subYears(70)->toDateString(), 'social_pensioner' => 'Yes', 'interview_at' => null],
            ['id' => 2, 'first_name' => 'Ben', 'last_name' => 'Reyes', 'barangay_id' => 2, 'birthdate' => '1950-01-01', 'social_pensioner' => 'No', 'interview_at' => null],
        ]);
        DB::table('events')->insert([
            ['id' => 1, 'title' => 'Officers meeting', 'date' => $d(10), 'target_audience' => 'Officers', 'approval_status' => 'approved'],
            ['id' => 2, 'title' => 'Wellness day', 'date' => $d(12), 'target_audience' => 'Seniors', 'approval_status' => 'approved'],
            ['id' => 3, 'title' => 'Bato only event', 'date' => $d(14), 'target_audience' => 'Panglahatan', 'approval_status' => 'approved'],
            ['id' => 4, 'title' => 'Not approved yet', 'date' => $d(16), 'target_audience' => 'Seniors', 'approval_status' => 'pending'],
        ]);
        DB::table('event_barangays')->insert(['event_id' => 3, 'barangay_id' => 2]);
        DB::table('announcements')->insert([
            ['title' => 'Admin memo', 'date' => $d(11), 'audience' => 'Officers', 'approval_status' => 'approved', 'barangay_ids' => null],
            ['title' => 'Pension reminder', 'date' => $d(11), 'audience' => 'Panglahatan', 'approval_status' => 'approved', 'barangay_ids' => null],
            ['title' => 'Alcadesma notice', 'date' => $d(13), 'audience' => 'Seniors', 'approval_status' => 'approved', 'barangay_ids' => json_encode([1])],
        ]);
    }

    private function titles($items): array
    {
        return collect($items)->pluck('title')->sort()->values()->all();
    }

    public function test_seniors_see_only_what_is_meant_for_them(): void
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();
        $ana = DB::table('seniors')->find(1);
        $titles = $this->titles(CalendarFeed::forSenior($ana, $start, $end));

        $this->assertContains('Wellness day', $titles);
        $this->assertContains('Pension reminder', $titles);
        $this->assertContains('Alcadesma notice', $titles);
        $this->assertContains('Iyong kaarawan', $titles);
        // Officers-only items, another barangay's items and unapproved items are never shown.
        $this->assertNotContains('Officers meeting', $titles);
        $this->assertNotContains('Admin memo', $titles);
        $this->assertNotContains('Bato only event', $titles);
        $this->assertNotContains('Not approved yet', $titles);

        $ben = DB::table('seniors')->find(2);
        $this->assertContains('Bato only event', $this->titles(CalendarFeed::forSenior($ben, $start, $end)));
        $this->assertNotContains('Alcadesma notice', $this->titles(CalendarFeed::forSenior($ben, $start, $end)));
    }

    public function test_admins_see_officer_items_and_a_barangay_only_its_own(): void
    {
        $start = now()->startOfMonth();
        $end = now()->endOfMonth();
        $head = $this->titles(CalendarFeed::forAdmin('head_admin', null, $start, $end));
        $this->assertContains('Officers meeting', $head);
        $this->assertContains('Admin memo', $head);
        $this->assertContains('Bato only event', $head);
        $this->assertContains('Alcadesma notice', $head);

        $alcadesma = $this->titles(CalendarFeed::forAdmin('barangay_admin', 1, $start, $end));
        $this->assertContains('Officers meeting', $alcadesma);
        $this->assertContains('Alcadesma notice', $alcadesma);
        $this->assertNotContains('Bato only event', $alcadesma);
        $this->assertContains('Birthday: Ana Cruz (70)', $alcadesma);
    }

    public function test_a_seniors_own_release_shows_the_release_name_not_only_the_general_type(): void
    {
        Schema::create('allowance_releases', function ($table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('release_type')->nullable();
            $table->date('date_released')->nullable();
        });
        Schema::create('allowances', function ($table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id')->nullable();
            $table->unsignedBigInteger('senior_id');
            $table->date('date_released');
            $table->string('assistance_type')->nullable();
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('status')->nullable();
        });
        $day = now()->startOfMonth()->addDays(20)->toDateString();
        DB::table('allowance_releases')->insert(['id' => 1, 'title' => 'Christmas Financial Aid', 'release_type' => 'allowance', 'date_released' => $day]);
        DB::table('allowances')->insert([
            ['allowance_release_id' => 1, 'senior_id' => 1, 'date_released' => $day, 'assistance_type' => 'Allowance', 'amount' => 1000, 'status' => 'Claimed'],
            ['allowance_release_id' => null, 'senior_id' => 1, 'date_released' => $day, 'assistance_type' => null, 'amount' => 500, 'status' => 'Not Yet Claimed'],
        ]);

        $titles = $this->titles(CalendarFeed::forSenior(DB::table('seniors')->find(1), now()->startOfMonth(), now()->endOfMonth()));

        $this->assertContains('Release: Christmas Financial Aid', $titles);
        $this->assertContains('Release: Ayuda', $titles); // no release and no type: still a readable name
        $this->assertNotContains('Release: Allowance', $titles);
        $this->assertNotContains('Release: ', $titles);
    }

    public function test_the_senior_announcements_page_shows_the_title_its_details_and_a_readable_time(): void
    {
        app()->setLocale('tl');
        $html = view('senior.announcements', [
            'barangay' => (object) ['name' => 'Alcadesma'],
            'announcements' => collect([(object) [
                'title' => 'Christmas Financial Aid Payout', 'purpose' => 'Bring your OSCA ID.', 'date' => '2026-12-25',
                'time' => '08:00:00', 'place' => 'Barangay Hall', 'audience' => 'Panglahatan',
            ]]),
        ])->renderSections()['content'];

        $this->assertStringContainsString('Christmas Financial Aid Payout</h2>', $html);
        $this->assertStringContainsString('Bring your OSCA ID.', $html);
        $this->assertStringContainsString('8:00 AM', $html);
        $this->assertStringNotContainsString('08:00:00', $html);
        $this->assertStringContainsString('Disyembre 25, 2026', $html);
    }
}
