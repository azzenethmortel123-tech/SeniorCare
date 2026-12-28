<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSS: one ranking of the barangays, from measures the system already keeps (0 to 100 each):
 *  - records:    how complete the senior records are (Data Completeness, every field counted);
 *  - reach:      approved seniors served in the last 12 months (100 minus the Not Yet Reached share);
 *  - response:   new registrations moved forward (Interview, Approved or Rejected) within 7 days
 *                  (a registration acted on without a status history is left out, not guessed);
 *  - validation: seniors checked in the latest validation round;
 *  - pension:    pensions and allowances released in the last 12 months that were claimed.
 * The score is the average of the measures that have data; a measure without data is shown as "—"
 * and left out, so a barangay is never pulled down for something that did not happen there.
 * The suggestion names the weakest measure and where to fix it.
 */
class BarangayScorecard
{
    public const RESPONSE_DAYS = 7;

    public const MONTHS = 12;

    /** key => [label, what it measures, suggestion when it is the weakest] */
    public const MEASURES = [
        'records' => ['Complete records', 'Senior details filled in (phone, birthdate, IP, PhilHealth...)', 'Fill in the missing senior details'],
        'reach' => ['Seniors reached', 'Approved seniors served in the last 12 months', 'Visit or apply for the seniors not yet reached'],
        'response' => ['Fast response', 'New registrations acted on within 7 days', 'Interview new registrations within 7 days'],
        'validation' => ['Validation', 'Seniors checked in the latest validation round', 'Finish the validation round'],
        'pension' => ['Pension claimed', 'Pensions and allowances released in the last 12 months that were claimed', 'Follow up the seniors who did not claim'],
    ];

    /** @return Collection<int, object> one row per barangay, best first, with rank, score, grade, measures and the weakest one */
    public static function rows(): Collection
    {
        $barangays = DB::table('barangays')->orderBy('name')->pluck('name', 'id');
        $measures = [
            'records' => self::records(),
            'reach' => self::reach(),
            'response' => self::response(),
            'validation' => self::validation(),
            'pension' => self::pension(),
        ];

        $rows = $barangays->map(function ($name, $id) use ($measures) {
            $values = array_map(fn ($measure) => $measure[$id] ?? null, $measures);
            $known = array_filter($values, fn ($value) => $value !== null);
            $weakest = $known ? array_keys($known, min($known))[0] : null;
            $score = $known ? round(array_sum($known) / count($known)) : null;

            return (object) [
                'barangay_id' => (int) $id,
                'barangay' => $name,
                'values' => $values,
                'score' => $score,
                'grade' => self::grade($score),
                // Only worth a suggestion when there is something to improve.
                'weakest' => $weakest !== null && $known[$weakest] < 100 ? $weakest : null,
            ];
        })->filter(fn ($row) => $row->score !== null)
            ->sortBy([fn ($a, $b) => $b->score <=> $a->score, ['barangay', 'asc']])
            ->values();

        $rank = 0;
        $previous = null;
        foreach ($rows as $i => $row) {
            $rank = $row->score === $previous ? $rank : $i + 1; // same score, same rank
            $row->rank = $rank;
            $previous = $row->score;
        }

        return $rows;
    }

    /** [label, css tone] for a score. */
    public static function grade(?int $score): array
    {
        return match (true) {
            $score === null => ['No data', 'muted'],
            $score >= 85 => ['Good', 'green'],
            $score >= 70 => ['Fair', 'gold'],
            default => ['Needs help', 'red'],
        };
    }

    /** Where the Head can see the details of a measure for one barangay. */
    public static function link(string $measure, int $barangayId): ?string
    {
        return match ($measure) {
            'records' => route('admin.head.data_completeness', ['barangay' => $barangayId]),
            'reach' => route('admin.head.not_reached', ['barangay' => $barangayId]),
            default => null,
        };
    }

    /** @return array<int, int> barangay id => share of every checked field that is filled in */
    private static function records(): array
    {
        $summary = DataCompleteness::summary();
        $fields = count($summary['fields']);
        $out = [];
        foreach ($summary['rows'] as $row) {
            if ($row['barangay_id'] && $row['members'] && $fields) {
                $out[(int) $row['barangay_id']] = (int) round(100 * array_sum($row['have']) / ($row['members'] * $fields));
            }
        }

        return $out;
    }

    private static function reach(): array
    {
        return NotYetReached::summary()
            ->filter(fn ($row) => $row->barangay_id && $row->total)
            ->mapWithKeys(fn ($row) => [(int) $row->barangay_id => (int) round(100 - $row->percent)])
            ->all();
    }

    /** Registrations filed in the last 12 months (imports left out): acted on within 7 days, or still waiting past that. */
    private static function response(): array
    {
        if (!Schema::hasTable('senior_status_logs')) {
            return [];
        }
        $since = now()->subMonths(self::MONTHS);
        $deadline = now()->subDays(self::RESPONSE_DAYS);
        $seniors = DB::table('seniors')
            ->where('created_at', '>=', $since)
            ->when(Schema::hasColumn('seniors', 'registration_type'), fn ($q) => $q->where(fn ($w) => $w->whereNull('registration_type')->orWhere('registration_type', '!=', 'import')))
            ->get(['id', 'barangay_id', 'status', 'created_at']);
        if ($seniors->isEmpty()) {
            return [];
        }
        $firstAction = DB::table('senior_status_logs')
            ->whereIn('senior_id', $seniors->pluck('id'))
            ->whereIn('new_status', ['Interview', 'Approved', 'Rejected'])
            ->groupBy('senior_id')
            ->selectRaw('senior_id, min(created_at) as at')
            ->pluck('at', 'senior_id');

        $out = [];
        foreach ($seniors->groupBy('barangay_id') as $barangayId => $group) {
            $counted = 0;
            $onTime = 0;
            foreach ($group as $senior) {
                $acted = $firstAction[$senior->id] ?? null;
                $filed = \Illuminate\Support\Carbon::parse($senior->created_at);
                if (!$acted && ($filed->gt($deadline) || $senior->status !== 'Pending')) {
                    continue; // still within its 7 days, or acted on with no history kept: not counted
                }
                $counted++;
                $onTime += $acted && \Illuminate\Support\Carbon::parse($acted)->lte($filed->copy()->addDays(self::RESPONSE_DAYS)) ? 1 : 0;
            }
            if ($barangayId && $counted) {
                $out[(int) $barangayId] = (int) round(100 * $onTime / $counted);
            }
        }

        return $out;
    }

    /** The open validation round, or else the latest one. */
    private static function validation(): array
    {
        if (!SeniorValidation::ready()) {
            return [];
        }
        $round = SeniorValidation::openRound()
            ?? DB::table('senior_validation_rounds')->orderByDesc('id')->first();
        if (!$round) {
            return [];
        }

        return collect(SeniorValidation::progress($round))
            ->filter(fn ($row) => $row['total'] > 0)
            ->mapWithKeys(fn ($row) => [(int) $row['id'] => (int) round(100 * $row['checked'] / $row['total'])])
            ->all();
    }

    private static function pension(): array
    {
        if (!Schema::hasTable('allowances')) {
            return [];
        }

        // The payout date is on the release; older rows may only have it on the allowance itself.
        $hasReleases = Schema::hasTable('allowance_releases');
        $date = $hasReleases ? 'coalesce(allowance_releases.date_released, allowances.date_released)' : 'allowances.date_released';

        return DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->when($hasReleases, fn ($q) => $q->leftJoin('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id'))
            ->whereRaw("{$date} between ? and ?", [now()->subMonths(self::MONTHS)->toDateString(), today()->toDateString()])
            ->groupBy('seniors.barangay_id')
            ->selectRaw("seniors.barangay_id, count(*) as listed, sum(case when allowances.status = 'Claimed' then 1 else 0 end) as claimed")
            ->get()
            ->filter(fn ($row) => $row->barangay_id && $row->listed)
            ->mapWithKeys(fn ($row) => [(int) $row->barangay_id => (int) round(100 * $row->claimed / $row->listed)])
            ->all();
    }
}
