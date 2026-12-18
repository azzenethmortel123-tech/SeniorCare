<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Analytics" cards on the admin dashboard: quarterly health update answered, seniors per barangay,
 * seniors per age group, events per month and pension claim rate per barangay. Simple counts only,
 * drawn with plain HTML bars (no chart library).
 */
class DashboardAnalytics
{
    public static function build(): array
    {
        $safe = fn (callable $build, $fallback) => rescue($build, $fallback, false);

        return [
            'health' => $safe(fn () => self::healthUpdate(), ['answered' => 0, 'total' => 0]),
            'barangays' => $safe(fn () => self::perBarangay(), []),
            'ages' => $safe(fn () => self::ageGroups(), []),
            'events' => $safe(fn () => self::eventsPerMonth(), []),
            'claims' => $safe(fn () => self::claimRate(), []),
            'year' => now()->year,
            'quarter' => now()->quarter,
        ];
    }

    private static function active()
    {
        return DB::table('seniors')->where('seniors.status', 'Approved')->where('seniors.active', 1)
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0));
    }

    private static function healthUpdate(): array
    {
        $total = self::active()->count();
        $answered = Schema::hasTable('senior_health_updates')
            ? self::active()->whereIn('seniors.id', DB::table('senior_health_updates')->where('quarter', now()->quarter)->where('year', now()->year)->select('senior_id'))->count()
            : 0;

        return ['answered' => $answered, 'total' => $total];
    }

    /** [name => count], most first. */
    private static function perBarangay(): array
    {
        return self::active()->join('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->groupBy('barangays.name')->orderByDesc(DB::raw('COUNT(*)'))->orderBy('barangays.name')
            ->pluck(DB::raw('COUNT(*) as total'), 'barangays.name')
            ->map(fn ($v) => (int) $v)->all();
    }

    /** ['60-69' => n, ...] from the birthdate (or the saved age). */
    private static function ageGroups(): array
    {
        $groups = ['60–69' => 0, '70–79' => 0, '80–89' => 0, '90+' => 0];
        foreach (self::active()->get(['seniors.birthdate', 'seniors.age']) as $senior) {
            $age = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->age : (int) $senior->age;
            $key = match (true) { $age >= 90 => '90+', $age >= 80 => '80–89', $age >= 70 => '70–79', default => '60–69' };
            $groups[$key]++;
        }

        return $groups;
    }

    /** 12 months of this year: events not rejected. */
    private static function eventsPerMonth(): array
    {
        $months = array_fill(1, 12, 0);
        if (!Schema::hasTable('events')) {
            return $months;
        }
        $dates = DB::table('events')->whereYear('date', now()->year)
            ->when(Schema::hasColumn('events', 'approval_status'), fn ($q) => $q->where(fn ($i) => $i->whereNull('approval_status')->orWhere('approval_status', '!=', 'rejected')))
            ->pluck('date');
        foreach ($dates as $date) {
            $months[(int) \Carbon\Carbon::parse($date)->month]++;
        }

        return $months;
    }

    /** [barangay => ['claimed' => n, 'total' => n]] for pensions and allowances released this year. */
    private static function claimRate(): array
    {
        if (!Schema::hasTable('allowances')) {
            return [];
        }

        return DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->join('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->whereYear('allowances.date_released', now()->year)
            ->groupBy('barangays.name')->orderBy('barangays.name')
            ->get(['barangays.name', DB::raw('COUNT(*) as total'), DB::raw("SUM(CASE WHEN allowances.status = 'Claimed' THEN 1 ELSE 0 END) as claimed")])
            ->mapWithKeys(fn ($row) => [$row->name => ['claimed' => (int) $row->claimed, 'total' => (int) $row->total]])
            ->all();
    }
}
