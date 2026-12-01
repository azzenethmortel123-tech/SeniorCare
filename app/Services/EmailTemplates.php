<?php

namespace App\Services;

use Illuminate\Support\HtmlString;

/**
 * Editable wording of the emails sent to seniors.
 *
 * The System Admin can change the subject, heading and message of each email (System Settings → Email
 * Templates). Saved text is kept in system_settings as "email_tpl.{key}.{field}"; anything not saved
 * falls back to the defaults below. Fixed parts (requirement lists, status tables, codes, reasons)
 * are still added by the email views themselves.
 *
 * Placeholders such as {name} are replaced when the email is sent. In the message, a blank line starts
 * a new paragraph.
 */
class EmailTemplates
{
    public const FIELDS = ['subject', 'heading', 'body', 'after'];

    /** Shared footer under every email. */
    public const FOOTER_KEY = 'footer';

    /** A printed letter, not an email: it has no email preview. */
    public const HEALTH_LETTER_KEY = 'health_letter';

    public const DEFAULTS = [
        'registration_welcome' => [
            'label' => 'Registration received',
            'when' => 'Sent right after a senior registers.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Matagumpay ang Iyong Registration',
            'heading' => 'Natanggap ang iyong registration',
            'body' => "Magandang araw, {name}. Natanggap ng OSCA ang iyong registration. Susuriin ito ng iyong Barangay, at aabisuhan ka kung kailan ang interview. Huwag munang pumunta hangga't wala pang schedule.\n\nSa interview, dalhin ang isang orihinal na valid ID na may petsa ng kapanganakan, hal. National ID, Passport, Driver's License, UMID/SSS/GSIS, Voter's ID, Postal ID, PRC ID, o NBI/Police Clearance.",
        ],
        'status_interview' => [
            'label' => 'Registration: for interview',
            'when' => 'Sent when the Barangay moves a registration to Interview.',
            'placeholders' => ['name'],
            'subject' => 'Welcome sa SeniorCare OSCA-Bansud - Interview Schedule',
            'heading' => 'Handa na ang iyong interview',
            'body' => "Magandang araw, {name}. Na-review na ang iyong registration. Pumunta sa iyong Barangay o sa OSCA office para sa interview.\n\nDalhin: orihinal at kopya ng valid ID, birth certificate (o katumbas), Barangay certificate of residency, at OSCA ID kung mayroon na.",
        ],
        'status_approved' => [
            'label' => 'Registration: approved',
            'when' => 'Sent when a registration is approved.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Update sa Application',
            'heading' => 'Naaprubahan ang iyong registration',
            'body' => 'Magandang araw, {name}. Binabati ka namin! Naaprubahan na ang iyong registration. Ihahanda na ng OSCA ang iyong ID.',
        ],
        'status_returned' => [
            'label' => 'Registration: returned for correction',
            'when' => 'Sent when the Barangay returns a pending registration because something is missing or wrong. The reason is added below the message automatically.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Ibinalik ang Iyong Registration',
            'heading' => 'May kailangang ayusin sa iyong registration',
            'body' => "Magandang araw, {name}. Ibinalik ng iyong Barangay ang iyong registration dahil may kulang o mali.\n\nAyusin ito at bumalik sa iyong Barangay dala ang tamang dokumento para maipasa muli.",
        ],
        'status_rejected' => [
            'label' => 'Registration: rejected',
            'when' => 'Sent when a registration is not approved after the interview. The reason is added below the message automatically.',
            'placeholders' => ['name', 'status'],
            'subject' => 'OSCA SeniorCare - Update sa Application',
            'heading' => 'Hindi naaprubahan ang iyong registration',
            'body' => "Magandang araw, {name}. Hindi naaprubahan ang iyong registration matapos ang interview.\n\nKung may tanong o nais mong humiling na mag-apply muli, makipag-ugnayan sa iyong Barangay o sa OSCA office.",
        ],
        'service_update' => [
            'label' => 'Service application update',
            'when' => 'Sent when a service application is submitted or changes status. The service, status and requirements are added automatically.',
            'placeholders' => ['name', 'service', 'status'],
            'subject' => 'OSCA SeniorCare - Update sa Service Application',
            'heading' => 'Update sa iyong application',
        ],
        'temporary_password' => [
            'label' => 'Temporary password',
            'when' => 'Sent when a senior uses "Forgot password". The temporary password is shown between the two messages.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Temporary Password',
            'heading' => 'Temporary Password',
            'body' => "Magandang araw, {name}.\n\nMay nag-request ng bagong password para sa iyong Senior Citizen Portal account.",
            'after' => "Gamitin ito sa pag-login. Pagkatapos makapasok, pumunta sa Account Settings at palitan ito agad para sa seguridad ng iyong account.\n\nKung hindi ikaw ang nag-request nito, makipag-ugnayan sa OSCA office.",
        ],
        'claim_code' => [
            'label' => 'Account verification code',
            'when' => 'Sent when a senior with an OSCA ID record creates an online account. The code is shown between the two messages.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Verification Code',
            'heading' => 'Verification Code',
            'body' => "Magandang araw, {name}.\n\nMay humiling na gumawa ng Senior Citizen Portal account gamit ang iyong OSCA record.",
            'after' => "Ilagay ang code na ito sa registration form. May bisa ito nang 10 minuto. Huwag itong ibigay kaninuman.\n\nKung hindi ikaw ang humiling nito, balewalain ang email na ito o makipag-ugnayan sa OSCA office.",
        ],
        self::HEALTH_LETTER_KEY => [
            'label' => 'Letter: health check-up recommendation',
            'when' => 'Printed from Health Monitoring, not emailed. The Head can still edit each letter before printing. The priority paragraph is added only for priority cases.',
            'placeholders' => ['name', 'age', 'barangay', 'conditions'],
            'heading' => 'Letter of Recommendation for Health Check-up',
            'body' => "Greetings from the Office of Senior Citizens Affairs of Bansud.\n\nThis is to recommend {name}, {age} years old, a resident of Barangay {barangay}, Bansud, Oriental Mindoro, for a medical check-up at your health center.\n\nBased on our records, the senior reported the following, which is not currently being treated: {conditions}. We respectfully request your office to assess the senior and to provide the proper care and advice.\n\nThis recommendation is based on information reported to our office and is not a medical diagnosis.",
            'after' => 'Because this may need early attention, we request that the senior be seen as soon as possible.',
        ],
        'footer' => [
            'label' => 'Footer (all emails)',
            'when' => 'Small note at the bottom of every email.',
            'placeholders' => [],
            'body' => 'Tingnan ang detalye sa OSCA SeniorCare portal, o makipag-ugnayan sa OSCA office. Huwag sagutin ang email na ito.',
        ],
    ];

    /** Placeholder descriptions shown on the settings page. */
    public const PLACEHOLDER_HELP = [
        'name' => "Senior's first name",
        'status' => 'New status',
        'service' => 'Service name',
        'age' => "Senior's age",
        'barangay' => "Senior's barangay",
        'conditions' => 'Untreated illnesses (HIV is never named)',
    ];

    /** Sample values for the preview. */
    public const SAMPLE = ['name' => 'Juan', 'status' => 'Rejected', 'service' => 'ID Replacement'];

    /** The editable fields of one template (only those it has by default). */
    public static function fieldsOf(string $key): array
    {
        return array_values(array_filter(self::FIELDS, fn ($field) => array_key_exists($field, self::DEFAULTS[$key] ?? [])));
    }

    /** Current raw text of one field (saved text, or the default). */
    public static function raw(string $key, string $field): string
    {
        $default = (string) (self::DEFAULTS[$key][$field] ?? '');
        $saved = SystemSettingsService::get(self::settingKey($key, $field));

        return filled($saved) ? $saved : $default;
    }

    public static function isCustomized(string $key): bool
    {
        foreach (self::fieldsOf($key) as $field) {
            if (filled(SystemSettingsService::get(self::settingKey($key, $field)))) {
                return true;
            }
        }

        return false;
    }

    /** Plain text with placeholders filled in (for subjects and headings). */
    public static function text(string $key, string $field, array $values = []): string
    {
        return self::fill(self::raw($key, $field), $values);
    }

    /** Safe HTML paragraphs for a message field. Blank lines start a new paragraph. */
    public static function html(string $key, string $field, array $values = []): HtmlString
    {
        $text = self::fill(self::raw($key, $field), $values);
        $paragraphs = preg_split('/\R\s*\R/', trim($text)) ?: [];
        $html = collect($paragraphs)
            ->filter(fn ($paragraph) => trim($paragraph) !== '')
            ->map(fn ($paragraph) => '<p style="margin:0 0 12px;">' . nl2br(e(trim($paragraph)), false) . '</p>')
            ->implode('');

        return new HtmlString($html);
    }

    public static function save(string $key, array $input): void
    {
        foreach (self::fieldsOf($key) as $field) {
            $value = trim((string) ($input[$field] ?? ''));
            $default = trim((string) self::DEFAULTS[$key][$field]);
            // Text equal to the default is not stored, so later default changes still apply.
            SystemSettingsService::set(self::settingKey($key, $field), $value === '' || $value === $default ? null : $value);
        }
    }

    public static function reset(string $key): void
    {
        foreach (self::fieldsOf($key) as $field) {
            SystemSettingsService::set(self::settingKey($key, $field), null);
        }
    }

    private static function fill(string $text, array $values): string
    {
        foreach ($values as $name => $value) {
            $text = str_replace('{' . $name . '}', (string) $value, $text);
        }

        return $text;
    }

    private static function settingKey(string $key, string $field): string
    {
        return "email_tpl.{$key}.{$field}";
    }
}
