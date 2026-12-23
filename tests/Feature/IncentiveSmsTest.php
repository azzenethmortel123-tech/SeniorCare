<?php

namespace Tests\Feature;

use App\Services\IncentiveBatches;
use App\Services\SeniorIncentives;
use App\Services\SystemSettingsService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

/** Opening an incentive batch texts qualified seniors: apply online if they have an account, onsite if not. */
class IncentiveSmsTest extends SeniorIncentivesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        (require database_path('migrations/2027_01_06_000001_create_incentive_application_batches.php'))->up();
        (require database_path('migrations/2027_01_09_000001_add_deadline_reminded_at_to_incentive_application_batches.php'))->up();
        Schema::create('system_activity_logs', function ($table) {
            $table->id();
            $table->unsignedBigInteger('actor_admin_id')->nullable();
            foreach (['actor_name', 'action', 'target_type', 'target_name'] as $column) {
                $table->string($column)->nullable();
            }
            $table->unsignedBigInteger('target_id')->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::table('seniors', function ($table) {
            $table->string('phone')->nullable();
            $table->string('username')->nullable();
            $table->string('password')->nullable();
        });
        Schema::drop('system_settings');
        Schema::create('system_settings', function ($table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
        IncentiveBatches::flush();
        SystemSettingsService::set('sms_api_token', Crypt::encryptString('secret-token'));
        SystemSettingsService::set('sms_enabled', '1');
        Http::fake(['www.iprogsms.com/*' => Http::response(['status' => 200, 'message' => 'Queued', 'message_id' => 'iSms-1'])]);
    }

    private function openBatch(array $overrides = [])
    {
        return $this->withoutMiddleware()->withSession(['role' => 'head_admin', 'admin_id' => 1])
            ->post(route('admin.head.incentive_batches.store'), array_merge([
                'program' => 'provincial', 'title' => 'Provincial 1st batch', 'brackets' => [85], 'deadline' => today()->addDays(10)->toDateString(),
            ], $overrides));
    }

    /** message => list of numbers it was sent to */
    private function sent(): array
    {
        $out = [];
        foreach (Http::recorded() as [$request]) {
            foreach (explode(',', $request['phone_number']) as $phone) {
                $out[$request['message']][] = $phone;
            }
        }

        return $out;
    }

    public function test_opening_a_batch_texts_online_and_offline_seniors_differently(): void
    {
        $this->senior(86, ['phone' => '09171234567', 'username' => 'ana86', 'password' => 'hash']);
        $this->senior(87, ['phone' => '09181234567', 'first_name' => 'Berto']);
        $this->senior(88);                                       // qualified, but no phone number
        $this->senior(70, ['phone' => '09191234567']);           // not in the bracket: no text

        $this->openBatch()->assertSessionHasNoErrors();

        $sent = $this->sent();
        $amount = 'P' . number_format(SeniorIncentives::amount('provincial', 85));
        $this->assertCount(2, $sent);
        $onlineText = collect($sent)->keys()->first(fn ($text) => str_contains($text, 'Mag-apply sa SeniorCare'));
        $offlineText = collect($sent)->keys()->first(fn ($text) => str_contains($text, 'Magpasa ng requirements sa Barangay o OSCA Office'));
        $this->assertSame(['639171234567'], $sent[$onlineText]);
        $this->assertSame(['639181234567'], $sent[$offlineText]);
        $this->assertStringContainsString("({$amount})", $onlineText);
        $this->assertStringContainsString('gumawa ng account', $offlineText);
        $this->assertStringContainsString(today()->addDays(10)->format('M d, Y'), $offlineText);
    }

    public function test_the_generic_notice_is_not_sent_twice_and_the_template_can_be_turned_off(): void
    {
        SystemSettingsService::set('sms_tpl.notice.on', '1');            // "Other notices" turned on by the admin
        SystemSettingsService::set('sms_tpl.incentive_open_offline.on', '0');
        $this->senior(86, ['phone' => '09171234567', 'username' => 'ana86', 'password' => 'hash']);
        $this->senior(87, ['phone' => '09181234567']);

        $this->openBatch()->assertSessionHasNoErrors();

        $sent = $this->sent();
        $this->assertCount(1, $sent, 'Only the "with account" text: no extra notice, offline template off.');
        $this->assertStringContainsString('Mag-apply sa SeniorCare', array_key_first($sent));
    }

    public function test_deadline_reminder_uses_the_matching_text(): void
    {
        $this->senior(86, ['phone' => '09171234567', 'username' => 'ana86', 'password' => 'hash']);
        $this->senior(87, ['phone' => '09181234567']);
        $this->openBatch(['deadline' => today()->addDays(3)->toDateString()]);
        Http::fake(['www.iprogsms.com/*' => Http::response(['status' => 200, 'message' => 'Queued'])]);
        $before = count(Http::recorded());

        $this->assertSame(2, IncentiveBatches::remindDeadlines(), 'Both seniors who have not applied.');

        $texts = Http::recorded()->slice($before)->map(fn ($pair) => $pair[0]['message'])->values()->all();
        $this->assertCount(2, $texts);
        $this->assertTrue(collect($texts)->contains(fn ($t) => str_contains($t, 'Paalala') && str_contains($t, 'Mag-apply na sa SeniorCare')));
        $this->assertTrue(collect($texts)->contains(fn ($t) => str_contains($t, 'Paalala') && str_contains($t, 'Magpasa ng requirements sa Barangay')));
        $this->assertSame(1, DB::table('incentive_application_batches')->whereNotNull('deadline_reminded_at')->count());
    }
}
