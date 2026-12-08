<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Checks on a valid ID's number and expiry date. The browser reads them from the picture and the senior can
 * correct the number; here an ID number already on another senior's record, or an expired ID, is refused.
 * This catches a borrowed or reused ID; it does not prove an ID is genuine (the office still checks the original).
 */
final class IdNumbers
{
    /** Letters and digits only, upper case; too short to mean anything = null. */
    public static function normalize(?string $number): ?string
    {
        $clean = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', (string) $number));

        return strlen($clean) >= 5 ? substr($clean, 0, 40) : null;
    }

    /** A Y-m-d date, or null for anything else. */
    public static function expiry(?string $date): ?string
    {
        $date = trim((string) $date);
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return null;
        }
        try {
            return Carbon::createFromFormat('!Y-m-d', $date)->format('Y-m-d') === $date ? $date : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    public static function isExpired(?string $expiry): bool
    {
        return $expiry !== null && $expiry < today()->toDateString();
    }

    /**
     * Another senior whose saved valid ID has this number (same kind of ID when known), or null.
     * A rejected registration does not count: the same person may register again.
     */
    public static function holder(?string $number, ?string $idType, ?int $exceptSeniorId = null): ?object
    {
        $number = self::normalize($number);
        if ($number === null || !Schema::hasColumn('senior_documents', 'id_number')) {
            return null;
        }

        $query = DB::table('senior_documents')
            ->join('seniors', 'seniors.id', '=', 'senior_documents.senior_id')
            ->where('senior_documents.id_number', $number)
            ->where(function ($q) {
                $q->whereNull('seniors.status')->orWhere('seniors.status', '!=', 'Rejected');
            });
        if ($idType) {
            $query->where('senior_documents.doc_type', 'Valid ID' . RequirementDocuments::SUBTYPE_SEPARATOR . $idType);
        } else {
            $query->where('senior_documents.doc_type', 'like', 'Valid ID%');
        }
        if ($exceptSeniorId) {
            $query->where('senior_documents.senior_id', '!=', $exceptSeniorId);
        }

        return $query->first(['seniors.id', 'seniors.osca_id_no', 'seniors.first_name', 'seniors.last_name']);
    }

    /**
     * What is wrong with this ID, or null. $forStaff: the message names the other record (for OSCA staff);
     * a senior is only told to see the office.
     */
    public static function problem(?string $number, ?string $expiry, ?string $idType, ?int $seniorId = null, bool $forStaff = false): ?string
    {
        $expiry = self::expiry($expiry);
        if (self::isExpired($expiry)) {
            $date = Carbon::parse($expiry)->format('M d, Y');

            return $forStaff
                ? "This ID expired on {$date}. Use an ID that has not expired."
                : "Expired na ang ID na ito ({$date}). Gumamit ng ID na hindi pa expired.";
        }

        $holder = self::holder($number, $idType, $seniorId);
        if ($holder) {
            if ($forStaff) {
                $who = trim($holder->first_name . ' ' . $holder->last_name);

                return "This ID number is already on another senior's record ({$who}"
                    . ($holder->osca_id_no ? ', OSCA ID ' . $holder->osca_id_no : '') . '). Check the original ID before going on.';
            }

            return 'Naka-save na ang ID number na ito sa ibang account. Kung sa iyo talaga ang ID, pumunta sa OSCA office para maayos ito.';
        }

        return null;
    }
}
