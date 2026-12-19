<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorReferenceAccountRegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // These tests cover the manual account verification flow, which is paused by default (config/osca_features.php).
        config(['osca_features.manual_account_verification' => true]);

        foreach (['barangay_admin_accounts', 'senior_account_otp_challenges', 'senior_account_claims', 'senior_import_logs', 'senior_archive_requests', 'senior_birthday_incentives', 'notifications', 'seniors', 'sitio_zones', 'barangays', 'admins'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('admins', function ($table) {
            $table->increments('id');
            $table->string('username');
            $table->string('full_name')->nullable();
            $table->string('role');
            $table->boolean('active')->default(true);
        });
        Schema::create('barangays', function ($table) {
            $table->increments('id');
            $table->string('name');
        });
        Schema::create('sitio_zones', function ($table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('barangay_id');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->boolean('has_osca_id')->nullable();
            $table->string('osca_id_no')->nullable()->unique();
            $table->string('osca_id_normalized', 80)->nullable()->unique();
            $table->char('reference_identity_hash', 64)->nullable()->unique();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate');
            $table->integer('age')->nullable();
            $table->string('address_line')->nullable();
            $table->unsignedInteger('barangay_id');
            $table->unsignedInteger('sitio_zone_id')->nullable();
            $table->string('birthplace')->nullable();
            $table->string('gender')->nullable();
            $table->string('civil_status')->nullable();
            $table->string('spouse_name')->nullable();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('height_in', 5, 2)->nullable();
            $table->string('annual_income')->nullable();
            $table->string('education_level')->nullable();
            $table->string('course_taken')->nullable();
            $table->string('vocational')->nullable();
            $table->string('language_used')->nullable();
            $table->string('skills')->nullable();
            $table->string('receives_pension')->nullable();
            $table->string('pension_source')->nullable();
            $table->string('email')->nullable()->unique();
            $table->string('phone')->nullable();
            $table->string('username')->nullable()->unique();
            $table->string('password')->nullable();
            $table->string('remarks')->nullable();
            $table->string('org_affiliated')->nullable();
            $table->string('org_position')->nullable();
            $table->string('org_officer_name')->nullable();
            $table->string('org_officer_position')->nullable();
            $table->string('account_claim_status')->default('active');
            $table->boolean('is_validated')->default(false);
            $table->boolean('is_deceased')->nullable();
            $table->boolean('info_certified')->default(false);
            $table->date('certified_at')->nullable();
            $table->string('registered_by_type')->nullable();
            $table->unsignedBigInteger('registered_by_id')->nullable();
            $table->string('has_illnesses')->nullable();
            $table->string('ip_status')->nullable();
            $table->string('social_pensioner')->nullable();
            $table->string('sss_gsis_pvao')->nullable();
            $table->boolean('is_pwd')->nullable();
            $table->string('status')->default('Pending');
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_account_claims', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id')->nullable();
            $table->string('status', 30);
            $table->string('matching_method', 30)->nullable();
            $table->longText('identity_payload');
            $table->json('candidate_ids')->nullable();
            $table->char('request_fingerprint', 64)->index();
            $table->unsignedBigInteger('reviewed_by')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_account_otp_challenges', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->char('session_hash', 64);
            $table->char('request_fingerprint', 64);
            $table->string('otp_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('consumed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_import_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('actor_role', 40);
            $table->string('file_name');
            $table->char('file_hash', 64);
            $table->unsignedInteger('imported_count')->default(0);
            $table->unsignedInteger('duplicate_count')->default(0);
            $table->unsignedInteger('invalid_count')->default(0);
            $table->unsignedInteger('skipped_count')->default(0);
            $table->json('row_results')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('senior_archive_requests', function ($table) {
            $table->id();
            $table->string('request_type', 20)->default('archive');
            $table->string('status', 30);
        });
        Schema::create('notifications', function ($table) {
            $table->id();
            $table->string('recipient_type');
            $table->string('recipient_role')->nullable();
            $table->unsignedBigInteger('recipient_id')->nullable();
            $table->unsignedBigInteger('recipient_barangay_id')->nullable();
            $table->string('type')->nullable();
            $table->string('title')->nullable();
            $table->text('message')->nullable();
            $table->text('link')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('senior_birthday_incentives', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->unsignedInteger('year');
            $table->string('status');
        });
        Schema::create('senior_documents', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->timestamp('uploaded_at')->nullable();
        });

        DB::table('admins')->insert([
            ['id' => 1, 'username' => 'head', 'full_name' => 'Head Admin', 'role' => 'head_admin', 'active' => 1],
            ['id' => 2, 'username' => 'encoder', 'full_name' => 'Encoder', 'role' => 'encoder', 'active' => 1],
            ['id' => 3, 'username' => 'system', 'full_name' => 'System Admin', 'role' => 'system_admin', 'active' => 1],
        ]);
        Schema::create('barangay_admin_accounts', function ($table) {
            $table->id();
            $table->unsignedInteger('barangay_id');
            $table->string('username');
            $table->string('brgy_staff_name')->nullable();
            $table->string('role')->default('barangay_admin');
            $table->string('status')->default('Active');
            $table->timestamp('archived_at')->nullable();
        });
        DB::table('barangay_admin_accounts')->insert([
            ['id' => 11, 'barangay_id' => 1, 'username' => 'alcadesma', 'role' => 'barangay_admin', 'status' => 'Active'],
            ['id' => 12, 'barangay_id' => 2, 'username' => 'bato', 'role' => 'barangay_admin', 'status' => 'Active'],
        ]);
        DB::table('barangays')->insert([
            ['id' => 1, 'name' => 'Alcadesma'],
            ['id' => 2, 'name' => 'Bato'],
        ]);
        DB::table('sitio_zones')->insert([
            ['id' => 1, 'name' => 'Sitio Uno', 'barangay_id' => 1],
            ['id' => 2, 'name' => 'Sitio Dos', 'barangay_id' => 1],
            ['id' => 3, 'name' => 'Sitio Tres', 'barangay_id' => 2],
        ]);
    }

    public function test_registration_starts_with_a_choice_of_new_transfer_or_existing_record(): void
    {
        $this->get('http://localhost/senior/register')
            ->assertOk()
            ->assertSee('Registration Type')
            ->assertSee('href="/senior/register?type=new"', false)
            ->assertSee('href="/senior/register?type=transfer"', false)
            ->assertSee('href="/senior/register/record"', false)
            ->assertDontSee('id="seniorRegisterForm"', false);

        $this->get('http://localhost/senior/register?type=new')
            ->assertOk()
            ->assertSee('New OSCA member')
            ->assertSee('<option value="0" selected>Wala pa</option>', false)
            ->assertDontSee('name="transfer_osca_id_no"', false);

        $this->get('http://localhost/senior/register?type=transfer')
            ->assertOk()
            ->assertSee('name="transfer_osca_id_no"', false)
            ->assertSee('name="transferred_from"', false)
            ->assertSee('<input type="hidden" name="registration_type" value="transfer">', false);
    }

    public function test_registration_keeps_one_uniform_form_with_camera_identity_check(): void
    {
        $this->get('http://localhost/senior/register?type=new')
            ->assertOk()
            ->assertSee('auth-shell', false)
            ->assertSee('progressFill', false)
            ->assertSee('1/5', false)
            ->assertSee('const totalSteps = 5;', false)
            ->assertSee('id="summaryContent"', false)
            ->assertSee('name="osca_id_no"', false)
            ->assertSee('name="sitio_zone_id"', false)
            ->assertSee('id="cameraVideo"', false)
            ->assertSee('name="id_photo"', false)
            ->assertSee('face aliveness check', false)
            ->assertDontSee('Mag-upload ng Larawan')
            ->assertSee('name="valid_id_document"', false)
            ->assertSee('name="claim_otp"', false)
            ->assertSee('name="ip_status"', false)
            ->assertSee('name="has_philhealth"', false)
            // The Barangay asks about pension and income at the interview.
            ->assertDontSee('name="social_pensioner"', false)
            ->assertDontSee('name="sss_gsis_pvao"', false)
            ->assertDontSee('name="receives_pension"', false)
            ->assertDontSee('name="annual_income"', false)
            ->assertDontSee('Hindi alam / ipa-verify')
            ->assertSee('data-no-id-only', false)
            ->assertSee('data-osca-only', false)
            ->assertDontSee('senior.register.check');
    }

    public function test_admin_and_senior_login_pages_link_back_to_portal_selection(): void
    {
        $this->get('http://localhost/admin/login')
            ->assertOk()
            ->assertSee('href="' . route('login.choice', [], false) . '"', false)
            ->assertSee('Login options');

        $this->get('http://localhost/senior/login')
            ->assertOk()
            ->assertSee('href="' . route('login.choice', [], false) . '"', false)
            ->assertSee('Login options');
    }

    public function test_login_forms_post_to_relative_same_origin_paths_on_https_tunnel_hosts(): void
    {
        $this->get('https://osca-example.ngrok-free.app/admin/login')
            ->assertOk()
            ->assertSee('action="/admin/login"', false)
            ->assertDontSee('action="http://localhost/admin/login"', false);

        $this->get('https://osca-example.ngrok-free.app/senior/login')
            ->assertOk()
            ->assertSee('action="/senior/login"', false)
            ->assertSee('action="/senior/unlock-request"', false)
            ->assertDontSee('action="http://localhost/senior/login"', false);
    }

    private function transferPayload(array $overrides = []): array
    {
        return array_merge([
            'registration_type' => 'transfer',
            'has_osca_id' => '0',
            'address_line' => '12 Rizal Street',
            'transfer_osca_id_no' => 'PINA-7788',
            'transferred_from' => 'Pinamalayan, Oriental Mindoro',
            'first_name' => 'Rosa',
            'middle_name' => '',
            'last_name' => 'Transfer',
            'birthdate' => '1950-05-10',
            'birthplace' => 'Pinamalayan',
            'gender' => 'Female',
            'civil_status' => 'Single',
            'weight_kg' => '55',
            'height_in' => '60',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'annual_income' => '60,000 pababa',
            'education_level' => 'Elementary',
            'education_completed' => '1',
            'receives_pension' => 'Hindi',
            'ip_status' => 'No',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'email' => 'rosa.transfer@example.test',
            'phone' => '09171234500',
            'username' => 'rosatransfer',
            'password' => 'Test-pass-123',
            'password_confirmation' => 'Test-pass-123',
            'info_certified' => '1',
            'id_photo' => UploadedFile::fake()->create('photo.png', 100, 'image/png'),
            'valid_id_type' => 'PhilSys / National ID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('valid-id.jpg', 100, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('valid-id-back.jpg', 100, 'image/jpeg'),
        ], $overrides);
    }

    private function addTransferColumns(): void
    {
        Schema::table('seniors', function ($table) {
            $table->string('registration_type', 20)->nullable();
            $table->string('transferred_from')->nullable();
            $table->string('transfer_osca_id_no', 80)->nullable();
            $table->unsignedBigInteger('osca_id_duplicate_of')->nullable();
        });
    }

    public function test_transfer_registers_as_a_new_applicant_and_only_records_the_old_id(): void
    {
        $this->addTransferColumns();

        $this->from('http://localhost/senior/register?type=transfer')
            ->post('http://localhost/senior/register', $this->transferPayload())
            ->assertRedirect(route('senior.login.form', [], false))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('seniors', [
            'username' => 'rosatransfer',
            'registration_type' => 'transfer',
            'has_osca_id' => 0,
            'osca_id_no' => null,
            'transfer_osca_id_no' => 'PINA-7788',
            'transferred_from' => 'Pinamalayan, Oriental Mindoro',
            'osca_id_duplicate_of' => null,
            'status' => 'Pending',
        ]);
        $this->assertSame('New transfer registration', DB::table('notifications')->where('type', 'new_registration')->value('title'));
        $this->assertFalse(DB::table('notifications')->where('type', 'transfer_duplicate_osca_id')->exists());
    }

    public function test_transfer_old_id_matching_a_bansud_id_is_not_a_conflict(): void
    {
        $this->addTransferColumns();
        $this->createVerifiedReference('OSCA-00123');

        $this->from('http://localhost/senior/register?type=transfer')
            ->post('http://localhost/senior/register', $this->transferPayload(['transfer_osca_id_no' => 'osca 00123']))
            ->assertRedirect(route('senior.login.form', [], false));

        $transfer = DB::table('seniors')->where('username', 'rosatransfer')->first();
        $this->assertNull($transfer->osca_id_no);
        $this->assertNull($transfer->osca_id_duplicate_of);
        $this->assertFalse(DB::table('notifications')->where('type', 'transfer_duplicate_osca_id')->exists());
    }

    public function test_transfer_without_the_old_id_is_accepted(): void
    {
        $this->addTransferColumns();

        $this->from('http://localhost/senior/register?type=transfer')
            ->post('http://localhost/senior/register', $this->transferPayload(['transfer_osca_id_no' => '']))
            ->assertRedirect(route('senior.login.form', [], false));

        $this->assertNull(DB::table('seniors')->where('username', 'rosatransfer')->value('transfer_osca_id_no'));
    }

    public function test_uploads_are_kept_even_when_the_welcome_email_fails(): void
    {
        $this->addTransferColumns();
        \Illuminate\Support\Facades\Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP is not configured'));

        $this->from('http://localhost/senior/register?type=new')
            ->post('http://localhost/senior/register', $this->transferPayload(['registration_type' => 'new']))
            ->assertRedirect(route('senior.login.form', [], false));

        $seniorId = DB::table('seniors')->where('username', 'rosatransfer')->value('id');
        $this->assertSame(['ID Photo', 'Valid ID - PhilSys / National ID', 'Valid ID - PhilSys / National ID (back)'], DB::table('senior_documents')->where('senior_id', $seniorId)->orderBy('doc_type')->pluck('doc_type')->all());
    }

    public function test_registration_needs_privacy_consent_and_saves_mobility(): void
    {
        $this->addTransferColumns();
        Schema::table('seniors', function ($table) {
            $table->timestamp('privacy_consent_at')->nullable();
            $table->string('mobility_status', 30)->nullable();
        });

        $this->from('http://localhost/senior/register?type=new')
            ->post('http://localhost/senior/register', $this->transferPayload(['registration_type' => 'new']))
            ->assertSessionHasErrors(['privacy_consent', 'mobility_status']);
        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());

        $this->from('http://localhost/senior/register?type=new')
            ->post('http://localhost/senior/register', $this->transferPayload(['registration_type' => 'new', 'privacy_consent' => '1', 'mobility_status' => 'Bedridden']))
            ->assertRedirect(route('senior.login.form', [], false));
        $senior = DB::table('seniors')->where('username', 'rosatransfer')->first();
        $this->assertSame('Bedridden', $senior->mobility_status);
        $this->assertNotNull($senior->privacy_consent_at);
    }

    public function test_registration_stops_when_the_id_birthday_is_under_60(): void
    {
        $this->addTransferColumns();

        $this->from('http://localhost/senior/register?type=new')
            ->post('http://localhost/senior/register', $this->transferPayload(['registration_type' => 'new', 'id_ocr_status' => 'underage']))
            ->assertSessionHasErrors('valid_id_document');
        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());
    }

    public function test_submit_blocks_the_same_person_and_flags_a_same_name(): void
    {
        $this->addTransferColumns();
        Schema::table('seniors', fn ($table) => $table->unsignedBigInteger('possible_duplicate_of')->nullable());
        $existing = DB::table('seniors')->insertGetId([
            'first_name' => 'Rosa', 'last_name' => 'Transfer', 'birthdate' => '1950-05-10', 'barangay_id' => 1, 'status' => 'Approved',
        ]);

        // Same name and birthday (written another way): refused.
        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $this->transferPayload(['registration_type' => 'new', 'last_name' => 'TRANS FER']))
            ->assertSessionHasErrors('last_name');
        $this->assertSame(1, DB::table('seniors')->count());

        // Same name, another birthday: saved and flagged for the interview.
        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $this->transferPayload(['registration_type' => 'new', 'birthdate' => '1952-01-15']))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('seniors', ['username' => 'rosatransfer', 'possible_duplicate_of' => $existing]);
    }

    public function test_transfer_needs_the_previous_town(): void
    {
        $this->addTransferColumns();

        $this->from('http://localhost/senior/register?type=transfer')
            ->post('http://localhost/senior/register', $this->transferPayload(['transferred_from' => '']))
            ->assertSessionHasErrors(['transferred_from']);
        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());
    }

    public function test_no_id_registration_saves_ip_and_pension_statuses_without_assuming_no(): void
    {
        $payload = [
            'has_osca_id' => '0',
            'address_line' => '12 Rizal Street',
            'first_name' => 'Ana',
            'middle_name' => '',
            'last_name' => 'Test',
            'birthdate' => '1950-05-10',
            'birthplace' => 'Bansud',
            'gender' => 'Female',
            'civil_status' => 'Single',
            'weight_kg' => '55',
            'height_in' => '60',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'annual_income' => '60,000 pababa',
            'education_level' => 'Elementary',
            'education_completed' => '1',
            'receives_pension' => 'Oo',
            'pension_source' => 'Government',
            'ip_status' => 'Yes',
            'social_pensioner' => 'Yes',
            'sss_gsis_pvao' => 'No',
            'email' => 'ana.test@example.test',
            'phone' => '09171234567',
            'username' => 'anatest',
            'password' => 'Test-pass-123',
            'password_confirmation' => 'Test-pass-123',
            'info_certified' => '1',
            'id_photo' => UploadedFile::fake()->create('photo.png', 100, 'image/png'),
            'valid_id_type' => 'PhilSys / National ID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('valid-id.jpg', 100, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('valid-id-back.jpg', 100, 'image/jpeg'),
        ];

        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $payload)
            ->assertRedirect(route('senior.login.form', [], false))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('seniors', [
            'username' => 'anatest',
            'ip_status' => 'Yes',
            // Sent by an old page, but no longer taken from the senior.
            'social_pensioner' => null,
            'sss_gsis_pvao' => null,
            'receives_pension' => null,
            'annual_income' => null,
        ]);

        unset($payload['receives_pension'], $payload['pension_source'], $payload['ip_status'], $payload['social_pensioner'], $payload['sss_gsis_pvao']);
        $payload = array_merge($payload, [
            'first_name' => 'Nena',
            'last_name' => 'Unknown',
            'email' => 'nena.unknown@example.test',
            'username' => 'nenaunknown',
            'id_photo' => UploadedFile::fake()->create('photo.png', 100, 'image/png'),
            'valid_id_type' => 'PhilSys / National ID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('valid-id.jpg', 100, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('valid-id-back.jpg', 100, 'image/jpeg'),
        ]);

        // Leaving the IP question blank is rejected; pension questions are no longer asked.
        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $payload)
            ->assertRedirect('http://localhost/senior/register')
            ->assertSessionHasErrors('ip_status')
            ->assertSessionDoesntHaveErrors(['receives_pension', 'social_pensioner', 'sss_gsis_pvao', 'annual_income']);

        $this->assertDatabaseMissing('seniors', ['username' => 'nenaunknown']);
    }

    public function test_registration_normalizes_email_and_rejects_normalized_duplicates(): void
    {
        $payload = [
            'has_osca_id' => '0',
            'address_line' => '12 Rizal Street',
            'first_name' => 'Ana',
            'last_name' => 'Unique',
            'birthdate' => '1950-05-10',
            'birthplace' => 'Bansud',
            'gender' => 'Female',
            'civil_status' => 'Single',
            'weight_kg' => '55',
            'height_in' => '60',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'annual_income' => '60,000 pababa',
            'education_level' => 'Elementary',
            'education_completed' => '1',
            'receives_pension' => 'Hindi',
            'ip_status' => 'No',
            'social_pensioner' => 'No',
            'sss_gsis_pvao' => 'No',
            'email' => '  New.Senior@Example.test  ',
            'phone' => '09171234567',
            'username' => 'newsenior',
            'password' => 'Test-pass-123',
            'password_confirmation' => 'Test-pass-123',
            'info_certified' => '1',
            'id_photo' => UploadedFile::fake()->create('photo.png', 100, 'image/png'),
            'valid_id_type' => 'PhilSys / National ID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('valid-id.jpg', 100, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('valid-id-back.jpg', 100, 'image/jpeg'),
        ];

        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $payload)
            ->assertRedirect(route('senior.login.form', [], false));

        $this->assertDatabaseHas('seniors', ['email' => 'new.senior@example.test']);

        $payload['first_name'] = 'Another';
        $payload['last_name'] = 'Person';
        $payload['email'] = 'NEW.SENIOR@EXAMPLE.TEST';
        $payload['username'] = 'anotherperson';

        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $payload)
            ->assertSessionHasErrors('email');
    }

    public function test_registration_uses_same_origin_urls_and_five_steps_on_https_tunnel_hosts(): void
    {
        $this->get('https://seniorcare-example.ngrok-free.app/senior/register?type=new')
            ->assertOk()
            ->assertSee('action="/senior/register"', false)
            ->assertSee('formaction="/senior/register/verify-reference"', false)
            ->assertSee('check-osca-id', false)
            ->assertSee('const totalSteps = 5;', false)
            ->assertDontSee('seniorcare-example.ngrok-free.app', false)
            ->assertDontSee('http://seniorcare-example.ngrok-free.app/senior/register/check-osca-id', false);
    }

    public function test_manual_reference_review_submission_never_sends_otp_or_creates_an_account(): void
    {
        config([
            'services.twilio.enabled' => true,
            'services.twilio.account_sid' => 'AC-test-account',
            'services.twilio.auth_token' => 'test-auth-token',
            'services.twilio.from' => '+15005550006',
        ]);
        Http::fake();

        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-NOT-IMPORTED',
            'manual_review_only' => '1',
            'otp_action' => null,
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
            'email' => 'maria.request@example.test',
        ]))->assertOk()
            ->assertJson([
                'otp_enabled' => false,
                'manual_review_required' => true,
            ]);

        Http::assertNothingSent();
        $this->assertSame(0, DB::table('seniors')->whereNotNull('username')->count());
        $this->assertDatabaseHas('senior_account_claims', [
            'status' => 'no_match',
            'senior_id' => null,
        ]);
        $this->assertSame(0, DB::table('senior_account_otp_challenges')->count());
    }

    public function test_osca_id_query_uses_the_same_registration_design(): void
    {
        // "May record na ako sa OSCA" now has its own short page.
        $this->get('http://localhost/senior/register?type=existing')
            ->assertRedirect('/senior/register/record');
        $this->get('https://seniorcare-example.ngrok-free.app/senior/register/record')
            ->assertOk()
            ->assertSee('action="/senior/register/record"', false)
            ->assertSee('name="osca_id_no"', false)
            ->assertSee('name="birthdate"', false)
            ->assertDontSee('action="https://seniorcare-example.ngrok-free.app/senior', false);
    }

    public function test_record_found_with_osca_id_and_birthday_is_reviewed_corrected_and_active_right_away(): void
    {
        $seniorId = $this->createVerifiedReference('2024-00123');

        $this->post('http://localhost/senior/register/record', ['osca_id_no' => 'OSCA-00123', 'birthdate' => '1940-01-15'])
            ->assertSessionHasErrors(['osca_id_no' => 'Numero lang ang OSCA ID (walang letra o simbolo).']);
        $this->post('http://localhost/senior/register/record', ['osca_id_no' => ' 2024 00123 ', 'birthdate' => '1940-01-15'])
            ->assertRedirect('/senior/register/record/review');
        $this->get('http://localhost/senior/register/record/review')
            ->assertOk()
            ->assertSee('Dela Cruz')
            ->assertSee('maria.record@example.test')
            ->assertSee('data-password-rules', false)
            ->assertSee('id="recordAccountSection" hidden', false)
            ->assertSee('id="recordCapturePhoto"', false);

        $this->post('http://localhost/senior/register/record/review', [
            'last_name' => 'Dela Cruz',
            'first_name' => 'Mariah',
            'middle_name' => 'A',
            'barangay_id' => 1,
            'sitio_zone_id' => 2,
            'address_line' => '12 Rizal Street',
            'phone' => '09171234567',
            'email' => 'Maria.New@Example.test',
            'username' => 'mariadc',
            'password' => 'Test-pass-123',
            'password_confirmation' => 'Test-pass-123',
            'info_certified' => '1',
            'privacy_consent' => '1',
            'id_photo' => UploadedFile::fake()->create('selfie.jpg', 120, 'image/jpeg'),
            'valid_id_type' => 'UMID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('umid-front.jpg', 120, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('umid-back.jpg', 120, 'image/jpeg'),
        ])->assertRedirect('/senior/login')->assertSessionHas('status');

        // The photo and both sides of the ID are in My Documents, ready to reuse when applying.
        $this->assertEqualsCanonicalizing(
            ['ID Photo', 'Valid ID - UMID', 'Valid ID - UMID (back)'],
            DB::table('senior_documents')->where('senior_id', $seniorId)->pluck('doc_type')->all()
        );

        $senior = DB::table('seniors')->find($seniorId);
        $this->assertSame('active', $senior->account_claim_status, 'No admin approval needed.');
        $this->assertSame('mariadc', $senior->username);
        $this->assertTrue(Hash::check('Test-pass-123', $senior->password));
        $this->assertSame('Mariah', $senior->first_name);
        $this->assertSame(2, (int) $senior->sitio_zone_id);
        $this->assertSame('maria.new@example.test', $senior->email);

        $notice = DB::table('notifications')->where('type', 'record_account_created')->where('recipient_barangay_id', 1)->first();
        $this->assertNotNull($notice, 'The Barangay is told.');
        $this->assertStringContainsString('First name: Maria → Mariah', $notice->message);
        $this->assertStringContainsString('Sitio / Zone: Sitio Uno → Sitio Dos', $notice->message);
        $this->assertTrue(DB::table('notifications')->where('type', 'record_account_created')->where('recipient_role', 'encoder')->exists());

        // Used once: the same record cannot be claimed again.
        $this->post('http://localhost/senior/register/record', ['osca_id_no' => '202400123', 'birthdate' => '1940-01-15'])
            ->assertSessionHasErrors('osca_id_no');
    }

    public function test_record_claim_cannot_replace_the_name_to_fit_another_persons_id(): void
    {
        $seniorId = $this->createVerifiedReference('2024-00123');
        $this->post('http://localhost/senior/register/record', ['osca_id_no' => '202400123', 'birthdate' => '1940-01-15'])
            ->assertRedirect('/senior/register/record/review');

        // Someone who knows the OSCA ID and birthday types their own name to match their own ID.
        $this->from('http://localhost/senior/register/record/review')->post('http://localhost/senior/register/record/review', [
            'last_name' => 'Villanueva', 'first_name' => 'Roberto', 'middle_name' => '',
            'barangay_id' => 1, 'sitio_zone_id' => 2, 'address_line' => '12 Rizal Street',
            'phone' => '09170000000', 'username' => 'takeover', 'password' => 'Test-pass-123', 'password_confirmation' => 'Test-pass-123',
            'info_certified' => '1', 'privacy_consent' => '1',
            'id_photo' => UploadedFile::fake()->create('selfie.jpg', 120, 'image/jpeg'),
            'valid_id_type' => 'UMID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('umid-front.jpg', 120, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('umid-back.jpg', 120, 'image/jpeg'),
        ])->assertSessionHasErrors(['first_name', 'last_name']);

        $senior = DB::table('seniors')->find($seniorId);
        $this->assertNull($senior->username);
        $this->assertSame('Dela Cruz', $senior->last_name);
    }

    public function test_record_review_needs_the_photo_and_both_sides_of_a_card_id(): void
    {
        $this->createVerifiedReference('2024-00123');
        $this->post('http://localhost/senior/register/record', ['osca_id_no' => '202400123', 'birthdate' => '1940-01-15']);
        $base = [
            'last_name' => 'Dela Cruz', 'first_name' => 'Maria', 'barangay_id' => 1, 'email' => 'maria.record@example.test',
            'username' => 'mariadc', 'password' => 'Test-pass-123', 'password_confirmation' => 'Test-pass-123',
            'info_certified' => '1', 'privacy_consent' => '1',
        ];

        $this->post('http://localhost/senior/register/record/review', $base + [
            'valid_id_type' => 'UMID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'valid_id_document' => UploadedFile::fake()->create('front.jpg', 120, 'image/jpeg'),
        ])->assertSessionHasErrors(['id_photo', 'valid_id_back']);
        $this->assertSame('unclaimed', DB::table('seniors')->value('account_claim_status'));

        $this->post('http://localhost/senior/register/record/review', array_merge($base, [
            'id_photo' => UploadedFile::fake()->create('selfie.jpg', 120, 'image/jpeg'),
            'valid_id_type' => 'PhilSys / National ID',
            'id_ocr_status' => 'matched',
            'id_ocr_name_match' => '1',
            'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'uploaded',
            'valid_id_document' => UploadedFile::fake()->create('national-id.jpg', 120, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('national-id-back.jpg', 120, 'image/jpeg'),
        ]))->assertSessionHasErrors('id_photo');
        $this->assertSame('unclaimed', DB::table('seniors')->value('account_claim_status'));

        // A passport is a secondary ID (one page, no back): a second secondary ID is needed.
        $passport = $base + [
            'id_photo' => UploadedFile::fake()->create('selfie.jpg', 120, 'image/jpeg'),
            'valid_id_type' => 'Passport',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('passport.jpg', 120, 'image/jpeg'),
        ];
        $this->post('http://localhost/senior/register/record/review', $passport)->assertSessionHasErrors(['valid_id_type_2', 'valid_id_document_2']);
        $this->post('http://localhost/senior/register/record/review', $passport + [
            'id_photo' => UploadedFile::fake()->create('selfie.jpg', 120, 'image/jpeg'),
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('passport.jpg', 120, 'image/jpeg'),
            'valid_id_type_2' => 'Marriage Certificate',
            'valid_id_document_2' => UploadedFile::fake()->createWithContent('marriage.jpg', "\xFF\xD8\xFF\xE0marriage-certificate"),
        ])->assertRedirect('/senior/login');
        $this->assertTrue(DB::table('senior_documents')->where('doc_type', 'Valid ID - Passport')->exists());
        $this->assertTrue(DB::table('senior_documents')->where('doc_type', 'Valid ID - Marriage Certificate')->exists());
    }

    public function test_self_registration_needs_a_camera_picture_of_the_id_that_passed_the_check(): void
    {
        $this->addTransferColumns();
        // A PDF (e.g. a downloaded form) is not a valid ID picture.
        $this->post('http://localhost/senior/register', $this->transferPayload([
            'valid_id_document' => UploadedFile::fake()->create('pmrf.pdf', 100, 'application/pdf'),
        ]))->assertSessionHasErrors('valid_id_document');
        // Not checked, or the wrong kind of ID: stopped until three tries were made.
        $this->post('http://localhost/senior/register', $this->transferPayload(['id_ocr_status' => 'not_checked']))->assertSessionHasErrors('valid_id_document');
        $this->post('http://localhost/senior/register', $this->transferPayload(['id_ocr_status' => 'wrong_type', 'id_check_attempts' => '1']))->assertSessionHasErrors('valid_id_document');
        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());

        // No way around it after three tries: the wrong ID, or only the name OR the birthday matching, never passes.
        $this->post('http://localhost/senior/register', $this->transferPayload(['id_ocr_status' => 'wrong_type', 'id_check_attempts' => '5']))->assertSessionHasErrors('valid_id_document');
        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());

        // Name and birthday both match: registered.
        $this->post('http://localhost/senior/register', $this->transferPayload(['id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1']))
            ->assertRedirect(route('senior.login.form', [], false));
    }

    public function test_an_osca_id_only_needs_the_name_to_match(): void
    {
        $this->addTransferColumns();
        $osca = [
            'valid_id_type' => 'Senior Citizens ID (OSCA)',
            'valid_id_document' => UploadedFile::fake()->create('osca-front.jpg', 120, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('osca-back.jpg', 120, 'image/jpeg'),
            // A secondary ID, so a second one goes with it.
            'valid_id_type_2' => 'PhilHealth ID',
            'valid_id_document_2' => UploadedFile::fake()->create('philhealth-front.jpg', 120, 'image/jpeg'),
            'valid_id_back_2' => UploadedFile::fake()->create('philhealth-back.jpg', 120, 'image/jpeg'),
        ];
        // Any other ID still needs the birthday too.
        $this->post('http://localhost/senior/register', $this->transferPayload(['valid_id_type' => 'UMID', 'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '0',
            'valid_id_document' => UploadedFile::fake()->create('umid-front.jpg', 120, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('umid-back.jpg', 120, 'image/jpeg')]))
            ->assertSessionHasErrors('valid_id_document');
        // The OSCA ID: the name has to match.
        $this->post('http://localhost/senior/register', $this->transferPayload($osca + ['id_ocr_status' => 'mismatch', 'id_ocr_name_match' => '0', 'id_ocr_birthdate_match' => '0']))
            ->assertSessionHasErrors('valid_id_document');
        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());

        // Old OSCA cards print the birthday with the age of the issue year; the birthday is not compared.
        $this->post('http://localhost/senior/register', $this->transferPayload($osca + ['id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '0']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('senior.login.form', [], false));
    }

    public function test_self_registration_requires_live_face_aliveness_before_creating_record(): void
    {
        $this->addTransferColumns();

        foreach (['uploaded', 'not_live'] as $faceStatus) {
            $this->post('http://localhost/senior/register', $this->transferPayload(['face_match_status' => $faceStatus]))
                ->assertSessionHasErrors('id_photo');
        }

        $this->assertFalse(DB::table('seniors')->where('username', 'rosatransfer')->exists());
    }

    public function test_registration_saves_the_kind_and_both_sides_of_the_valid_id(): void
    {
        $this->addTransferColumns();
        $payload = $this->transferPayload([
            'valid_id_type' => 'UMID',
            'id_ocr_status' => 'matched', 'id_ocr_name_match' => '1', 'id_ocr_birthdate_match' => '1',
            'valid_id_document' => UploadedFile::fake()->create('umid-front.jpg', 120, 'image/jpeg'),
        ]);
        unset($payload['valid_id_back']);
        $this->post('http://localhost/senior/register', $payload)->assertSessionHasErrors('valid_id_back');

        $payload['valid_id_back'] = UploadedFile::fake()->create('umid-back.jpg', 120, 'image/jpeg');
        $payload['valid_id_document'] = UploadedFile::fake()->create('umid-front.jpg', 120, 'image/jpeg');
        $payload['id_photo'] = UploadedFile::fake()->create('photo.png', 100, 'image/png');
        $this->post('http://localhost/senior/register', $payload)->assertRedirect();
        $seniorId = DB::table('seniors')->where('username', 'rosatransfer')->value('id');
        $this->assertEqualsCanonicalizing(
            ['ID Photo', 'Valid ID - UMID', 'Valid ID - UMID (back)'],
            DB::table('senior_documents')->where('senior_id', $seniorId)->pluck('doc_type')->all()
        );

        // The admins open every one of them on printable A4 pages.
        $page = $this->withSession(['role' => 'encoder', 'admin_id' => 2])->withoutMiddleware()
            ->get('http://localhost/admin/seniors/' . $seniorId . '/documents?all=1')->assertOk()
            ->assertSee('Senior documents')
            ->assertSee('Valid ID - UMID (back)');
        $ids = DB::table('senior_documents')->where('senior_id', $seniorId)->orderBy('id')->pluck('id')->all();
        $this->assertStringContainsString('/admin/seniors/' . $seniorId . '/documents/' . $ids[1], str_replace('\/', '/', $page->getContent()));

        // A Barangay sees only its own seniors.
        $this->withSession(['role' => 'barangay_admin', 'admin_id' => 12, 'barangay_id' => 2])->withoutMiddleware()
            ->get('http://localhost/admin/seniors/' . $seniorId . '/documents')->assertForbidden();
    }

    public function test_record_needs_the_matching_birthday_and_the_review_step_expires_without_it(): void
    {
        $this->createVerifiedReference('2024-00123');

        $this->post('http://localhost/senior/register/record', ['osca_id_no' => '202400123', 'birthdate' => '1941-01-15'])
            ->assertSessionHasErrors('birthdate');
        $this->assertNull(session('record_claim'));
        $this->get('http://localhost/senior/register/record/review')->assertRedirect('/senior/register/record');
        $this->post('http://localhost/senior/register/record/review', ['username' => 'someone'])->assertRedirect('/senior/register/record');
        $this->assertNull(DB::table('seniors')->where('username', 'someone')->first());
    }

    public function test_osca_id_not_in_the_list_registers_with_the_full_form_and_waits_for_barangay_verification(): void
    {
        $this->addTransferColumns();

        $this->post('http://localhost/senior/register/record', ['osca_id_no' => '77880011', 'birthdate' => '1950-05-10'])
            ->assertRedirect('/senior/register?type=existing');
        $this->get('http://localhost/senior/register?type=existing')
            ->assertOk()
            ->assertSee('OSCA ID card (harap at likod)', false)
            ->assertSee('data-osca-number', false)
            ->assertSee('Existing OSCA record')
            ->assertDontSee('New OSCA member');
        $this->get('http://localhost/senior/register?type=new')->assertOk()->assertSee('New OSCA member')->assertDontSee('data-osca-number', false);

        // Only the OSCA ID card (front and back, no second ID); its number is the one read from the card.
        $payload = $this->transferPayload(['registration_type' => 'new', 'record_member' => '1', 'username' => 'rosanew', 'email' => 'rosa.new@example.test',
            'valid_id_type' => 'Senior Citizens ID (OSCA)', 'valid_id_number' => '',
            'valid_id_document' => UploadedFile::fake()->create('osca-front.jpg', 100, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('osca-back.jpg', 100, 'image/jpeg'),
            'id_ocr_birthdate_match' => '0']);
        unset($payload['transfer_osca_id_no'], $payload['transferred_from']);
        $this->post('http://localhost/senior/register', $payload)->assertSessionHasErrors(['valid_id_number' => 'Hindi nabasa ang OSCA ID number sa card. Kunan ulit nang malinaw ang harap ng OSCA ID.']);
        $this->post('http://localhost/senior/register', ['valid_id_type' => 'UMID'] + $payload)->assertSessionHasErrors('valid_id_type');
        // The card shows a number that is already on a record: that record is claimed instead.
        $this->createVerifiedReference('2024-00123');
        $this->post('http://localhost/senior/register', ['valid_id_number' => '2024-00123'] + $payload)
            ->assertSessionHasErrors(['valid_id_number' => 'May record na ang OSCA ID 202400123. Bumalik sa "May record na ako" at ilagay ang numerong ito kasama ang iyong birthday.']);
        $this->assertFalse(DB::table('seniors')->where('username', 'rosanew')->exists());

        $payload['valid_id_number'] = '3794';
        $this->post('http://localhost/senior/register', $payload)
            ->assertSessionHasNoErrors()
            ->assertRedirect('/senior/login')
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'Ibe-verify muna ng iyong Barangay'));

        $senior = DB::table('seniors')->where('username', 'rosanew')->first();
        $this->assertSame('3794', $senior->osca_id_no, 'The number read from the card.');
        $this->assertEqualsCanonicalizing(['ID Photo', 'OSCA ID', 'OSCA ID (back)'],
            DB::table('senior_documents')->where('senior_id', $senior->id)->pluck('doc_type')->all(), 'The card is in the OSCA ID folder, front and back.');
        $this->assertSame('Pending', $senior->status, 'Not active until the Barangay checks the card.');
        $this->assertSame('not_in_list', $senior->registration_type);
        $this->assertSame('active', $senior->account_claim_status);
        $this->assertTrue(DB::table('notifications')->where('type', 'record_account_created')->where('recipient_role', 'encoder')->exists());
        $this->assertFalse(DB::table('notifications')->where('type', 'new_registration')->exists(), 'No interview request.');
        $this->assertNull(session('record_claim_new_osca_id'));
    }

    public function test_choosing_no_osca_id_keeps_the_original_registration_submission_path(): void
    {
        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', ['has_osca_id' => '0'])
            ->assertRedirect('http://localhost/senior/register')
            ->assertSessionHasErrors(['first_name', 'id_photo']);

        $this->assertSame(0, DB::table('senior_account_claims')->count());
        $this->assertSame(0, DB::table('seniors')->count());
    }

    public function test_osca_id_registration_stays_on_the_uniform_form_without_javascript(): void
    {
        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', [
                'has_osca_id' => '1',
                'osca_id_no' => 'OSCA-00123',
            ])
            ->assertRedirect(route('senior.register', [], false))
            ->assertSessionHas('_old_input.osca_id_no', 'OSCA-00123');
    }

    public function test_live_reference_verification_returns_same_generic_response_for_match_and_no_match(): void
    {
        $this->createVerifiedReference('OSCA-00123');
        $code = null;
        $this->enableOtpEmail($code);
        $this->withSession(['_token' => 'live-verify-test-token']);

        $matchResponse = $this->postJson(
            'http://localhost/senior/register/verify-reference',
            $this->otpRequestPayload(['otp_action' => null])
        )->assertOk()->assertJson([
            'otp_enabled' => true,
            'manual_review_required' => false,
        ])->assertJsonStructure(['message']);
        $this->assertNotNull($code);

        Http::fake();
        $noMatchResponse = $this->postJson(
            'http://localhost/senior/register/verify-reference',
            $this->otpRequestPayload([
                'osca_id_no' => 'OSCA-NOT-FOUND',
                'otp_action' => null,
            ])
        )->assertOk()->assertJson([
            'otp_enabled' => false,
            'manual_review_required' => true,
        ])->assertJsonStructure(['message']);

        $this->assertSame(
            $matchResponse->json('message'),
            $noMatchResponse->json('message')
        );
        $this->assertNull(DB::table('seniors')->whereNotNull('username')->first());
    }

    public function test_live_osca_id_check_returns_only_match_status_and_not_record_details(): void
    {
        $this->createVerifiedReference('OSCA-00123');

        $this->postJson('http://localhost/senior/register/check-osca-id', [
            'osca_id_no' => 'osca 00123',
        ])->assertOk()
            ->assertJson([
                'exists' => true,
                'message' => 'OSCA ID found. Continue to verify your identity.',
            ])
            ->assertJsonMissingPath('senior')
            ->assertJsonMissingPath('phone')
            ->assertJsonMissingPath('first_name');

        $this->postJson('http://localhost/senior/register/check-osca-id', [
            'osca_id_no' => 'OSCA-99999',
        ])->assertOk()
            ->assertJson([
                'exists' => false,
                'account_exists' => false,
                'message' => 'Hindi makita ang OSCA ID sa kasalukuyang na-import na records. Maaari kang magpatuloy para mag-request ng manual verification sa iyong Barangay; walang bagong record o account na gagawin.',
            ]);
    }

    public function test_paused_manual_verification_tells_senior_to_visit_osca_and_hides_admin_queue(): void
    {
        config(['osca_features.manual_account_verification' => false]);

        $this->postJson('http://localhost/senior/register/check-osca-id', [
            'osca_id_no' => 'OSCA-99999',
        ])->assertOk()
            ->assertJson([
                'exists' => false,
                'manual_review_available' => false,
                'message' => 'Wala pa sa system ang OSCA ID na ito. Kung galing ka sa ibang bayan, bumalik at piliin ang Transfer. Kung hindi, pumunta muna sa OSCA office o sa iyong Barangay para maitala ang iyong record.',
            ]);

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get('http://localhost/admin/senior-account-claims')
            ->assertNotFound();
    }

    public function test_registration_form_has_password_visibility_and_live_match_controls(): void
    {
        $this->get('http://localhost/senior/register?type=new')
            ->assertOk()
            ->assertSee('data-password-toggle="password"', false)
            ->assertSee('data-password-toggle="password_confirmation"', false)
            ->assertSee('id="passwordMatchStatus"', false)
            ->assertSee('const totalSteps = 5;', false)
            ->assertSee('<li data-stepper="3"><span>3</span><small>ID &amp; Selfie</small>', false)
            ->assertSee('<li data-stepper="4"><span>4</span><small>Account</small>', false);
    }

    public function test_osca_id_missing_from_import_can_request_manual_review_without_creating_a_record_or_account(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');

        $missingIdResponse = $this->postJson('http://localhost/senior/register/check-osca-id', [
            'osca_id_no' => 'OSCA-99999',
        ])->assertOk()
            ->assertJson([
                'exists' => false,
                'account_exists' => false,
            ]);
        $this->assertStringContainsString('manual verification', $missingIdResponse->json('message'));

        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-99999',
            'otp_action' => null,
        ]))->assertOk()->assertJsonStructure(['message']);

        $this->assertSame(1, DB::table('seniors')->count());
        $this->assertNull(DB::table('seniors')->where('id', $seniorId)->value('username'));
        $this->assertSame('no_match', DB::table('senior_account_claims')->value('status'));
        $this->assertNull(DB::table('senior_account_claims')->value('senior_id'));
        $this->assertSame(0, DB::table('senior_account_otp_challenges')->count());
    }

    public function test_live_osca_id_check_offers_login_when_reference_already_has_an_account(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');
        DB::table('seniors')->where('id', $seniorId)->update([
            'username' => 'maria01',
            'password' => Hash::make('not-returned-to-client'),
            'account_claim_status' => 'active',
        ]);

        $this->postJson('http://localhost/senior/register/check-osca-id', [
            'osca_id_no' => 'OSCA-00123',
        ])->assertOk()
            ->assertJson([
                'exists' => true,
                'account_exists' => true,
                'message' => 'Account already exist, proceed to login?',
            ])
            ->assertJsonMissingPath('username')
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('phone')
            ->assertJsonMissingPath('first_name');
    }

    public function test_sitio_endpoint_returns_values_for_selected_barangay_only(): void
    {
        $this->getJson('http://localhost/get-sitios/1')
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['name' => 'Sitio Uno', 'barangay_id' => 1])
            ->assertJsonMissing(['name' => 'Sitio Tres']);
    }

    public function test_osca_id_claim_requires_supporting_details_and_barangay_approval(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');
        $code = null;
        $this->enableOtpEmail($code);
        $this->withSession(['_token' => 'stable-registration-test-token']);

        $this->post('http://localhost/senior/register', $this->otpRequestPayload())
            ->assertRedirect(route('senior.register', [], false))
            ->assertSessionHas('status');
        $this->assertNotNull($code);
        $this->assertDatabaseHas('senior_account_otp_challenges', [
            'senior_id' => $seniorId,
            'attempts' => 0,
        ]);
        $challenge = DB::table('senior_account_otp_challenges')->first();
        $this->assertTrue(Hash::check($code, $challenge->otp_hash));
        $expectedFingerprint = hash_hmac(
            'sha256',
            'OSCA00123|maria|a|delacruz|1940-01-15|1|1|12rizalstreet',
            (string) config('app.key')
        );
        $this->assertSame($expectedFingerprint, $challenge->request_fingerprint);
        $this->assertSame(
            $challenge->session_hash,
            hash_hmac('sha256', (string) session()->token(), (string) config('app.key'))
        );
        // The code goes to the email on the OSCA record, not one typed in the form.
        $this->assertSame('maria.record@example.test', $this->otpRecipient);

        $payload = array_merge($this->claimPayload(), $this->passedIdentityPayload());
        $payload['has_osca_id'] = '1';
        $payload['osca_id_no'] = ' osca-001 23 ';
        $payload['claim_otp'] = $code;

        $response = $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $payload);
        $challengeAfterSubmit = DB::table('senior_account_otp_challenges')->first();
        $this->assertSame(
            $challengeAfterSubmit->session_hash,
            hash_hmac('sha256', (string) session()->token(), (string) config('app.key'))
        );
        $response->assertRedirect(route('senior.login.form', [], false))
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'Mananatiling hindi aktibo'));
        $this->get(route('senior.login.form'))
            ->assertOk()
            ->assertSee('Mananatiling hindi aktibo');

        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        $this->assertSame('maria01', $senior->username);
        $this->assertSame('pending', $senior->account_claim_status);
        $this->assertSame(1, (int) $senior->sitio_zone_id);
        $this->assertSame('09171234567', $senior->phone);
        $this->assertTrue(Hash::check($payload['password'], $senior->password));
        $this->assertSame(1, DB::table('seniors')->count());
        $this->assertSame('pending', DB::table('senior_account_claims')->value('status'));

        $this->post('http://localhost/senior/login', ['username' => 'maria01', 'password' => $payload['password']])
            ->assertRedirect(route('senior.not_verified'))
            ->assertSessionMissing('senior_id');

        // The Barangay of the senior is told and activates it; the Head Admin can no longer decide here.
        $this->assertSame(1, DB::table('notifications')->where('type', 'account_verification')->where('recipient_barangay_id', 1)->count());
        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->post('http://localhost/admin/senior-account-claims/1/review', ['decision' => 'approve'])
            ->assertNotFound();
        $this->withSession(['admin_id' => 12, 'role' => 'barangay_admin'])
            ->post('http://localhost/barangay/account-verifications/1', ['decision' => 'approve'])
            ->assertForbidden();
        $this->assertSame('pending', DB::table('seniors')->where('id', $seniorId)->value('account_claim_status'));

        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->post('http://localhost/barangay/account-verifications/1', [
                'decision' => 'approve',
                'review_notes' => 'Identity and record checked against official documents.',
            ])
            ->assertRedirect(route('barangay.account_verifications'));
        $this->assertSame('approved', DB::table('senior_account_claims')->value('status'));

        $this->assertSame('active', DB::table('seniors')->where('id', $seniorId)->value('account_claim_status'));
        $this->post('http://localhost/senior/login', ['username' => 'maria01', 'password' => $payload['password']])
            ->assertRedirect(route('senior.dashboard'));
    }

    public function test_no_id_applicant_stays_on_original_photo_registration_path(): void
    {
        $this->createVerifiedReference(null);
        $this->from('http://localhost/senior/register')
            ->post('http://localhost/senior/register', $this->claimPayload(['has_osca_id' => '0']))
            ->assertRedirect(route('senior.register', [], false))
            ->assertSessionHasErrors(['id_photo', 'valid_id_document']);
        $this->assertSame(0, DB::table('senior_account_claims')->count());
        $this->assertNull(DB::table('seniors')->whereNotNull('username')->first());
    }

    public function test_wrong_otp_does_not_create_or_link_an_account(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');
        $code = null;
        $this->enableOtpEmail($code);
        $this->withSession(['_token' => 'wrong-code-test-session-token']);
        $this->post('http://localhost/senior/register', $this->otpRequestPayload())
            ->assertRedirect(route('senior.register', [], false));

        $this->from('http://localhost/senior/register')->post('http://localhost/senior/register', array_merge($this->claimPayload([
            'osca_id_no' => 'OSCA-00123',
            'claim_otp' => '000000',
        ]), $this->passedIdentityPayload()))->assertRedirect(route('senior.register', [], false))
            ->assertSessionHasErrors('claim_otp')
            ->assertSessionMissing('_old_input.claim_otp');

        $this->assertSame(1, (int) DB::table('senior_account_otp_challenges')->where('senior_id', $seniorId)->value('attempts'));
        $this->assertNull(DB::table('seniors')->where('id', $seniorId)->value('username'));
        $this->assertSame(0, DB::table('senior_account_claims')->count());
    }

    public function test_missing_registered_email_never_allows_automatic_account_claim(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');
        DB::table('seniors')->where('id', $seniorId)->update(['email' => null]);
        $code = null;
        $this->enableOtpEmail($code);

        $this->post('http://localhost/senior/register', $this->otpRequestPayload())
            ->assertRedirect(route('senior.register', [], false))->assertSessionHas('status');

        $this->assertNull($code);
        $this->assertNull(DB::table('seniors')->where('id', $seniorId)->value('username'));
        $this->assertSame('needs_review', DB::table('senior_account_claims')->value('status'));
        $this->assertSame(0, DB::table('senior_account_otp_challenges')->count());
    }

    public function test_unconfigured_email_is_reported_without_linking_a_record(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');
        // Without SMTP the mailer only writes to the log, so no code can be delivered.
        config(['mail.default' => 'log']);

        $this->post('http://localhost/senior/register', $this->otpRequestPayload())
            ->assertRedirect(route('senior.register', [], false))
            ->assertSessionHas('status', fn ($status) => str_contains($status, 'Hindi available ang email verification'));

        $this->assertNull(DB::table('seniors')->where('id', $seniorId)->value('username'));
        $this->assertSame(0, DB::table('senior_account_otp_challenges')->count());
    }

    public function test_invalid_id_and_incorrect_birthdate_never_create_or_link_a_senior(): void
    {
        $this->createVerifiedReference('OSCA-00123');
        $this->post('http://localhost/senior/register', $this->otpRequestPayload([
            'has_osca_id' => '1',
            'osca_id_no' => 'OSCA-99999',
            'otp_action' => 'send',
        ]))->assertRedirect(route('senior.register', [], false))->assertSessionHas('status');
        $this->assertSame(1, DB::table('seniors')->count());
        $this->assertSame('no_match', DB::table('senior_account_claims')->value('status'));

        DB::table('senior_account_claims')->delete();
        DB::table('seniors')->delete();
        $this->createVerifiedReference('OSCA-00123');
        $this->post('http://localhost/senior/register', $this->otpRequestPayload([
            'has_osca_id' => '1',
            'osca_id_no' => 'OSCA-00123',
            'birthdate' => '1945-02-02',
            'otp_action' => 'send',
        ]))->assertRedirect(route('senior.register', [], false));
        $this->assertNull(DB::table('seniors')->whereNotNull('username')->first());
    }

    public function test_duplicate_claim_cannot_claim_the_same_reference_twice(): void
    {
        $this->createVerifiedReference('OSCA-00123');
        $code = null;
        $this->enableOtpEmail($code);
        $this->withSession(['_token' => 'duplicate-claim-test-session-token']);
        $this->post('http://localhost/senior/register', $this->otpRequestPayload())
            ->assertRedirect(route('senior.register', [], false));
        $payload = array_merge(
            $this->claimPayload(['has_osca_id' => '1', 'osca_id_no' => 'OSCA-00123']),
            $this->passedIdentityPayload()
        );
        $payload['claim_otp'] = $code;
        $this->post('http://localhost/senior/register', $payload)
            ->assertRedirect(route('senior.login.form', [], false))
            ->assertSessionHas('status');
        $this->from('http://localhost/senior/register')->post('http://localhost/senior/register', array_merge($payload, [
            'username' => 'different',
            'email' => 'different@example.test',
        ]))->assertRedirect(route('senior.register', [], false));

        $this->assertSame(1, DB::table('seniors')->count());
        $this->assertSame(1, DB::table('senior_account_claims')->count());
        $this->assertSame('maria01', DB::table('seniors')->value('username'));
    }

    public function test_account_verification_review_is_restricted_to_authorized_roles(): void
    {
        $this->get('http://localhost/admin/senior-account-claims')->assertRedirect(route('admin.login'));
        $this->withSession(['admin_id' => 3, 'role' => 'system_admin'])
            ->get('http://localhost/admin/senior-account-claims')
            ->assertForbidden();
        $this->withSession(['admin_id' => 3, 'role' => 'system_admin'])
            ->get('http://localhost/admin/encoder/senior_management/bulk-import')
            ->assertForbidden();
        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get('http://localhost/admin/senior-account-claims')
            ->assertOk()
            ->assertSee('ENCODER PORTAL')
            ->assertDontSee('OSCA HEAD ADMIN');

        $this->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->get('http://localhost/admin/senior-account-claims')
            ->assertOk()
            ->assertSee('OSCA HEAD ADMIN')
            ->assertSee('Account Verification')
            ->assertDontSee('ENCODER PORTAL')
            ->assertDontSee('Reference imports');
    }

    public function test_account_claim_queue_renders_legacy_identity_payload_without_optional_phone(): void
    {
        DB::table('senior_account_claims')->insert([
            'senior_id' => null,
            'status' => 'no_match',
            'matching_method' => 'osca_id_review',
            'identity_payload' => Crypt::encryptString(json_encode([
                'first_name' => 'Lily',
                'middle_name' => '',
                'last_name' => 'Cruz',
                'birthdate' => '1940-12-12',
                'barangay_id' => 1,
                'address_line' => 'Poblacion',
                'email' => '',
                'has_osca_id' => true,
                'osca_id_no' => 'OSCA-99999',
            ], JSON_THROW_ON_ERROR)),
            'candidate_ids' => '[]',
            'request_fingerprint' => hash('sha256', 'legacy-claim-without-phone'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get('http://localhost/admin/senior-account-claims')
            ->assertOk()
            ->assertSee('Lily Cruz')
            ->assertSee('Not provided')
            ->assertSee('OSCA-99999');
    }

    public function test_account_claim_queue_uses_table_and_filters_by_search_status_and_barangay(): void
    {
        foreach ([
            [
                'id' => 101,
                'status' => 'no_match',
                'name' => 'Lily Cruz',
                'osca_id' => 'OSCA-101',
                'barangay_id' => 1,
            ],
            [
                'id' => 102,
                'status' => 'follow_up',
                'name' => 'Rosa Santos',
                'osca_id' => 'OSCA-102',
                'barangay_id' => 2,
            ],
        ] as $row) {
            [$firstName, $lastName] = explode(' ', $row['name'], 2);
            DB::table('senior_account_claims')->insert([
                'id' => $row['id'],
                'senior_id' => null,
                'status' => $row['status'],
                'matching_method' => 'osca_id_review',
                'identity_payload' => Crypt::encryptString(json_encode([
                    'first_name' => $firstName,
                    'middle_name' => '',
                    'last_name' => $lastName,
                    'birthdate' => '1940-12-12',
                    'barangay_id' => $row['barangay_id'],
                    'address_line' => 'Poblacion',
                    'email' => '',
                    'phone' => '',
                    'has_osca_id' => true,
                    'osca_id_no' => $row['osca_id'],
                ], JSON_THROW_ON_ERROR)),
                'candidate_ids' => '[]',
                'request_fingerprint' => hash('sha256', 'claim-' . $row['id']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->get('http://localhost/admin/senior-account-claims?search=OSCA-101&status=no_match&barangay_id=1')
            ->assertOk()
            ->assertSee('<table', false)
            ->assertSee('Lily Cruz')
            ->assertSee('OSCA-101')
            ->assertDontSee('Rosa Santos')
            ->assertDontSee('OSCA-102');
    }

    public function test_repeated_reference_attempts_are_rate_limited(): void
    {
        $payload = $this->claimPayload(['has_osca_id' => '0']);
        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->from('http://localhost/senior/register')
                ->post('http://localhost/senior/register', $payload)
                ->assertRedirect(route('senior.register', [], false));
        }

        $this->post('http://localhost/senior/register', $payload)->assertTooManyRequests();
    }

    public function test_csv_reference_import_reports_results_without_creating_accounts(): void
    {
        $csv = implode("\n", [
            'has_osca_id,osca_id_no,first_name,middle_name,last_name,birthdate,address_line,barangay',
            '0,,Maria,,Dela Cruz,1940-01-15,12 Rizal Street,Alcadesma',
            '0,,Maria,,Dela Cruz,1940-01-15,12 Rizal Street,Alcadesma',
            '0,,Young,,Person,2000-01-15,Other Street,Alcadesma',
            ',,,,,,,',
        ]);

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/senior_management/bulk-import', [
                'import_file' => UploadedFile::fake()->createWithContent('masterlist.csv', $csv),
            ])
            ->assertRedirect(route('admin.encoder.senior_management.bulk.import'))
            ->assertSessionHas('import_summary', function ($summary) {
                return $summary['counts'] === ['imported' => 1, 'duplicates' => 1, 'invalid' => 1, 'skipped' => 1];
            });

        $senior = DB::table('seniors')->first();
        // From the OSCA database: verified right away, only the online account is missing.
        $this->assertSame('Approved', $senior->status);
        $this->assertSame(1, (int) $senior->is_validated);
        $this->assertSame('unclaimed', $senior->account_claim_status);
        $this->assertNull($senior->username);
        $this->assertNull($senior->password);
        $this->assertNull($senior->email);
        $this->assertSame(1, DB::table('senior_import_logs')->count());
    }

    public function test_a_senior_who_signed_up_online_is_not_doubled_by_the_next_import(): void
    {
        // Signed up online before being imported (own wording of the address, different barangay text).
        $existingId = $this->createVerifiedReference('OSCA-00777');
        $csv = implode("\n", [
            'osca_id_no,first_name,middle_name,last_name,birthdate,address_line,barangay',
            'OSCA-00777,Maria,A,Dela Cruz,1940-01-15,Purok 3,Alcadesma',
            ',MARIA,,dela cruz,1940-01-15,Sitio Ilaya,Alcadesma',
            ',Pedro,,Santos,1944-02-02,5 Mabini Street,Alcadesma',
        ]);

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/senior_management/bulk-import', [
                'import_file' => UploadedFile::fake()->createWithContent('next-import.csv', $csv),
            ])
            ->assertSessionHas('import_summary', function ($summary) {
                $reasons = collect($summary['results'] ?? $summary['rows'] ?? [])->where('result', 'duplicate')->pluck('reason');

                return $summary['counts']['imported'] === 1
                    && $summary['counts']['duplicates'] === 2
                    && $reasons->every(fn ($reason) => str_contains($reason, 'already exists'));
            });

        $this->assertSame(1, DB::table('seniors')->where('birthdate', '1940-01-15')->count());
        $this->assertTrue(DB::table('seniors')->where('id', $existingId)->exists());
    }

    public function test_bulk_import_flags_a_transfer_whose_osca_id_already_exists_instead_of_skipping_it(): void
    {
        $this->addTransferColumns();
        $existingId = $this->createVerifiedReference('OSCA-00123');
        $csv = implode("
", [
            'osca_id_no,first_name,middle_name,last_name,birthdate,address_line,barangay,transfer,transferred_from',
            'OSCA-00123,Pedro,,Reyes,1945-03-02,5 Mabini Street,Alcadesma,yes,"Bongabong, Oriental Mindoro"',
            'OSCA-00123,Juan,,Santos,1946-04-03,6 Mabini Street,Alcadesma,no,',
        ]);

        $this->withSession(['admin_id' => 2, 'role' => 'encoder'])
            ->post('http://localhost/admin/encoder/senior_management/bulk-import', [
                'import_file' => UploadedFile::fake()->createWithContent('transfers.csv', $csv),
            ])
            ->assertSessionHas('import_summary', fn ($summary) => $summary['counts']['imported'] === 1 && $summary['counts']['duplicates'] === 1);

        $pedro = DB::table('seniors')->where('first_name', 'Pedro')->first();
        $this->assertSame('transfer', $pedro->registration_type);
        // A transfer from another town still waits for the Barangay interview.
        $this->assertSame('Pending', $pedro->status);
        $this->assertSame(0, (int) $pedro->is_validated);
        $this->assertNull($pedro->osca_id_no);
        $this->assertSame('OSCA-00123', $pedro->transfer_osca_id_no);
        $this->assertSame('Bongabong, Oriental Mindoro', $pedro->transferred_from);
        $this->assertSame($existingId, (int) $pedro->osca_id_duplicate_of);
        // A non-transfer row with a taken ID is still skipped as a duplicate.
        $this->assertFalse(DB::table('seniors')->where('first_name', 'Juan')->exists());
    }

    public function test_record_without_email_goes_to_the_barangay_which_links_it_and_opens_the_account(): void
    {
        $seniorId = $this->createVerifiedReference('OSCA-00123');
        DB::table('seniors')->where('id', $seniorId)->update(['email' => null]);
        $code = null;
        $this->enableOtpEmail($code);

        // No email on the record, so no code: the senior sends the request to the Barangay with the account.
        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload(['otp_action' => null]))
            ->assertOk()->assertJson(['otp_enabled' => false, 'manual_review_required' => true]);
        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'otp_action' => null,
            'manual_review_only' => '1',
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
            'email' => 'Maria.New@Example.test',
        ]))->assertOk()->assertJson(['manual_review_required' => true]);

        $this->assertNull($code);
        $this->assertSame(1, DB::table('senior_account_claims')->count());
        $claim = DB::table('senior_account_claims')->first();
        $this->assertSame('needs_review', $claim->status);
        $this->assertSame(1, DB::table('notifications')->where('type', 'account_verification')->where('recipient_barangay_id', 1)->count());
        $this->assertNull(DB::table('seniors')->where('id', $seniorId)->value('username'));

        // Another barangay cannot decide it; a link needs a chosen record.
        $this->withSession(['admin_id' => 12, 'role' => 'barangay_admin'])
            ->post('http://localhost/barangay/account-verifications/' . $claim->id, ['decision' => 'link', 'senior_id' => $seniorId])
            ->assertForbidden();
        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->from('http://localhost/barangay/account-verifications')
            ->post('http://localhost/barangay/account-verifications/' . $claim->id, ['decision' => 'link'])
            ->assertSessionHasErrors('senior_id');

        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->post('http://localhost/barangay/account-verifications/' . $claim->id, ['decision' => 'link', 'senior_id' => $seniorId])
            ->assertRedirect(route('barangay.account_verifications'));

        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        $this->assertSame('maria01', $senior->username);
        $this->assertSame('active', $senior->account_claim_status);
        $this->assertSame('maria.new@example.test', $senior->email);
        $this->assertSame('approved', DB::table('senior_account_claims')->value('status'));
        $this->assertSame((int) $seniorId, (int) DB::table('senior_account_claims')->value('senior_id'));
        $this->assertTrue(DB::table('notifications')->where('recipient_type', 'senior')->where('recipient_id', $seniorId)->where('type', 'account_verification')->exists());

        $this->post('http://localhost/senior/login', ['username' => 'maria01', 'password' => 'Secure-pass2026'])
            ->assertRedirect(route('senior.dashboard'));
    }

    public function test_barangay_rejects_a_request_with_a_reason_and_it_leaves_the_open_list(): void
    {
        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-NOT-IMPORTED',
            'otp_action' => null,
            'manual_review_only' => '1',
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
            'email' => 'maria.request@example.test',
        ]))->assertOk();
        $claimId = DB::table('senior_account_claims')->value('id');
        $this->assertSame(1, \App\Services\AccountVerifications::openCountFor(1));
        $this->assertSame(0, \App\Services\AccountVerifications::openCountFor(2));

        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->from('http://localhost/barangay/account-verifications')
            ->post('http://localhost/barangay/account-verifications/' . $claimId, ['decision' => 'reject'])
            ->assertSessionHasErrors('review_notes');
        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->post('http://localhost/barangay/account-verifications/' . $claimId, ['decision' => 'reject', 'review_notes' => 'Not a resident of this barangay.'])
            ->assertRedirect(route('barangay.account_verifications'));

        $this->assertSame('rejected', DB::table('senior_account_claims')->value('status'));
        $this->assertSame(0, \App\Services\AccountVerifications::openCountFor(1));
        $this->assertSame(0, DB::table('seniors')->whereNotNull('username')->count());
    }

    public function test_barangay_page_lists_its_requests_with_the_records_to_match(): void
    {
        $this->createVerifiedReference('OSCA-00123');
        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-NOT-IMPORTED',
            'otp_action' => null,
            'manual_review_only' => '1',
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
            'email' => 'maria.request@example.test',
        ]))->assertOk();

        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->get('http://localhost/barangay/account-verifications')
            ->assertOk()
            ->assertSee('Maria A Dela Cruz')
            ->assertSee('OSCA-NOT-IMPORTED')
            ->assertSee('name="decision"', false);
        $this->withSession(['admin_id' => 12, 'role' => 'barangay_admin'])
            ->get('http://localhost/barangay/account-verifications')
            ->assertOk()
            ->assertDontSee('Maria A Dela Cruz');
    }

    public function test_senior_is_emailed_when_the_request_is_received_and_decided_and_email_is_required(): void
    {
        \Illuminate\Support\Facades\Mail::fake();
        $request = $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-NOT-IMPORTED',
            'otp_action' => null,
            'manual_review_only' => '1',
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
        ]);
        $this->postJson('http://localhost/senior/register/verify-reference', $request)
            ->assertStatus(422)->assertJsonValidationErrors('email');

        $this->postJson('http://localhost/senior/register/verify-reference', $request + ['email' => 'maria.request@example.test'])->assertOk();
        \Illuminate\Support\Facades\Mail::assertQueued(\App\Mail\SeniorInformationMail::class, 1);

        $claimId = DB::table('senior_account_claims')->value('id');
        $this->withSession(['admin_id' => 11, 'role' => 'barangay_admin'])
            ->post('http://localhost/barangay/account-verifications/' . $claimId, ['decision' => 'follow_up', 'review_notes' => 'Please bring your OSCA ID.'])
            ->assertRedirect(route('barangay.account_verifications'));
        \Illuminate\Support\Facades\Mail::assertQueued(\App\Mail\SeniorInformationMail::class, 2);
        \Illuminate\Support\Facades\Mail::assertQueued(\App\Mail\SeniorInformationMail::class, fn ($mail) => $mail->hasTo('maria.request@example.test'));
    }

    public function test_head_and_encoder_see_the_requests_without_review_buttons(): void
    {
        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-NOT-IMPORTED',
            'otp_action' => null,
            'manual_review_only' => '1',
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
            'email' => 'maria.request@example.test',
        ]))->assertOk();

        foreach ([[1, 'head_admin'], [2, 'encoder']] as [$adminId, $role]) {
            $this->withSession(['admin_id' => $adminId, 'role' => $role])
                ->get('http://localhost/admin/senior-account-claims')
                ->assertOk()
                ->assertSee('Maria A Dela Cruz')
                ->assertSee('View only')
                ->assertDontSee('name="decision"', false);
        }
    }

    public function test_password_needs_8_characters_a_capital_a_number_and_a_special_character(): void
    {
        foreach (['Short-1', 'lowercase-only1', 'NoNumber-here', 'NoSpecial123'] as $weak) {
            $validator = \Illuminate\Support\Facades\Validator::make(
                ['password' => $weak, 'password_confirmation' => $weak],
                ['password' => \App\Services\SeniorPassword::rules()],
                \App\Services\SeniorPassword::messages()
            );
            $this->assertTrue($validator->fails(), $weak . ' should be refused');
        }
        $this->assertTrue(\Illuminate\Support\Facades\Validator::make(
            ['password' => 'Secure-pass2026', 'password_confirmation' => 'Secure-pass2026'],
            ['password' => \App\Services\SeniorPassword::rules()]
        )->passes());

        $this->postJson('http://localhost/senior/register/verify-reference', $this->otpRequestPayload([
            'osca_id_no' => 'OSCA-NOT-IMPORTED',
            'otp_action' => null,
            'manual_review_only' => '1',
            'username' => 'maria01',
            'password' => 'weakpassword',
            'password_confirmation' => 'weakpassword',
            'email' => 'maria.request@example.test',
        ]))->assertStatus(422)->assertJsonValidationErrors('password');

        $this->get('http://localhost/senior/register?type=new')
            ->assertOk()
            ->assertSee('data-password-rules', false)
            ->assertSee('osca-password-rules.js', false);
    }

    public function test_admin_login_asks_the_role_username_and_password(): void
    {
        $this->get('http://localhost/admin/login')
            ->assertOk()
            ->assertSee('name="role"', false)
            ->assertSee('name="barangay_id"', false)
            ->assertSee('id="usernameInput"', false)
            ->assertSee('id="passwordInput"', false);
    }

    private function createVerifiedReference(?string $oscaId): int
    {
        return DB::table('seniors')->insertGetId([
            'has_osca_id' => $oscaId ? 1 : 0,
            'osca_id_no' => $oscaId,
            'osca_id_normalized' => $oscaId ? strtoupper(preg_replace('/[^a-z0-9]/i', '', $oscaId)) : null,
            'first_name' => 'Maria',
            'middle_name' => 'A',
            'last_name' => 'Dela Cruz',
            'birthdate' => '1940-01-15',
            'age' => 86,
            'address_line' => '12 Rizal Street',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'phone' => '09171234567',
            'email' => 'maria.record@example.test',
            'status' => 'Approved',
            'active' => 1,
            'is_validated' => 1,
            'is_deceased' => 0,
            'account_claim_status' => 'unclaimed',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function claimPayload(array $overrides = []): array
    {
        return array_merge([
            'has_osca_id' => '1',
            'osca_id_no' => '',
            'first_name' => 'Maria',
            'middle_name' => 'A',
            'last_name' => 'Dela Cruz',
            'birthdate' => '1940-01-15',
            'address_line' => '12 Rizal Street',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'email' => 'maria@example.test',
            'username' => 'maria01',
            'password' => 'Secure-pass2026',
            'password_confirmation' => 'Secure-pass2026',
            'info_certified' => '1',
        ], $overrides);
    }

    private function passedIdentityPayload(): array
    {
        return [
            'id_photo' => UploadedFile::fake()->create('selfie.jpg', 100, 'image/jpeg'),
            'valid_id_type' => 'PhilSys / National ID',
            'id_ocr_status' => 'matched',
            'id_ocr_name_match' => '1',
            'id_ocr_birthdate_match' => '1',
            'face_match_status' => 'live',
            'valid_id_document' => UploadedFile::fake()->create('valid-id.jpg', 100, 'image/jpeg'),
            'valid_id_back' => UploadedFile::fake()->create('valid-id-back.jpg', 100, 'image/jpeg'),
        ];
    }

    private function otpRequestPayload(array $overrides = []): array
    {
        return array_merge([
            'has_osca_id' => '1',
            'osca_id_no' => 'OSCA-00123',
            'first_name' => 'Maria',
            'middle_name' => 'A',
            'last_name' => 'Dela Cruz',
            'birthdate' => '1940-01-15',
            'address_line' => '12 Rizal Street',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'otp_action' => 'send',
        ], $overrides);
    }

    private ?string $otpRecipient = null;

    /** Captures the verification code and recipient from the outgoing email. */
    private function enableOtpEmail(?string &$code): void
    {
        config(['mail.default' => 'array']);

        // MessageSent reaches every listener (MessageSending stops at the first answer).
        Event::listen(MessageSent::class, function (MessageSent $event) use (&$code) {
            if (isset($event->data['code'])) {
                $code = (string) $event->data['code'];
                $this->otpRecipient = $event->message->getTo()[0]->getAddress();
            }
        });
    }
}
