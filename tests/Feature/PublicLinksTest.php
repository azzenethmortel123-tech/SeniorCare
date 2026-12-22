<?php

namespace Tests\Feature;

use App\Services\PublicLinks;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicLinksTest extends TestCase
{
    private const SYSTEM_ADMIN = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createNotificationsTable(); // the System Admin header has the notification bell
        Cache::flush();
        Schema::create('admins', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->unique();
            $table->string('full_name')->nullable();
            $table->string('password');
            $table->string('role');
            $table->boolean('active')->default(true);
            $table->unsignedTinyInteger('failed_login_attempts')->default(0);
            $table->dateTime('login_locked_until')->nullable();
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
        DB::table('admins')->insert(['id' => 1, 'username' => 'system-admin', 'full_name' => 'System Admin', 'password' => 'x', 'role' => 'system_admin', 'active' => 1]);
    }

    public function test_the_default_links_are_shown_until_the_list_is_changed(): void
    {
        $this->assertSame('DSWD', PublicLinks::all()[0]['title']);

        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings', ['section' => 'links']))
            ->assertOk()
            ->assertSee('Helpful Links')
            ->assertSee('PhilHealth');
    }

    public function test_the_system_admin_can_save_links_in_order_and_blank_rows_are_skipped(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.links.update'), ['action' => 'save', 'links' => [
                ['title' => 'PhilHealth', 'url' => 'www.philhealth.gov.ph', 'description' => 'Benepisyo'],
                ['title' => '', 'url' => '', 'description' => ''],
                ['title' => 'DSWD', 'url' => 'https://www.dswd.gov.ph/programs', 'description' => ''],
            ]])
            ->assertRedirect(route('admin.system.settings', ['section' => 'links']))
            ->assertSessionHas('success');

        $links = PublicLinks::all();
        $this->assertCount(2, $links);
        $this->assertSame('https://www.philhealth.gov.ph', $links[0]['url']);
        $this->assertSame('DSWD', $links[1]['title']);
        $this->assertSame('www.dswd.gov.ph', PublicLinks::host($links[1]['url']));
    }

    public function test_a_link_needs_a_name_and_a_valid_address(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.links.update'), ['action' => 'save', 'links' => [
                ['title' => 'PhilHealth', 'url' => 'not a link'],
                ['title' => '', 'url' => 'www.dswd.gov.ph'],
            ]])
            ->assertSessionHasErrors(['links.0.url', 'links.1.title']);

        $this->assertSame(PublicLinks::DEFAULTS, PublicLinks::all());
    }

    public function test_removing_every_link_hides_the_section_and_reset_brings_back_the_defaults(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)->post(route('admin.system.settings.links.update'), ['action' => 'save'])->assertSessionHas('success');
        $this->assertSame([], PublicLinks::all());

        $this->withSession(self::SYSTEM_ADMIN)->post(route('admin.system.settings.links.update'), ['action' => 'reset'])->assertSessionHas('success');
        $this->assertSame(PublicLinks::DEFAULTS, PublicLinks::all());
    }

    public function test_only_the_system_admin_can_change_the_links(): void
    {
        $this->withSession(['admin_id' => 2, 'account_source' => 'admins', 'role' => 'encoder'])
            ->post(route('admin.system.settings.links.update'), ['action' => 'save', 'links' => [['title' => 'X', 'url' => 'x.com']]])
            ->assertStatus(302);

        $this->assertSame(PublicLinks::DEFAULTS, PublicLinks::all());
    }
}
