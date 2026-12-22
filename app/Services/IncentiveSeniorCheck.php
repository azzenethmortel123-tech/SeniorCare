<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Seniors who can no longer receive an incentive: deceased, moved to another municipality or otherwise
 * archived in OSCA records, or reported by the barangay and still waiting for the Encoder.
 */
class IncentiveSeniorCheck
{
    public const LABELS = [
        'deceased' => 'Deceased',
        'transferred' => 'Moved to another municipality',
        'archived' => 'Archived in OSCA records',
        'reported' => 'Reported by the barangay, waiting for the Encoder',
    ];

    /** Reasons the senior is stopped, for the rejection notice (Tagalog). */
    public const REASONS = [
        'deceased' => 'Pumanaw na ang senior ayon sa record ng OSCA.',
        'transferred' => 'Lumipat na ang senior sa ibang munisipyo ayon sa record ng OSCA.',
        'archived' => 'Naka-archive na ang record ng senior sa OSCA.',
    ];

    /** senior id => problem key, only for seniors with a problem. */
    public static function problems(iterable $seniorIds): array
    {
        $ids = collect($seniorIds)->map(fn ($id) => (int) $id)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }

        $found = [];
        foreach (DB::table('seniors')->whereIn('id', $ids)->get(['id', 'active', 'is_deceased', 'deactivation_reason']) as $senior) {
            if ((int) $senior->is_deceased === 1) {
                $found[$senior->id] = 'deceased';
            } elseif (!(int) $senior->active) {
                $found[$senior->id] = str_starts_with((string) $senior->deactivation_reason, 'Transferred') ? 'transferred' : 'archived';
            }
        }

        if (Schema::hasTable('senior_archive_requests')) {
            DB::table('senior_archive_requests')->whereIn('senior_id', $ids->diff(array_keys($found)))->where('status', 'Pending')
                ->when(Schema::hasColumn('senior_archive_requests', 'request_type'), fn ($q) => $q->where('request_type', '!=', 'restore'))
                ->pluck('senior_id')->each(function ($id) use (&$found) {
                    $found[(int) $id] = 'reported';
                });
        }

        return $found;
    }

    /** True when the problem is final (the record is already archived), not just reported. */
    public static function isFinal(?string $problem): bool
    {
        return isset(self::REASONS[$problem]);
    }
}
