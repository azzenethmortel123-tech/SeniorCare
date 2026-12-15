<?php

namespace Tests\Feature;

use App\Services\SystemSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LandingHeroPhotoTest extends TestCase
{
    private const SYSTEM_ADMIN = [
        'admin_id' => 1,
        'account_source' => 'admins',
        'role' => 'system_admin',
        'full_name' => 'System Admin',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Storage::fake('public');

        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
            $table->timestamp('created_at')->nullable();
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
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });

        DB::table('admins')->insert([
            'id' => 1, 'username' => 'system-admin', 'full_name' => 'System Admin',
            'password' => 'test-hash', 'role' => 'system_admin', 'active' => 1,
        ]);
    }

    /** A real 1x1 PNG, so the test needs no GD extension. */
    private function png(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='
        ));
    }

    private function save(array $extra = [])
    {
        return $this->withSession(self::SYSTEM_ADMIN)->post(route('admin.system.settings.update'), [
            'site_name' => 'OSCA SeniorCare',
            'maintenance_mode' => '0',
        ] + $extra);
    }

    public function test_the_built_in_office_photo_is_used_until_one_is_uploaded(): void
    {
        $this->assertStringEndsWith('assets/img/osca_office.jpg', SystemSettingsService::landingHeroUrl());
    }

    public function test_system_admin_uploads_a_new_home_page_photo_and_can_go_back_to_the_default(): void
    {
        $this->save(['landing_hero_image' => $this->png('office.png')])
            ->assertRedirect(route('admin.system.settings'));

        $path = SystemSettingsService::get('landing_hero_image');
        $this->assertNotEmpty($path);
        Storage::disk('public')->assertExists($path);
        $this->assertStringContainsString('storage/' . $path, SystemSettingsService::landingHeroUrl());

        // A second upload replaces the first file.
        $this->save(['landing_hero_image' => $this->png('office2.png')]);
        $second = SystemSettingsService::get('landing_hero_image');
        $this->assertNotSame($path, $second);
        Storage::disk('public')->assertMissing($path);

        // Saving other settings keeps the photo.
        $this->save();
        $this->assertSame($second, SystemSettingsService::get('landing_hero_image'));

        $this->save(['landing_hero_reset' => '1']);
        $this->assertSame('', (string) SystemSettingsService::get('landing_hero_image'));
        Storage::disk('public')->assertMissing($second);
        $this->assertStringEndsWith('assets/img/osca_office.jpg', SystemSettingsService::landingHeroUrl());
    }

    public function test_only_images_are_accepted(): void
    {
        $this->save(['landing_hero_image' => UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf')])
            ->assertSessionHasErrors('landing_hero_image');

        $this->assertSame('', (string) SystemSettingsService::get('landing_hero_image'));
    }
}
