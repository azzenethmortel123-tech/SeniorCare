<?php

namespace Tests\Feature;

use App\Services\SeniorValidation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class SeniorValidationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('senior_files');
        view()->share('errors', new ViewErrorBag());

        Schema::create('barangays', function ($table) { $table->id(); $table->string('name'); });
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id'); $table->string('role'); $table->string('status');
            $table->string('brgy_staff_name')->nullable(); $table->timestamp('archived_at')->nullable();
        });
        Schema::create('admins', function ($table) { $table->id(); $table->string('full_name')->nullable(); });
        Schema::create('seniors', function ($table) {
            $table->id(); $table->unsignedBigInteger('barangay_id')->nullable(); $table->string('osca_id_no')->nullable();
            $table->string('first_name'); $table->string('middle_name')->nullable(); $table->string('last_name');
            $table->date('birthdate')->nullable(); $table->string('status')->default('Approved'); $table->boolean('active')->default(true);
            $table->string('deactivation_reason')->nullable();
        });
        Schema::create('senior_documents', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('doc_type'); $table->string('file_path');
        });
        Schema::create('senior_archive_requests', function ($table) {
            $table->id(); $table->unsignedBigInteger('senior_id'); $table->string('request_type', 20)->default('archive');
            $table->unsignedBigInteger('barangay_id'); $table->unsignedBigInteger('requested_by')->nullable();
            $table->string('reason'); $table->string('notes')->nullable(); $table->date('event_date')->nullable();
            $table->string('status'); $table->string('proof_document_path')->nullable(); $table->timestamps();
        });
        Schema::create('notifications', function ($table) {
            $table->id(); $table->string('recipient_type'); $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable(); $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable(); $table->string('title')->nullable(); $table->text('message')->nullable();
            $table->text('link')->nullable(); $table->boolean('is_read')->default(false); $table->timestamp('created_at')->nullable();
        });
        (require database_path('migrations/2026_12_26_000001_create_senior_validation_tables.php'))->up();

        DB::table('barangays')->insert([['id' => 1, 'name' => 'Poblacion'], ['id' => 2, 'name' => 'San Isidro']]);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Rosa Reyes']);
        DB::table('admins')->insert(['id' => 1, 'full_name' => 'Head Admin']);
        DB::table('seniors')->insert([
            ['id' => 1, 'barangay_id' => 1, 'first_name' => 'Ana', 'last_name' => 'Santos', 'status' => 'Approved', 'active' => 1],
            ['id' => 2, 'barangay_id' => 1, 'first_name' => 'Pedro', 'last_name' => 'Reyes', 'status' => 'Approved', 'active' => 1],
            ['id' => 3, 'barangay_id' => 1, 'first_name' => 'Juan', 'last_name' => 'Cruz', 'status' => 'Approved', 'active' => 1],
            ['id' => 4, 'barangay_id' => 1, 'first_name' => 'Nena', 'last_name' => 'Pending', 'status' => 'Pending', 'active' => 1],
            ['id' => 5, 'barangay_id' => 2, 'first_name' => 'Lito', 'last_name' => 'Garcia', 'status' => 'Approved', 'active' => 1],
        ]);
    }

    private function asHead()
    {
        $this->flushSession();

        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1, 'full_name' => 'Head Admin']);
    }

    private function barangay()
    {
        $this->flushSession();

        return $this->withoutMiddleware()->withSession(['role' => 'barangay_admin', 'admin_id' => 5, 'account_source' => 'barangay_admin']);
    }

    private function startRound(): object
    {
        $this->asHead()->post(route('admin.head.validation.start'), ['title' => 'Validation 2027', 'deadline' => today()->addDays(20)->toDateString()])
            ->assertRedirect(route('admin.head.validation'));

        return SeniorValidation::openRound();
    }

    public function test_the_head_starts_one_round_with_a_future_deadline_and_barangays_are_told(): void
    {
        $this->asHead()->post(route('admin.head.validation.start'), ['title' => 'Validation 2027', 'deadline' => today()->toDateString()])
            ->assertSessionHasErrors('deadline');
        $this->assertNull(SeniorValidation::openRound());

        $round = $this->startRound();
        $this->assertSame('Validation 2027', $round->title);
        $this->assertEqualsCanonicalizing([1, 2], DB::table('notifications')->where('type', 'senior_validation')->pluck('recipient_barangay_id')->map(fn ($id) => (int) $id)->all());

        // Only one open round at a time.
        $this->asHead()->post(route('admin.head.validation.start'), ['title' => 'Another', 'deadline' => today()->addDays(5)->toDateString()])
            ->assertSessionHas('error');
        $this->assertSame(1, DB::table('senior_validation_rounds')->count());
    }

    public function test_the_barangay_sees_only_its_approved_seniors_and_marks_them_living(): void
    {
        $this->startRound();

        $this->barangay()->get(route('barangay.validation'))->assertOk()
            ->assertSee('Santos, Ana')->assertSee('Reyes, Pedro')->assertSee('Cruz, Juan')
            ->assertDontSee('Pending, Nena')->assertDontSee('Garcia, Lito');

        // Senior 5 belongs to another barangay: ignored.
        $this->barangay()->post(route('barangay.validation.living'), ['senior_ids' => '1,2,5'])->assertSessionHas('success');
        $this->assertEqualsCanonicalizing([1, 2], DB::table('senior_validations')->where('result', 'living')->pluck('senior_id')->map(fn ($id) => (int) $id)->all());
        $this->assertSame('Rosa Reyes (Brgy. Poblacion)', DB::table('senior_validations')->where('senior_id', 1)->value('checked_by_name'));
        $this->assertSame(1, SeniorValidation::remainingCount(1));

        // Taken back by mistake: back on the to-check list.
        $this->barangay()->post(route('barangay.validation.undo'), ['senior_id' => 2])->assertSessionHas('success');
        $this->assertSame(2, SeniorValidation::remainingCount(1));
    }

    public function test_deceased_becomes_an_archive_report_and_not_found_needs_a_note(): void
    {
        $this->startRound();

        $this->barangay()->post(route('barangay.validation.report'), [
            'senior_id' => 3, 'result' => 'deceased', 'event_date' => today()->subDays(10)->toDateString(),
            'note' => 'Wake at their house', 'proof' => UploadedFile::fake()->create('death.pdf', 50, 'application/pdf'),
        ])->assertSessionHas('success');

        $archive = DB::table('senior_archive_requests')->where('senior_id', 3)->first();
        $this->assertNotNull($archive);
        $this->assertSame(['Pending', 'archive', 1], [$archive->status, $archive->request_type, (int) $archive->barangay_id]);
        $this->assertNotNull($archive->proof_document_path);
        $validation = DB::table('senior_validations')->where('senior_id', 3)->first();
        $this->assertSame(['deceased', (int) $archive->id], [$validation->result, (int) $validation->archive_request_id]);
        // A sent archive report is not taken back from this page.
        $this->barangay()->post(route('barangay.validation.undo'), ['senior_id' => 3])->assertSessionHas('error');

        $this->barangay()->post(route('barangay.validation.report'), ['senior_id' => 1, 'result' => 'not_found'])->assertSessionHasErrors('note');
        $this->barangay()->post(route('barangay.validation.report'), ['senior_id' => 1, 'result' => 'not_found', 'note' => 'House is empty since March'])
            ->assertSessionHas('success');
        $this->assertSame(0, DB::table('senior_archive_requests')->where('senior_id', 1)->count());

        $this->asHead()->get(route('admin.head.validation'))->assertOk()
            ->assertSee('Not found: to follow up')->assertSee('House is empty since March')->assertSee('Santos, Ana');
    }

    public function test_reminder_goes_once_near_the_deadline_and_a_closed_round_takes_no_more_checks(): void
    {
        $round = $this->startRound();
        DB::table('notifications')->delete();

        $this->assertSame('nothing to remind', SeniorValidation::remindDue());
        DB::table('senior_validation_rounds')->where('id', $round->id)->update(['deadline' => today()->addDays(2)->toDateString()]);
        $this->assertSame('2 barangay reminder(s) sent', SeniorValidation::remindDue());
        $this->assertSame('nothing to remind', SeniorValidation::remindDue());

        $progress = collect(SeniorValidation::progress(SeniorValidation::openRound()))->keyBy('name');
        $this->assertSame([3, 0, 3], [$progress['Poblacion']['total'], $progress['Poblacion']['checked'], $progress['Poblacion']['left']]);

        $this->asHead()->post(route('admin.head.validation.close', $round->id))->assertSessionHas('success');
        $this->barangay()->post(route('barangay.validation.living'), ['senior_ids' => '1'])->assertStatus(409);
        $this->barangay()->get(route('barangay.validation'))->assertOk()->assertSee('No validation round is open');
    }
}
