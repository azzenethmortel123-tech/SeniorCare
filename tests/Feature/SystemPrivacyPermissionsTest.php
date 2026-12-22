<?php

namespace Tests\Feature;

use App\Services\RolePermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemPrivacyPermissionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createNotificationsTable(); // the System Admin header has the notification bell
        \Illuminate\Support\Facades\Cache::flush();

        Schema::create('system_settings', function ($table) {
            $table->id();
            $table->string('setting_key')->unique();
            $table->text('setting_value')->nullable();
            $table->timestamps();
        });
        Schema::create('system_activity_logs', function ($table) {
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
        Schema::create('barangays', function ($table) {
            $table->id();
            $table->string('name');
        });
        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->date('birthdate');
            $table->integer('age')->nullable();
            $table->string('gender')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->string('address_line')->nullable();
            $table->string('osca_id_no')->nullable();
            $table->string('philhealth_no')->nullable();
            $table->unsignedBigInteger('barangay_id');
            $table->string('status')->default('Approved');
            $table->boolean('active')->default(true);
            $table->string('deactivation_reason')->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });
        Schema::create('senior_documents', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('doc_type');
            $table->string('file_path');
            $table->string('id_number')->nullable();
        });
        Schema::create('senior_health_profiles', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('blood_type')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_phone')->nullable();
        });
        Schema::create('support_tickets', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id')->nullable();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->text('message');
        });
        Schema::create('senior_illnesses', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('illness_name');
        });
        (require base_path('database/migrations/2027_01_05_000001_create_data_removal_logs_table.php'))->up();

        DB::table('barangays')->insert(['id' => 3, 'name' => 'Poblacion']);
        DB::table('seniors')->insert([
            'id' => 9, 'first_name' => 'Maria', 'middle_name' => 'Reyes', 'last_name' => 'Santos', 'birthdate' => '1950-06-21', 'age' => 76,
            'gender' => 'Female', 'email' => 'maria@example.test', 'phone' => '09171234567', 'username' => 'maria',
            'password' => Hash::make('Secret#123'), 'address_line' => 'Purok 2', 'osca_id_no' => 'OSCA-123', 'philhealth_no' => '12-3456',
            'barangay_id' => 3,
        ]);
    }

    private function asSystemAdmin()
    {
        return $this->withoutMiddleware(\App\Http\Middleware\EnsureAdminRole::class)->withSession(['role' => 'system_admin', 'admin_id' => 4, 'account_source' => 'admins', 'full_name' => 'System Admin']);
    }

    public function test_removing_personal_data_keeps_the_record_but_not_who_it_is(): void
    {
        Storage::fake('public');
        Storage::fake('local');
        Storage::disk('public')->put('senior_documents/photo-9.jpg', 'x');
        DB::table('senior_documents')->insert(['senior_id' => 9, 'doc_type' => 'photo', 'file_path' => 'senior_documents/photo-9.jpg', 'id_number' => 'X1']);
        DB::table('senior_health_profiles')->insert(['senior_id' => 9, 'blood_type' => 'O+', 'emergency_contact_name' => 'Pedro Santos', 'emergency_contact_phone' => '0918']);
        DB::table('support_tickets')->insert(['senior_id' => 9, 'name' => 'Maria Santos', 'phone' => '0917', 'message' => 'My address is Purok 2']);
        DB::table('senior_illnesses')->insert(['senior_id' => 9, 'illness_name' => 'Arthritis']);

        $this->asSystemAdmin()->post(route('admin.system.privacy.remove', 9), ['reason' => 'Written request', 'confirm' => 'remove'])
            ->assertSessionHasErrors('confirm');
        $this->assertSame('Maria', DB::table('seniors')->where('id', 9)->value('first_name'));
        session()->forget('errors');

        $this->asSystemAdmin()->post(route('admin.system.privacy.remove', 9), ['reason' => 'Written request of the senior', 'request_reference' => 'LTR-1', 'confirm' => 'REMOVE'])
            ->assertRedirect(route('admin.system.privacy'))
            ->assertSessionHasNoErrors();

        $senior = DB::table('seniors')->where('id', 9)->first();
        $this->assertSame(['Removed', 'Record #9'], [$senior->first_name, $senior->last_name]);
        $this->assertSame('1950-01-01', substr((string) $senior->birthdate, 0, 10));
        foreach (['middle_name', 'email', 'phone', 'username', 'address_line', 'osca_id_no', 'philhealth_no'] as $column) {
            $this->assertNull($senior->{$column}, $column);
        }
        $this->assertFalse(Hash::check('Secret#123', $senior->password));
        $this->assertSame(0, (int) $senior->active);
        $this->assertSame([3, 76, 'Female'], [(int) $senior->barangay_id, (int) $senior->age, $senior->gender]);

        $this->assertSame('', DB::table('senior_documents')->where('senior_id', 9)->value('file_path'));
        Storage::disk('public')->assertMissing('senior_documents/photo-9.jpg');
        $this->assertNull(DB::table('senior_health_profiles')->where('senior_id', 9)->value('emergency_contact_name'));
        $this->assertSame(['Removed', ''], array_values((array) DB::table('support_tickets')->where('senior_id', 9)->first(['name', 'message'])));
        $this->assertSame('Arthritis', DB::table('senior_illnesses')->where('senior_id', 9)->value('illness_name'));

        $log = DB::table('data_removal_logs')->first();
        $this->assertSame([9, 3, 'LTR-1', 'System Admin'], [(int) $log->senior_id, (int) $log->barangay_id, $log->request_reference, $log->removed_by_name]);
        $this->assertStringNotContainsString('Maria', json_encode($log));
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'senior_personal_data_removed')->count());

        // Only once.
        $this->asSystemAdmin()->post(route('admin.system.privacy.remove', 9), ['reason' => 'Again please', 'confirm' => 'REMOVE'])
            ->assertSessionHas('error');
        $this->assertSame(1, DB::table('data_removal_logs')->count());
    }

    public function test_privacy_page_finds_seniors_and_lists_removals(): void
    {
        $this->asSystemAdmin()->get(route('admin.system.privacy', ['q' => 'santos']))
            ->assertOk()
            ->assertSee('Santos, Maria')
            ->assertSee('No personal data has been removed yet.');
    }

    public function test_permissions_start_on_and_a_turned_off_action_is_blocked(): void
    {
        $this->assertTrue(RolePermissions::allows('post_announcements', 'encoder'));

        // Encoder announcements off; everything else left on.
        $allow = [];
        foreach (RolePermissions::ACTIONS as $action => $definition) {
            foreach (array_keys($definition['roles']) as $role) {
                $allow[$role][$action] = '1';
            }
        }
        unset($allow['encoder']['post_announcements']);
        $this->asSystemAdmin()->post(route('admin.system.permissions.update'), ['allow' => $allow])->assertSessionHas('success');

        $this->assertFalse(RolePermissions::allows('post_announcements', 'encoder'));
        $this->assertTrue(RolePermissions::allows('post_announcements', 'federation_president'));
        $this->assertTrue(RolePermissions::allows('post_announcements', 'head_admin'));
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'updated_role_permissions')->count());

        $request = Request::create('/admin/encoder/announcements/store', 'POST');
        $request->setRouteResolver(fn () => app('router')->getRoutes()->getByName('admin.encoder.announcements.store'));
        session(['role' => 'encoder']);
        $this->assertNotNull(RolePermissions::deny($request));
        session(['role' => 'head_admin']);
        $this->assertNull(RolePermissions::deny($request));

        $print = Request::create('/admin/encoder/reports/registration/print', 'GET');
        $print->setRouteResolver(fn () => app('router')->getRoutes()->getByName('admin.encoder.reports.print'));
        session(['role' => 'encoder']);
        $this->assertNull(RolePermissions::deny($print));

        $this->asSystemAdmin()->get(route('admin.system.permissions'))->assertOk()->assertSee('Post announcements');
    }
}
