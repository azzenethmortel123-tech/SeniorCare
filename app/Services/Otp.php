<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * One-time codes (OTP): 6 digits, sent by email or SMS, valid for 10 minutes, 5 tries each.
 * A new code can be asked for after a minute, up to 5 times an hour. Only a hash of the code is kept.
 *
 * Used for: admin sign-in (System Admin and OSCA Head), forgot password, a new phone or email on the
 * senior profile, and the contact details given when registering. Each one can be turned off in
 * System Settings > Security, except forgot password, which always needs a code.
 */
class Otp
{
    public const TTL_MINUTES = 10;
    public const MAX_ATTEMPTS = 5;
    public const RESEND_SECONDS = 60;
    public const MAX_SENDS_PER_HOUR = 5;

    /** What the code is for, as told in the email and the SMS. */
    public const PURPOSES = [
        'admin_login' => 'pag-sign in sa admin portal',
        'password_reset' => 'pagpalit ng password',
        'contact_change' => 'pag-verify ng bagong contact details',
        'registration' => 'pag-verify ng contact details sa registration',
    ];

    /** Settings that turn a use of the code on or off (forgot password always uses it). */
    public const SETTINGS = [
        'admin_login' => 'security_otp_admin_login',
        'contact_change' => 'security_otp_contact_change',
        'registration' => 'security_otp_registration',
    ];

    /** Admin roles that confirm their sign-in with a code. */
    public const ADMIN_ROLES = ['system_admin', 'head_admin'];

    public static function ready(): bool
    {
        return Schema::hasTable('otp_codes');
    }

    public static function enabled(string $purpose): bool
    {
        if (!self::ready()) {
            return false;
        }
        $setting = self::SETTINGS[$purpose] ?? null;

        return $setting === null || SystemSettingsService::get($setting, '1') === '1';
    }

    /** Emails are really sent (not only written to the log). */
    public static function emailAvailable(): bool
    {
        return !in_array(config('mail.default'), ['log', null, ''], true);
    }

    public static function smsAvailable(): bool
    {
        return SmsService::enabled() && SmsTemplates::isOn('otp_code');
    }

    /**
     * Sends a new code. Returns ['ok' => bool, 'message' => string, 'wait' => seconds before another code].
     */
    public static function send(string $purpose, string $subject, string $channel, string $destination, string $name = ''): array
    {
        $destination = trim($destination);
        if ($channel === 'sms') {
            $destination = (string) SmsService::normalize($destination);
        }
        if (!self::ready() || $destination === '' || !in_array($channel, ['email', 'sms'], true)
            || ($channel === 'email' && !self::emailAvailable()) || ($channel === 'sms' && !self::smsAvailable())) {
            return ['ok' => false, 'message' => 'Hindi maipadala ang code sa ngayon. Makipag-ugnayan sa OSCA office.', 'wait' => 0];
        }

        $recent = DB::table('otp_codes')->where('purpose', $purpose)->where('subject', $subject)
            ->where('created_at', '>=', now()->subHour());
        $last = (clone $recent)->orderByDesc('id')->first();
        if ($last && now()->diffInSeconds($last->created_at, true) < self::RESEND_SECONDS) {
            $wait = self::RESEND_SECONDS - (int) now()->diffInSeconds($last->created_at, true);

            return ['ok' => false, 'message' => "Maghintay ng {$wait} segundo bago humingi ng bagong code.", 'wait' => $wait];
        }
        if ($recent->count() >= self::MAX_SENDS_PER_HOUR) {
            return ['ok' => false, 'message' => 'Naabot na ang limit ng code ngayong oras. Subukan muli mamaya.', 'wait' => 0];
        }

        if (random_int(1, 50) === 1) {
            self::prune();
        }
        // Only the newest code of this purpose works.
        DB::table('otp_codes')->where('purpose', $purpose)->where('subject', $subject)->where('channel', $channel)
            ->whereNull('consumed_at')->update(['consumed_at' => now(), 'updated_at' => now()]);

        $code = (string) random_int(100000, 999999);
        $id = DB::table('otp_codes')->insertGetId([
            'purpose' => $purpose,
            'subject' => $subject,
            'channel' => $channel,
            'destination' => $destination,
            'code_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'ip' => request()?->ip(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $what = self::PURPOSES[$purpose] ?? 'pag-verify';
        try {
            if ($channel === 'email') {
                Mail::to($destination)->send(new OtpCodeMail($code, $what, $name));
            }
            $sent = $channel === 'email'
                || SmsService::send($destination, SmsTemplates::text('otp_code', ['name' => $name, 'code' => $code, 'purpose' => $what]), 'otp_code');
        } catch (\Throwable $exception) {
            Log::warning("OTP ({$purpose}) could not be sent by {$channel}: " . $exception->getMessage());
            $sent = false;
        }
        if (!$sent) {
            DB::table('otp_codes')->where('id', $id)->delete();

            return ['ok' => false, 'message' => 'Hindi naipadala ang code. Subukan muli o makipag-ugnayan sa OSCA office.', 'wait' => 0];
        }

        return [
            'ok' => true,
            'message' => 'Naipadala ang 6-digit na code sa ' . self::mask($channel, $destination) . '. May bisa ito nang ' . self::TTL_MINUTES . ' minuto.',
            'wait' => self::RESEND_SECONDS,
        ];
    }

    /**
     * Checks a code. Returns ['ok' => bool, 'message' => string, 'row' => the code row, 'locked' => too many tries].
     * $destination: the code must have been sent there (the contact typed on a form).
     */
    public static function verify(string $purpose, string $subject, ?string $code, ?string $channel = null, ?string $destination = null, bool $consume = true): array
    {
        $fail = fn (string $message, bool $locked = false) => ['ok' => false, 'message' => $message, 'row' => null, 'locked' => $locked];
        if (!self::ready()) {
            return $fail('Hindi available ang verification code sa ngayon.');
        }
        $query = DB::table('otp_codes')->where('purpose', $purpose)->where('subject', $subject)->whereNull('consumed_at');
        if ($channel) {
            $query->where('channel', $channel);
        }
        if ($destination !== null) {
            $query->where('destination', $channel === 'sms' ? (string) SmsService::normalize($destination) : trim($destination));
        }
        $row = $query->orderByDesc('id')->first();

        if (!$row) {
            return $fail('Humingi muna ng verification code.');
        }
        if (now()->greaterThan($row->expires_at)) {
            return $fail('Expired na ang code. Humingi ng bago.');
        }
        if ((int) $row->attempts >= self::MAX_ATTEMPTS) {
            return $fail('Sobra na ang maling subok. Humingi ng bagong code.', true);
        }
        $code = preg_replace('/\D+/', '', (string) $code);
        if (strlen($code) !== 6 || !Hash::check($code, $row->code_hash)) {
            $attempts = (int) $row->attempts + 1;
            DB::table('otp_codes')->where('id', $row->id)->update(['attempts' => $attempts, 'updated_at' => now()]);
            $left = self::MAX_ATTEMPTS - $attempts;

            return $left > 0
                ? $fail("Mali ang code. {$left} subok pa ang natitira.")
                : $fail('Sobra na ang maling subok. Humingi ng bagong code.', true);
        }
        if ($consume) {
            self::consume($row->id);
        }

        return ['ok' => true, 'message' => '', 'row' => $row, 'locked' => false];
    }

    public static function consume(int $id): void
    {
        DB::table('otp_codes')->where('id', $id)->update(['consumed_at' => now(), 'updated_at' => now()]);
    }

    /** ju***@gmail.com, 0917 *** 4567 */
    public static function mask(string $channel, string $destination): string
    {
        if ($channel === 'email') {
            [$user, $domain] = array_pad(explode('@', $destination, 2), 2, '');

            return mb_substr($user, 0, 2) . str_repeat('*', max(3, mb_strlen($user) - 2)) . '@' . $domain;
        }
        $digits = preg_replace('/\D+/', '', $destination);
        $local = str_starts_with($digits, '63') ? '0' . substr($digits, 2) : $digits;

        return substr($local, 0, 4) . ' *** ' . substr($local, -4);
    }

    /** Old codes are removed after a day. */
    public static function prune(): int
    {
        return self::ready() ? DB::table('otp_codes')->where('created_at', '<', now()->subDay())->delete() : 0;
    }
}
