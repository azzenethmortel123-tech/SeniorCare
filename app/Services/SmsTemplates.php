<?php

namespace App\Services;

/**
 * Editable wording of the SMS sent to seniors, and whether each one is sent at all.
 *
 * Saved in system_settings as "sms_tpl.{key}.text" and "sms_tpl.{key}.on"; anything not saved uses the
 * defaults below. {link} is the site link from System Settings → Messages. One SMS holds 160 characters; a longer
 * text is sent as several parts and uses more credits.
 */
class SmsTemplates
{
    public const DEFAULTS = [
        'registration_welcome' => [
            'label' => 'Registration received',
            'when' => 'Right after a senior registers.',
            'placeholders' => ['name', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Natanggap ang iyong registration, {name}. Aabisuhan ka ng iyong Barangay kung kailan ang interview.',
        ],
        'status_interview' => [
            'label' => 'Registration: for interview',
            'when' => 'When the Barangay moves a registration to Interview.',
            'placeholders' => ['name', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: {name}, handa na ang iyong interview. Pumunta sa iyong Barangay o sa OSCA office dala ang orihinal na valid ID.',
        ],
        'status_approved' => [
            'label' => 'Registration: approved',
            'when' => 'When a registration is approved.',
            'placeholders' => ['name', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Binabati ka, {name}! Naaprubahan na ang iyong registration. Ihahanda na ng OSCA ang iyong ID.',
        ],
        'status_returned' => [
            'label' => 'Registration: returned for correction',
            'when' => 'When the Barangay returns a registration.',
            'placeholders' => ['name', 'reason', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: {name}, ibinalik ang iyong registration. Dahilan: {reason}. Bumalik sa iyong Barangay dala ang tamang dokumento.',
        ],
        'status_rejected' => [
            'label' => 'Registration: rejected',
            'when' => 'When a registration is not approved.',
            'placeholders' => ['name', 'reason', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: {name}, hindi naaprubahan ang iyong registration. Dahilan: {reason}. Magtanong sa iyong Barangay o sa OSCA office.',
        ],
        'service_update' => [
            'label' => 'Service or incentive application update',
            'when' => 'When an application is sent or moves to another step. {message} is the step message from Email Templates.',
            'placeholders' => ['name', 'service', 'status', 'message', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: {service} - {status}. {message}',
        ],
        'temporary_password' => [
            'label' => 'Temporary password',
            'when' => 'When a senior uses "Forgot password" or the System Admin resets the password.',
            'placeholders' => ['name', 'password', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Ang temporary password mo ay {password}. Palitan ito agad pagka-login. Kung hindi ikaw ang humiling, tumawag sa OSCA office.',
        ],
        'claim_code' => [
            'label' => 'Account verification code',
            'when' => 'When a senior with an OSCA ID record creates an online account. Sent to the number on the record.',
            'placeholders' => ['name', 'code'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Ang verification code mo ay {code}. May bisa ito nang 10 minuto. Huwag itong ibigay kaninuman.',
        ],
        'otp_code' => [
            'label' => 'One-time code (OTP)',
            'when' => 'Forgot password, a new phone number on the profile, and registration. When off, the code goes by email only.',
            'placeholders' => ['code', 'purpose'],
            'on' => true,
            'text' => 'OSCA SeniorCare: {code} ang code mo para sa {purpose}. May bisa nang 10 minuto. Huwag itong ibigay kaninuman.',
        ],
        'id_expiring' => [
            'label' => 'Valid ID expires soon',
            'when' => '30 days before a saved valid ID expires (once per ID).',
            'placeholders' => ['name', 'id', 'date', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: {name}, mag-e-expire ang iyong {id} sa {date}. Mag-renew at i-upload ang bago sa My Profile para hindi maantala ang iyong application.',
        ],
        'allowance_release' => [
            'label' => 'Pension / allowance release',
            'when' => 'When the OSCA Head creates a release with its payout date (sent to every senior on the list).',
            'placeholders' => ['name', 'title', 'amount', 'date', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: May {title} para sa iyo, P{amount}. Release sa {date}. Alamin sa iyong Barangay ang oras at lugar.',
        ],
        'allowance_moved' => [
            'label' => 'Pension / allowance: date moved',
            'when' => 'When the OSCA Head changes the payout date (sent to seniors who have not claimed yet).',
            'placeholders' => ['name', 'title', 'date', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Inilipat sa {date} ang release ng {title}. Pasensya na sa abala.',
        ],
        'allowance_reminder' => [
            'label' => 'Pension / allowance: day-before reminder',
            'when' => 'The day before the payout, at 8 AM (seniors who have not claimed yet).',
            'placeholders' => ['name', 'title', 'date', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Paalala, bukas {date} ang release ng {title}. Dalhin ang iyong OSCA ID.',
        ],
        'missing_documents' => [
            'label' => 'Documents still to hand in',
            'when' => 'When the office sends a reminder for the documents of an application that it has not received yet.',
            'placeholders' => ['name', 'service', 'tracking', 'office', 'documents', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Kulang pa ang {documents} para sa {service} ({tracking}). Dalhin ito sa {office}.',
        ],
        'pickup_reminder' => [
            'label' => 'Ready for pickup, not claimed yet',
            'when' => '3 and 10 days after a service application became Ready for Pickup and is still not claimed.',
            'placeholders' => ['name', 'service', 'tracking', 'office', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Handa nang kunin ang {service} ({tracking}). Pumunta sa {office} dala ang OSCA ID at ang papel ng aplikasyon.',
        ],
        'incentive_open' => [
            'label' => 'Incentive open (senior with an account)',
            'when' => 'When the OSCA Head opens an incentive batch: sent to the qualified seniors who have an online account.',
            'placeholders' => ['name', 'program', 'amount', 'deadline', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Bukas na ang {program} para sa iyo ({amount}). Mag-apply sa SeniorCare hanggang {deadline}.',
        ],
        'incentive_open_offline' => [
            'label' => 'Incentive open (senior without an account)',
            'when' => 'When the OSCA Head opens an incentive batch: sent to the qualified seniors who have no online account yet (imported records). Two SMS parts because of the site link.',
            'placeholders' => ['name', 'program', 'amount', 'deadline', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Bukas na ang {program} para sa iyo ({amount}). Magpasa ng requirements sa Barangay o OSCA Office hanggang {deadline}, o gumawa ng account sa {link} gamit ang OSCA ID.',
        ],
        'incentive_deadline' => [
            'label' => 'Incentive deadline reminder (senior with an account)',
            'when' => 'A few days before an incentive batch closes: qualified seniors with an account who have not applied.',
            'placeholders' => ['name', 'program', 'amount', 'deadline', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Paalala, {name}, hanggang {deadline} na lang ang pasahan ng {program}. Mag-apply na sa SeniorCare.',
        ],
        'incentive_deadline_offline' => [
            'label' => 'Incentive deadline reminder (senior without an account)',
            'when' => 'A few days before an incentive batch closes: qualified seniors without an account who have not applied.',
            'placeholders' => ['name', 'program', 'amount', 'deadline', 'link'],
            'on' => true,
            'text' => 'OSCA SeniorCare: Paalala, {name}, hanggang {deadline} na lang ang pasahan ng {program}. Magpasa ng requirements sa Barangay o OSCA Office.',
        ],
        'notice' => [
            'label' => 'Other notices (announcements, reminders)',
            'when' => 'Every other portal notice that is also emailed. Off by default because it can use many credits.',
            'placeholders' => ['name', 'title', 'message', 'link'],
            'on' => false,
            'text' => 'OSCA SeniorCare: {title}. {message}',
        ],
    ];

    public const PLACEHOLDER_HELP = [
        'name' => "Senior's first name",
        'reason' => 'Reason given',
        'service' => 'Service name',
        'status' => 'New status',
        'message' => 'Step message',
        'password' => 'Temporary password',
        'code' => 'Verification code',
        'purpose' => 'What the code is for',
        'title' => 'Notice title',
        'id' => 'Kind of ID',
        'date' => 'Date (ID expiry or payout date)',
        'amount' => 'Amount per senior',
        'program' => 'Incentive program',
        'deadline' => 'Last day to apply',
        'tracking' => 'Tracking number (e.g. OSCA-2026-00012)',
        'office' => 'Office where it is claimed',
        'documents' => 'Documents still to hand in',
        'link' => 'Site link',
    ];

    public static function raw(string $key): string
    {
        $saved = SystemSettingsService::get("sms_tpl.{$key}.text");

        return filled($saved) ? $saved : (string) (self::DEFAULTS[$key]['text'] ?? '');
    }

    public static function isOn(string $key): bool
    {
        if (!isset(self::DEFAULTS[$key])) {
            return false;
        }
        $saved = SystemSettingsService::get("sms_tpl.{$key}.on");

        return $saved === null || $saved === '' ? self::DEFAULTS[$key]['on'] : $saved === '1';
    }

    public static function isCustomized(string $key): bool
    {
        return filled(SystemSettingsService::get("sms_tpl.{$key}.text"));
    }

    /** The finished message: placeholders filled in, spaces tidied. */
    public static function text(string $key, array $values = []): string
    {
        $values += ['link' => SystemSettingsService::siteUrl()];
        $text = self::raw($key);
        foreach ($values as $name => $value) {
            $text = str_replace('{' . $name . '}', trim((string) $value), $text);
        }

        return trim(preg_replace('/[ \t]+/', ' ', preg_replace('/\.\s*\./', '.', $text)));
    }

    public static function save(string $key, ?string $text, bool $on): void
    {
        $text = trim((string) $text);
        $default = self::DEFAULTS[$key]['text'];
        SystemSettingsService::set("sms_tpl.{$key}.text", $text === '' || $text === $default ? null : $text);
        SystemSettingsService::set("sms_tpl.{$key}.on", $on === self::DEFAULTS[$key]['on'] ? null : ($on ? '1' : '0'));
    }

    public static function resetAll(): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            SystemSettingsService::set("sms_tpl.{$key}.text", null);
            SystemSettingsService::set("sms_tpl.{$key}.on", null);
        }
    }
}
