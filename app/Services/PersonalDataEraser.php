<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data Privacy Act (RA 10173): removes a senior's personal data upon their request.
 * The record itself stays (so counts, payouts and reports still add up) but it no longer
 * says who the person is: name, contacts, address, IDs, photos and uploaded documents are
 * removed, the birthdate keeps only the year, and the account can no longer sign in.
 */
class PersonalDataEraser
{
    public const REMOVED = 'Removed';

    /** Columns on seniors that identify the person. */
    private const SENIOR_COLUMNS = [
        'middle_name', 'birthplace', 'spouse_name', 'email', 'phone', 'username', 'address_line',
        'osca_id_no', 'osca_id_normalized', 'osca_id_issued_on', 'transfer_osca_id_no', 'philhealth_no',
        'sss_gsis_pvao', 'document_path', 'reference_identity_hash', 'id_ocr_details', 'face_match_distance',
        'skills', 'remarks', 'reject_reason', 'org_officer_name', 'org_officer_position', 'possible_duplicate_of',
        'osca_id_duplicate_of', 'weight_kg', 'height_in', 'annual_income',
    ];

    /** Other tables: senior_id rows and the columns with personal details. */
    private const RELATED = [
        'senior_health_profiles' => ['blood_type', 'maintenance_medicines', 'allergies', 'emergency_contact_name', 'emergency_contact_relationship', 'emergency_contact_phone'],
        'senior_account_claims' => ['identity_payload', 'candidate_ids', 'review_notes'],
        'discount_reports' => ['details', 'office_note', 'submitted_by'],
        'support_tickets' => ['name', 'osca_id_no', 'phone', 'email', 'message'],
        'senior_health_updates' => ['medication', 'other_health_concerns', 'notes', 'org_affiliated', 'org_position'],
        'senior_profile_change_requests' => ['changes', 'old_values', 'new_values', 'payload', 'notes'],
        'senior_unlock_requests' => ['email', 'phone', 'message', 'reason'],
        'senior_account_otp_challenges' => ['destination', 'email', 'phone'],
    ];

    /** Is this senior's data already removed? */
    public static function removed(int $seniorId): bool
    {
        return Schema::hasTable('data_removal_logs') && DB::table('data_removal_logs')->where('senior_id', $seniorId)->exists();
    }

    /** Removes the data and writes the removal log. Returns the log id. */
    public function erase(int $seniorId, string $reason, ?string $reference, ?int $adminId, string $adminName): int
    {
        $senior = DB::table('seniors')->where('id', $seniorId)->first();
        if (!$senior) {
            throw new \RuntimeException('Senior record not found.');
        }

        $files = [];
        $summary = [];

        $logId = DB::transaction(function () use ($senior, $seniorId, $reason, $reference, $adminId, $adminName, &$files, &$summary) {
            // The senior record: no name, contacts, IDs or address; birth year and counts stay.
            $update = [
                'first_name' => self::REMOVED,
                'last_name' => 'Record #' . $seniorId,
                'password' => Hash::make(Str::random(48)),
            ];
            if (!empty($senior->birthdate)) {
                $update['birthdate'] = substr((string) $senior->birthdate, 0, 4) . '-01-01';
            }
            foreach (self::SENIOR_COLUMNS as $column) {
                if (property_exists($senior, $column) && $senior->{$column} !== null && $senior->{$column} !== '') {
                    $update[$column] = $this->blank('seniors', $column);
                }
            }
            if (!empty($senior->document_path)) {
                $files[] = $senior->document_path;
            }
            foreach (['active' => 0, 'deactivation_reason' => 'Personal data removed upon request (RA 10173).', 'deactivated_at' => now(), 'notify_email' => 0, 'notify_sms' => 0, 'updated_at' => now()] as $column => $value) {
                if (Schema::hasColumn('seniors', $column)) {
                    $update[$column] = $value;
                }
            }
            DB::table('seniors')->where('id', $seniorId)->update($update);
            $summary[] = 'name, contacts, address, IDs and birth date (year kept)';

            // Uploaded documents and photos: the files are deleted; the row says which kind it was.
            if (Schema::hasTable('senior_documents')) {
                $documents = DB::table('senior_documents')->where('senior_id', $seniorId)->get();
                foreach ($documents as $document) {
                    if (!empty($document->file_path)) {
                        $files[] = $document->file_path;
                    }
                }
                if ($documents->isNotEmpty()) {
                    $clear = ['file_path' => ''];
                    foreach (['id_number', 'id_expiry', 'file_hash'] as $column) {
                        if (Schema::hasColumn('senior_documents', $column)) {
                            $clear[$column] = null;
                        }
                    }
                    DB::table('senior_documents')->where('senior_id', $seniorId)->update($clear);
                    $summary[] = $documents->count() . ' uploaded document(s) and photo(s)';
                }
            }

            foreach (self::RELATED as $table => $columns) {
                if (!Schema::hasTable($table) || !Schema::hasColumn($table, 'senior_id')) {
                    continue;
                }
                $clear = [];
                foreach ($columns as $column) {
                    if (Schema::hasColumn($table, $column)) {
                        $clear[$column] = $this->blank($table, $column);
                    }
                }
                if ($clear && ($count = DB::table($table)->where('senior_id', $seniorId)->update($clear)) > 0) {
                    $summary[] = str_replace('_', ' ', $table) . " ({$count})";
                }
            }

            // Signed out everywhere.
            if (Schema::hasTable('senior_device_sessions')) {
                DB::table('senior_device_sessions')->where('senior_id', $seniorId)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
            }

            return DB::table('data_removal_logs')->insertGetId([
                'senior_id' => $seniorId,
                'barangay_id' => $senior->barangay_id ?? null,
                'request_reference' => $reference,
                'reason' => $reason,
                'removed_summary' => implode('; ', $summary),
                'removed_by_admin_id' => $adminId,
                'removed_by_name' => $adminName,
                'created_at' => now(),
            ]);
        });

        // Files go only after the records are saved.
        foreach (array_unique($files) as $path) {
            $disk = SeniorFiles::diskFor($path);
            if ($disk) {
                Storage::disk($disk)->delete($path);
            }
        }

        return $logId;
    }

    /** NULL where the column allows it, otherwise an empty value of the right kind. */
    private function blank(string $table, string $column): mixed
    {
        static $columns = [];
        $columns[$table] ??= collect(Schema::getColumns($table))->keyBy('name');
        $info = $columns[$table]->get($column);
        if (!$info || $info['nullable']) {
            return null;
        }
        $type = strtolower((string) ($info['type_name'] ?? ''));

        return match (true) {
            str_contains($type, 'int'), str_contains($type, 'dec'), str_contains($type, 'float'), str_contains($type, 'double') => 0,
            str_contains($type, 'json') => '{}',
            in_array($column, ['identity_payload'], true) => '{}',
            default => $column === 'name' ? self::REMOVED : '',
        };
    }
}
