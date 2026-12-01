<?php

namespace Tests\Feature;

use App\Models\MasterlistSubmission;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterlistSubmissionTest extends TestCase
{
    private array $encoder = ['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins', 'full_name' => 'Pedro Encoder', 'admin' => 'encoder1'];
    private array $lgu = ['admin_id' => 8, 'role' => 'lgu_admin', 'account_source' => 'admins', 'full_name' => 'LGU Bansud', 'admin' => 'lgu'];
    private array $head = ['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins', 'full_name' => 'Juan Head', 'admin' => 'head'];

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('sitio_zones', fn (Blueprint $t) => [$t->id(), $t->string('name'), $t->unsignedBigInteger('barangay_id')]);
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->string('osca_id_no')->nullable();
            $t->string('last_name');
            $t->string('first_name');
            $t->string('middle_name')->nullable();
            $t->date('birthdate')->nullable();
            $t->integer('age')->nullable();
            $t->string('gender')->nullable();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->unsignedBigInteger('sitio_zone_id')->nullable();
            $t->boolean('is_pwd')->nullable();
            $t->string('ip_status')->nullable();
            $t->string('social_pensioner')->nullable();
            $t->string('sss_gsis_pvao')->nullable();
            $t->string('status')->default('Pending');
            $t->boolean('active')->default(1);
            $t->boolean('is_deceased')->nullable();
            $t->timestamps();
        });
        Schema::create('senior_birthday_incentives', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->integer('year'), $t->string('status')->nullable()]);
        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type')->nullable();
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
        Schema::create('system_activity_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor_admin_id')->nullable();
            $t->string('actor_name')->nullable();
            $t->string('action');
            $t->string('target_type')->nullable();
            $t->unsignedBigInteger('target_id')->nullable();
            $t->string('target_name')->nullable();
            $t->text('description')->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        (require base_path('database/migrations/2026_10_31_000003_create_masterlist_submissions_table.php'))->up();

        Schema::create('admins', function (Blueprint $t) {
            $t->increments('id');
            $t->string('username');
            $t->string('full_name')->nullable();
            $t->string('password')->default('x');
            $t->string('role');
            $t->boolean('active')->default(true);
        });
        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Juan Head', 'role' => 'head_admin'],
            ['id' => 2, 'username' => 'encoder1', 'full_name' => 'Pedro Encoder', 'role' => 'encoder'],
            ['id' => 8, 'username' => 'lgu', 'full_name' => 'LGU Bansud', 'role' => 'lgu_admin'],
        ]);
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'Bato']]);
        DB::table('sitio_zones')->insert(['id' => 1, 'name' => 'Barriohall', 'barangay_id' => 1]);
        DB::table('seniors')->insert([
            ['osca_id_no' => '1', 'last_name' => 'Saguid', 'first_name' => 'Camile', 'birthdate' => '1960-10-14', 'gender' => 'Female', 'barangay_id' => 1, 'sitio_zone_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0],
            ['osca_id_no' => '2', 'last_name' => 'Cruz', 'first_name' => 'Juan', 'birthdate' => '1950-01-02', 'gender' => 'Male', 'barangay_id' => 2, 'sitio_zone_id' => null, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0],
            ['osca_id_no' => null, 'last_name' => 'Pending', 'first_name' => 'Pia', 'birthdate' => '1955-03-03', 'gender' => 'Female', 'barangay_id' => 1, 'sitio_zone_id' => null, 'status' => 'Pending', 'active' => 1, 'is_deceased' => 0],
            ['osca_id_no' => '9', 'last_name' => 'Gone', 'first_name' => 'Gil', 'birthdate' => '1940-03-03', 'gender' => 'Male', 'barangay_id' => 1, 'sitio_zone_id' => null, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 1],
        ]);
    }

    public function test_encoder_submits_masterlist_with_snapshot_file_and_notifications(): void
    {
        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', [
            'title' => 'Senior Citizen Masterlist — October 2026',
            'scope' => 'approved',
            'encoder_remarks' => '4th quarter',
        ])->assertRedirect();

        $submission = MasterlistSubmission::firstOrFail();
        $this->assertSame(2, $submission->senior_count); // approved, active, not deceased
        $this->assertSame('submitted', $submission->status);
        $this->assertSame('Pedro Encoder', $submission->submitted_by_name);
        $this->assertNotNull($submission->submitted_at);
        Storage::disk('local')->assertExists($submission->file_path);
        $this->assertStringContainsString('Saguid', Storage::disk('local')->get($submission->file_path));
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'lgu_admin', 'type' => 'masterlist_submitted']);
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'head_admin', 'type' => 'masterlist_submitted']);
    }

    public function test_history_keeps_every_submission_and_lists_newest_first(): void
    {
        $this->travelTo(now()->subMonths(2));
        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', ['title' => 'August list', 'scope' => 'approved']);
        $this->travelBack();
        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', ['title' => 'October list', 'scope' => 'all', 'barangay_id' => 1]);

        $this->assertSame(2, MasterlistSubmission::count());
        $this->assertSame(['October list', 'August list'], MasterlistSubmission::query()->newestFirst()->pluck('title')->all());

        $html = $this->withSession($this->encoder)->get('/admin/encoder/masterlist-submissions')->assertOk()->getContent();
        $this->assertLessThan(strpos($html, 'August list'), strpos($html, 'October list'));
        $this->assertStringContainsString('newest first', $html);
    }

    public function test_lgu_acknowledges_or_returns_with_remarks_and_encoder_is_notified(): void
    {
        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', ['title' => 'List', 'scope' => 'approved']);
        $submission = MasterlistSubmission::firstOrFail();

        $this->withSession($this->lgu)->post("/admin/lgu/masterlists/{$submission->id}/review", ['status' => 'returned'])
            ->assertSessionHasErrors('lgu_remarks');

        $this->withSession($this->lgu)->post("/admin/lgu/masterlists/{$submission->id}/review", ['status' => 'acknowledged', 'lgu_remarks' => 'Natanggap, 2 records.'])
            ->assertRedirect();

        $submission->refresh();
        $this->assertSame('acknowledged', $submission->status);
        $this->assertSame('LGU Bansud', $submission->reviewed_by_name);
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'encoder', 'type' => 'masterlist_reviewed']);

        $this->withSession($this->lgu)->get('/admin/lgu/masterlists')->assertOk()->assertSee('List');
        $this->withSession($this->lgu)->get("/admin/lgu/masterlists/{$submission->id}")->assertOk()->assertSee('Natanggap, 2 records.');
    }

    public function test_head_admin_monitors_and_downloads_but_cannot_submit(): void
    {
        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', ['title' => 'List', 'scope' => 'approved']);
        $submission = MasterlistSubmission::firstOrFail();

        $this->withSession($this->head)->get('/head_admin/masterlist-submissions')->assertOk()->assertSee($submission->reference_no);
        $this->withSession($this->head)->get("/head_admin/masterlist-submissions/{$submission->id}")->assertOk()->assertSee('Camile');
        $download = $this->withSession($this->head)->get("/head_admin/masterlist-submissions/{$submission->id}/download")->assertOk();
        $this->assertStringContainsString('text/csv', $download->headers->get('Content-Type'));

        $this->withSession($this->head)->post('/admin/encoder/masterlist-submissions', ['title' => 'x', 'scope' => 'approved'])->assertForbidden();
        $this->withSession($this->encoder)->post("/admin/lgu/masterlists/{$submission->id}/review", ['status' => 'acknowledged'])->assertForbidden();
    }

    public function test_data_check_lists_problems_for_the_selected_scope(): void
    {
        // The sample data has warnings only: Cruz has no sitio, and nobody answered the pension questions.
        $this->withSession($this->encoder)->get('/admin/encoder/masterlist-submissions/check?scope=approved')
            ->assertOk()
            ->assertSee('No sitio / zone')
            ->assertSee('Cruz, Juan')
            ->assertSee('data-errors="0"', false)
            ->assertDontSee('Possible duplicate');

        DB::table('seniors')->insert([
            'osca_id_no' => '3', 'last_name' => 'Saguid', 'first_name' => 'Camile', 'birthdate' => '1960-10-14', 'gender' => 'Female',
            'barangay_id' => null, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
        ]);

        $this->withSession($this->encoder)->get('/admin/encoder/masterlist-submissions/check?scope=approved')
            ->assertOk()
            ->assertSee('Possible duplicate record')
            ->assertSee('No barangay')
            ->assertSee('data-errors="3"', false); // 2 duplicates + 1 without a barangay
    }

    public function test_errors_block_submission_unless_the_encoder_confirms(): void
    {
        DB::table('seniors')->insert([
            'osca_id_no' => '4', 'last_name' => 'Bata', 'first_name' => 'Pa', 'birthdate' => now()->subYears(40)->toDateString(), 'gender' => 'Male',
            'barangay_id' => 1, 'status' => 'Approved', 'active' => 1, 'is_deceased' => 0,
        ]);

        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', ['title' => 'List', 'scope' => 'approved'])
            ->assertSessionHasErrors('masterlist');
        $this->assertSame(0, MasterlistSubmission::count());

        $this->withSession($this->encoder)->post('/admin/encoder/masterlist-submissions', ['title' => 'List', 'scope' => 'approved', 'acknowledge_issues' => 1])
            ->assertRedirect();
        $submission = MasterlistSubmission::firstOrFail();
        $this->assertSame(1, $submission->filters['data_check']['errors']);

        $this->withSession($this->lgu)->get("/admin/lgu/masterlists/{$submission->id}")
            ->assertOk()
            ->assertSee('Data check before submitting')
            ->assertSee('1 error(s)');
    }
}
