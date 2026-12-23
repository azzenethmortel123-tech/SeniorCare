<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSS: seniors who likely cannot come to a payout and may need a home visit. Points come from the record
 * (walking condition, disability, age, illness) and from payouts they missed in the last 12 months.
 * The DSS only suggests; the OSCA Head marks who gets a home visit, and the Barangay sees it on Payout Day.
 */
class HomeVisits
{
    /** Points needed to be suggested. A bedridden senior always reaches it. */
    public const THRESHOLD = 3;

    public const POINTS = [
        'bedridden' => [3, 'Bedridden'],
        'needs_help' => [2, 'Needs help walking'],
        'pwd' => [1, 'Person with disability'],
        'age90' => [1, 'Aged 90 or older'],
        'illness' => [1, 'Has a recorded illness'],
        'no_show' => [1, 'Missed a payout in the last 12 months (1 point each, up to 2)'],
    ];

    public static function ready(): bool
    {
        return Schema::hasColumn('seniors', 'home_visit_at');
    }

    /**
     * Living, active, approved seniors with points: suggested ones (score >= THRESHOLD) and those already
     * marked, highest score first. Optional barangay filter.
     */
    public static function list(?int $barangayId = null): Collection
    {
        $has = fn (string $column) => Schema::hasColumn('seniors', $column);
        $columns = array_filter([
            'seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.barangay_id', 'barangays.name as barangay',
            $has('mobility_status') ? 'seniors.mobility_status' : null,
            $has('is_pwd') ? 'seniors.is_pwd' : null,
            $has('phone') ? 'seniors.phone' : null,
            $has('address_line') ? 'seniors.address_line' : null,
            self::ready() ? 'seniors.home_visit_at' : null,
            self::ready() ? 'seniors.home_visit_by' : null,
        ]);
        $query = DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.status', 'Approved')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId));
        if ($has('active')) {
            $query->where('seniors.active', 1);
        }
        if ($has('is_deceased')) {
            $query->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0));
        }
        $seniors = $query->get($columns);
        if ($seniors->isEmpty()) {
            return collect();
        }

        $ids = $seniors->pluck('id');
        $ill = Schema::hasTable('senior_illnesses')
            ? DB::table('senior_illnesses')->whereIn('senior_id', $ids)->distinct()->pluck('senior_id')->flip()
            : collect();
        $noShows = Schema::hasTable('allowances') && Schema::hasTable('allowance_releases')
            ? DB::table('allowances')->join('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
                ->whereIn('allowances.senior_id', $ids)->where('allowances.status', 'No Show')
                ->where('allowance_releases.date_released', '>=', today()->subYear())
                ->groupBy('allowances.senior_id')->selectRaw('allowances.senior_id, count(*) as missed')->pluck('missed', 'senior_id')
            : collect();

        return $seniors->map(function ($senior) use ($ill, $noShows) {
            $reasons = [];
            $mobility = $senior->mobility_status ?? null;
            if ($mobility === 'Bedridden') {
                $reasons['bedridden'] = self::POINTS['bedridden'][0];
            } elseif ($mobility === 'Needs assistance') {
                $reasons['needs_help'] = self::POINTS['needs_help'][0];
            }
            if (!empty($senior->is_pwd)) {
                $reasons['pwd'] = 1;
            }
            if (!empty($senior->birthdate) && SeniorIncentives::ageOf($senior) >= 90) {
                $reasons['age90'] = 1;
            }
            if ($ill->has($senior->id)) {
                $reasons['illness'] = 1;
            }
            $missed = (int) ($noShows[$senior->id] ?? 0);
            if ($missed) {
                $reasons['no_show'] = min(2, $missed);
            }
            $senior->missed = $missed;
            $senior->score = array_sum($reasons);
            $senior->reasons = collect($reasons)->map(fn ($points, $key) => $key === 'no_show'
                ? "Missed {$missed} payout(s) (+{$points})"
                : self::POINTS[$key][1] . " (+{$points})")->values()->all();
            $senior->suggested = $senior->score >= self::THRESHOLD;
            $senior->marked = !empty($senior->home_visit_at);

            return $senior;
        })
            ->filter(fn ($senior) => $senior->suggested || $senior->marked)
            ->sortBy([['score', 'desc'], ['last_name', 'asc'], ['first_name', 'asc']])
            ->values();
    }

    /** id => true, for the seniors marked for a home visit (Payout Day). */
    public static function markedIds(iterable $seniorIds): array
    {
        $ids = collect($seniorIds)->filter()->unique()->values();
        if (!self::ready() || $ids->isEmpty()) {
            return [];
        }

        return DB::table('seniors')->whereIn('id', $ids)->whereNotNull('home_visit_at')->pluck('id')->mapWithKeys(fn ($id) => [(int) $id => true])->all();
    }

    /** The Head marks (or clears) a home visit. Logged. Returns the senior's name, or null if not found. */
    public static function mark(int $seniorId, bool $on): ?string
    {
        $senior = DB::table('seniors')->where('id', $seniorId)->first(['id', 'first_name', 'last_name', 'home_visit_at']);
        if (!$senior || !self::ready()) {
            return null;
        }
        $name = trim("{$senior->first_name} {$senior->last_name}");
        if ($on === !empty($senior->home_visit_at)) {
            return $name;
        }
        DB::table('seniors')->where('id', $seniorId)->update([
            'home_visit_at' => $on ? now() : null,
            'home_visit_by' => $on ? (string) (session('full_name') ?? session('username') ?? 'OSCA Head') : null,
        ]);
        rescue(fn () => app(AuditLogService::class)->log(
            $on ? 'home_visit_marked' : 'home_visit_cleared', 'senior', $seniorId, $name,
            $on ? 'Marked for a home visit on payout day.' : 'Home visit on payout day removed.'
        ), null, false);

        return $name;
    }
}
