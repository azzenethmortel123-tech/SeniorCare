<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Small counts for the Health Monitoring tabs and the sidebar badges:
 * seniors that need a check-up now (urgent), all flagged seniors, and referrals
 * that are new (no follow-up yet) or still open. One barangay, or all when null.
 * Remembered for the request, since the sidebar and the page both ask.
 */
class HealthMonitoringCounts
{
    private static array $memo = [];

    /** @return array{urgent:int, flagged:int, referred:int, open:int} */
    public static function for(?int $barangayId = null): array
    {
        $key = (string) ($barangayId ?? 'all');
        if (isset(self::$memo[$key])) {
            return self::$memo[$key];
        }

        $counts = ['urgent' => 0, 'flagged' => 0, 'referred' => 0, 'open' => 0];

        try {
            if (Schema::hasTable('senior_illnesses') && Schema::hasTable('seniors')) {
                $flagged = app(SeniorHealthFlags::class)->flagged(array_filter(['barangay_id' => $barangayId]));
                $counts['flagged'] = $flagged->count();
                $counts['urgent'] = $flagged->where('level', SeniorHealthFlags::URGENT)->count();
            }
            if (HealthReferrals::ready()) {
                $byStatus = HealthReferrals::counts($barangayId);
                $counts['referred'] = (int) ($byStatus['referred'] ?? 0);
                $counts['open'] = array_sum(array_diff_key($byStatus, array_flip(HealthReferrals::CLOSED)));
            }
        } catch (Throwable $e) {
            report($e);
        }

        return self::$memo[$key] = $counts;
    }

    /** Counts for the signed-in Barangay Admin's barangay (all zero when the account has none). */
    public static function forCurrentBarangay(): array
    {
        $barangayId = (int) session('barangay_id');
        if (!$barangayId && session('admin_id')) {
            try {
                $barangayId = (int) \Illuminate\Support\Facades\DB::table('barangay_admin_accounts')
                    ->where('id', session('admin_id'))->where('role', 'barangay_admin')->value('barangay_id');
            } catch (Throwable $e) {
                $barangayId = 0;
            }
        }

        return $barangayId ? self::for($barangayId) : ['urgent' => 0, 'flagged' => 0, 'referred' => 0, 'open' => 0];
    }

    public static function forget(): void
    {
        self::$memo = [];
    }
}
