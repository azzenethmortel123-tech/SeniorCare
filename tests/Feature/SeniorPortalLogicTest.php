<?php

namespace Tests\Feature;

use App\Http\Controllers\SeniorPortalController;
use App\Http\Controllers\SeniorLoginController;
use App\Http\Controllers\HealthProfileController;
use App\Http\Controllers\EncoderController;
use App\Http\Controllers\BarangayController;
use App\Http\Controllers\AdminPortalController;
use App\Models\Senior;
use App\Services\AuditLogService;
use App\Services\AuthLockoutService;
use App\Services\SeniorHealthUpdateService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class SeniorPortalLogicTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        DB::statement('DROP TABLE IF EXISTS service_applications');
        DB::statement('DROP TABLE IF EXISTS senior_health_update_illnesses');
        DB::statement('DROP TABLE IF EXISTS senior_health_updates');
        DB::statement('DROP TABLE IF EXISTS allowances');
        DB::statement('DROP TABLE IF EXISTS notifications');
        DB::statement('DROP TABLE IF EXISTS senior_illnesses');
        DB::statement('DROP TABLE IF EXISTS senior_birthday_incentives');
        DB::statement('DROP TABLE IF EXISTS senior_documents');
        DB::statement('DROP TABLE IF EXISTS services');
        DB::statement('DROP TABLE IF EXISTS seniors');

        DB::statement('CREATE TABLE seniors (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            first_name VARCHAR(255),
            last_name VARCHAR(255),
            middle_name VARCHAR(255),
            barangay_id INTEGER,
            sitio_zone_id INTEGER,
            age INTEGER,
            birthdate DATE NULL,
            annual_income VARCHAR(255),
            receives_pension VARCHAR(10),
            pension_source VARCHAR(100),
            org_affiliated VARCHAR(255),
            org_position VARCHAR(100),
            email VARCHAR(255),
            phone VARCHAR(255),
            username VARCHAR(255),
            password VARCHAR(255),
            weight_kg NUMERIC(5,1),
            height_in NUMERIC(5,1),
            status VARCHAR(30) DEFAULT "Approved",
            active INTEGER DEFAULT 1,
            is_deceased INTEGER DEFAULT 0,
            failed_login_attempts INTEGER DEFAULT 0,
            login_locked_until DATETIME NULL,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_health_profiles (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER UNIQUE,
            blood_type VARCHAR(10),
            maintenance_medicines TEXT,
            emergency_contact_name VARCHAR(255),
            emergency_contact_relationship VARCHAR(100),
            emergency_contact_phone VARCHAR(50),
            verified_by INTEGER,
            verified_at DATETIME,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_assistances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            assistance_type VARCHAR(100),
            received_gov BOOLEAN DEFAULT 0,
            received_ngo BOOLEAN DEFAULT 0,
            needed_gov BOOLEAN DEFAULT 0,
            needed_ngo BOOLEAN DEFAULT 0,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE services (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255),
            description TEXT,
            requirements TEXT,
            target_audience VARCHAR(50) DEFAULT "Seniors",
            age_from INTEGER NULL,
            age_to INTEGER NULL,
            office VARCHAR(100) NULL,
            location VARCHAR(150) NULL,
            status VARCHAR(20) DEFAULT "Available",
            slug VARCHAR(100) NULL,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE service_applications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            service_slug VARCHAR(100),
            service_name VARCHAR(150),
            status VARCHAR(50),
            step_status VARCHAR(100),
            applied_at DATETIME,
            updated_at DATETIME,
            created_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_illnesses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            illness_name VARCHAR(150),
            treatment_status VARCHAR(20),
            contagious_if_untreated BOOLEAN NULL,
            contagious_note TEXT NULL,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE barangays (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(255),
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_birthday_incentives (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            birthday_date DATE,
            year INTEGER,
            status VARCHAR(30),
            incentive_type VARCHAR(50),
            proof_document_path VARCHAR(255),
            proof_document_name VARCHAR(255),
            notes TEXT,
            recorded_by INTEGER,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_documents (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            doc_type VARCHAR(150),
            document_category VARCHAR(50),
            service_slug VARCHAR(100),
            service_name VARCHAR(150),
            file_path VARCHAR(255),
            uploaded_at DATETIME
        )');

        DB::statement('CREATE TABLE allowance_releases (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255),
            remarks TEXT,
            date_released DATE,
            barangay_id INTEGER NULL,
            created_by INTEGER NULL,
            archived BOOLEAN DEFAULT 0,
            approval_status VARCHAR(30) DEFAULT "approved",
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_health_updates (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER,
            quarter INTEGER,
            year INTEGER,
            weight_kg NUMERIC(5,1),
            height_in NUMERIC(5,1),
            general_condition VARCHAR(50),
            notes TEXT,
            annual_income NUMERIC(12,2),
            receives_pension VARCHAR(10),
            pension_source VARCHAR(100),
            org_affiliated VARCHAR(255),
            org_position VARCHAR(100),
            medication TEXT,
            other_health_concerns TEXT,
            assistance_received TEXT,
            assistance_needed TEXT,
            review_status VARCHAR(20) DEFAULT "submitted",
            recorded_by_type VARCHAR(30),
            recorded_by_id INTEGER,
            reviewed_by INTEGER,
            reviewed_at DATETIME,
            review_remarks TEXT,
            submitted_at DATETIME
        )');

        DB::statement('CREATE TABLE senior_health_update_illnesses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            health_update_id INTEGER,
            illness_name VARCHAR(150),
            treatment_status VARCHAR(20),
            created_at DATETIME
        )');

        DB::statement('CREATE TABLE allowances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            allowance_release_id INTEGER NULL,
            senior_id INTEGER,
            amount NUMERIC(10,2) DEFAULT 0,
            assistance_type VARCHAR(100) NULL,
            date_released DATE NULL,
            remarks TEXT,
            status VARCHAR(30) DEFAULT "Not Yet Claimed",
            representative_name VARCHAR(255) NULL,
            proof_notes TEXT,
            proof_document_path VARCHAR(255) NULL,
            marked_by INTEGER NULL,
            claimed_at DATETIME NULL,
            created_at DATETIME,
            updated_at DATETIME
        )');

        DB::statement('CREATE TABLE notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            recipient_type VARCHAR(20),
            recipient_role VARCHAR(30),
            recipient_id INTEGER,
            type VARCHAR(50),
            title VARCHAR(255),
            message TEXT,
            link VARCHAR(255),
            is_read BOOLEAN DEFAULT 0,
            created_at DATETIME
        )');

        DB::statement('CREATE TABLE admins (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(100),
            full_name VARCHAR(150),
            password VARCHAR(255),
            role VARCHAR(50),
            active INTEGER DEFAULT 1,
            failed_login_attempts INTEGER DEFAULT 0,
            login_locked_until DATETIME NULL,
            created_at DATETIME,
            updated_at DATETIME NULL
        )');

        DB::statement('CREATE TABLE system_activity_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            actor_admin_id INTEGER NULL,
            actor_name VARCHAR(255) NULL,
            action VARCHAR(100),
            target_type VARCHAR(100) NULL,
            target_id INTEGER NULL,
            target_name VARCHAR(255) NULL,
            description TEXT NULL,
            created_at DATETIME
        )');

        DB::table('seniors')->insert([
            'id' => 1,
            'first_name' => 'Maria',
            'last_name' => 'Cruz',
            'middle_name' => null,
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'age' => 65,
            'email' => 'maria@example.com',
            'phone' => '09123456789',
            'weight_kg' => 58.5,
            'height_in' => 60.0,
            'status' => 'Approved',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->seedServiceSetup();
    }

    protected function invokeProtectedMethod(object $object, string $method, array $args = [])
    {
        $reflection = new \ReflectionMethod($object, $method);
        $reflection->setAccessible(true);

        return $reflection->invokeArgs($object, $args);
    }

    public function test_registration_duplicate_check_matches_names_with_or_without_middle_name(): void
    {
        DB::table('seniors')->insert([
            'first_name' => 'Vince Azzeneth M.',
            'last_name' => 'Bantique',
            'middle_name' => 'Mortel',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $checker = app(\App\Services\SeniorIdentityDuplicateChecker::class);
        $this->assertTrue($checker->nameExists('Vince Azzeneth', 'Bantique', null));
        $this->assertTrue($checker->nameExists('Vince', 'BANTIQUE', 'Azzeneth'));
        $this->assertTrue($checker->nameExists('Azzeneth', 'Bantique', null));
        $this->assertFalse($checker->nameExists('Maria', 'Santos', null));
    }

    public function test_service_catalog_comes_from_the_database_not_the_old_services_table(): void
    {
        DB::table('services')->insert([
            [
                'title' => 'Financial Assistance',
                'description' => 'Cash assistance',
                'requirements' => 'ID',
                'target_audience' => 'Seniors',
                'age_from' => null,
                'age_to' => null,
                'office' => 'OSCA Office',
                'location' => 'Main Office',
                'status' => 'Available',
                'slug' => 'financial_assistance',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'title' => 'Provincial Incentive — 75 years old',
                'description' => 'Age-based benefit',
                'requirements' => 'Birth certificate',
                'target_audience' => 'Age Group',
                'age_from' => 75,
                'age_to' => 75,
                'office' => 'OSCA Office',
                'location' => 'Main Office',
                'status' => 'Available',
                'slug' => 'provincial_incentive_75',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $controller = new SeniorPortalController();
        $senior = DB::table('seniors')->where('id', 1)->first();
        $catalog = $this->invokeProtectedMethod($controller, 'seniorServiceCatalog', [$senior]);

        $this->assertSame(['id_replacement'], array_keys($catalog));
        $this->assertSame('ID Replacement', $catalog['id_replacement']['title']);
        $this->assertSame([
            'Affidavit of Loss',
            'Barangay Certificate',
            '1x1 ID Picture',
        ], $catalog['id_replacement']['requirements']);
    }

    public function test_health_update_keeps_existing_illness_records_and_adds_new_ones(): void
    {
        session(['senior_id' => 1]);

        DB::table('senior_illnesses')->insert([
            ['senior_id' => 1, 'illness_name' => 'Hypertension', 'treatment_status' => 'Oo', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $controller = new SeniorPortalController();
        $request = Request::create('/senior/health-update', 'POST', [
            'general_condition' => 'Katamtaman',
            'notes' => 'May bagong symptom.',
            'annual_income' => '42000',
            'receives_pension' => 'Hindi',
            'org_affiliated' => 'OSCA Bansud',
            'org_position' => 'Member',
            'medication' => 'Maintenance medicine',
            'other_health_concerns' => 'Needs follow-up',
            'assistance_received' => "Food pack — Government\nMedicine — NGO",
            'assistance_needed' => "Wheelchair\nMedicine",
            'illnesses' => [
                'Hypertension' => ['selected' => '1', 'treatment_status' => 'Hindi'],
                'Arthritis' => ['selected' => '1', 'treatment_status' => 'Oo'],
            ],
        ]);

        $response = $controller->healthUpdateSubmit($request);

        $this->assertNotNull($response);

        $names = DB::table('senior_illnesses')->where('senior_id', 1)->pluck('illness_name')->all();
        $lowerNames = array_map('strtolower', $names);

        $this->assertContains('hypertension', $lowerNames);
        $this->assertContains('arthritis', $lowerNames);
        $this->assertCount(2, array_unique($lowerNames));

        $snapshotNames = DB::table('senior_health_update_illnesses')->pluck('illness_name')->all();
        $this->assertContains('Hypertension', $snapshotNames);
        $this->assertContains('Arthritis', $snapshotNames);

        $quarterSnapshot = DB::table('senior_health_updates')->first();
        $this->assertSame(42000.0, (float) $quarterSnapshot->annual_income);
        $this->assertSame('Hindi', $quarterSnapshot->receives_pension);
        $this->assertSame('OSCA Bansud', $quarterSnapshot->org_affiliated);
        $this->assertSame('senior', $quarterSnapshot->recorded_by_type);
        $this->assertSame('submitted', $quarterSnapshot->review_status);
        $this->assertSame(['Food pack — Government', 'Medicine — NGO'], json_decode($quarterSnapshot->assistance_received, true));
        $this->assertSame(['Wheelchair', 'Medicine'], json_decode($quarterSnapshot->assistance_needed, true));
        $this->assertSame('42000', DB::table('seniors')->where('id', 1)->value('annual_income'));
        $this->assertSame('Hindi', DB::table('seniors')->where('id', 1)->value('receives_pension'));
    }

    public function test_duplicate_quarterly_health_submission_is_blocked_by_service(): void
    {
        DB::table('senior_health_updates')->insert([
            [
                'senior_id' => 1,
                'quarter' => SeniorHealthUpdateService::currentQuarterFor(now()),
                'year' => now()->year,
                'general_condition' => 'Maganda',
                'notes' => 'Already submitted',
                'submitted_at' => now(),
            ],
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Naisumite mo na ang quarterly health update');

        app(SeniorHealthUpdateService::class)->submit(1, [
            'general_condition' => 'Katamtaman',
            'notes' => 'Second attempt',
            'annual_income' => 50000,
            'receives_pension' => 'Hindi',
            'illnesses' => [],
            'new_illness' => ['name' => '', 'treatment_status' => 'Hindi'],
        ]);
    }

    public function test_audit_log_records_critical_health_update_action(): void
    {
        app(AuditLogService::class)->log(
            'health_update_submitted',
            'senior',
            1,
            'Maria Cruz',
            'Senior submitted quarterly health update.'
        );

        $entry = DB::table('system_activity_logs')->where('action', 'health_update_submitted')->first();

        $this->assertNotNull($entry);
        $this->assertSame('Maria Cruz', $entry->actor_name);
        $this->assertSame('Senior submitted quarterly health update.', $entry->description);
    }

    public function test_three_failed_login_attempts_lock_account_for_one_day(): void
    {
        DB::table('admins')->insert([
            'id' => 99,
            'username' => 'lockedadmin',
            'full_name' => 'Locked Admin',
            'password' => bcrypt('secret123'),
            'role' => 'head_admin',
            'active' => 1,
            'failed_login_attempts' => 0,
            'login_locked_until' => null,
            'created_at' => now(),
        ]);

        $service = app(AuthLockoutService::class);

        $service->recordFailure('admins', 99);
        $service->recordFailure('admins', 99);
        $service->recordFailure('admins', 99);

        $this->assertTrue($service->isLocked('admins', 99));
    }

    public function test_unlock_request_gives_one_answer_and_is_rate_limited(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        if (!\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'account_claim_status')) {
            DB::statement('ALTER TABLE seniors ADD COLUMN account_claim_status VARCHAR(30) NULL');
        }
        DB::statement('DROP TABLE IF EXISTS senior_unlock_requests');
        DB::statement('CREATE TABLE senior_unlock_requests (id INTEGER PRIMARY KEY AUTOINCREMENT, senior_id INTEGER, status VARCHAR(20), reason TEXT NULL, requested_at DATETIME NULL, created_at DATETIME NULL, updated_at DATETIME NULL)');
        DB::table('seniors')->where('id', 1)->update(['username' => 'maria01', 'account_claim_status' => 'active', 'login_locked_until' => now()->addDay()]);
        $sent = 'Kung naka-lock ang account na ito, naipadala na ang unlock request. Susuriin ito ng System Admin.';

        // An unknown username gets the same answer as a real one: nobody can test which usernames exist.
        $this->post('/senior/unlock-request', ['username' => 'nobody'])->assertSessionHas('status', $sent);
        $this->assertSame(0, DB::table('senior_unlock_requests')->count());
        $this->post('/senior/unlock-request', ['username' => 'maria01'])->assertSessionHas('status', $sent);
        $this->post('/senior/unlock-request', ['username' => 'maria01'])->assertSessionHas('status', $sent);
        $this->assertSame(1, DB::table('senior_unlock_requests')->where('senior_id', 1)->count());

        $this->post('/senior/unlock-request', ['username' => 'nobody']);
        $this->post('/senior/unlock-request', ['username' => 'nobody']);
        $this->post('/senior/unlock-request', ['username' => 'nobody'])->assertStatus(429);
    }

    public function test_senior_login_locks_account_after_exactly_three_failed_attempts(): void
    {
        DB::table('seniors')->where('id', 1)->update([
            'username' => 'maria01',
            'password' => bcrypt('correct-password'),
        ]);

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            $request = Request::create('/senior/login', 'POST', [
                'username' => 'maria01',
                'password' => 'wrong-password',
            ]);
            $request->setLaravelSession(app('session')->driver());

            $response = app(SeniorLoginController::class)->login($request);
            $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);

            $this->assertSame(
                $attempt,
                (int) DB::table('seniors')->where('id', 1)->value('failed_login_attempts')
            );
            // Past the short login form lock; the account lock itself lasts hours.
            $this->travel(\App\Services\LoginFormLock::DEFAULT_SECONDS + 60)->seconds();
        }

        $this->assertNotNull(DB::table('seniors')->where('id', 1)->value('login_locked_until'));

        $request = Request::create('/senior/login', 'POST', [
            'username' => 'maria01',
            'password' => 'correct-password',
        ]);
        $request->setLaravelSession(app('session')->driver());

        $response = app(SeniorLoginController::class)->login($request);
        $this->assertInstanceOf(\Illuminate\Http\RedirectResponse::class, $response);

        $this->assertSame(3, (int) DB::table('seniors')->where('id', 1)->value('failed_login_attempts'));
    }

    public function test_senior_signs_in_with_username_or_osca_id(): void
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'osca_id_no')) {
            DB::statement('ALTER TABLE seniors ADD COLUMN osca_id_no VARCHAR(255) NULL');
        }
        DB::table('seniors')->where('id', 1)->update(['username' => 'maria01', 'password' => bcrypt('correct-password'), 'osca_id_no' => 'BAN-2024-0012']);

        $found = fn (string $typed) => SeniorLoginController::findAccount($typed)?->id;
        $this->assertSame(1, $found('maria01'));
        // The OSCA ID works too, whatever the case, dashes or spaces.
        $this->assertSame(1, $found('BAN-2024-0012'));
        $this->assertSame(1, $found(' ban 2024 0012 '));
        $this->assertSame(1, $found('BAN20240012'));
        $this->assertNull($found('BAN-2024-0013'));
        $this->assertNull($found('---'));

        // A record with an OSCA ID but no account yet cannot be signed in to.
        DB::table('seniors')->where('id', 1)->update(['password' => null]);
        $this->assertNull($found('BAN-2024-0012'));
        DB::table('seniors')->where('id', 1)->update(['password' => bcrypt('correct-password')]);

        // A wrong password with the OSCA ID counts against the same account.
        $request = Request::create('/senior/login', 'POST', ['username' => 'BAN-2024-0012', 'password' => 'wrong-password']);
        $request->setLaravelSession(app('session')->driver());
        app(SeniorLoginController::class)->login($request);
        $this->assertSame(1, (int) DB::table('seniors')->where('id', 1)->value('failed_login_attempts'));
    }

    public function test_verified_admin_health_profile_review_collapses_until_edit_is_selected(): void
    {
        DB::table('senior_health_profiles')->insert([
            'senior_id' => 1,
            'blood_type' => 'B+',
            'verified_by' => 7,
            'verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        session(['role' => 'encoder']);
        $request = Request::create('/admin/seniors/1/health-profile', 'GET');
        app()->instance('request', $request);

        $controller = app(HealthProfileController::class);
        $view = $this->invokeProtectedMethod($controller, 'showProfile', [Senior::findOrFail(1), true]);
        $this->assertFalse($view->getData()['isEditing']);

        $request = Request::create('/admin/seniors/1/health-profile?edit=1', 'GET');
        app()->instance('request', $request);
        $view = $this->invokeProtectedMethod($controller, 'showProfile', [Senior::findOrFail(1), true]);
        $this->assertTrue($view->getData()['isEditing']);

        // The Head Admin only views it, even with ?edit=1.
        session(['role' => 'head_admin']);
        $view = $this->invokeProtectedMethod($controller, 'showProfile', [Senior::findOrFail(1), true]);
        $this->assertFalse($view->getData()['isEditing']);
        $this->assertFalse($view->getData()['canEdit']);
    }

    public function test_head_admin_cannot_save_a_health_profile(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAdminRole::class)
            ->withSession(['admin_id' => 1, 'role' => 'head_admin'])
            ->post('/admin/seniors/1/health-profile', ['blood_type' => 'O+'])
            ->assertForbidden();

        $route = app('router')->getRoutes()->getByName('admin.health-profile.update');
        $this->assertContains('admin.role:encoder,barangay_admin', $route->gatherMiddleware());
    }

    public function test_encoder_has_no_allowance_creation_route(): void
    {
        $route = app('router')->getRoutes()->getByName('admin.encoder.allowances.store');

        $this->assertNull($route);
        $this->assertNotNull(app('router')->getRoutes()->getByName('admin.head.allowances.create'));
        $this->assertNotNull(app('router')->getRoutes()->getByName('admin.head.allowances.store'));
    }

    public function test_dashboard_summary_no_longer_includes_birthday_widgets(): void
    {
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('seniors')->where('id', 1)->update([
            'birthdate' => now()->format('Y-m-d'),
            'status' => 'Approved',
            'active' => 1,
            'is_deceased' => 0,
        ]);
        DB::table('seniors')->insert([
            'id' => 2,
            'first_name' => 'Inactive',
            'last_name' => 'Senior',
            'birthdate' => now()->format('Y-m-d'),
            'status' => 'Approved',
            'active' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('senior_birthday_incentives')->insert([
            'senior_id' => 1,
            'birthday_date' => now()->format('Y-m-d'),
            'year' => now()->year,
            'status' => 'given',
            'proof_document_path' => 'birthday-documents/proof.jpg',
            'proof_document_name' => 'proof.jpg',
        ]);

        $summary = app(\App\Services\SeniorDashboardSummary::class)->build();

        $this->assertArrayNotHasKey('today_birthdays', $summary);
    }

    public function test_urgent_dashboard_health_alerts_require_untreated_and_explicit_contagious_flag(): void
    {
        DB::table('barangays')->insert(['id' => 1, 'name' => 'Poblacion']);
        DB::table('senior_illnesses')->insert([
            ['senior_id' => 1, 'illness_name' => 'Pulmonary Tuberculosis', 'treatment_status' => 'Hindi', 'contagious_if_untreated' => 1],
            ['senior_id' => 1, 'illness_name' => 'Other condition', 'treatment_status' => 'Oo', 'contagious_if_untreated' => 1],
            ['senior_id' => 1, 'illness_name' => 'Unknown condition', 'treatment_status' => 'Hindi', 'contagious_if_untreated' => null],
        ]);

        $summary = app(\App\Services\SeniorDashboardSummary::class)->build(includeHealthAlerts: true);
        $this->assertCount(1, $summary['urgent_health_alerts']);
        $this->assertSame('Pulmonary Tuberculosis', $summary['urgent_health_alerts']->first()->illness_name);

        $nonSensitiveSummary = app(\App\Services\SeniorDashboardSummary::class)->build();
        $this->assertCount(0, $nonSensitiveSummary['urgent_health_alerts']);
    }
}
