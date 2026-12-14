<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Push notifications (Web Push with VAPID), using only PHP's own openssl and curl.
 *
 * The push itself carries no data: the phone wakes up, asks /push/latest with its own signed-in
 * session, and shows that notice. No senior details pass through Google / Apple / Mozilla.
 * The VAPID keys are made once and kept in system_settings.
 */
class WebPush
{
    /** @var array<int, array>|null Captured sends while testing (WebPush::fake()). */
    private static ?array $fake = null;

    /** @var array<int, array> What each push service answered in the last sendNow() (for push:test). */
    public static array $lastResults = [];

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('push_subscriptions');
        } catch (Throwable) {
            return false;
        }
    }

    /** Tests: capture pushes instead of sending them (fake(false) turns it off again). */
    public static function fake(bool $on = true): void
    {
        self::$fake = $on ? [] : null;
    }

    public static function sent(): array
    {
        return self::$fake ?? [];
    }

    /** The public key the browser needs to subscribe (base64url, uncompressed P-256 point). */
    public static function publicKey(): ?string
    {
        return self::keys()['public'] ?? null;
    }

    /** ['public' => base64url, 'private' => PEM], made the first time. */
    public static function keys(): array
    {
        $public = SystemSettingsService::get('webpush_public_key');
        $private = SystemSettingsService::get('webpush_private_key');
        if ($public && $private) {
            return ['public' => $public, 'private' => $private];
        }
        // Only one request may make the keys (two pages opened at once would otherwise make two pairs).
        try {
            $lock = \Illuminate\Support\Facades\Cache::lock('webpush-keys', 15);
            if (!$lock->block(10)) {
                return [];
            }
        } catch (Throwable) {
            return self::makeKeys(); // no lock available: make them anyway
        }
        try {
            \Illuminate\Support\Facades\Cache::forget('system_setting:webpush_public_key');
            \Illuminate\Support\Facades\Cache::forget('system_setting:webpush_private_key');
            $public = SystemSettingsService::get('webpush_public_key');
            $private = SystemSettingsService::get('webpush_private_key');

            return $public && $private ? ['public' => $public, 'private' => $private] : self::makeKeys();
        } finally {
            $lock->release();
        }
    }

    private static function makeKeys(): array
    {
        $options = ['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC];
        $key = openssl_pkey_new($options);
        if (!$key) {
            // Some PHP builds (Windows) have no openssl.cnf of their own: a tiny one is enough.
            $config = storage_path('app/openssl-webpush.cnf');
            if (!is_file($config)) {
                file_put_contents($config, "[req]\ndefault_bits = 2048\ndistinguished_name = dn\n[dn]\n");
            }
            $options['config'] = $config;
            $key = openssl_pkey_new($options);
        }
        if (!$key || !openssl_pkey_export($key, $pem, null, $options)) {
            return [];
        }
        $details = openssl_pkey_get_details($key);
        $point = "\x04" . str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT) . str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
        $public = self::b64($point);
        SystemSettingsService::set('webpush_private_key', $pem);
        SystemSettingsService::set('webpush_public_key', $public);

        return ['public' => $public, 'private' => $pem];
    }

    /** Saves (or moves to this account) a browser subscription. */
    public static function subscribe(string $ownerType, int $ownerId, ?string $role, ?int $barangayId, string $endpoint, ?string $userAgent): void
    {
        DB::table('push_subscriptions')->updateOrInsert(
            ['endpoint_hash' => hash('sha256', $endpoint)],
            [
                'endpoint' => $endpoint,
                'owner_type' => $ownerType,
                'owner_id' => $ownerId,
                'role' => $role,
                'barangay_id' => $barangayId,
                'user_agent' => $userAgent ? mb_substr($userAgent, 0, 255) : null,
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }

    public static function unsubscribe(string $endpoint): void
    {
        DB::table('push_subscriptions')->where('endpoint_hash', hash('sha256', $endpoint))->delete();
    }

    /** Called for every new notification row: wakes the phones of whoever may see it. */
    public static function forNotification(array $row): void
    {
        if (!self::ready() || !empty($row['is_read'])) {
            return;
        }
        $subs = DB::table('push_subscriptions');
        if (($row['recipient_type'] ?? null) === 'senior') {
            if (empty($row['recipient_id'])) {
                return;
            }
            $subs->where('owner_type', 'senior')->where('owner_id', (int) $row['recipient_id']);
        } else {
            $role = $row['recipient_role'] ?? null;
            $barangayId = $row['recipient_barangay_id'] ?? null;
            $subs->whereIn('owner_type', ['admin', 'barangay_admin'])
                ->when($role, fn ($q) => $q->where('role', $role))
                ->when($barangayId, fn ($q) => $q->where(fn ($w) => $w->where('owner_type', '!=', 'barangay_admin')->orWhere('barangay_id', (int) $barangayId)));
        }
        self::queue($subs->get());
    }

    /** Many seniors at once (an announcement). */
    public static function forSeniors(iterable $seniorIds): void
    {
        $ids = collect($seniorIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty() || !self::ready()) {
            return;
        }
        foreach ($ids->chunk(500) as $chunk) {
            self::queue(DB::table('push_subscriptions')->where('owner_type', 'senior')->whereIn('owner_id', $chunk->all())->get());
        }
    }

    /** Sent after the page has answered, so nobody waits for the push services. */
    private static function queue(Collection $subscriptions): void
    {
        if ($subscriptions->isEmpty()) {
            return;
        }
        if (self::$fake !== null) {
            foreach ($subscriptions as $subscription) {
                self::$fake[] = (array) $subscription;
            }

            return;
        }
        $ids = $subscriptions->pluck('id')->all();
        app()->terminating(function () use ($ids) {
            try {
                self::sendNow(DB::table('push_subscriptions')->whereIn('id', $ids)->get());
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }

    /** One empty push per device. Devices the push service no longer knows are removed. */
    public static function sendNow(Collection $subscriptions): int
    {
        $keys = self::keys();
        if (!$keys || !function_exists('curl_init')) {
            return 0;
        }
        $sent = 0;
        $jwtByAudience = [];
        self::$lastResults = [];
        foreach ($subscriptions as $subscription) {
            $parts = parse_url($subscription->endpoint);
            if (($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
                continue;
            }
            $audience = 'https://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
            $jwt = $jwtByAudience[$audience] ??= self::jwt($audience, $keys['private']);
            if (!$jwt) {
                continue;
            }
            $curl = curl_init($subscription->endpoint);
            curl_setopt_array($curl, [
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => '',
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 8,
                CURLOPT_HTTPHEADER => [
                    'Authorization: vapid t=' . $jwt . ', k=' . $keys['public'],
                    'TTL: 86400',
                    'Urgency: normal',
                    'Content-Length: 0',
                ],
            ]);
            $answer = curl_exec($curl);
            $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
            $error = curl_error($curl);
            curl_close($curl);
            self::$lastResults[] = [
                'id' => $subscription->id,
                'owner' => $subscription->owner_type . ' #' . $subscription->owner_id,
                'service' => $parts['host'],
                'status' => $status,
                'answer' => mb_substr(trim($error !== '' ? $error : (string) $answer), 0, 200),
            ];
            if (in_array($status, [404, 410], true)) {
                DB::table('push_subscriptions')->where('id', $subscription->id)->delete();
            } elseif ($status >= 200 && $status < 300) {
                DB::table('push_subscriptions')->where('id', $subscription->id)->update(['last_sent_at' => now()]);
                $sent++;
            }
        }

        return $sent;
    }

    /** VAPID token (ES256) for one push service. */
    public static function jwt(string $audience, string $privatePem): ?string
    {
        $header = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64(json_encode(['aud' => $audience, 'exp' => time() + 12 * 3600, 'sub' => self::subject()]));
        $data = $header . '.' . $claims;
        if (!openssl_sign($data, $der, $privatePem, OPENSSL_ALGO_SHA256)) {
            return null;
        }
        $raw = self::derToRaw($der);

        return $raw ? $data . '.' . self::b64($raw) : null;
    }

    /** Who to contact about these pushes: the site address (https) or a no-reply address. */
    private static function subject(): string
    {
        $url = (string) config('app.url');

        return str_starts_with($url, 'https://') ? rtrim($url, '/') : 'mailto:no-reply@' . (parse_url($url, PHP_URL_HOST) ?: 'localhost');
    }

    /** openssl gives an ASN.1 signature; JWT needs the two 32-byte numbers side by side. */
    private static function derToRaw(string $der): ?string
    {
        $offset = 2 + (ord($der[1]) & 0x80 ? (ord($der[1]) & 0x7f) : 0);
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            if (ord($der[$offset] ?? "\0") !== 0x02) {
                return null;
            }
            $length = ord($der[$offset + 1]);
            $number = ltrim(substr($der, $offset + 2, $length), "\0");
            $out .= str_pad($number, 32, "\0", STR_PAD_LEFT);
            $offset += 2 + $length;
        }

        return strlen($out) === 64 ? $out : null;
    }

    private static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
