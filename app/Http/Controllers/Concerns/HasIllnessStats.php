<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Illness statistics shared by:
 *   - Head Admin dashboard
 *   - Encoder dashboard
 *   - Senior List Report
 *
 * Two data sources, on purpose:
 *   - `senior_illnesses` = CURRENT roster (registration + latest quarterly
 *     updates all land here) — best for "which illness is most common
 *     right now" since it's always complete.
 *   - `senior_health_update_illnesses` = one snapshot row per illness per
 *     quarterly submission — the only place with a quarter/year attached,
 *     so it's what powers the "did it go up or down" trend line. It only
 *     starts filling in once seniors begin submitting quarterly updates.
 */
trait HasIllnessStats
{
    /**
     * Top N illnesses by how many seniors currently have them.
     */
    protected function topIllnesses(int $limit = 5)
    {
        return DB::table('senior_illnesses')
            ->join('seniors', 'seniors.id', '=', 'senior_illnesses.senior_id')
            ->select('illness_name', DB::raw('COUNT(*) as total'))
            ->where('seniors.active', 1)
            ->groupBy('illness_name')
            ->orderByDesc('total')
            ->limit($limit)
            ->get();
    }

    /**
     * Total illness reports per quarter, most recent N quarters, oldest
     * first (chart-ready order). Empty/low numbers on early quarters are
     * expected until a few quarters of updates have been submitted.
     */
    protected function quarterlyIllnessTrend(int $quarters = 8)
    {
        return DB::table('senior_health_updates as shu')
            ->join('seniors', 'seniors.id', '=', 'shu.senior_id')
            ->leftJoin('senior_health_update_illnesses as shui', 'shu.id', '=', 'shui.health_update_id')
            ->select('shu.year', 'shu.quarter', DB::raw('COUNT(shui.id) as total'))
            ->where('seniors.active', 1)
            ->groupBy('shu.year', 'shu.quarter')
            ->orderByDesc('shu.year')
            ->orderByDesc('shu.quarter')
            ->limit($quarters)
            ->get()
            ->sortBy([['year', 'asc'], ['quarter', 'asc']])
            ->values();
    }
}
