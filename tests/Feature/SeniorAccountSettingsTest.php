<?php

namespace Tests\Feature;

use App\Services\SeniorDeviceSessions;
use App\Services\SeniorNoticeSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SeniorAccountSettingsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');

        Schema::create('seniors', function ($table) {
            $table->id();
            $table->string('first_name');
            $table->string('middle_name')->nullable();
            $table->string('last_name');
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('password')->nullable();
            $table->string('status')->default('Approved');
            $table->timestamps();
        });
        Schema::create('senior_illnesses', function ($table) {
            $table->id();
            $table->unsignedBigInteger('senior_id');
            $table->string('illness_name');
            $table->string('treatment_status')->nullable();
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
        (require base_path('database/migrations/2027_01_04_000001_create_senior_device_sessions_and_notice_settings.php'))->up();

        DB::table('seniors')->insert([
            ['id' => 1, 'first_name' => 'Maria', 'last_name' => 'Santos', 'email' => 'maria@example.test', 'password' => bcrypt('Secret#123')],
            ['id' => 2, 'first_name' => 'Jose', 'last_name' => 'Cruz', 'email' => 'jose@example.test', 'password' => bcrypt('Secret#123')],
        ]);
    }

    private function signIn(int $seniorId, string $agent = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0'): array
    {
        $request = Request::create('/senior/dashboard', 'GET', server: ['HTTP_USER_AGENT' => $agent]);
        $session = new \Illuminate\Session\Store('test', new \Illuminate\Session\ArraySessionHandler(120));
        $session->start();
        $request->setLaravelSession($session);

        return [SeniorDeviceSessions::register($request, $seniorId), $request];
    }

    public function test_a_senior_sees_and_signs_out_own_devices_only(): void
    {
        [$phone, $phoneRequest] = $this->signIn(1, 'Mozilla/5.0 (Linux; Android 13; wv) AppleWebKit Chrome/120.0 Mobile');
        [$laptop] = $this->signIn(1);
        [$theirs] = $this->signIn(2);

        $devices = SeniorDeviceSessions::forSenior(1, $laptop);
        $this->assertSame([$laptop, $phone], array_column($devices, 'id'));
        $this->assertSame('SeniorCare app on Android', $devices[1]->name);

        $settings = $this->withoutMiddleware()->withSession(['senior_id' => 1, SeniorDeviceSessions::SESSION_KEY => $laptop]);
        $settings->post(route('senior.account.devices.sign_out', $theirs))->assertSessionHasErrors('device');
        $settings->post(route('senior.account.devices.sign_out', $laptop))->assertSessionHasErrors('device');
        session()->forget('errors');
        $settings->post(route('senior.account.devices.sign_out', $phone))->assertSessionHasNoErrors();

        $this->assertNotNull(DB::table('senior_device_sessions')->where('id', $phone)->value('revoked_at'));
        $this->assertNull(DB::table('senior_device_sessions')->where('id', $theirs)->value('revoked_at'));
        // The signed-out phone is sent back to the sign-in page on its next page.
        $this->assertFalse(SeniorDeviceSessions::touch($phoneRequest, 1));
        $this->assertSame([$laptop], array_column(SeniorDeviceSessions::forSenior(1, $laptop), 'id'));
    }

    public function test_sign_out_all_other_devices_keeps_this_one(): void
    {
        [$first] = $this->signIn(1);
        [$second] = $this->signIn(1);
        [$current] = $this->signIn(1);

        $this->withoutMiddleware()->withSession(['senior_id' => 1, SeniorDeviceSessions::SESSION_KEY => $current])
            ->post(route('senior.account.devices.sign_out_others'))
            ->assertSessionHas('status');

        $this->assertSame([$current], DB::table('senior_device_sessions')->whereNull('revoked_at')->pluck('id')->all());
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'senior_device_signed_out')->count());
    }

    public function test_notice_switches_are_saved_and_respected(): void
    {
        $this->withoutMiddleware()->withSession(['senior_id' => 1])
            ->post(route('senior.account.notifications'), ['notify_sms' => '1'])
            ->assertSessionHas('status');

        $this->assertSame(['notify_email' => 0, 'notify_sms' => 1], array_map('intval', (array) DB::table('seniors')->where('id', 1)->first(['notify_email', 'notify_sms'])));
        $seniors = DB::table('seniors')->get(['id', 'email']);
        $this->assertSame([2], SeniorNoticeSettings::keep($seniors, 'email')->pluck('id')->all());
        $this->assertSame([1, 2], SeniorNoticeSettings::keep($seniors, 'sms')->pluck('id')->all());
    }

    public function test_download_my_data_has_own_records_without_secrets(): void
    {
        DB::table('senior_illnesses')->insert([
            ['senior_id' => 1, 'illness_name' => 'Arthritis', 'treatment_status' => 'Oo'],
            ['senior_id' => 2, 'illness_name' => 'Gout', 'treatment_status' => 'Hindi'],
        ]);

        $response = $this->withoutMiddleware()->withSession(['senior_id' => 1])->get(route('senior.account.my_data'));

        $response->assertOk();
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $html = $response->getContent();
        $this->assertStringContainsString('Maria Santos', $html);
        $this->assertStringContainsString('Arthritis', $html);
        $this->assertStringNotContainsString('Gout', $html);
        $this->assertStringNotContainsString('Password', $html);
        $this->assertStringNotContainsString(DB::table('seniors')->where('id', 1)->value('password'), $html);
        $this->assertSame(1, DB::table('system_activity_logs')->where('action', 'senior_data_downloaded')->count());
    }
}
