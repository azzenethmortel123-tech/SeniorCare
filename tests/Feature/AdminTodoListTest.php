<?php

namespace Tests\Feature;

use App\Services\AdminTodoList;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AdminTodoListTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('announcements', fn (Blueprint $t) => [$t->id(), $t->boolean('archived')->default(0), $t->string('approval_status')]);
        Schema::create('events', fn (Blueprint $t) => [$t->id(), $t->boolean('archived')->default(0), $t->string('approval_status'), $t->date('date')->nullable()]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->boolean('active')->default(1);
            $t->string('status')->default('Pending');
            $t->boolean('is_validated')->default(0);
            $t->boolean('has_osca_id')->nullable();
            $t->string('osca_id_no')->nullable();
            $t->string('id_ocr_status')->nullable();
        });
        Schema::create('senior_id_handoffs', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->timestamp('id_ready_at')->nullable(), $t->timestamp('collected_at')->nullable()]);
        Schema::create('senior_archive_requests', fn (Blueprint $t) => [$t->id(), $t->string('status'), $t->timestamp('federation_forwarded_at')->nullable()]);
        Schema::create('masterlist_submissions', fn (Blueprint $t) => [$t->id(), $t->string('status'), $t->timestamp('submitted_at')->nullable()]);
        Schema::create('barangay_admin_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id');
            $t->string('role')->default('barangay_admin');
            $t->string('status')->default('Active');
            $t->timestamp('archived_at')->nullable();
        });
        Schema::create('service_applications', fn (Blueprint $t) => [$t->id(), $t->string('step_status')]);

        DB::table('announcements')->insert([['approval_status' => 'pending'], ['approval_status' => 'pending'], ['approval_status' => 'approved'], ['approval_status' => 'rejected']]);
        DB::table('events')->insert([['approval_status' => 'approved', 'date' => today()]]);
        DB::table('seniors')->insert([
            ['barangay_id' => 8, 'status' => 'Pending', 'is_validated' => 0, 'id_ocr_status' => 'mismatch'],
            ['barangay_id' => 8, 'status' => 'Interview', 'is_validated' => 0, 'id_ocr_status' => 'matched'],
            ['barangay_id' => 9, 'status' => 'Pending', 'is_validated' => 0, 'id_ocr_status' => null],
            ['barangay_id' => 8, 'status' => 'Approved', 'is_validated' => 1, 'id_ocr_status' => null],
        ]);
        DB::table('senior_archive_requests')->insert([
            ['status' => 'Pending', 'federation_forwarded_at' => now()],
            ['status' => 'Pending', 'federation_forwarded_at' => null],
        ]);
        DB::table('masterlist_submissions')->insert(['status' => 'returned', 'submitted_at' => now()->subMonth()]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 8]);
        DB::table('service_applications')->insert([['step_status' => 'Pending'], ['step_status' => 'Received'], ['step_status' => 'Claimed']]);
    }

    private function counts(array $session): array
    {
        session($session);

        return app(AdminTodoList::class)->forCurrentAdmin()->pluck('count', 'key')->all();
    }

    public function test_birthdays_today_show_for_the_head_and_only_own_barangay(): void
    {
        Schema::table('seniors', function (Blueprint $t) {
            $t->date('birthdate')->nullable();
            $t->boolean('is_deceased')->default(0);
        });
        $today = now()->subYears(70)->toDateString();
        DB::table('seniors')->insert([
            ['barangay_id' => 1, 'status' => 'Approved', 'birthdate' => $today],
            ['barangay_id' => 2, 'status' => 'Approved', 'birthdate' => $today],
            ['barangay_id' => 1, 'status' => 'Pending', 'birthdate' => $today],
            ['barangay_id' => 1, 'status' => 'Approved', 'birthdate' => now()->subYears(70)->subDays(2)->toDateString()],
        ]);
        DB::table('barangay_admin_accounts')->insert(['id' => 50, 'barangay_id' => 1]);

        session(['role' => 'head_admin', 'admin_id' => 1]);
        $head = (new AdminTodoList())->forCurrentAdmin()->firstWhere('key', 'head_birthdays');
        $this->assertSame(2, $head['count']);
        $this->assertStringContainsString('birthday=today', $head['url']);

        session(['role' => 'barangay_admin', 'admin_id' => 50]);
        $this->assertSame(1, (new AdminTodoList())->forCurrentAdmin()->firstWhere('key', 'barangay_birthdays')['count']);
    }

    public function test_head_admin_sees_reviews_ids_and_returned_masterlists(): void
    {
        $this->assertSame([
            'head_announcements' => 2,
            'head_issue_ids' => 1,
            'head_returned_masterlists' => 1,
        ], $this->counts(['admin_id' => 1, 'role' => 'head_admin']));
    }

    public function test_encoder_sees_returned_and_unsent_masterlist_and_id_flags(): void
    {
        $this->assertSame([
            'encoder_returned_masterlists' => 1,
            'encoder_monthly_masterlist' => 1,
            'encoder_id_flags' => 1,
            'encoder_rejected_announcements' => 1,
            'encoder_archive' => 2, // Barangay reports go straight to the Encoder now
        ], $this->counts(['admin_id' => 2, 'role' => 'encoder']));

        DB::table('masterlist_submissions')->insert(['status' => 'submitted', 'submitted_at' => now()]);
        $this->assertArrayNotHasKey('encoder_monthly_masterlist', $this->counts(['admin_id' => 2, 'role' => 'encoder']));
    }

    public function test_barangay_admin_only_counts_their_own_barangay(): void
    {
        DB::table('senior_id_handoffs')->insert(['senior_id' => 4, 'id_ready_at' => now()]);

        $this->assertSame([
            'barangay_pending' => 1,
            'barangay_interview' => 1,
            'barangay_id_pickup' => 1,
        ], $this->counts(['admin_id' => 5, 'role' => 'barangay_admin']));
    }

    public function test_federation_and_staff_lists(): void
    {
        $this->assertSame([
            'federation_new_applications' => 1,
            'federation_received' => 1,
            'federation_archive_reports' => 1,
        ], $this->counts(['admin_id' => 3, 'role' => 'federation_president']));

        // Staff: the allowances table does not exist here, so that item is left out instead of failing.
        $this->assertSame(['staff_attendance' => 1], $this->counts(['admin_id' => 4, 'role' => 'staff']));
    }

    public function test_federation_is_reminded_of_applications_waiting_a_week_at_another_office(): void
    {
        Schema::table('service_applications', fn (Blueprint $t) => [$t->timestamp('updated_at')->nullable(), $t->timestamp('created_at')->nullable()]);
        Schema::create('service_application_status_logs', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('application_id'), $t->string('to_step_status'), $t->timestamp('created_at')->nullable()]);
        $old = now()->subDays(10);
        $recent = now()->subDays(2);
        DB::table('service_applications')->insert([
            ['id' => 11, 'step_status' => 'Forwarded', 'updated_at' => $old, 'created_at' => $old],
            ['id' => 12, 'step_status' => 'Forwarded', 'updated_at' => $old, 'created_at' => $old],
            ['id' => 13, 'step_status' => "At Mayor's Office", 'updated_at' => $old, 'created_at' => $old],
        ]);
        DB::table('service_application_status_logs')->insert([
            ['application_id' => 11, 'to_step_status' => 'Forwarded', 'created_at' => $old],
            // Moved recently, so it is not stalled even though the row itself is old.
            ['application_id' => 12, 'to_step_status' => 'Forwarded', 'created_at' => $recent],
        ]);

        $counts = $this->counts(['admin_id' => 3, 'role' => 'federation_president']);
        $this->assertSame(1, $counts['federation_stalled_forwarded']);
        $this->assertSame(1, $counts['federation_stalled_mayor']);
    }

    public function test_panel_links_to_the_work_and_shows_a_done_state(): void
    {
        session(['admin_id' => 1, 'role' => 'head_admin']);
        $html = Blade::render("@include('partials.admin_todo')");
        $this->assertStringContainsString('To-do', $html);
        $this->assertStringContainsString(e(route('admin.head.announcements', ['status' => 'pending'])), $html);

        session(['admin_id' => 9, 'role' => 'lgu_admin']);
        $html = Blade::render("@include('partials.admin_todo')");
        $this->assertStringContainsString('You are all caught up', $html);
    }
}
