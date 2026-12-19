<?php

namespace Tests\Feature;

use App\Mail\ServiceApplicationUpdateMail;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class RegistrationFlowTest extends TestCase
{
    private array $barangay = ['admin_id' => 5, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin'];

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangay_admin_accounts', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id');
            $t->string('username')->default('brgy');
            $t->string('role')->default('barangay_admin');
            $t->string('status')->default('Active');
            $t->timestamp('archived_at')->nullable();
        });
        Schema::create('barangays', fn (Blueprint $t) => [$t->id(), $t->string('name')]);
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $t) {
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
        Schema::create('seniors', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('barangay_id')->nullable();
            $t->string('first_name')->default('Ana');
            $t->string('last_name')->default('Santos');
            $t->date('birthdate')->nullable();
            $t->string('gender')->nullable();
            $t->boolean('is_deceased')->default(0);
            $t->string('id_ocr_status')->nullable();
            $t->string('face_match_status')->nullable();
            $t->string('registration_type')->nullable();
            $t->string('account_claim_status')->nullable();
            $t->unsignedBigInteger('osca_id_duplicate_of')->nullable();
            $t->string('ip_status')->nullable();
            $t->timestamp('ip_verified_at')->nullable();
            $t->unsignedBigInteger('ip_verified_by')->nullable();
            $t->string('status')->default('Pending');
            $t->boolean('active')->default(1);
            $t->boolean('is_validated')->default(0);
            $t->text('reject_reason')->nullable();
            $t->string('reject_stage', 20)->nullable();
            $t->boolean('resubmission_allowed')->default(false);
            $t->timestamp('interview_at')->nullable();
            $t->timestamps();
        });
        Schema::create('senior_status_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('senior_id');
            $t->string('old_status')->nullable();
            $t->string('new_status')->nullable();
            $t->text('reason')->nullable();
            $t->unsignedBigInteger('changed_by')->nullable();
            $t->timestamp('created_at')->nullable();
        });

        DB::table('barangays')->insert(['id' => 8, 'name' => 'Poblacion']);
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 8]);
        DB::table('seniors')->insert(['id' => 1, 'barangay_id' => 8, 'status' => 'Pending', 'birthdate' => '1950-01-01', 'gender' => 'Female']);
        Schema::create('senior_documents', fn (Blueprint $t) => [$t->id(), $t->unsignedBigInteger('senior_id'), $t->string('doc_type'), $t->string('file_path')->nullable()]);
        DB::table('senior_documents')->insert([
            ['senior_id' => 1, 'doc_type' => 'ID Photo', 'file_path' => 'documents/photos/a.jpg'],
            ['senior_id' => 1, 'doc_type' => 'Valid ID', 'file_path' => 'documents/valid_ids/a.jpg'],
        ]);
    }

    private function move(string $status, ?string $remarks = null)
    {
        return $this->withSession($this->barangay)->post('/barangay/seniors/1/status', array_filter(['status' => $status, 'remarks' => $remarks]));
    }

    private function senior(): object
    {
        return DB::table('seniors')->find(1);
    }

    public function test_pending_can_be_returned_with_a_reason_and_resubmitted(): void
    {
        $this->move('Returned')->assertSessionHasErrors('remarks');

        $this->move('Returned', 'Kulang ang birth certificate')->assertSessionHas('success');
        $senior = $this->senior();
        $this->assertSame(['Rejected', 'pending', 1], [$senior->status, $senior->reject_stage, (int) $senior->resubmission_allowed]);
        $this->assertSame(1, DB::table('notifications')->where('type', 'registration_returned')->count());

        $this->move('Pending')->assertSessionHas('success');
        $this->assertSame(['Pending', null, 0], [$this->senior()->status, $this->senior()->reject_stage, (int) $this->senior()->resubmission_allowed]);
        $this->assertSame('Resubmitted', DB::table('senior_status_logs')->orderByDesc('id')->value('new_status'));
    }

    public function test_barangay_decisions_email_the_senior_and_a_mail_failure_does_not_undo_them(): void
    {
        if (!Schema::hasColumn('seniors', 'email')) {
            Schema::table('seniors', fn (Blueprint $t) => $t->string('email')->nullable());
        }
        DB::table('seniors')->where('id', 1)->update(['email' => 'lola@example.test']);
        \Illuminate\Support\Facades\Mail::fake();

        $this->move('Interview')->assertSessionHas('success');
        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\SeniorStatusChangedMail::class, fn ($mail) => $mail->hasTo('lola@example.test') && $mail->newStatus === 'Interview');

        \Illuminate\Support\Facades\Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $this->move('Approved', 'Complete documents')->assertSessionHas('success');
        $this->assertSame('Approved', $this->senior()->status);
    }

    public function test_approval_is_refused_until_the_record_is_complete(): void
    {
        $this->move('Interview');
        DB::table('senior_documents')->where('doc_type', 'Valid ID')->delete();
        DB::table('seniors')->where('id', 1)->update(['birthdate' => '1975-01-01', 'osca_id_duplicate_of' => 99]);

        $this->move('Approved', 'Interview done')->assertSessionHasErrors('status');
        $message = session('errors')->first('status');
        $this->assertStringContainsString('under 60', $message);
        $this->assertStringContainsString('valid ID', $message);
        $this->assertStringContainsString('another record', $message);
        $this->assertSame('Interview', $this->senior()->status);
        $this->assertSame(0, \App\Models\Notification::where('type', 'registration_approved')->count());
    }

    public function test_masterlist_imports_can_be_approved_without_uploaded_files(): void
    {
        $this->move('Interview');
        DB::table('senior_documents')->delete();
        DB::table('seniors')->where('id', 1)->update(['registration_type' => 'import']);

        $this->move('Approved', 'Nasa official masterlist')->assertSessionHas('success');
        $this->assertSame('Approved', $this->senior()->status);
    }

    public function test_a_flagged_id_needs_the_barangay_to_confirm_the_original(): void
    {
        $this->move('Interview');
        DB::table('seniors')->where('id', 1)->update(['id_ocr_status' => 'unreadable']);

        $this->move('Approved', 'Interview done')->assertSessionHasErrors('status');
        $this->assertSame('Interview', $this->senior()->status);

        $this->withSession($this->barangay)
            ->post('/barangay/seniors/1/status', ['status' => 'Approved', 'remarks' => 'Interview done', 'id_verified' => '1'])
            ->assertSessionHas('success');
        $this->assertSame('Approved', $this->senior()->status);
        $this->assertStringContainsString('Original ID checked', DB::table('senior_status_logs')->orderByDesc('id')->value('reason'));
    }

    public function test_barangay_verifies_ip_only_for_its_own_seniors(): void
    {
        if (!Schema::hasTable('system_activity_logs')) {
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
        }
        DB::table('seniors')->insert(['id' => 2, 'barangay_id' => 99, 'status' => 'Approved']);

        $this->withSession($this->barangay)->post('/seniors/2/ip-status', ['decision' => 'verified'])->assertForbidden();
        $this->assertNull(DB::table('seniors')->find(2)->ip_verified_at);

        $this->withSession($this->barangay)->post('/seniors/1/ip-status', ['decision' => 'verified'])->assertSessionHas('success');
        $senior = $this->senior();
        $this->assertSame('Yes', $senior->ip_status);
        $this->assertNotNull($senior->ip_verified_at);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'senior_ip_verified', 'target_id' => 1]);

        // A verified IP is taken back only with a reason; it is logged and the OSCA Head is told.
        $this->withSession($this->barangay)->post('/seniors/1/ip-status', ['decision' => 'not_ip'])->assertSessionHasErrors('ip_reason');
        $this->assertSame('Yes', $this->senior()->ip_status);
        $this->withSession($this->barangay)->post('/seniors/1/ip-status', ['decision' => 'not_ip', 'reason' => 'Proof was for another person'])
            ->assertSessionHas('success', 'IP status taken back. The OSCA Head was told.');
        $this->assertSame(['No', null], [$this->senior()->ip_status, $this->senior()->ip_verified_at]);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'senior_ip_marked_not_ip', 'target_id' => 1]);
        $this->assertStringContainsString('Reason: Proof was for another person', DB::table('system_activity_logs')->where('action', 'senior_ip_marked_not_ip')->value('description'));
        $this->assertDatabaseHas('notifications', ['recipient_role' => 'head_admin', 'type' => 'senior_ip_revoked']);

        // Not verified yet: no reason needed.
        $this->withSession($this->barangay)->post('/seniors/1/ip-status', ['decision' => 'not_ip'])->assertSessionHas('success', 'Saved: not an Indigenous Person.');
    }

    public function test_an_osca_card_not_in_the_list_is_verified_by_the_barangay_without_an_interview(): void
    {
        Schema::table('seniors', fn (Blueprint $t) => $t->string('osca_id_no')->nullable());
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
        DB::table('seniors')->where('id', 1)->update(['registration_type' => 'not_in_list', 'osca_id_no' => '3794']);
        DB::table('senior_documents')->where('doc_type', 'Valid ID')->update(['doc_type' => 'OSCA ID']);

        $this->move('Interview')->assertSessionHasErrors('status');
        $this->move('Approved')->assertSessionHasErrors('remarks');
        $this->move('Approved', 'Card checked against the OSCA logbook')->assertSessionHas('success');

        $this->assertSame('Approved', $this->senior()->status);
        $this->assertTrue(DB::table('notifications')->where('type', 'osca_card_verified')->where('recipient_role', 'head_admin')->exists());
        $this->assertFalse(DB::table('notifications')->where('type', 'senior_ready_for_id')->exists(), 'The senior already has an OSCA ID.');
        $this->assertStringContainsString('Na-verify', (string) DB::table('notifications')->where('type', 'registration_approved')->value('title'));
        $this->assertSame('osca_card_verified', DB::table('system_activity_logs')->value('action'));
    }

    public function test_pending_cannot_jump_to_approved_or_rejected(): void
    {
        $this->move('Approved', 'ok')->assertSessionHasErrors('status');
        $this->move('Rejected', 'no')->assertSessionHasErrors('status');
        $this->assertSame('Pending', $this->senior()->status);
    }

    public function test_final_rejection_needs_permission_before_resubmitting(): void
    {
        $this->move('Interview');
        $this->move('Rejected', 'Hindi tugma ang dokumento')->assertSessionHas('success');
        $this->assertSame(['Rejected', 'interview', 0], [$this->senior()->status, $this->senior()->reject_stage, (int) $this->senior()->resubmission_allowed]);

        $this->move('Pending')->assertSessionHasErrors('status');

        $this->withSession($this->barangay)->post('/barangay/seniors/1/allow-resubmission', ['remarks' => 'May bagong dokumento'])
            ->assertSessionHas('success');
        $this->assertSame(1, DB::table('notifications')->where('type', 'registration_resubmission_allowed')->count());

        $this->move('Pending')->assertSessionHas('success');
        $this->assertSame('Pending', $this->senior()->status);
    }

    public function test_approved_is_locked(): void
    {
        $this->move('Interview');
        $this->move('Approved', 'Kumpleto at beripikado')->assertSessionHas('success');

        foreach (['Rejected', 'Returned', 'Pending', 'Interview'] as $status) {
            $this->move($status, 'subok')->assertSessionHasErrors('status');
        }
        $this->assertSame('Approved', $this->senior()->status);
    }

    public function test_the_barangay_answers_the_social_pension_conditions_at_the_interview(): void
    {
        Schema::table('seniors', function (Blueprint $t) {
            foreach (\App\Services\PensionConditions::QUESTIONS as $question) {
                $t->boolean($question[0])->nullable();
            }
            $t->string('sss_gsis_pvao')->nullable();
            $t->unsignedBigInteger('social_pension_verified_by')->nullable();
            $t->timestamp('social_pension_verified_at')->nullable();
        });
        $url = '/barangay/seniors/1';
        $answers = ['frail' => 'Yes', 'has_pension' => 'No', 'has_income' => 'No', 'has_support' => 'Yes'];

        // Not asked when moving to the interview; needed for the approval.
        $this->move('Interview')->assertSessionHas('success');
        $this->move('Approved', 'Interview done')->assertSessionHasErrors('pension_conditions');
        $this->assertSame('Interview', $this->senior()->status);
        $this->withSession($this->barangay)->post("{$url}/pension-conditions", ['pension_conditions' => $answers])->assertNotFound();

        $this->withSession($this->barangay)
            ->post("{$url}/status", ['status' => 'Approved', 'remarks' => 'Interview done', 'pension_conditions' => $answers])
            ->assertSessionHas('success');
        $senior = $this->senior();
        $this->assertSame('Approved', $senior->status);
        $this->assertSame('No', $senior->sss_gsis_pvao);
        $this->assertNotNull($senior->social_pension_verified_at);
        $this->assertSame($answers, \App\Services\PensionConditions::answers($senior));
        $this->assertSame(3, \App\Services\PensionConditions::met($senior));

        // Their situation may change later; all four answers are needed, and only for the own barangay.
        $this->withSession($this->barangay)->post("{$url}/pension-conditions", ['pension_conditions' => ['frail' => 'Yes']])
            ->assertSessionHasErrors('pension_conditions.has_income');
        $this->withSession($this->barangay)->post("{$url}/pension-conditions", ['pension_conditions' => ['has_support' => 'No'] + $answers])
            ->assertSessionHas('success');
        $this->assertSame(4, \App\Services\PensionConditions::met($this->senior()));
        DB::table('seniors')->where('id', 1)->update(['barangay_id' => 99]);
        $this->withSession($this->barangay)->post("{$url}/pension-conditions", ['pension_conditions' => $answers])->assertNotFound();
    }

    public function test_result_messages_show_as_a_centered_pop_up(): void
    {
        session(['success' => 'Na-save ang record.']);
        $html = Blade::render("@include('partials.flash_popup')");

        $this->assertStringContainsString('osca-flash-dialog', $html);
        $this->assertStringContainsString('Na-save ang record.', $html);
    }

    public function test_application_email_is_short_and_lists_each_requirement_once(): void
    {
        $pending = (new ServiceApplicationUpdateMail('Ana', 'Burial Assistance', 'OSCA Office', ['Valid ID', 'valid id', 'Death Certificate', ''], 'Pending', 'Natanggap ang iyong application.'))->render();
        $this->assertSame(1, substr_count(strtolower($pending), '<li>valid id</li>'));
        $this->assertStringContainsString('Death Certificate', $pending);

        $received = (new ServiceApplicationUpdateMail('Ana', 'Burial Assistance', 'OSCA Office', ['Valid ID'], 'Received', 'Natanggap na ang requirements.'))->render();
        $this->assertStringNotContainsString('<li>', $received, 'Requirements are only listed once, when the application is filed');
        $this->assertStringNotContainsString('Nakumpleto na', $received, 'A received application is not reported as completed');
        $this->assertStringContainsString('Aabisuhan ka namin', $received);
    }
}
