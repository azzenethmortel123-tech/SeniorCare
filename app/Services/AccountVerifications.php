<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Account verification requests from seniors who already have an OSCA ID.
 * The Barangay of the senior decides; every other admin can only view them.
 * The identity is stored encrypted, so the barangay is read after decrypting.
 */
class AccountVerifications
{
    /** Still waiting for the Barangay. "pending" = verified by email code, waiting for activation. */
    public const OPEN = ['pending', 'needs_review', 'no_match', 'follow_up'];

    public const DONE = ['approved', 'rejected', 'reviewed'];

    public const LABELS = [
        'pending' => 'Email verified, needs activation',
        'needs_review' => 'Possible record found',
        'no_match' => 'No matching record',
        'follow_up' => 'Needs follow-up',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'reviewed' => 'Reviewed',
    ];

    public static function identity(object $claim): array
    {
        try {
            $identity = json_decode(Crypt::decryptString($claim->identity_payload), true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            $identity = [];
        }

        return array_merge([
            'first_name' => '',
            'middle_name' => '',
            'last_name' => '',
            'birthdate' => '',
            'barangay_id' => null,
            'sitio_zone_id' => null,
            'address_line' => '',
            'email' => '',
            'phone' => '',
            'has_osca_id' => false,
            'osca_id_no' => '',
            'username' => '',
            'password_hash' => '',
        ], is_array($identity) ? $identity : []);
    }

    /** Claims with their identity attached, newest first, optionally only one barangay's. */
    public static function claims(array $statuses, ?int $barangayId = null): Collection
    {
        if (!Schema::hasTable('senior_account_claims')) {
            return collect();
        }

        return DB::table('senior_account_claims')
            ->whereIn('status', $statuses)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(function ($claim) {
                $claim->identity = self::identity($claim);

                return $claim;
            })
            ->filter(fn ($claim) => $barangayId === null || (int) $claim->identity['barangay_id'] === $barangayId)
            ->values();
    }

    public static function openCountFor(int $barangayId): int
    {
        if (!config('osca_features.manual_account_verification')) {
            return 0;
        }

        return self::claims(self::OPEN, $barangayId)->count();
    }

    public static function fullName(array $identity): string
    {
        return preg_replace('/\s+/', ' ', trim($identity['first_name'] . ' ' . $identity['middle_name'] . ' ' . $identity['last_name']));
    }
}
