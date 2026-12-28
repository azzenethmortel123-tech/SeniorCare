<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * "Download my data" (Data Privacy Act, right to access): the senior's own records in one file.
 * Passwords, codes, file paths, staff IDs and internal checks (OCR, face match, duplicate checks)
 * are left out.
 */
class SeniorDataExport
{
    /** table => section title (shown in English; the page is a record copy). */
    public const SECTIONS = [
        'senior_illnesses' => 'Illnesses',
        'senior_health_profiles' => 'Health profile',
        'senior_health_updates' => 'Quarterly health updates',
        'service_applications' => 'Service applications',
        'allowances' => 'Pension and allowances',
        'senior_birthday_incentives' => 'Birthday incentives',
        'senior_assistances' => 'Assistance received',
        'event_participants' => 'Events joined',
        'health_referrals' => 'Health referrals',
        'senior_documents' => 'Uploaded documents',
        'senior_status_logs' => 'Account status history',
        'senior_device_sessions' => 'Sign-ins',
        'discount_reports' => 'Discount reports',
    ];

    private const HIDDEN = '/(password|token|hash|secret|otp|code|_path$|^path$|^file|ocr|face_match|session_id|normalized|reference_identity|failed_login|login_locked|duplicate_of|_by$|_by_id$|_by_type$|^actor|^admin_id$|^senior_id$|^id$|_to_check$|contagious|^is_validated$|^info_certified|^resubmission|^account_claim|^notify_|^updated_at$|^registration_type$|^ip_verified)/i';

    public function build(int $seniorId): array
    {
        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        $profile = $senior ? $this->clean((array) $senior) : [];

        if ($senior && Schema::hasTable('barangays') && !empty($senior->barangay_id)) {
            $profile = ['Barangay' => DB::table('barangays')->where('id', $senior->barangay_id)->value('name')] + $profile;
        }
        if ($senior && Schema::hasTable('sitio_zones') && !empty($senior->sitio_zone_id)) {
            $profile = ['Sitio / Zone' => DB::table('sitio_zones')->where('id', $senior->sitio_zone_id)->value('name')] + $profile;
        }

        $sections = [];
        foreach (self::SECTIONS as $table => $title) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'senior_id')) {
                continue;
            }
            $rows = DB::table($table)->where('senior_id', $seniorId)
                ->when(Schema::hasColumn($table, 'created_at'), fn ($query) => $query->orderBy('created_at'))
                ->limit(500)
                ->get()
                ->map(fn ($row) => $this->clean((array) $row))
                ->filter()
                ->values()
                ->all();
            $sections[] = ['title' => $title, 'rows' => $rows];
        }

        return [
            'name' => $senior ? trim($senior->first_name . ' ' . ($senior->middle_name ? $senior->middle_name . ' ' : '') . $senior->last_name) : '',
            'profile' => $profile,
            'sections' => $sections,
            'generatedAt' => now(),
        ];
    }

    /** Readable labels; hidden and empty fields left out. */
    private function clean(array $row): array
    {
        $out = [];
        foreach ($row as $column => $value) {
            if (preg_match(self::HIDDEN, (string) $column) || $value === null || $value === '') {
                continue;
            }
            if ($column === 'barangay_id' || $column === 'sitio_zone_id') {
                continue;
            }
            if (\is_string($value) && Str::startsWith(ltrim($value), ['[', '{'])) {
                $decoded = json_decode($value, true);
                if (\is_array($decoded)) {
                    $value = implode('; ', array_map(fn ($item) => \is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE), $decoded));
                }
            }
            $out[Str::headline((string) $column)] = \is_scalar($value) ? (string) $value : json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        return $out;
    }
}
