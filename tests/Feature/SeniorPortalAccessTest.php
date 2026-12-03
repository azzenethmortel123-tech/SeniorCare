<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorPortalAccessTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangays', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('sitio_zones', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->unsignedInteger('age')->nullable();
            $table->string('birthplace')->nullable();
            $table->string('gender')->nullable();
            $table->string('civil_status')->nullable();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->unsignedBigInteger('sitio_zone_id')->nullable();
            $table->string('annual_income')->nullable();
            $table->string('education_level')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('username')->unique();
            $table->string('password');
            $table->boolean('active')->default(true);
            $table->string('status')->default('Approved');
            $table->string('account_claim_status')->default('active');
            $table->string('has_illnesses')->nullable();
            $table->timestamps();
        });

        Schema::create('senior_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->timestamp('uploaded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('senior_illnesses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('illness_name');
            $table->string('treatment_status')->nullable();
            $table->boolean('contagious_if_untreated')->nullable();
            $table->text('contagious_note')->nullable();
            $table->timestamps();
        });

        Schema::create('senior_assistances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('assistance_type');
            $table->boolean('received_gov')->default(false);
            $table->boolean('received_ngo')->default(false);
            $table->boolean('needed_gov')->default(false);
            $table->boolean('needed_ngo')->default(false);
            $table->timestamps();
        });

        Schema::create('senior_health_profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id')->unique();
            $table->string('blood_type')->nullable();
            $table->text('maintenance_medicines')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_relationship')->nullable();
            $table->string('emergency_contact_phone')->nullable();
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        $this->seedServiceSetup();
    }

    public function test_public_senior_pages_load(): void
    {
        $this->get('/senior/login')
            ->assertStatus(200);

        $this->get('/senior/register')
            ->assertStatus(200);
    }

    public function test_protected_senior_dashboard_redirects_to_login_when_not_authenticated(): void
    {
        $this->from('/senior/login')
            ->get('/senior/dashboard')
            ->assertRedirect('/senior/login');
    }

    public function test_application_status_and_services_routes_are_available(): void
    {
        $this->get('/senior/my-applications')
            ->assertRedirect('/senior/login');

        $this->get('/senior/status-history')
            ->assertRedirect('/senior/login');

        $this->get('/senior/services')
            ->assertRedirect('/senior/login');
    }

    public function test_senior_profile_shows_uploaded_photo_and_documents(): void
    {
        DB::table('barangays')->insert([
            'id' => 1,
            'name' => 'Bansud',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('sitio_zones')->insert([
            'id' => 1,
            'barangay_id' => 1,
            'name' => 'Zone 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $seniorId = DB::table('seniors')->insertGetId([
            'first_name' => 'Maria',
            'last_name' => 'Dela Cruz',
            'middle_name' => 'A',
            'birthdate' => '1965-05-10',
            'age' => 61,
            'birthplace' => 'Bansud',
            'gender' => 'Babae',
            'civil_status' => 'Married',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'annual_income' => 'Below 10k',
            'education_level' => 'Elementary',
            'email' => 'maria@example.com',
            'phone' => '09123456789',
            'username' => 'maria01',
            'password' => bcrypt('secret123'),
            'active' => 1,
            'status' => 'Approved',
            'account_claim_status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('senior_documents')->insert([
            [
                'senior_id' => $seniorId,
                'doc_type' => 'ID Photo',
                'file_path' => 'documents/photos/profile.jpg',
                'uploaded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'senior_id' => $seniorId,
                'doc_type' => 'Valid ID',
                'file_path' => 'documents/valid_ids/id.pdf',
                'uploaded_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $this->withSession(['senior_id' => $seniorId])
            ->get('/senior/profile')
            ->assertOk()
            ->assertSee('documents/photos/profile.jpg')
            ->assertSee('ID Photo')
            ->assertSee('Valid ID')
            ->assertSeeHtml('download')
            ->assertSeeHtml('target="_blank"');
    }

    public function test_submitted_health_profile_defaults_to_read_only_view_and_can_be_edited(): void
    {
        DB::table('barangays')->insert([
            'id' => 1,
            'name' => 'Bansud',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('sitio_zones')->insert([
            'id' => 1,
            'barangay_id' => 1,
            'name' => 'Zone 1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $seniorId = DB::table('seniors')->insertGetId([
            'first_name' => 'Maria',
            'last_name' => 'Dela Cruz',
            'birthdate' => '1965-05-10',
            'age' => 61,
            'gender' => 'Babae',
            'barangay_id' => 1,
            'sitio_zone_id' => 1,
            'annual_income' => 'Below 10k',
            'education_level' => 'Elementary',
            'username' => 'maria01',
            'password' => bcrypt('secret123'),
            'active' => 1,
            'status' => 'Approved',
            'account_claim_status' => 'active',
            'email' => 'maria@example.com',
            'phone' => '09123456789',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->withSession(['senior_id' => $seniorId, 'portal_locale' => 'en']); // assertions below use the English text

        $this->get('/senior/health-profile')
            ->assertOk()
            ->assertSee('name="blood_type"', false);

        $this->post('/senior/health-profile', [
            'blood_type' => 'B+',
            'maintenance_medicines' => 'Amlodipine, once daily',
            'emergency_contact_name' => 'Juan Dela Cruz',
            'emergency_contact_relationship' => 'Son',
            'emergency_contact_phone' => '09170000000',
            'illnesses' => [
                'condition_0' => [
                    'illness_name' => 'Hypertension',
                    'selected' => '1',
                    'treatment_status' => 'Oo',
                ],
            ],
            'assistances' => [
                'Medicine' => ['needed_gov' => '1'],
            ],
        ])->assertRedirect('/senior/health-profile')
            ->assertSessionHas('status');

        $this->get('/senior/health-profile')
            ->assertOk()
            ->assertSee('Your Health Profile has been submitted.')
            ->assertSee('Edit Health Profile')
            ->assertSee('Amlodipine, once daily')
            ->assertSee('Hypertension')
            ->assertSee('Juan Dela Cruz')
            ->assertDontSee('name="blood_type"', false);

        $this->get('/senior/health-profile?edit=1')
            ->assertOk()
            ->assertSee('name="blood_type"', false)
            ->assertSee('Cancel editing');

        $this->post('/senior/health-profile', [
            'blood_type' => 'O+',
            'maintenance_medicines' => 'Updated medicine list',
            'emergency_contact_name' => 'Juan Dela Cruz',
            'emergency_contact_relationship' => 'Son',
            'emergency_contact_phone' => '09170000000',
        ])->assertRedirect('/senior/health-profile');

        $this->assertDatabaseHas('senior_health_profiles', [
            'senior_id' => $seniorId,
            'blood_type' => 'O+',
            'maintenance_medicines' => 'Updated medicine list',
        ]);
        $this->get('/senior/health-profile')
            ->assertOk()
            ->assertSee('Updated medicine list')
            ->assertDontSee('name="blood_type"', false);
    }
}
