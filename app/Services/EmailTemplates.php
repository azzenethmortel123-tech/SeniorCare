<?php

namespace App\Services;

use Illuminate\Support\HtmlString;

/**
 * Editable wording of everything the system writes to seniors: the emails, the step messages of
 * service and incentive applications, and the printed health letter.
 *
 * The System Admin changes them in System Settings → Messages. Saved text is kept in
 * system_settings as "email_tpl.{key}.{field}"; anything not saved falls back to the defaults below.
 * The fields of a template are the text keys in its DEFAULTS entry (label, when, placeholders and
 * preview are not fields). Only lists, codes and tables of values are still added by the email views.
 *
 * Placeholders such as {name} are replaced when the message is sent. In long text, a blank line starts
 * a new paragraph. A template's "button" and "link" may be left empty to use the shared ones in
 * "Layout (all emails)"; an empty shared link means the site link from General Settings.
 */
class EmailTemplates
{
    /** Shared parts of every email: top line, button, link and footer. */
    public const FOOTER_KEY = 'footer';

    /** A printed letter, not an email: it has no email preview. */
    public const HEALTH_LETTER_KEY = 'health_letter';

    /** Keys of a DEFAULTS entry that describe the template instead of holding text. */
    private const META = ['label', 'when', 'placeholders', 'preview'];

    /** Field name => label on the edit form. */
    public const FIELD_LABELS = [
        'subject' => 'Subject',
        'heading' => 'Heading',
        'greeting' => 'Greeting',
        'body' => 'Message',
        'after' => 'Message after the code',
        'code_label' => 'Label above the code',
        'reason_label' => 'Label before the reason',
        'service_label' => 'Label: service',
        'status_label' => 'Label: status',
        'close_requirements' => 'Closing when there are requirements to bring',
        'close_waiting' => 'Closing while waiting',
        'close_ready' => 'Closing when ready for pickup',
        'close_claimed' => 'Closing when claimed',
        'close_rejected' => 'Closing when rejected',
        'close_other' => 'Closing for other steps',
        'msg_submitted' => 'Application sent (regular service)',
        'msg_submitted_incentive' => 'Application sent (incentive)',
        'msg_submitted_osca' => 'Application sent (OSCA Office service)',
        'msg_originals' => 'Note when originals must be brought',
        'msg_received' => 'Received',
        'msg_forwarded' => "Forwarded to the Mayor's Office",
        'msg_at_mayor' => "At the Mayor's Office",
        'msg_ready' => 'Ready for pickup',
        'msg_ready_osca' => 'Ready for pickup (OSCA Office service)',
        'msg_claimed' => 'Claimed',
        'msg_rejected' => 'Rejected (the reason is added after it)',
        'inc_verified' => 'Verified',
        'inc_endorsed' => 'Endorsed to the agency',
        'inc_scheduled' => 'Payout scheduled',
        'inc_how_pickup' => 'Payout: pick up at the venue',
        'inc_how_house' => 'Payout: house to house',
        'inc_how_digital' => 'Payout: bank or e-wallet',
        'inc_claimed' => 'Claimed',
        'inc_rejected' => 'Rejected',
        'brand' => 'Top line',
        'button' => 'Button text',
        'link_text' => 'Link text under the button',
        'footer' => 'Footer text',
    ];

    /** Fields edited in a one-line box; the rest get a text area. */
    private const SHORT_FIELDS = ['subject', 'heading', 'greeting', 'code_label', 'reason_label', 'service_label', 'status_label', 'brand', 'button', 'link_text', 'inc_how_pickup', 'inc_how_house', 'inc_how_digital'];

    /** Fields that hold a web link. None: the one site link (System Settings → Messages) is used by emails and SMS alike. */
    public const LINK_FIELDS = [];

    public const DEFAULTS = [
        'registration_welcome' => [
            'label' => 'Registration received',
            'when' => 'Sent right after a senior registers.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Matagumpay ang Iyong Registration',
            'heading' => 'Natanggap ang iyong registration',
            'body' => "Magandang araw, {name}. Natanggap ng OSCA ang iyong registration. Susuriin ito ng iyong Barangay, at aabisuhan ka kung kailan ang interview. Huwag munang pumunta hangga't wala pang schedule.\n\nSa interview, dalhin ang isang orihinal na valid ID na may petsa ng kapanganakan, hal. National ID, Passport, Driver's License, UMID/SSS/GSIS, Voter's ID, Postal ID, PRC ID, o NBI/Police Clearance.",
            'button' => '',
        ],
        'status_interview' => [
            'label' => 'Registration: for interview',
            'when' => 'Sent when the Barangay moves a registration to Interview.',
            'placeholders' => ['name'],
            'subject' => 'Welcome sa SeniorCare OSCA-Bansud - Interview Schedule',
            'heading' => 'Handa na ang iyong interview',
            'body' => "Magandang araw, {name}. Na-review na ang iyong registration. Pumunta sa iyong Barangay o sa OSCA office para sa interview.\n\nDalhin: orihinal at kopya ng valid ID, birth certificate (o katumbas), Barangay certificate of residency, at OSCA ID kung mayroon na.",
            'button' => '',
        ],
        'status_approved' => [
            'label' => 'Registration: approved',
            'when' => 'Sent when a registration is approved.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Update sa Application',
            'heading' => 'Naaprubahan ang iyong registration',
            'body' => 'Magandang araw, {name}. Binabati ka namin! Naaprubahan na ang iyong registration. Ihahanda na ng OSCA ang iyong ID.',
            'button' => '',
        ],
        'status_returned' => [
            'label' => 'Registration: returned for correction',
            'when' => 'Sent when the Barangay returns a pending registration because something is missing or wrong. The reason is shown after the label.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Ibinalik ang Iyong Registration',
            'heading' => 'May kailangang ayusin sa iyong registration',
            'body' => "Magandang araw, {name}. Ibinalik ng iyong Barangay ang iyong registration dahil may kulang o mali.\n\nAyusin ito at bumalik sa iyong Barangay dala ang tamang dokumento para maipasa muli.",
            'reason_label' => 'Dahilan:',
            'button' => '',
        ],
        'status_rejected' => [
            'label' => 'Registration: rejected',
            'when' => 'Sent when a registration is not approved after the interview. The reason is shown after the label.',
            'placeholders' => ['name', 'status'],
            'subject' => 'OSCA SeniorCare - Update sa Application',
            'heading' => 'Hindi naaprubahan ang iyong registration',
            'body' => "Magandang araw, {name}. Hindi naaprubahan ang iyong registration matapos ang interview.\n\nKung may tanong o nais mong humiling na mag-apply muli, makipag-ugnayan sa iyong Barangay o sa OSCA office.",
            'reason_label' => 'Dahilan:',
            'button' => '',
        ],
        'service_update' => [
            'label' => 'Service application update',
            'when' => 'Sent when a service or incentive application is submitted or changes step. The step message itself is set in "Application step messages" and "Incentive step messages".',
            'placeholders' => ['name', 'service', 'status', 'office'],
            'subject' => 'OSCA SeniorCare - Update sa Service Application',
            'heading' => 'Update sa iyong application',
            'greeting' => 'Magandang araw, {name}.',
            'service_label' => 'Serbisyo',
            'status_label' => 'Status',
            'close_requirements' => 'Dalhin ang mga ito sa {office}:',
            'close_waiting' => 'Hintayin ang susunod na abiso mula sa {office}.',
            'close_ready' => 'Puwede mo na itong kunin sa {office}.',
            'close_claimed' => 'Kumpleto na ang iyong application. Salamat!',
            'close_rejected' => 'May tanong? Makipag-ugnayan sa OSCA office.',
            'close_other' => 'Aabisuhan ka namin sa susunod na update.',
            'button' => '',
        ],
        'service_steps' => [
            'label' => 'Application step messages',
            'when' => 'The message for each step of a regular service application. It is shown in the email, the portal notification and the SMS.',
            'placeholders' => ['documents'],
            'preview' => false,
            'msg_submitted' => 'Matagumpay na natanggap ang iyong service application. Ire-review ito ng Federation President.',
            'msg_submitted_incentive' => 'Natanggap na ang iyong aplikasyon. Susuriin ng OSCA ang iyong mga requirements.',
            'msg_submitted_osca' => 'Matagumpay na natanggap ang iyong service application. Ire-review ito ng OSCA Office.',
            'msg_originals' => 'Dalhin sa opisina ang ORIHINAL ng: {documents}.',
            'msg_received' => 'Natanggap na ng OSCA ang iyong mga ipinasang requirements para sa aplikasyon mong ito.',
            'msg_forwarded' => "Ipinasa na ang iyong aplikasyon sa Mayor's Office para sa karagdagang proseso.",
            'msg_at_mayor' => "Natanggap na ng Mayor's Office ang iyong aplikasyon. Inaasahan na lang ang susunod na update.",
            'msg_ready' => "Handa na para kunin ang iyong aplikasyon. Pumunta sa Mayor's Office dala ang iyong OSCA ID.",
            'msg_ready_osca' => 'Handa na para kunin ang iyong aplikasyon. Pumunta sa OSCA Office dala ang iyong OSCA ID.',
            'msg_claimed' => 'Nakumpleto na ang iyong aplikasyon. Salamat sa pag-claim nito sa OSCA Office.',
            'msg_rejected' => 'Na-reject ang iyong aplikasyon.',
            'reason_label' => 'Dahilan:',
        ],
        'incentive_steps' => [
            'label' => 'Incentive step messages',
            'when' => 'The message for each step of an age incentive claim. It is shown in the email, the portal notification and the SMS.',
            'placeholders' => ['agency', 'when', 'how', 'venue', 'reason'],
            'preview' => false,
            'inc_verified' => 'Na-verify na ng OSCA ang iyong mga requirements. Isasama ito sa listahang ipapasa sa {agency}.',
            'inc_endorsed' => 'Naipasa na ng OSCA ang iyong aplikasyon sa {agency}. Aabisuhan ka kapag may schedule na ang payout.',
            'inc_scheduled' => 'May schedule na ang payout: {when}. {how}. Dalhin ang orihinal na OSCA ID. Kung representative ang kukuha, dalhin ang authorization letter, ID ng representative, at recent photo mo na may petsa ngayon.',
            'inc_how_pickup' => 'Kunin ito sa {venue}',
            'inc_how_house' => 'Ihahatid ito sa inyong bahay',
            'inc_how_digital' => 'Ipapadala ito sa inyong bank o e-wallet account',
            'inc_claimed' => 'Naitala na ang pagtanggap ng iyong incentive. Salamat!',
            'inc_rejected' => 'Hindi naaprubahan ang iyong aplikasyon. Dahilan: {reason} Puwede kang mag-apply ulit kapag naayos na.',
        ],
        'temporary_password' => [
            'label' => 'Temporary password',
            'when' => 'Sent when a senior uses "Forgot password". The temporary password is shown between the two messages.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Temporary Password',
            'heading' => 'Temporary Password',
            'body' => "Magandang araw, {name}.\n\nMay nag-request ng bagong password para sa iyong Senior Citizen Portal account.",
            'code_label' => 'Temporary password:',
            'after' => "Gamitin ito sa pag-login. Pagkatapos makapasok, pumunta sa Account Settings at palitan ito agad para sa seguridad ng iyong account.\n\nKung hindi ikaw ang nag-request nito, makipag-ugnayan sa OSCA office.",
            'button' => '',
        ],
        'claim_code' => [
            'label' => 'Account verification code',
            'when' => 'Sent when a senior with an OSCA ID record creates an online account. The code is shown between the two messages.',
            'placeholders' => ['name'],
            'subject' => 'OSCA SeniorCare - Verification Code',
            'heading' => 'Verification Code',
            'body' => "Magandang araw, {name}.\n\nMay humiling na gumawa ng Senior Citizen Portal account gamit ang iyong OSCA record.",
            'code_label' => 'Ang iyong verification code:',
            'after' => "Ilagay ang code na ito sa registration form. May bisa ito nang 10 minuto. Huwag itong ibigay kaninuman.\n\nKung hindi ikaw ang humiling nito, balewalain ang email na ito o makipag-ugnayan sa OSCA office.",
            'button' => '',
        ],
        'otp_code' => [
            'label' => 'One-time code (OTP)',
            'when' => 'Sent for admin sign-in (System Admin and OSCA Head), forgot password, a new phone or email on the profile, and registration. Always sent, even when email notices are off. {purpose} says what the code is for.',
            'placeholders' => ['name', 'purpose'],
            'subject' => 'OSCA SeniorCare - Verification Code',
            'heading' => 'Verification Code',
            'body' => "Magandang araw, {name}.\n\nNarito ang code para sa {purpose}.",
            'code_label' => 'Ang iyong code:',
            'after' => "May bisa ito nang 10 minuto. Huwag itong ibigay kaninuman, kahit sa nagpapakilalang taga-OSCA.\n\nKung hindi ikaw ang humiling nito, balewalain ang email na ito at palitan ang iyong password.",
            'button' => '',
        ],
        'information' => [
            'label' => 'Notices to seniors',
            'when' => 'Sent with announcements, reminders and other portal notices. The title and the message come from the notice itself.',
            'placeholders' => ['name'],
            'greeting' => 'Magandang araw, {name}.',
            'button' => '',
        ],
        self::HEALTH_LETTER_KEY => [
            'label' => 'Letter: health check-up recommendation',
            'when' => 'Printed from Health Monitoring, not emailed. The Head can still edit each letter before printing. The priority paragraph is added only for priority cases.',
            'placeholders' => ['name', 'age', 'barangay', 'conditions'],
            'preview' => false,
            'heading' => 'Letter of Recommendation for Health Check-up',
            'body' => "Greetings from the Office of Senior Citizens Affairs of Bansud.\n\nThis is to recommend {name}, {age} years old, a resident of Barangay {barangay}, Bansud, Oriental Mindoro, for a medical check-up at your health center.\n\nBased on our records, the senior reported the following, which is not currently being treated: {conditions}. We respectfully request your office to assess the senior and to provide the proper care and advice.\n\nThis recommendation is based on information reported to our office and is not a medical diagnosis.",
            'after' => 'Because this may need early attention, we request that the senior be seen as soon as possible.',
        ],
        self::FOOTER_KEY => [
            'label' => 'Layout (all emails)',
            'when' => 'The parts shared by every email: the top line, the button, its link and the footer. An empty link uses the site link in General Settings; an empty link text shows the link itself.',
            'placeholders' => [],
            'preview' => false,
            'brand' => 'OSCA SeniorCare · Bansud',
            'button' => 'Buksan ang SeniorCare',
            'link_text' => '',
            'body' => 'Tingnan ang detalye sa OSCA SeniorCare portal, o makipag-ugnayan sa OSCA office. Huwag sagutin ang email na ito.',
        ],
    ];

    /** Placeholder descriptions shown on the settings page. */
    public const PLACEHOLDER_HELP = [
        'name' => "Senior's first name",
        'status' => 'New status',
        'service' => 'Service name',
        'office' => 'Office that handles the service',
        'age' => "Senior's age",
        'barangay' => "Senior's barangay",
        'conditions' => 'Untreated illnesses (HIV is never named)',
        'agency' => 'Agency of the incentive',
        'when' => 'Payout date and time',
        'how' => 'How the payout is given (set below)',
        'reason' => 'Reason for the rejection',
        'venue' => 'Payout venue',
        'documents' => 'Documents to bring as originals',
        'purpose' => 'What the code is for (e.g. pagpalit ng password)',
    ];

    /** Sample values for the preview. */
    public const SAMPLE = ['name' => 'Juan', 'status' => 'Rejected', 'service' => 'ID Replacement'];

    /** The editable fields of one template, in the order they are defined. */
    public static function fieldsOf(string $key): array
    {
        return array_values(array_diff(array_keys(self::DEFAULTS[$key] ?? []), self::META));
    }

    public static function fieldLabel(string $key, string $field): string
    {
        if ($key === self::FOOTER_KEY && $field === 'body') {
            return self::FIELD_LABELS['footer'];
        }
        if ($key === self::HEALTH_LETTER_KEY && $field === 'after') {
            return 'Priority paragraph';
        }

        return self::FIELD_LABELS[$field] ?? ucfirst(str_replace('_', ' ', $field));
    }

    public static function isShort(string $field): bool
    {
        return in_array($field, self::SHORT_FIELDS, true);
    }

    public static function hasPreview(string $key): bool
    {
        return (self::DEFAULTS[$key]['preview'] ?? true) !== false;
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

    /** Plain text with placeholders filled in (for subjects, headings, labels and step messages). */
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

    /** The button text of an email: its own, or the shared one. */
    public static function button(?string $key): string
    {
        $own = $key && in_array('button', self::fieldsOf($key), true) ? self::raw($key, 'button') : '';

        return $own !== '' ? $own : self::raw(self::FOOTER_KEY, 'button');
    }

    /** The button link of every email: the same site link the SMS messages use. */
    public static function link(?string $key = null): string
    {
        return SystemSettingsService::siteUrl();
    }

    /** The text shown under the button: the shared link text, or the link without "https://". */
    public static function linkText(?string $key): string
    {
        $text = self::raw(self::FOOTER_KEY, 'link_text');

        return $text !== '' ? $text : preg_replace('#^https?://#i', '', self::link($key));
    }

    /** A step message with the rejection reason after its label, when there is a reason. */
    public static function withReason(string $key, string $field, ?string $reason, array $values = []): string
    {
        $message = self::text($key, $field, $values);
        $reason = trim((string) $reason);

        return $reason === '' ? $message : trim($message . ' ' . self::text($key, 'reason_label') . ' ' . $reason);
    }

    public static function normalizeLink(string $link): string
    {
        $link = trim($link);

        return preg_match('#^https?://#i', $link) ? $link : 'https://' . ltrim($link, '/');
    }

    public static function save(string $key, array $input): void
    {
        foreach (self::fieldsOf($key) as $field) {
            $value = trim((string) ($input[$field] ?? ''));
            if ($value !== '' && in_array($field, self::LINK_FIELDS, true)) {
                $value = self::normalizeLink($value);
            }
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
