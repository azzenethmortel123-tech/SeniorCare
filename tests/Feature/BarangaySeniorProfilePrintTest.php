<?php

namespace Tests\Feature;

use App\Services\SeniorFiles;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BarangaySeniorProfilePrintTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barangays', fn (Blueprint $table) => [$table->id(), $table->string('name')]);
        Schema::create('sitio_zones', fn (Blueprint $table) => [$table->id(), $table->unsignedBigInteger('barangay_id'), $table->string('name')]);
        Schema::create('barangay_admin_accounts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id');
            $table->string('role');
            $table->string('status');
            $table->timestamp('archived_at')->nullable();
        });
        Schema::create('notifications', function (Blueprint $table) {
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
        Schema::create('seniors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('barangay_id')->nullable();
            $table->unsignedBigInteger('sitio_zone_id')->nullable();
            $table->boolean('has_osca_id')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->string('registration_type')->nullable();
            $table->string('transferred_from')->nullable();
            $table->string('transfer_osca_id_no')->nullable();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate')->nullable();
            $table->string('ip_status')->nullable();
            $table->timestamp('ip_verified_at')->nullable();
            $table->string('status')->default('Pending');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('senior_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path')->nullable();
            $table->string('id_number')->nullable();
            $table->date('id_expiry')->nullable();
        });

        DB::table('barangays')->insert(['id' => 8, 'name' => 'Conrazon']);
        DB::table('sitio_zones')->insert(['id' => 2, 'barangay_id' => 8, 'name' => 'Centro']);
        DB::table('barangay_admin_accounts')->insert([
            'id' => 5,
            'barangay_id' => 8,
            'role' => 'barangay_admin',
            'status' => 'Active',
        ]);
        DB::table('seniors')->insert([
            'id' => 1,
            'barangay_id' => 8,
            'sitio_zone_id' => 2,
            'has_osca_id' => 1,
            'osca_id_no' => '5608',
            'registration_type' => 'new',
            'first_name' => 'Minda',
            'middle_name' => 'Tatoy',
            'last_name' => 'Nisperos',
            'birthdate' => '1950-01-01',
            'ip_status' => 'Yes',
            'status' => 'Pending',
        ]);

        foreach ([
            [1, 'ID Photo', 'documents/photos/face.jpg'],
            [2, 'Valid ID - Senior Citizens ID (OSCA)', 'documents/valid_ids/osca-front.jpg'],
            [3, 'Valid ID - Senior Citizens ID (OSCA) (back)', 'documents/valid_ids/osca-back.jpg'],
            [4, 'Birth Certificate', 'documents/valid_ids/birth-certificate.pdf'],
        ] as [$id, $type, $path]) {
            DB::table('senior_documents')->insert([
                'id' => $id,
                'senior_id' => 1,
                'doc_type' => $type,
                'file_path' => $path,
            ]);
            Storage::disk(SeniorFiles::DISK)->put($path, 'document');
        }
    }

    public function test_barangay_profile_shows_all_documents_without_the_ip_verification_action(): void
    {
        $session = ['admin_id' => 5, 'role' => 'barangay_admin'];

        $this->withoutMiddleware(\App\Http\Middleware\EnsureAdminRole::class)
            ->withSession($session)
            ->get(route('barangay.seniors.show', 1))
            ->assertOk()
            ->assertDontSee('Verify as IP')
            ->assertSee('Print registration form')
            ->assertSee('View Valid ID - Senior Citizens ID (OSCA)')
            ->assertSee('Documents Submitted')
            ->assertSee('Birth Certificate');
    }

    public function test_barangay_can_print_the_completed_form_for_its_own_senior(): void
    {
        $this->withoutMiddleware(\App\Http\Middleware\EnsureAdminRole::class)
            ->withSession(['admin_id' => 5, 'role' => 'barangay_admin'])
            ->get(route('barangay.seniors.print', 1))
            ->assertOk()
            ->assertSee('OSCA Senior Registration Form')
            ->assertSee('Minda')
            ->assertSee('5608')
            ->assertSee('Personal Information')
            ->assertSee('Documents Submitted')
            ->assertSee('Birth Certificate');
    }
}
