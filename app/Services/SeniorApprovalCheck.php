<?php

namespace App\Services;

use App\Models\Senior;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Checks a registration before the Barangay may approve it.
 *
 * Blockers stop the approval until they are fixed. needsIdConfirmation() means the automatic ID or face
 * check could not confirm the person, so the Barangay must confirm it saw the original ID.
 */
class SeniorApprovalCheck
{
    public const MINIMUM_AGE = 60;

    /** @return list<string> what must be fixed before this senior can be approved */
    public function blockers(Senior $senior): array
    {
        $blockers = [];

        if (empty($senior->birthdate)) {
            $blockers[] = 'The birthdate is missing.';
        } elseif (Carbon::parse($senior->birthdate)->age < self::MINIMUM_AGE) {
            $blockers[] = 'The senior is under ' . self::MINIMUM_AGE . ' years old.';
        }

        if (empty($senior->barangay_id)) {
            $blockers[] = 'No barangay is assigned.';
        }
        if (empty($senior->gender)) {
            $blockers[] = 'The sex is not recorded.';
        }
        if ($senior->is_deceased) {
            $blockers[] = 'This record is marked as deceased.';
        }

        foreach ($this->missingDocuments($senior) as $document) {
            $blockers[] = "No {$document} was uploaded. Ask the senior or the Encoder to upload it.";
        }

        if (!empty($senior->osca_id_duplicate_of)) {
            $blockers[] = 'The OSCA ID also belongs to another record. The Encoder must check both records first.';
        }

        $sameApprovedPerson = Senior::query()
            ->where('id', '!=', $senior->id)
            ->where('status', 'Approved')
            ->whereRaw('LOWER(first_name) = ?', [mb_strtolower(trim((string) $senior->first_name))])
            ->whereRaw('LOWER(last_name) = ?', [mb_strtolower(trim((string) $senior->last_name))])
            ->whereDate('birthdate', (string) $senior->birthdate)
            ->exists();
        if ($sameApprovedPerson) {
            $blockers[] = 'An approved record with the same name and birthdate already exists.';
        }

        return $blockers;
    }

    /** The automatic check flagged the ID or face, so the original ID has to be confirmed by a person. */
    public function needsIdConfirmation(Senior $senior): bool
    {
        return SeniorIdentityVerification::needsReview($senior->id_ocr_status ?? null, $senior->face_match_status ?? null);
    }

    /** @return list<string> */
    private function missingDocuments(Senior $senior): array
    {
        // Masterlist imports are official records that came without files.
        if ($senior->registration_type === 'import' || $senior->account_claim_status === 'unclaimed') {
            return [];
        }
        if (!Schema::hasTable('senior_documents')) {
            return [];
        }

        $uploaded = DB::table('senior_documents')->where('senior_id', $senior->id)->pluck('doc_type');
        $missing = [];
        if (!$uploaded->intersect(['ID Photo', 'Profile Photo'])->count()) {
            $missing[] = '1x1 ID picture';
        }
        // Saved as "Valid ID - <kind>"; an OSCA ID card also proves who the senior is.
        $hasId = $uploaded->contains(fn ($type) => str_starts_with((string) $type, 'Valid ID') || str_starts_with((string) $type, 'OSCA ID'));
        if (!$hasId) {
            $missing[] = 'valid ID';
        }

        return $missing;
    }
}
