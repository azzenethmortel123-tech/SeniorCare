<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSS: approved seniors the office has not served in the last 12 months — no service or incentive
 * application (other than a rejected one) and no pension or allowance claimed. Points show who is
 * hardest to reach on their own (no phone, no account, very old, PWD, trouble walking), so the
 * Barangay visits or calls them first. It only suggests; nothing is changed.
 */
class NotYetReached
{
    public const MONTHS = 12;

    /** key => [points, label] */
    public const POINTS = [
        'no_phone' => [2, 'No phone number (gets no SMS)'],
        'no_account' => [1, 'No online account'],
        'age90' => [2, 'Age 90 or older'],
        'age80' => [1, 'Age 80 to 89'],
        'pwd' => [1, 'PWD'],
        'mobility' => [1, 'Needs help walking or bedridden'],
    ];

    /** Not-yet-reached seniors, most points first (then oldest). Optional barangay filter. */
    public static function list(?int $barangayId = null): Collection
    {
        $seniors = self::approvedSeniors($barangayId);
        if ($seniors->isEmpty()) {
            return collect();
        }

        $since = now()->subMonths(self::MONTHS);
        $lastApplied = Schema::hasTable('service_applications')
            ? DB::table('service_applications')->whereIn('senior_id', $seniors->pluck('id'))->where('step_status', '<>', 'Rejected')
                ->groupBy('senior_id')->selectRaw('senior_id, max(coalesce(applied_at, created_at)) as at')->pluck('at', 'senior_id')
            : collect();
        $lastClaimed = Schema::hasTable('allowances')
            ? DB::table('allowances')->whereIn('senior_id', $seniors->pluck('id'))->where('status', 'Claimed')
                ->groupBy('senior_id')->selectRaw('senior_id, max(coalesce(claimed_at, date_released, updated_at)) as at')->pluck('at', 'senior_id')
            : collect();

        return $seniors->map(function ($senior) use ($lastApplied, $lastClaimed) {
            $dates = array_filter([$lastApplied[$senior->id] ?? null, $lastClaimed[$senior->id] ?? null]);
            $senior->last_reached = $dates ? Carbon::parse(max($dates)) : null;

            return $senior;
        })
            ->filter(fn ($senior) => !$senior->last_reached || $senior->last_reached->lt($since))
            ->map(fn ($senior) => self::score($senior))
            ->sortBy([['score', 'desc'], ['age', 'desc'], ['last_name', 'asc'], ['first_name', 'asc']])
            ->values();
    }

    /** Per barangay: approved seniors, how many were not reached, and the share. Worst first. */
    public static function summary(): Collection
    {
        $all = self::approvedSeniors(null)->countBy('barangay_id');
        $notReached = self::list(null)->countBy('barangay_id');
        $names = DB::table('barangays')->pluck('name', 'id');

        return $all->map(fn ($total, $barangayId) => (object) [
            'barangay_id' => (int) $barangayId,
            'barangay' => $names[$barangayId] ?? '—',
            'total' => (int) $total,
            'not_reached' => (int) ($notReached[$barangayId] ?? 0),
            'percent' => $total ? round(100 * ($notReached[$barangayId] ?? 0) / $total) : 0,
        ])->sortBy([['percent', 'desc'], ['barangay', 'asc']])->values();
    }

    private static function score(object $senior): object
    {
        $senior->age = SeniorIncentives::ageOf($senior);
        $senior->has_phone = filled($senior->phone ?? null);
        $senior->has_account = filled($senior->username ?? null) && filled($senior->password ?? null);

        $reasons = [];
        if (!$senior->has_phone) {
            $reasons[] = 'no_phone';
        }
        if (!$senior->has_account) {
            $reasons[] = 'no_account';
        }
        if ($senior->age >= 90) {
            $reasons[] = 'age90';
        } elseif ($senior->age >= 80) {
            $reasons[] = 'age80';
        }
        if (!empty($senior->is_pwd)) {
            $reasons[] = 'pwd';
        }
        if (in_array($senior->mobility_status ?? null, ['Bedridden', 'Needs assistance'], true)) {
            $reasons[] = 'mobility';
        }

        $senior->score = array_sum(array_map(fn ($key) => self::POINTS[$key][0], $reasons));
        $senior->reasons = array_map(fn ($key) => self::POINTS[$key][1], $reasons);
        unset($senior->password);

        return $senior;
    }

    private static function approvedSeniors(?int $barangayId): Collection
    {
        if (!Schema::hasTable('seniors')) {
            return collect();
        }
        $has = fn (string $column) => Schema::hasColumn('seniors', $column);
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

        return $query->get(array_values(array_filter([
            'seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.barangay_id', 'barangays.name as barangay',
            $has('age') ? 'seniors.age' : null,
            $has('osca_id_no') ? 'seniors.osca_id_no' : null,
            $has('phone') ? 'seniors.phone' : null,
            $has('username') ? 'seniors.username' : null,
            $has('password') ? 'seniors.password' : null,
            $has('is_pwd') ? 'seniors.is_pwd' : null,
            $has('mobility_status') ? 'seniors.mobility_status' : null,
            $has('address_line') ? 'seniors.address_line' : null,
        ])));
    }
}
