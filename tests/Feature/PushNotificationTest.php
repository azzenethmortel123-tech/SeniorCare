<?php

namespace Tests\Feature;

use App\Models\Notification;
use App\Services\WebPush;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('notifications', function (Blueprint $t) {
            $t->id();
            $t->string('recipient_type');
            $t->string('recipient_role')->nullable();
            $t->unsignedBigInteger('recipient_id')->nullable();
            $t->unsignedBigInteger('recipient_barangay_id')->nullable();
            $t->string('type')->nullable();
            $t->string('title')->nullable();
            $t->text('message')->nullable();
            $t->text('link')->nullable();
            $t->boolean('is_read')->default(false);
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('system_settings', function (Blueprint $t) {
            $t->id();
            $t->string('setting_key', 100)->unique();
            $t->text('setting_value')->nullable();
            $t->timestamp('updated_at')->nullable();
        });
        Schema::create('barangay_admin_accounts', function (Blueprint $t) {
            $t->increments('id');
            $t->unsignedBigInteger('barangay_id');
            $t->string('username');
            $t->string('status')->default('Active');
            $t->timestamp('archived_at')->nullable();
        });
        (require database_path('migrations/2026_12_28_000001_create_push_subscriptions_table.php'))->up();
        DB::table('barangay_admin_accounts')->insert(['id' => 5, 'barangay_id' => 8, 'username' => 'pob']);
        WebPush::fake();
    }

    protected function tearDown(): void
    {
        WebPush::fake(false);
        parent::tearDown();
    }

    private function subscribe(array $session, string $endpoint): void
    {
        $this->withSession($session)->postJson(route('push.subscribe'), ['endpoint' => $endpoint])->assertOk();
        $this->flushSession();
    }

    public function test_each_notice_wakes_only_the_devices_of_who_may_see_it(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $this->subscribe(['senior_id' => 7], 'https://push.example/senior7');
        $this->subscribe(['senior_id' => 9], 'https://push.example/senior9');
        $this->subscribe(['admin_id' => 1, 'role' => 'head_admin', 'account_source' => 'admins'], 'https://push.example/head');
        $this->subscribe(['admin_id' => 2, 'role' => 'encoder', 'account_source' => 'admins'], 'https://push.example/encoder');
        $this->subscribe(['admin_id' => 5, 'role' => 'barangay_admin', 'account_source' => 'barangay_admin'], 'https://push.example/brgy8');
        $this->assertSame(5, DB::table('push_subscriptions')->count());
        $this->assertSame(8, (int) DB::table('push_subscriptions')->where('owner_type', 'barangay_admin')->value('barangay_id'));

        // Nobody signed in: not saved.
        $this->postJson(route('push.subscribe'), ['endpoint' => 'https://push.example/anon'])->assertForbidden();

        $endpoints = function (callable $send) {
            WebPush::fake();
            $send();

            return collect(WebPush::sent())->pluck('endpoint')->sort()->values()->all();
        };

        $this->assertSame(['https://push.example/senior7'], $endpoints(fn () => Notification::notifySenior(7, 'status_update', 'Approved', 'Your application was approved.', null, false)));
        $this->assertSame(['https://push.example/head'], $endpoints(fn () => Notification::notifyAdminsForRole('head_admin', 'new_application', 'New', 'x')));
        $this->assertSame(['https://push.example/senior7', 'https://push.example/senior9'], $endpoints(fn () => Notification::notifySeniors([7, 9, 11], 'announcement', 'Ann', 'y')));
        $this->assertSame(['https://push.example/brgy8'], $endpoints(fn () => Notification::create([
            'recipient_type' => 'admin', 'recipient_role' => 'barangay_admin', 'recipient_barangay_id' => 8, 'title' => 'Brgy', 'is_read' => false, 'created_at' => now(),
        ])));
        $this->assertSame([], $endpoints(fn () => Notification::create([
            'recipient_type' => 'admin', 'recipient_role' => 'barangay_admin', 'recipient_barangay_id' => 12, 'title' => 'Other brgy', 'is_read' => false, 'created_at' => now(),
        ])));

        // Turning it off on a device removes it.
        $this->postJson(route('push.unsubscribe'), ['endpoint' => 'https://push.example/senior9'])->assertOk();
        $this->assertSame(4, DB::table('push_subscriptions')->count());
    }

    public function test_the_phone_reads_the_newest_unread_notice_of_its_own_account(): void
    {
        DB::table('notifications')->insert([
            ['recipient_type' => 'senior', 'recipient_id' => 7, 'title' => 'Old', 'message' => 'old', 'link' => null, 'is_read' => 0, 'created_at' => now()->subHour()],
            ['recipient_type' => 'senior', 'recipient_id' => 7, 'title' => 'Ready for pickup', 'message' => 'Kunin na sa OSCA.', 'link' => '/senior/my-applications', 'is_read' => 0, 'created_at' => now()],
            ['recipient_type' => 'senior', 'recipient_id' => 9, 'title' => 'Not yours', 'message' => 'secret', 'link' => null, 'is_read' => 0, 'created_at' => now()],
        ]);

        $this->withSession(['senior_id' => 7])->getJson(route('push.latest'))
            ->assertOk()->assertJson(['title' => 'Ready for pickup', 'body' => 'Kunin na sa OSCA.', 'url' => url('/senior/my-applications')]);
        $this->flushSession();

        // Signed out: only a general notice, nothing about any senior.
        $this->getJson(route('push.latest'))->assertOk()->assertJson(['title' => 'OSCA SeniorCare'])->assertDontSee('secret');
    }

    public function test_vapid_token_is_a_valid_es256_signature(): void
    {
        $keys = WebPush::keys();
        $this->assertSame(87, strlen($keys['public']));
        $this->assertSame($keys, WebPush::keys(), 'keys are made once');

        $jwt = WebPush::jwt('https://fcm.googleapis.com', $keys['private']);
        [$header, $claims, $signature] = explode('.', $jwt);
        $raw = base64_decode(strtr($signature, '-_', '+/'));
        $this->assertSame(64, strlen($raw));
        $this->assertSame('https://fcm.googleapis.com', json_decode(base64_decode(strtr($claims, '-_', '+/')), true)['aud']);

        // Back to DER and check it with the public key.
        $int = fn (string $n) => "\x02" . chr(strlen($n = (ord(ltrim($n, "\0")[0] ?? "\0") > 0x7f ? "\0" : '') . ltrim($n, "\0"))) . $n;
        $body = $int(substr($raw, 0, 32)) . $int(substr($raw, 32));
        $der = "\x30" . chr(strlen($body)) . $body;
        $public = openssl_pkey_get_details(openssl_pkey_get_private($keys['private']))['key'];
        $this->assertSame(1, openssl_verify($header . '.' . $claims, $der, $public, OPENSSL_ALGO_SHA256));
    }
}
