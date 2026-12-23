<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSS: how many registered seniors reach an age-incentive milestone in a year, and how much each program
 * will need. A senior counts when the age they turn that year starts a bracket (or is a yearly age) of the
 * program, using the brackets and amounts set by the OSCA Head. The DSWD Social Pension is left out
 * because the DSWD funds and decides it.
 */
class BudgetProjection
{
    /** Years the Head can look at: this year and the next two. */
    public static function years(): array
    {
        $now = (int) today()->year;

        return [$now, $now + 1, $now + 2];
    }

    public static function for(int $year): array
    {
        $programs = collect(SeniorIncentives::programs(true))
            ->reject(fn ($program, $key) => SocialPension::is($key))
            ->map(fn ($program) => ['label' => $program['label'], 'agency' => $program['agency'], 'count' => 0, 'amount' => 0, 'milestones' => []])
            ->all();

        $result = ['year' => $year, 'programs' => $programs, 'barangays' => [], 'seniors' => 0, 'count' => 0, 'amount' => 0, 'no_birthdate' => 0];
        if (!$programs || !Schema::hasTable('seniors')) {
            return $result;
        }

        foreach (self::seniors() as $senior) {
            if (empty($senior->birthdate)) {
                $result['no_birthdate']++;
                continue;
            }
            $result['seniors']++;
            $age = $year - Carbon::parse($senior->birthdate)->year;
            $place = $senior->barangay ?: 'No barangay';

            foreach (array_keys($programs) as $key) {
                if (SeniorIncentives::bracketFor($key, $age) !== $age) {
                    continue; // not the first age of a bracket (or nothing at this age)
                }
                $amount = SeniorIncentives::amount($key, $age);
                if ($amount <= 0) {
                    continue;
                }

                $program = &$result['programs'][$key];
                $program['count']++;
                $program['amount'] += $amount;
                $program['milestones'][$age] ??= ['label' => SeniorIncentives::bracketLabel($key, $age), 'each' => $amount, 'count' => 0, 'amount' => 0];
                $program['milestones'][$age]['count']++;
                $program['milestones'][$age]['amount'] += $amount;
                unset($program);

                $result['barangays'][$place][$key]['count'] = ($result['barangays'][$place][$key]['count'] ?? 0) + 1;
                $result['barangays'][$place][$key]['amount'] = ($result['barangays'][$place][$key]['amount'] ?? 0) + $amount;
                $result['count']++;
                $result['amount'] += $amount;
            }
        }

        foreach ($result['programs'] as &$program) {
            ksort($program['milestones']);
        }
        unset($program);
        ksort($result['barangays']);

        return $result;
    }

    /** Living, active, approved seniors (the same ones who can apply for an incentive). */
    private static function seniors()
    {
        $query = DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.status', 'Approved');
        if (Schema::hasColumn('seniors', 'active')) {
            $query->where('seniors.active', 1);
        }
        if (Schema::hasColumn('seniors', 'is_deceased')) {
            $query->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0));
        }

        return $query->orderBy('seniors.id')->select(['seniors.id', 'seniors.birthdate', 'barangays.name as barangay'])->cursor();
    }
}
