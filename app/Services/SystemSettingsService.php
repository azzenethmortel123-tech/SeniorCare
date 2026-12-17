<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class SystemSettingsService
{
    /**
     * Default values used when no database record has been created yet.
     */
    public const DEFAULTS = [
        'site_name' => 'OSCA SeniorCare',
        // Link at the end of every message to seniors; System Admin can change it. Empty = this site's own address.
        'public_site_url' => '',
        'maintenance_mode' => '0',
        // OSCA office details shown on the public pages (landing footer, help).
        'office_address' => 'OSCA Office, Municipal Hall, Poblacion, Bansud, Oriental Mindoro',
        'office_hours' => 'Monday to Friday, 8:00 AM – 5:00 PM',
        'office_phone' => '',
        'office_email' => '',
        // Vision and Mission on the landing page; the section stays hidden until the System Admin fills them in.
        'office_vision' => '',
        'office_mission' => '',
        // Photo behind the home page hero (storage/app/public path); empty = the built-in office photo.
        'landing_hero_image' => '',
        'maintenance_message' => 'Ang sistema ay pansamantalang hindi magagamit dahil sa maintenance. Bumalik po mamaya.',
        'smtp_enabled' => '0',
        'smtp_host' => '',
        'smtp_port' => '587',
        'smtp_encryption' => 'tls',
        'smtp_username' => '',
        'smtp_password' => '',
        'smtp_from_address' => '',
        'smtp_from_name' => 'OSCA SeniorCare',
        'notifications_email_enabled' => '1',
        'notifications_sms_enabled' => '1',
        'notifications_in_app_enabled' => '1',
        'security_lockout_attempts' => '3',
        'security_lockout_hours' => '24',
        'security_form_lock_attempts' => '1',
        'security_form_lock_seconds' => '300',
        'security_otp_admin_login' => '1',
        'security_otp_contact_change' => '1',
        'security_otp_registration' => '1',
    ];

    /** The site link for messages, always with https:// in front. */
    public static function siteUrl(): string
    {
        $url = trim((string) self::get('public_site_url'));
        // The old free host is no longer used; a link still saved to it means "not set".
        if ($url === '' || preg_match('#^(https?://)?seniorcare\.freepage\.cc/?$#i', $url)) {
            $url = url('/');
        }

        return preg_match('#^https?://#i', $url) ? rtrim($url, '/') : 'https://' . rtrim($url, '/');
    }

    /** The home page hero photo: the one the System Admin uploaded, else the built-in OSCA office photo. */
    public static function landingHeroUrl(): string
    {
        // Same-origin path, so the photo also loads behind a tunnel or another host name.
        $path = trim((string) self::get('landing_hero_image'));
        if ($path !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($path)) {
            return parse_url(asset('storage/' . $path), PHP_URL_PATH) . '?v=' . substr(md5($path), 0, 8);
        }

        return parse_url(asset('assets/img/osca_office.jpg'), PHP_URL_PATH);
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $default = $default ?? (self::DEFAULTS[$key] ?? null);

        if (!Schema::hasTable('system_settings')) {
            return $default;
        }

        return Cache::remember("system_setting:{$key}", 60, function () use ($key, $default) {
            $row = \App\Models\SystemSetting::where('setting_key', $key)->first();
            return $row ? $row->setting_value : $default;
        });
    }

    public static function set(string $key, ?string $value): void
    {
        if (!Schema::hasTable('system_settings')) {
            return;
        }

        \App\Models\SystemSetting::updateOrCreate(
            ['setting_key' => $key],
            ['setting_value' => $value, 'updated_at' => now()]
        );

        Cache::forget("system_setting:{$key}");
    }

    public static function isMaintenanceMode(): bool
    {
        return self::get('maintenance_mode', '0') === '1';
    }

    public static function maintenanceMessage(): string
    {
        return self::get('maintenance_message', self::DEFAULTS['maintenance_message']);
    }

    public static function smtpPassword(): ?string
    {
        $encrypted = self::get('smtp_password');
        if (!$encrypted) {
            return null;
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (Throwable) {
            return null;
        }
    }

    public static function applyMailConfig(): void
    {
        $enabled = self::get('smtp_enabled', '0') === '1';
        $encryption = self::get('smtp_encryption', 'tls');

        config([
            'mail.default' => $enabled ? 'smtp' : config('mail.default_fallback', 'log'),
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.host' => self::get('smtp_host', ''),
            'mail.mailers.smtp.port' => (int) self::get('smtp_port', '587'),
            'mail.mailers.smtp.username' => self::get('smtp_username', ''),
            'mail.mailers.smtp.password' => self::smtpPassword(),
            'mail.from.address' => self::get('smtp_from_address', config('mail.from.address')) ?: config('mail.from.address'),
            'mail.from.name' => self::get('smtp_from_name', config('mail.from.name')) ?: config('mail.from.name'),
        ]);

        Mail::purge('smtp');
    }
}
