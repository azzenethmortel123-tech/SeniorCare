<?php

namespace App\Services;

use Illuminate\Http\Request;

/**
 * Registration identity checks run in the browser: OCR of the valid ID (name and birthday, and
 * the age from the ID's birthday) and an aliveness check on the camera selfie (the person turns
 * their head). The results are advisory except one: an ID that shows the person is under 60
 * stops the registration. Staff still verify the original ID at the interview. No face data is stored.
 */
class SeniorIdentityVerification
{
    public const MINIMUM_AGE = 60;

    public const OCR_STATUSES = ['matched', 'partial', 'mismatch', 'unreadable', 'underage', 'wrong_type', 'not_checked'];

    /** After this many tries that did not pass, the senior is told to register in person. */
    public const MAX_ID_TRIES = 3;

    /** live: passed the camera aliveness check; uploaded: a picked file, no aliveness check. matched/mismatch are from older records. */
    public const FACE_STATUSES = ['live', 'not_live', 'uploaded', 'no_face', 'not_checked', 'matched', 'mismatch'];

    /**
     * Whitelist the check results posted with a registration form.
     *
     * @return array<string, mixed> attributes for the Senior model
     */
    public function registrationAttributes(Request $request): array
    {
        $ocrStatus = in_array($request->input('id_ocr_status'), self::OCR_STATUSES, true)
            ? $request->input('id_ocr_status')
            : 'not_checked';
        $faceStatus = in_array($request->input('face_match_status'), self::FACE_STATUSES, true)
            ? $request->input('face_match_status')
            : 'not_checked';
        $birthdateOnId = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->input('id_ocr_birthdate'))
            ? $request->input('id_ocr_birthdate')
            : null;

        return [
            'id_ocr_status' => $ocrStatus,
            'id_ocr_details' => [
                'name_match' => $request->boolean('id_ocr_name_match'),
                'birthdate_match' => $request->boolean('id_ocr_birthdate_match'),
                'birthdate_on_id' => $birthdateOnId,
                'checked_at' => now()->toIso8601String(),
            ],
            'face_match_status' => $faceStatus,
            'face_match_distance' => null,
        ];
    }

    /** True when the posted ID check found a birthday that makes the person younger than 60. */
    public static function idShowsUnderage(Request $request): bool
    {
        return $request->input('id_ocr_status') === 'underage';
    }

    /**
     * A senior registering on their own must photograph the valid ID and it must pass the check:
     * BOTH the name and the birthday match the form, and an ID card is the chosen kind of ID
     * (paper documents like a PSA certificate only need the name and birthday). There is no
     * "after three tries" way around it; a senior whose ID does not pass registers in person.
     */
    public static function assertIdChecked(Request $request): void
    {
        if ($request->input('id_ocr_status') === 'matched'
            && $request->boolean('id_ocr_name_match') && $request->boolean('id_ocr_birthdate_match')) {
            return;
        }
        throw \Illuminate\Validation\ValidationException::withMessages([
            'valid_id_document' => match ($request->input('id_ocr_status')) {
                'wrong_type' => 'Hindi ito ang napiling ID. Kunan ang mismong ID na pinili (hal. National ID kung National ID ang pinili).',
                'partial', 'mismatch' => 'Dapat tugma ang pangalan at birthday sa valid ID at sa form. Kunan ulit ang ID nang malinaw, o mag-register nang personal sa Barangay o OSCA office.',
                default => 'Kunan ng larawan ang iyong valid ID gamit ang camera at hintaying pumasa ang pagsusuri.',
            },
        ]);
    }

    /** True when the record should be checked carefully at the interview. */
    public static function needsReview(?string $ocrStatus, ?string $faceStatus): bool
    {
        return in_array($ocrStatus, ['partial', 'mismatch', 'unreadable', 'underage', 'wrong_type'], true)
            || in_array($faceStatus, ['not_live', 'no_face', 'mismatch'], true);
    }
}
