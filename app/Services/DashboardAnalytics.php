<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Analytics" cards on the admin dashboards: quarterly health update answered, seniors per barangay,
 * seniors per age group, events per month, pension claim rate and financial incentives this year.
 * Simple counts only, drawn with plain HTML bars (no chart library).
 * With a barangay, everything is of that barangay only, and the claim rate is per month.
 * $cards: the cards to show (all when null).
 */
class DashboardAnalytics
{
    public const CARDS = ['health', 'barangays', 'ages', 'incentives', 'events', 'claims'];

    private static ?int $barangayId = null;

    public static function build(?int $barangayId = null, ?array $cards = null): array
    {
        $safe = fn (callable $build, $fallback) => rescue($build, $fallback, false);
        self::$barangayId = $barangayId;
        $cards = $cards ?? self::CARDS;
        if ($barangayId) {
            $cards = array_diff($cards, ['barangays']);
        }
        $builders = [
            'health' => [fn () => self::healthUpdate(), ['answered' => 0, 'total' => 0]],
            'barangays' => [fn () => self::perBarangay(), []],
            'ages' => [fn () => self::ageGroups(), []],
            'incentives' => [fn () => self::incentives(), []],
            'events' => [fn () => self::eventsPerMonth(), []],
            'claims' => [fn () => $barangayId ? self::claimRateByMonth() : self::claimRate(), []],
        ];
        $data = [];
        foreach ($cards as $card) {
            $data[$card] = $safe(...$builders[$card]);
        }
        self::$barangayId = null;

        return $data + ['year' => now()->year, 'quarter' => now()->quarter, 'scoped' => (bool) $barangayId];
    }

    private static function active()
    {
        return DB::table('seniors')->where('seniors.status', 'Approved')->where('seniors.active', 1)
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->when(self::$barangayId, fn ($q, $id) => $q->where('seniors.barangay_id', $id));
    }

    /**
     * [program label => applied, in process, given, rejected] of incentive applications made this year.
     * Social Pension "given" means approved by the DSWD.
     */
    private static function incentives(): array
    {
        if (!Schema::hasTable('service_applications')) {
            return [];
        }
        $rows = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where(fn ($q) => SeniorIncentives::onlyIncentives($q, 'service_applications.service_slug'))
            ->whereYear('service_applications.applied_at', now()->year)
            ->when(self::$barangayId, fn ($q, $id) => $q->where('seniors.barangay_id', $id))
            ->get(['service_applications.service_slug', 'service_applications.step_status']);
        $result = [];
        foreach (SeniorIncentives::programs() as $key => $rules) {
            $mine = $rows->filter(fn ($row) => SeniorIncentives::programOf($row->service_slug) === $key);
            if ($mine->isEmpty() && !($rules['active'] ?? false)) {
                continue;
            }
            $result[$rules['label']] = [
                'applied' => $mine->count(),
                'given' => $mine->where('step_status', SeniorIncentives::CLAIMED)->count(),
                'rejected' => $mine->where('step_status', SeniorIncentives::REJECTED)->count(),
                'in_process' => $mine->whereNotIn('step_status', [SeniorIncentives::CLAIMED, SeniorIncentives::REJECTED])->count(),
            ];
        }

        return $result;
    }

    /** ['Jan' => ['claimed' => n, 'total' => n], ...] for this barangay, months with a release only. */
    private static function claimRateByMonth(): array
    {
        if (!Schema::hasTable('allowances')) {
            return [];
        }
        $result = [];
        DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->where('seniors.barangay_id', self::$barangayId)
            ->whereYear('allowances.date_released', now()->year)
            ->orderBy('allowances.date_released')
            ->get(['allowances.date_released', 'allowances.status'])
            ->each(function ($row) use (&$result) {
                $month = \Carbon\Carbon::parse($row->date_released)->format('F');
                $result[$month] ??= ['claimed' => 0, 'total' => 0];
                $result[$month]['total']++;
                $result[$month]['claimed'] += $row->status === 'Claimed' ? 1 : 0;
            });

        return $result;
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
