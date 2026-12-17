<?php

namespace Tests\Feature;

use App\Services\AllowanceReleaseNotices;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

/** Phase 2: representative authorization forms, late settlement by a representative, no-show reports, senior notices. */
class PensionRepresentativeClaimingTest extends TestCase
{
    private array $head = ['role' => 'head_admin', 'admin_id' => 1, 'account_source' => 'admins', 'full_name' => 'OSCA Head'];
    private array $federation = ['role' => 'federation_president', 'admin_id' => 2, 'account_source' => 'admins'];
    private array $bato = ['role' => 'barangay_admin', 'admin_id' => 1, 'account_source' => 'barangay_admin', 'barangay_id' => 1, 'full_name' => 'Bato Officer'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.url' => 'http://localhost']);
        Storage::fake('senior_files');

        Schema::disableForeignKeyConstraints();
        foreach ([
            'pension_no_show_consolidations', 'pension_no_show_report_items', 'pension_no_show_barangay_reports',
            'pension_no_show_follow_up_claims', 'pension_no_show_schedule_beneficiaries', 'pension_no_show_schedules',
            'allowances', 'allowance_releases', 'seniors', 'system_activity_logs', 'barangays',
            'barangay_admin_accounts', 'notifications', 'admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();

        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->string('role');
            $table->string('status');
            $table->string('brgy_staff_name')->nullable();
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('osca_id_no')->nullable();
            $table->date('birthdate')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->boolean('is_deceased')->default(false);
            $table->boolean('active')->default(true);
            $table->string('status')->default('Approved');
            $table->string('account_claim_status')->default('active');
            $table->unsignedBigInteger('barangay_id')->nullable();
        });
        Schema::create('allowance_releases', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->date('date_released');
            $table->string('release_type');
            $table->string('funding_agency')->nullable();
            $table->string('approval_status')->nullable();
            $table->decimal('equal_amount', 12, 2)->default(0);
            $table->boolean('archived')->default(false);
        });
        Schema::create('allowances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->unsignedBigInteger('senior_id');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('status');
            $table->date('date_released')->nullable();
            $table->string('remarks')->nullable();
            $table->string('representative_name')->nullable();
            $table->timestamp('claimed_at')->nullable();
        });
        Schema::create('pension_no_show_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('allowance_release_id');
            $table->date('scheduled_date');
            $table->time('scheduled_time')->nullable();
            $table->string('venue');
            $table->text('notes')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('federation_forwarded_by')->nullable();
            $table->timestamp('federation_forwarded_at')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_schedule_beneficiaries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('allowance_id');
            $table->unsignedBigInteger('barangay_id');
            $table->timestamps();
        });
        Schema::create('pension_no_show_follow_up_claims', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('allowance_id')->unique();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedBigInteger('barangay_id');
            $table->decimal('amount', 12, 2);
            $table->string('representative_name')->nullable();
            $table->string('representative_relation', 80)->nullable();
            $table->string('proof_document_path')->nullable();
            $table->timestamp('claimed_at');
            $table->unsignedBigInteger('recorded_by')->nullable();
            $table->timestamps();
        });
        Schema::create('pension_no_show_barangay_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id');
            $table->unsignedBigInteger('barangay_id');
            $table->unsignedBigInteger('submitted_by')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();
        });
        Schema::create('pension_no_show_report_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('report_id');
            $table->unsignedBigInteger('allowance_id');
            $table->string('outcome', 20);
            $table->timestamps();
        });
        Schema::create('pension_no_show_consolidations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('schedule_id')->unique();
            $table->json('included_report_ids');
            $table->json('report_snapshot');
            $table->timestamp('consolidated_at');
            $table->timestamps();
        });
        Schema::create('system_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            $table->string('actor_name')->nullable();
            $table->string('action');
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->string('target_name')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type');
            $table->string('title');
            $table->text('message')->nullable();
            $table->string('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'OSCA Head', 'password' => 'x', 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'federation', 'full_name' => 'Federation President', 'password' => 'x', 'role' => 'federation_president', 'active' => 1],
        ]);
        DB::table('barangays')->insert([['id' => 1, 'name' => 'Bato'], ['id' => 2, 'name' => 'Poblacion']]);
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 1, 'barangay_id' => 1, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Bato Officer'],
            ['id' => 2, 'barangay_id' => 2, 'role' => 'barangay_admin', 'status' => 'Active', 'brgy_staff_name' => 'Poblacion Officer'],
        ]);
        DB::table('seniors')->insert([
            ['id' => 1, 'osca_id_no' => 'OSCA-001', 'first_name' => 'Ana', 'middle_name' => 'M', 'last_name' => 'Cruz', 'barangay_id' => 1],
            ['id' => 2, 'osca_id_no' => 'OSCA-002', 'first_name' => 'Ben', 'middle_name' => null, 'last_name' => 'Reyes', 'barangay_id' => 2],
        ]);
        DB::table('allowance_releases')->insert([
            ['id' => 1, 'title' => 'Q1 Social Pension', 'date_released' => '2026-01-15', 'release_type' => 'pension', 'funding_agency' => 'DSWD', 'archived' => 1, 'equal_amount' => 3000],
            ['id' => 2, 'title' => 'Q2 Social Pension', 'date_released' => now()->addDays(5)->toDateString(), 'release_type' => 'pension', 'funding_agency' => 'DSWD', 'archived' => 0, 'equal_amount' => 3000],
        ]);
        DB::table('allowances')->insert([
            ['id' => 1, 'allowance_release_id' => 1, 'senior_id' => 1, 'amount' => 3000, 'status' => 'No Show'],
            ['id' => 2, 'allowance_release_id' => 1, 'senior_id' => 2, 'amount' => 3000, 'status' => 'No Show'],
            ['id' => 3, 'allowance_release_id' => 2, 'senior_id' => 1, 'amount' => 3000, 'status' => 'Not Yet Claimed'],
            ['id' => 4, 'allowance_release_id' => 2, 'senior_id' => 2, 'amount' => 3000, 'status' => 'Claimed'],
        ]);
    }

    private function schedule(bool $forwarded = true, ?string $date = null): int
    {
        $id = DB::table('pension_no_show_schedules')->insertGetId([
            'allowance_release_id' => 1,
            'scheduled_date' => $date ?? today()->toDateString(),
            'scheduled_time' => '09:00',
            'venue' => 'OSCA Hall',
            'created_by' => 1,
            'federation_forwarded_at' => $forwarded ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('pension_no_show_schedule_beneficiaries')->insert([
            ['schedule_id' => $id, 'allowance_id' => 1, 'barangay_id' => 1],
            ['schedule_id' => $id, 'allowance_id' => 2, 'barangay_id' => 2],
        ]);

        return $id;
    }

    private function docxText(string $bytes): string
    {
        $path = tempnam(sys_get_temp_dir(), 'docx');
        file_put_contents($path, $bytes);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path) === true, 'The form is a valid .docx (zip) file.');
        $this->assertNotFalse($zip->locateName('[Content_Types].xml'));
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($path);
        $this->assertNotFalse(@simplexml_load_string($xml), 'document.xml is well-formed XML.');

        return strip_tags(str_replace('</w:p>', "\n", $xml));
    }

    public function test_senior_downloads_own_authorization_form_without_it_counting_as_a_claim(): void
    {
        $response = $this->withSession(['senior_id' => 1])->get('http://localhost/senior/allowances/3/authorization-form');
        $response->assertOk();
        $this->assertStringContainsString('wordprocessingml', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.docx', $response->headers->get('Content-Disposition'));

        $text = $this->docxText($response->streamedContent());
        $this->assertStringContainsString('AUTHORIZATION LETTER', $text);
        $this->assertStringContainsString('Ana M Cruz', $text);
        $this->assertStringContainsString('OSCA-001', $text);
        $this->assertStringContainsString('Bato', $text);
        $this->assertStringContainsString('Q2 Social Pension', $text);
        $this->assertStringContainsString('PHP 3,000.00', $text);

        // Downloading never marks the release as claimed.
        $this->assertDatabaseHas('allowances', ['id' => 3, 'status' => 'Not Yet Claimed', 'claimed_at' => null, 'representative_name' => null]);
        $this->assertDatabaseHas('system_activity_logs', ['action' => 'pension_authorization_form_downloaded', 'target_type' => 'senior', 'target_id' => 1]);

        // Another senior's release, and one already claimed, are refused.
        $this->withSession(['senior_id' => 1])->get('http://localhost/senior/allowances/2/authorization-form')->assertNotFound();
        $this->withSession(['senior_id' => 2])->get('http://localhost/senior/allowances/4/authorization-form')->assertStatus(409);
        $this->flushSession()->get('http://localhost/senior/allowances/3/authorization-form')->assertRedirect();
    }

    public function test_barangay_and_head_print_forms_only_within_their_scope(): void
    {
        $this->withSession($this->bato)->get('http://localhost/barangay/allowances/1/authorization-form')->assertOk();
        $this->withSession($this->bato)->get('http://localhost/barangay/allowances/2/authorization-form')->assertNotFound();
        $this->withSession($this->head)->get('http://localhost/admin/allowances/2/authorization-form')->assertOk();
        $this->withSession($this->federation)->get('http://localhost/admin/allowances/2/authorization-form')->assertForbidden();

        $this->assertSame(['No Show', 'No Show'], DB::table('allowances')->whereIn('id', [1, 2])->orderBy('id')->pluck('status')->all());
        $this->assertSame(2, DB::table('system_activity_logs')->where('action', 'pension_authorization_form_downloaded')->count());
    }

    public function test_late_settlement_by_representative_needs_relation_and_proof_and_keeps_no_show(): void
    {
        $scheduleId = $this->schedule();
        $url = "http://localhost/barangay/pension-no-show-schedules/{$scheduleId}/claims/1";

        $this->withSession($this->bato)->post($url, ['claimed_by_representative' => 1, 'representative_name' => 'Carlo Cruz'])
            ->assertSessionHasErrors(['representative_relation', 'proof']);
        $this->assertSame(0, DB::table('pension_no_show_follow_up_claims')->count());

        $this->withSession($this->bato)->post($url, [
            'claimed_by_representative' => 1,
            'representative_name' => 'Carlo Cruz',
            'representative_relation' => 'Son',
            'proof' => UploadedFile::fake()->create('authorization.pdf', 60, 'application/pdf'),
        ])->assertSessionHasNoErrors()->assertRedirect();

        $claim = DB::table('pension_no_show_follow_up_claims')->where('allowance_id', 1)->first();
        $this->assertSame('Carlo Cruz', $claim->representative_name);
        $this->assertSame('Son', $claim->representative_relation);
        $this->assertNotNull($claim->proof_document_path);
        Storage::disk('senior_files')->assertExists($claim->proof_document_path);
        $this->assertDatabaseHas('allowances', ['id' => 1, 'status' => 'No Show']);
        $log = DB::table('system_activity_logs')->where('action', 'pension_follow_up_claim_recorded')->first();
        $this->assertStringContainsString('representative Carlo Cruz (Son)', $log->description);

        // The page shows who claimed, with the proof.
        $this->withSession($this->bato)->get('http://localhost/barangay/pension-no-show-schedules')
            ->assertOk()->assertSee('By Carlo Cruz (Son)')->assertSee('Proof');
    }

    public function test_in_person_late_settlement_needs_no_representative_details(): void
    {
        $scheduleId = $this->schedule();
        $this->withSession($this->bato)->post("http://localhost/barangay/pension-no-show-schedules/{$scheduleId}/claims/1")
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('pension_no_show_follow_up_claims', ['allowance_id' => 1, 'representative_name' => null, 'proof_document_path' => null]);
    }

    public function test_no_show_reports_by_barangay_and_municipal(): void
    {
        $scheduleId = $this->schedule();
        DB::table('pension_no_show_follow_up_claims')->insert([
            'schedule_id' => $scheduleId, 'allowance_id' => 1, 'senior_id' => 1, 'barangay_id' => 1, 'amount' => 3000,
            'representative_name' => 'Carlo Cruz', 'representative_relation' => 'Son', 'claimed_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->withSession($this->head)->get('http://localhost/admin/allowances/release/1/no-show-report')
            ->assertOk()
            ->assertSee('MUNICIPAL NO-SHOW REPORT')
            ->assertSee('Barangay Bato (1)')
            ->assertSee('Barangay Poblacion (1)')
            ->assertSee('CRUZ, ANA')
            ->assertSee('REYES, BEN')
            ->assertSee('representative: Carlo Cruz, Son')
            ->assertSee('₱6,000.00');

        $this->withSession($this->bato)->get('http://localhost/barangay/allowances/release/1/no-show-report')
            ->assertOk()
            ->assertSee('BARANGAY NO-SHOW REPORT')
            ->assertSee('CRUZ, ANA')
            ->assertDontSee('REYES, BEN');

        $this->withSession($this->federation)->get('http://localhost/admin/allowances/release/1/no-show-report')->assertForbidden();
        // Reading a report changes nothing.
        $this->assertSame(['No Show', 'No Show'], DB::table('allowances')->whereIn('id', [1, 2])->orderBy('id')->pluck('status')->all());
    }

    public function test_seniors_are_told_how_to_claim_when_follow_up_is_forwarded(): void
    {
        $scheduleId = $this->schedule(false, now()->addDays(3)->toDateString());

        $this->withSession($this->federation)
            ->post("http://localhost/admin/federation/pension-no-show-schedules/{$scheduleId}/notify-barangays")
            ->assertRedirect();

        $notice = DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', 1)->first();
        $this->assertNotNull($notice);
        $this->assertStringContainsString('OSCA Hall', $notice->message);
        $this->assertStringContainsString('Form ng kinatawan', $notice->message);
        $this->assertStringEndsWith('/senior/my-pension', $notice->link);
        $this->assertSame(2, DB::table('notifications')->where('recipient_type', 'senior')->count());
        $this->assertSame(['No Show', 'No Show'], DB::table('allowances')->whereIn('id', [1, 2])->orderBy('id')->pluck('status')->all());
    }

    public function test_release_announcement_includes_claiming_instructions_and_form_link(): void
    {
        app(AllowanceReleaseNotices::class)->announce(2, 'Q2 Social Pension', 'May release para sa iyo.', ['Release' => 'Q2 Social Pension']);

        $notice = DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', 1)->first();
        $this->assertNotNull($notice);
        $this->assertStringContainsString('Dalhin ang iyong OSCA ID', $notice->message);
        $this->assertStringContainsString('Form ng kinatawan', $notice->message);
        $this->assertStringEndsWith('/senior/my-pension', $notice->link);
        $this->assertDatabaseHas('allowances', ['id' => 3, 'status' => 'Not Yet Claimed']);
    }
}
