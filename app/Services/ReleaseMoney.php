<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Money and counts of pension / ayuda / incentive releases, from their beneficiary rows (allowances):
 * how much was received (total_budget), given (claimed), still to give, and not claimed (no-show,
 * held at the office or to return to the agency).
 */
class ReleaseMoney
{
    /** release id => object(count, claimed, claimed_amount, waiting, waiting_amount, unclaimed, unclaimed_amount, total_amount, rate). */
    public static function forReleases(array $releaseIds): array
    {
        if ($releaseIds === []) {
            return [];
        }

        return DB::table('allowances')
            ->whereIn('allowance_release_id', $releaseIds)
            ->groupBy('allowance_release_id')
            ->get([
                'allowance_release_id',
                DB::raw('COUNT(*) as total_count'),
                DB::raw('COALESCE(SUM(amount), 0) as total_amount'),
                DB::raw("SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed"),
                DB::raw("COALESCE(SUM(CASE WHEN status = 'Claimed' THEN amount ELSE 0 END), 0) as claimed_amount"),
                DB::raw("SUM(CASE WHEN status = 'Not Yet Claimed' THEN 1 ELSE 0 END) as waiting"),
                DB::raw("COALESCE(SUM(CASE WHEN status = 'Not Yet Claimed' THEN amount ELSE 0 END), 0) as waiting_amount"),
            ])
            ->mapWithKeys(function ($row) {
                $count = (int) $row->total_count;
                $claimed = (int) $row->claimed;
                $waiting = (int) $row->waiting;

                return [(int) $row->allowance_release_id => (object) [
                    'count' => $count,
                    'total_amount' => (float) $row->total_amount,
                    'claimed' => $claimed,
                    'claimed_amount' => (float) $row->claimed_amount,
                    'waiting' => $waiting,
                    'waiting_amount' => (float) $row->waiting_amount,
                    // No-show, held at the office or returned: not given yet after the payout day.
                    'unclaimed' => $count - $claimed - $waiting,
                    'unclaimed_amount' => (float) $row->total_amount - (float) $row->claimed_amount - (float) $row->waiting_amount,
                    'rate' => $count > 0 ? (int) round($claimed / $count * 100) : 0,
                ]];
            })
            ->all();
    }

    /** release id => [barangay name => ['claimed' => n, 'total' => n]], by the senior's barangay. */
    public static function perBarangay(array $releaseIds): array
    {
        if ($releaseIds === []) {
            return [];
        }
        $result = [];
        DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->whereIn('allowances.allowance_release_id', $releaseIds)
            ->groupBy('allowances.allowance_release_id', 'barangays.name')
            ->orderBy('barangays.name')
            ->get(['allowances.allowance_release_id', 'barangays.name', DB::raw('COUNT(*) as total'),
                DB::raw("SUM(CASE WHEN allowances.status = 'Claimed' THEN 1 ELSE 0 END) as claimed")])
            ->each(function ($row) use (&$result) {
                $result[(int) $row->allowance_release_id][$row->name ?? 'No barangay'] = ['claimed' => (int) $row->claimed, 'total' => (int) $row->total];
            });

        return $result;
    }

    public static function forRelease(int $releaseId): object
    {
        return self::forReleases([$releaseId])[$releaseId] ?? (object) [
            'count' => 0, 'total_amount' => 0.0, 'claimed' => 0, 'claimed_amount' => 0.0, 'waiting' => 0, 'waiting_amount' => 0.0,
            'unclaimed' => 0, 'unclaimed_amount' => 0.0, 'rate' => 0,
        ];
    }
}
