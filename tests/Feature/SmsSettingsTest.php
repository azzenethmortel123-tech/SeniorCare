<?php

namespace Tests\Feature;

use App\Services\SmsService;
use App\Services\SmsTemplates;
use App\Services\SystemSettingsService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** SMS through IPROG: settings, editable messages, and sending to a senior's mobile number. */
class SmsSettingsTest extends TestCase
{
    private const SYSTEM_ADMIN = ['admin_id' => 1, 'account_source' => 'admins', 'role' => 'system_admin', 'full_name' => 'System Admin'];

    protected function setUp(): void
    {
        parent::setUp();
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
        DB::table('admins')->insert(['id' => 1, 'username' => 'system-admin', 'full_name' => 'System Admin', 'password' => 'x', 'role' => 'system_admin', 'active' => 1]);
    }

    private function turnOn(): void
    {
        SystemSettingsService::set('sms_api_token', Crypt::encryptString('secret-token'));
        SystemSettingsService::set('sms_enabled', '1');
    }

    public function test_phone_numbers_are_changed_to_the_iprog_format(): void
    {
        $this->assertSame('639171234567', SmsService::normalize('0917-123-4567'));
        $this->assertSame('639171234567', SmsService::normalize('+63 917 123 4567'));
        $this->assertSame('639171234567', SmsService::normalize('9171234567'));
        $this->assertNull(SmsService::normalize('1234'));
        $this->assertNull(SmsService::normalize(null));
    }

    public function test_system_admin_saves_the_token_encrypted_and_sms_cannot_be_on_without_it(): void
    {
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.sms.update'), ['sms_enabled' => '1', 'sms_provider' => '0'])
            ->assertSessionHas('error');
        $this->assertFalse(SmsService::enabled());

        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.sms.update'), ['sms_enabled' => '1', 'sms_provider' => '1', 'sms_api_token' => 'secret-token'])
            ->assertSessionHas('success');

        $this->assertTrue(SmsService::enabled());
        $this->assertSame(1, SmsService::provider());
        $this->assertNotSame('secret-token', SystemSettingsService::get('sms_api_token'));
        $this->assertSame('secret-token', SmsService::token());
    }

    public function test_a_senior_gets_the_edited_message_and_a_turned_off_message_is_not_sent(): void
    {
        Http::fake(['www.iprogsms.com/*' => Http::response(['status' => 200, 'message' => 'Queued', 'message_id' => 'iSms-1'])]);
        $this->turnOn();
        SmsTemplates::save('status_approved', 'Approved ka na, {name}! {link}', true);
        $senior = (object) ['first_name' => 'Maria', 'phone' => '09171234567'];

        $this->assertTrue(SmsService::toSenior($senior, 'status_approved'));
        Http::assertSent(fn ($request) => $request->url() === 'https://www.iprogsms.com/api/v1/sms_messages'
            && $request['phone_number'] === '639171234567'
            && $request['api_token'] === 'secret-token'
            && str_starts_with($request['message'], 'Approved ka na, Maria! http'));

        SmsTemplates::save('status_approved', null, false);
        $this->assertFalse(SmsService::toSenior($senior, 'status_approved'));
        // A senior without a mobile number is skipped.
        $this->assertFalse(SmsService::toSenior((object) ['first_name' => 'Ana', 'phone' => ''], 'status_interview'));
        Http::assertSentCount(1);
        $this->assertTrue(SmsService::recent()[0]['ok']);
    }

    public function test_the_settings_page_asks_iprog_how_far_each_sms_got(): void
    {
        Http::fake([
            'www.iprogsms.com/api/v1/sms_messages/status*' => Http::sequence()
                ->push(['status' => 200, 'message_status' => 'pending'])
                ->push(['status' => 200, 'message_status' => 'completed']),
            'www.iprogsms.com/api/v1/sms_messages' => Http::response(['status' => 200, 'message' => 'Queued', 'message_id' => 'iSms-7']),
            'www.iprogsms.com/*' => Http::response(['status' => 'success', 'data' => ['load_balance' => 10]]),
        ]);
        $this->turnOn();
        $this->assertTrue(SmsService::send('639171234567', 'Hello', 'test'));
        $this->assertSame(['iSms-7', 'pending'], [SmsService::recent()[0]['id'], SmsService::recent()[0]['status']]);

        $this->assertSame('pending', SmsService::refreshStatuses()[0]['status']);
        $this->assertSame('completed', SmsService::refreshStatuses()[0]['status']);
        $this->assertNotNull(SmsService::recent()[0]['status_at']);
        // Finished messages are not asked again.
        SmsService::refreshStatuses();
        Http::assertSentCount(3);

        $this->withSession(self::SYSTEM_ADMIN)->get(route('admin.system.settings', ['section' => 'sms']))
            ->assertOk()->assertSee('Delivery (IPROG)')->assertSee('Completed');
    }

    public function test_the_scheduler_follows_delivery_and_old_unfollowed_texts_say_not_checked(): void
    {
        $events = collect(app(\Illuminate\Console\Scheduling\Schedule::class)->events());
        $this->assertSame('*/10 * * * *', $events->firstWhere('description', 'sms:refresh-statuses')?->expression);

        Http::fake(['www.iprogsms.com/*' => Http::response(['status' => 'success', 'data' => ['load_balance' => 10]])]);
        $this->turnOn();
        \App\Services\SystemSettingsService::set('sms_recent_log', json_encode([[
            'at' => now()->subDays(3)->toDateTimeString(), 'key' => 'otp_code', 'to' => '…1883', 'ok' => true,
            'note' => 'Queued', 'id' => 'iSms-old', 'status' => 'pending', 'status_at' => null,
        ]]));

        $this->withSession(self::SYSTEM_ADMIN)->get(route('admin.system.settings', ['section' => 'sms']))
            ->assertOk()->assertSee('Not checked')->assertDontSee('text-bg-warning">Pending', false);
    }

    public function test_a_failed_sms_is_logged_and_does_not_throw(): void
    {
        Http::fake(['www.iprogsms.com/*' => Http::response(['status' => 500, 'message' => 'Invalid Token'])]);
        $this->turnOn();

        $this->assertFalse(SmsService::toSenior((object) ['first_name' => 'Maria', 'phone' => '09171234567'], 'status_approved'));
        $this->assertFalse(SmsService::recent()[0]['ok']);
        $this->assertSame('Invalid Token', SmsService::recent()[0]['note']);
        $this->assertSame('…4567', SmsService::recent()[0]['to']);
    }

    public function test_settings_page_shows_credits_and_messages_can_be_saved_and_reset(): void
    {
        Http::fake(['www.iprogsms.com/api/v1/account/sms_credits*' => Http::response(['status' => 'success', 'data' => ['load_balance' => 42]])]);
        $this->turnOn();

        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings', ['section' => 'sms']))
            ->assertOk()
            ->assertSee('SMS (IPROG SMS)')
            ->assertSee('42');

        // The wording of each SMS is in Messages, next to the email templates and the site link.
        $this->withSession(self::SYSTEM_ADMIN)
            ->get(route('admin.system.settings', ['section' => 'messages']))
            ->assertOk()
            ->assertSee('SMS Messages')
            ->assertSee('Registration received');

        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.sms.templates'), [
                'action' => 'save',
                'text' => ['notice' => 'Paalala: {title}'],
                'on' => ['notice' => '1', 'status_approved' => '0'],
            ])
            ->assertSessionHas('success');
        $this->assertTrue(SmsTemplates::isOn('notice'));
        $this->assertFalse(SmsTemplates::isOn('status_approved'));
        $this->assertSame('Paalala: Pulong', SmsTemplates::text('notice', ['title' => 'Pulong']));

        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.sms.templates'), ['action' => 'reset'])
            ->assertSessionHas('success');
        $this->assertFalse(SmsTemplates::isOn('notice'));
        $this->assertTrue(SmsTemplates::isOn('status_approved'));
    }

    public function test_test_sms_needs_a_mobile_number(): void
    {
        Http::fake(['www.iprogsms.com/*' => Http::response(['status' => 200, 'message' => 'Queued'])]);
        $this->turnOn();

        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.sms.test'), ['test_phone' => '12345'])
            ->assertSessionHas('error');
        $this->withSession(self::SYSTEM_ADMIN)
            ->post(route('admin.system.settings.sms.test'), ['test_phone' => '09171234567'])
            ->assertSessionHas('success');
        Http::assertSentCount(1);
    }
}
