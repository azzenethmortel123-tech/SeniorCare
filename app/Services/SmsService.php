<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Text messages to seniors through IPROG SMS (https://www.iprogsms.com/api/v1/documentation).
 *
 * The System Admin turns SMS on and saves the API token in System Settings → SMS. The wording of each
 * message is in SmsTemplates. A failed SMS is only logged and never stops the action that sent it.
 * The last results are kept in system_settings ("sms_recent_log") so the admin can see what happened.
 */
class SmsService
{
    public const API = 'https://www.iprogsms.com/api/v1';

    /** Results kept on the SMS settings page. */
    private const LOG_SIZE = 30;

    public static function enabled(): bool
    {
        return SystemSettingsService::get('sms_enabled', '0') === '1' && self::token() !== '';
    }

    public static function token(): string
    {
        $saved = (string) SystemSettingsService::get('sms_api_token', '');
        if ($saved === '') {
            return '';
        }

        try {
            return Crypt::decryptString($saved);
        } catch (\Throwable) {
            return '';
        }
    }

    public static function provider(): int
    {
        return max(0, min(2, (int) SystemSettingsService::get('sms_provider', '0')));
    }

    /**
     * A Philippine mobile number as 639XXXXXXXXX, or null when it is not a mobile number.
     * Accepts 09XXXXXXXXX, 9XXXXXXXXX, 639XXXXXXXXX and +639XXXXXXXXX, with or without spaces and dashes.
     */
    public static function normalize(?string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);
        if (preg_match('/^09\d{9}$/', $digits)) {
            return '63' . substr($digits, 1);
        }
        if (preg_match('/^9\d{9}$/', $digits)) {
            return '63' . $digits;
        }

        return preg_match('/^639\d{9}$/', $digits) ? $digits : null;
    }

    /** Sends the message of one template to a senior, when SMS and that template are on. */
    public static function toSenior(?object $senior, string $key, array $values = []): bool
    {
        if (!$senior || !self::enabled() || !SmsTemplates::isOn($key)) {
            return false;
        }
        $phone = self::normalize($senior->phone ?? null);
        if (!$phone) {
            return false;
        }

        $values = ['name' => (string) ($senior->first_name ?? '')] + $values;

        return self::send($phone, SmsTemplates::text($key, $values), $key);
    }

    /** One message to many seniors (announcements and other notices), sent in groups. */
    public static function toSeniors(iterable $seniors, string $key, array $values = []): int
    {
        if (!self::enabled() || !SmsTemplates::isOn($key)) {
            return 0;
        }

        $sent = 0;
        // Each senior's own name can be in the message, so numbers are grouped by the finished text.
        $groups = [];
        foreach ($seniors as $senior) {
            $phone = self::normalize($senior->phone ?? null);
            if ($phone) {
                $text = SmsTemplates::text($key, ['name' => (string) ($senior->first_name ?? '')] + $values);
                $groups[$text][$phone] = true;
            }
        }
        foreach ($groups as $text => $phones) {
            foreach (array_chunk(array_keys($phones), 100) as $chunk) {
                if (self::send(implode(',', $chunk), $text, $key, count($chunk) > 1)) {
                    $sent += count($chunk);
                }
            }
        }

        return $sent;
    }

    /** Sends one text. $phone may be several numbers separated by commas when $bulk is true. */
    public static function send(string $phone, string $message, string $key = 'test', bool $bulk = false): bool
    {
        $message = trim($message);
        if ($message === '' || self::token() === '') {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(10)->acceptJson()->post(
                self::API . ($bulk ? '/sms_messages/send_bulk' : '/sms_messages'),
                [
                    'api_token' => self::token(),
                    'phone_number' => $phone,
                    'message' => $message,
                    'sms_provider' => self::provider(),
                ]
            );
            $body = $response->json() ?? [];
            $ok = $response->successful() && (int) ($body['status'] ?? 0) === 200;
            self::remember($key, $phone, $ok, $ok ? 'Queued' : (string) ($body['message'] ?? ('HTTP ' . $response->status())));

            return $ok;
        } catch (\Throwable $exception) {
            Log::warning('SMS could not be sent: ' . $exception->getMessage());
            self::remember($key, $phone, false, 'Could not reach IPROG SMS.');

            return false;
        }
    }

    /** Remaining credits of the IPROG account, or null when they cannot be read. */
    public static function credits(): ?float
    {
        if (self::token() === '') {
            return null;
        }

        try {
            $response = Http::timeout(8)->acceptJson()->get(self::API . '/account/sms_credits', ['api_token' => self::token()]);
            $balance = $response->json('data.load_balance');

            return $response->successful() && is_numeric($balance) ? (float) $balance : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @return list<array{at: string, key: string, to: string, ok: bool, note: string}> newest first */
    public static function recent(): array
    {
        $log = json_decode((string) SystemSettingsService::get('sms_recent_log', '[]'), true);

        return is_array($log) ? $log : [];
    }

    private static function remember(string $key, string $phone, bool $ok, string $note): void
    {
        // Only the last digits are kept, so the log does not become a phone list.
        $to = collect(explode(',', $phone))->map(fn ($number) => '…' . substr($number, -4))->implode(', ');
        $log = self::recent();
        array_unshift($log, ['at' => now()->toDateTimeString(), 'key' => $key, 'to' => mb_strimwidth($to, 0, 120, '…'), 'ok' => $ok, 'note' => mb_strimwidth($note, 0, 160, '…')]);
        SystemSettingsService::set('sms_recent_log', json_encode(array_slice($log, 0, self::LOG_SIZE)));
    }
}
