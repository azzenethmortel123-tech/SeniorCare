<?php

namespace Tests\Feature;

use App\Http\Controllers\EncoderController;
use App\Models\Senior;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class EncoderSeniorMasterlistFieldsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        \DB::statement('CREATE TABLE IF NOT EXISTS barangays (id INTEGER PRIMARY KEY AUTOINCREMENT, name VARCHAR(255), created_at DATETIME, updated_at DATETIME)');
        \DB::statement('CREATE TABLE IF NOT EXISTS sitio_zones (id INTEGER PRIMARY KEY AUTOINCREMENT, barangay_id INTEGER, name VARCHAR(255), created_at DATETIME, updated_at DATETIME)');
        \DB::statement('CREATE TABLE IF NOT EXISTS seniors (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            has_osca_id INTEGER DEFAULT 0,
            osca_id_no VARCHAR(255) NULL,
            osca_id_normalized VARCHAR(255) NULL UNIQUE,
            last_name VARCHAR(255) NOT NULL,
            first_name VARCHAR(255) NOT NULL,
            middle_name VARCHAR(255) NULL,
            birthdate DATE NOT NULL,
            age INTEGER NULL,
            birthplace VARCHAR(255) NOT NULL,
            gender VARCHAR(255) NOT NULL,
            civil_status VARCHAR(255) NOT NULL,
            spouse_name VARCHAR(255) NULL,
            barangay_id INTEGER NOT NULL,
            sitio_zone_id INTEGER NOT NULL,
            weight_kg DECIMAL(5,2) NULL,
            height_in DECIMAL(5,2) NULL,
            annual_income VARCHAR(255) NULL,
            education_level VARCHAR(255) NOT NULL,
            course_taken VARCHAR(255) NULL,
            vocational VARCHAR(255) NULL,
            language_used VARCHAR(255) NULL,
            skills VARCHAR(255) NULL,
            receives_pension VARCHAR(10) NULL,
            pension_source VARCHAR(255) NULL,
            email VARCHAR(255) NULL,
            phone VARCHAR(255) NULL,
            document_path VARCHAR(255) NULL,
            username VARCHAR(255) NULL,
            password VARCHAR(255) NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            has_illnesses VARCHAR(10) DEFAULT "No",
            status VARCHAR(30) DEFAULT "Pending",
            ip_status VARCHAR(10) DEFAULT "No",
            social_pensioner VARCHAR(10) DEFAULT "No",
            sss_gsis_pvao VARCHAR(10) DEFAULT "No",
            is_validated BOOLEAN DEFAULT 0,
            is_pwd BOOLEAN DEFAULT 0,
            is_deceased BOOLEAN DEFAULT 0,
            remarks VARCHAR(255) NULL,
            reject_reason TEXT NULL,
            interview_at DATETIME NULL,
            active BOOLEAN DEFAULT 1,
            deactivation_reason VARCHAR(100) NULL,
            deactivated_at DATETIME NULL,
            org_affiliated VARCHAR(255) NULL,
            org_position VARCHAR(100) NULL,
            org_officer_name VARCHAR(150) NULL,
            org_officer_position VARCHAR(100) NULL,
            info_certified BOOLEAN DEFAULT 0,
            certified_at DATE NULL,
            registered_by_type VARCHAR(30) NULL,
            registered_by_id INTEGER NULL
        )');
        \DB::statement('CREATE TABLE IF NOT EXISTS senior_documents (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            doc_type VARCHAR(100) NOT NULL,
            file_path VARCHAR(255) NOT NULL,
            uploaded_at DATETIME NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )');
        \DB::statement('CREATE TABLE IF NOT EXISTS senior_illnesses (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            illness_name VARCHAR(255) NOT NULL,
            treatment_status VARCHAR(20) NOT NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )');
        \DB::statement('CREATE TABLE IF NOT EXISTS senior_assistances (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            assistance_type VARCHAR(255) NOT NULL,
            received_gov BOOLEAN DEFAULT 0,
            received_ngo BOOLEAN DEFAULT 0,
            needed_gov BOOLEAN DEFAULT 0,
            needed_ngo BOOLEAN DEFAULT 0,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )');
        \DB::statement('CREATE TABLE IF NOT EXISTS notifications (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            recipient_type VARCHAR(20) NULL,
            recipient_role VARCHAR(30) NULL,
            recipient_id INTEGER NULL,
            recipient_barangay_id INTEGER NULL,
            type VARCHAR(255) NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            link VARCHAR(255) NULL,
            is_read BOOLEAN DEFAULT 0,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )');

        \DB::statement('CREATE TABLE IF NOT EXISTS senior_status_logs (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            senior_id INTEGER NOT NULL,
            old_status VARCHAR(255) NULL,
            new_status VARCHAR(255) NOT NULL,
            reason VARCHAR(255) NULL,
            changed_by INTEGER NULL,
            created_at DATETIME NULL,
            updated_at DATETIME NULL
        )');

        \DB::table('barangays')->insert([
            'id' => 1,
            'name' => 'Bansud',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \DB::table('sitio_zones')->insert([
            'id' => 1,
            'barangay_id' => 1,
            'name' => 'Zone 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_encoder_registration_saves_masterlist_profile_fields(): void
    {
        session(['admin_id' => 1, 'role' => 'encoder']);

        $request = Request::create('/admin/encoder/senior_management/register', 'POST', [
            'has_osca_id' => '1',
            'osca_id_no' => '000101',
            'last_name' => 'Cruz',
            'first_name' => 'Lily',
            'middle_name' => 'Nolasco',
            'birthdate' => '1940-12-12',
            'birthplace' => 'Bansud',
            'gender' => 'Female',
            'civil_status' => 'Married',
            'spouse_name' => 'Lolu Cruz',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'weight_kg' => 62,
            'height_in' => 60,
            'annual_income' => '60,000 pataas',
            'education_level' => 'College',
            'education_completed' => '1',
            'course_taken' => 'BSIT',
            'receives_pension' => 'Oo',
            'pension_source' => 'Government',
            'email' => 'lily@example.com',
            'phone' => '09123456789',
            'username' => 'lily123',
            'password' => 'Secret-123',
            'password_confirmation' => 'Secret-123',
            'info_certified' => '1',
            'ip_status' => 'Yes',
            'social_pensioner' => 'Yes',
            'sss_gsis_pvao' => 'Yes',
            'is_validated' => '1',
            'is_deceased' => '0',
            'remarks' => 'Transferred',
            'illnesses' => ['Hypertension' => ['selected' => '1', 'treated' => 'Oo']],
            'assistances' => ['Medicine' => ['received_gov' => '1']],
            'org_affiliated' => 'Test organization',
            'org_position' => 'Member',
        ]);

        $request->files->add([
            'id_photo' => UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg'),
            'valid_id_document' => UploadedFile::fake()->create('valid-id.pdf', 200, 'application/pdf'),
        ]);
        $request->request->set('valid_id_type', 'PhilSys / National ID');

        $response = app(EncoderController::class)->storeSenior($request);

        $this->assertTrue($response instanceof \Illuminate\Http\RedirectResponse);

        $senior = Senior::where('email', 'lily@example.com')->firstOrFail();

        $this->assertSame('Yes', $senior->ip_status);
        // Pension is asked by the Barangay at the interview, not taken from the registration.
        $this->assertNotSame('Yes', $senior->social_pensioner);
        $this->assertNotSame('Yes', $senior->sss_gsis_pvao);
        $this->assertFalse((bool) $senior->is_validated);
        $this->assertFalse((bool) $senior->is_deceased);
        $this->assertSame('Transferred', $senior->remarks);
        $this->assertNull($senior->has_illnesses);
        $this->assertNull($senior->org_affiliated);
        $this->assertNull($senior->org_position);
        $this->assertSame(0, $senior->illnesses()->count());
        $this->assertSame(0, $senior->assistances()->count());
    }

    /** Registers through the Encoder form; returns the validation errors, or [] when saved. */
    private function registerByEncoder(array $overrides): array
    {
        session(['admin_id' => 1, 'role' => 'encoder']);
        $request = Request::create('/admin/encoder/senior_management/register', 'POST', $overrides + [
            'has_osca_id' => '1', 'osca_id_no' => '000201', 'last_name' => 'Reyes', 'first_name' => 'Ana',
            'birthdate' => '1945-03-03', 'birthplace' => 'Bansud', 'gender' => 'Female', 'civil_status' => 'Single',
            'barangay_id' => 1, 'sitio_zone_id' => 1, 'weight_kg' => 55, 'height_in' => 60,
            'annual_income' => '60,000 pababa', 'education_level' => 'Elementary', 'education_completed' => '1',
            'receives_pension' => 'Hindi', 'email' => 'ana@example.com', 'phone' => '09123456780',
            'username' => 'ana2024', 'password' => 'Secret-123', 'password_confirmation' => 'Secret-123',
            'info_certified' => '1', 'ip_status' => 'No', 'social_pensioner' => 'No', 'sss_gsis_pvao' => 'No',
            'valid_id_type' => 'PhilSys / National ID',
        ]);
        $request->files->add([
            'id_photo' => UploadedFile::fake()->create('photo.jpg', 200, 'image/jpeg'),
            'valid_id_document' => UploadedFile::fake()->create('valid-id.pdf', 200, 'application/pdf'),
        ]);
        try {
            app(EncoderController::class)->storeSenior($request);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            return $exception->errors();
        }

        return [];
    }

    public function test_encoder_encodes_a_printed_form_with_or_without_an_online_account(): void
    {
        // The senior did not ask for an account: no username or password, email and phone optional.
        $this->assertSame([], $this->registerByEncoder([
            'osca_id_no' => '000301', 'account_choice' => '1', 'email' => '', 'phone' => '', 'username' => '', 'password' => '', 'password_confirmation' => '',
        ]));
        $senior = Senior::where('osca_id_normalized', '000301')->firstOrFail();
        $this->assertNull($senior->username);
        $this->assertNull($senior->password);
        $this->assertNull($senior->email);

        // The senior agreed: the account is made. Email stays optional (most seniors have none); the phone is required.
        $this->assertSame([], $this->registerByEncoder([
            'osca_id_no' => '000302', 'first_name' => 'Bea', 'account_choice' => '1', 'account_consent' => '1', 'email' => '', 'username' => 'bea2024',
        ]));
        $this->assertNull(Senior::where('osca_id_normalized', '000302')->value('email'));
        $this->assertArrayHasKey('phone', $this->registerByEncoder([
            'osca_id_no' => '000304', 'first_name' => 'Dina', 'account_choice' => '1', 'account_consent' => '1', 'email' => '', 'phone' => '', 'username' => 'dina2024',
        ]));
        $this->assertSame([], $this->registerByEncoder([
            'osca_id_no' => '000303', 'first_name' => 'Cora', 'account_choice' => '1', 'account_consent' => '1', 'email' => 'cora@example.com', 'username' => 'cora2024',
        ]));
        $this->assertSame('cora2024', Senior::where('osca_id_normalized', '000303')->value('username'));
    }

    public function test_encoder_registration_checks_osca_id_sitio_and_birthday(): void
    {
        \DB::table('barangays')->insert(['id' => 2, 'name' => 'Other', 'created_at' => now(), 'updated_at' => now()]);
        \DB::table('sitio_zones')->insert(['id' => 2, 'barangay_id' => 2, 'name' => 'Far Zone', 'created_at' => now(), 'updated_at' => now()]);

        // OSCA ID: numbers only.
        $this->assertArrayHasKey('osca_id_no', $this->registerByEncoder(['osca_id_no' => 'OSCA-12']));
        // The sitio must belong to the chosen barangay.
        $this->assertArrayHasKey('sitio_zone_id', $this->registerByEncoder(['sitio_zone_id' => 2]));
        // A birthday year that cannot be right.
        $this->assertArrayHasKey('birthdate', $this->registerByEncoder(['birthdate' => '1890-01-01']));

        $this->assertSame([], $this->registerByEncoder([]));
        // The same OSCA ID cannot be used by a second record.
        $errors = $this->registerByEncoder(['osca_id_no' => '000 201', 'first_name' => 'Bea', 'email' => 'bea@example.com', 'username' => 'bea2024']);
        $this->assertArrayHasKey('osca_id_no', $errors);
        $this->assertSame(1, Senior::where('osca_id_normalized', '000201')->count());
    }

    public function test_encoder_has_no_direct_senior_deactivation_routes(): void
    {
        $routes = \Illuminate\Support\Facades\Route::getRoutes();

        $this->assertFalse($routes->hasNamedRoute('admin.encoder.senior_management.deactivate'));
        $this->assertFalse($routes->hasNamedRoute('admin.encoder.senior_management.activate'));

        foreach ($routes as $route) {
            $uri = strtolower($route->uri());
            if (!str_starts_with($uri, 'admin/encoder/') || !str_contains($uri, 'senior')) {
                continue;
            }

            $this->assertDoesNotMatchRegularExpression(
                '/(?:deactivate|reactivate|activate|archive|restore)/',
                $uri,
                'Encoder routes must not directly archive or restore senior records.'
            );
        }

        $this->assertTrue($routes->hasNamedRoute('barangay.seniors.archive.requests'));
        $this->assertTrue($routes->hasNamedRoute('admin.federation.archive_reports.forward'));
        $this->assertTrue($routes->hasNamedRoute('admin.encoder.archive_requests.approve'));
        $this->assertTrue($routes->hasNamedRoute('admin.encoder.archive_requests.reject'));
        $this->assertFalse($routes->hasNamedRoute('admin.head.archive_requests.approve'), 'Implementing Barangay reports moved from Head to Encoder.');
    }
}
