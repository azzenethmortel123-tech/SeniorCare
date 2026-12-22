<?php

namespace App\Services;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSWD Social Pension (RA 11916) in the Financial Incentives module. It uses the same batches and
 * applications as the age incentives, with three differences:
 *  - only seniors who meet the four conditions (PensionConditions) can apply;
 *  - the DSWD gives a number of slots, so the applicants are ranked and the OSCA Head chooses who is submitted;
 *  - whoever is not chosen or not yet approved stays on the waiting list and moves to the next batch.
 * An approved senior becomes a social pensioner; the payouts then come from the pension roster.
 */
class SocialPension
{
    public const PROGRAM = 'social_pension';

    /** Points of the ranking. Decision support only: the OSCA Head decides. */
    public const POINTS = ['age_per_year' => 1, 'age_max' => 40, 'condition' => 20, 'wait_per_month' => 1, 'wait_max' => 24];

    private const SERIOUS_ILLNESS = '/heart|puso|cancer|kanser|tumor|stroke|kidney|bato|dialysis|renal|tubercul|\btb\b|diabet|parkinson|alzheimer|dementia|epilep|copd|emphysema|cirrhosis|liver/i';

    public static function is(?string $program): bool
    {
        return $program === self::PROGRAM;
    }

    public static function isSlug(?string $slug): bool
    {
        return str_starts_with((string) $slug, self::PROGRAM . '_incentive_');
    }

    /** Columns needed to tell if a senior may apply, for queries that list many seniors. */
    public static function columns(): array
    {
        return PensionConditions::ready()
            ? array_map(fn ($column) => "seniors.{$column}", [...array_column(PensionConditions::QUESTIONS, 0), 'social_pensioner'])
            : [];
    }

    /** "qualified", "pensioner" (already receives it), "unasked" (the Barangay has not asked the four questions) or "unqualified". */
    public static function standing(object $senior): string
    {
        if (!PensionConditions::ready()) {
            return 'unasked';
        }
        // A row selected without the columns.
        if ($senior instanceof \stdClass && !property_exists($senior, 'social_pension_no_other_pension')) {
            $senior = DB::table('seniors')->find($senior->id) ?? $senior;
        }
        if (($senior->social_pensioner ?? null) === 'Yes' || isset(self::onRoster()[(int) $senior->id])) {
            return 'pensioner';
        }

        return match (PensionConditions::met($senior)) {
            null => 'unasked',
            count(PensionConditions::QUESTIONS) => 'qualified',
            default => 'unqualified',
        };
    }

    /**
     * Seniors the DSWD approved (social pensioner "Yes", from the Financial Incentives batch) who are not on
     * the active pension roster yet, so they would miss the next payout: ids.
     */
    public static function notOnRoster(): array
    {
        if (!Schema::hasColumn('seniors', 'social_pensioner')) {
            return [];
        }
        $onRoster = self::onRoster();

        return DB::table('seniors')->where('status', 'Approved')->where('active', 1)
            ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0))
            ->where('social_pensioner', 'Yes')
            ->pluck('id')->map(fn ($id) => (int) $id)
            ->reject(fn ($id) => isset($onRoster[$id]))->values()->all();
    }

    /** Seniors on the current pension roster: id => true. */
    private static function onRoster(): array
    {
        $key = self::class . '.roster';
        if (!app()->bound($key)) {
            $rosterId = Schema::hasTable('social_pension_roster_entries')
                ? DB::table('social_pension_roster_imports')->where('status', 'active')->max('id') : null;
            app()->instance($key, $rosterId
                ? DB::table('social_pension_roster_entries')->where('import_id', $rosterId)->where('status', 'matched')
                    ->whereNotNull('senior_id')->pluck('senior_id')->mapWithKeys(fn ($id) => [(int) $id => true])->all()
                : []);
        }

        return app($key);
    }

    /** Approved seniors whose four questions are not answered yet, so they cannot apply. */
    public static function notAsked(?int $barangayId = null): int
    {
        return PensionConditions::ready()
            ? DB::table('seniors')->where('status', 'Approved')->where('active', 1)
                ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
                ->where(fn ($q) => $q->whereNull('social_pensioner')->orWhere('social_pensioner', '!=', 'Yes'))
                ->where(function ($q) {
                    foreach (array_column(PensionConditions::QUESTIONS, 0) as $column) {
                        $q->orWhereNull($column);
                    }
                })->count()
            : 0;
    }

    /** How a step is named for this program; null keeps the usual name. */
    public static function stepLabel(?string $step): ?string
    {
        return [
            SeniorIncentives::ENDORSED => 'With DSWD',
            SeniorIncentives::CLAIMED => 'Approved by DSWD',
        ][$step ?? ''] ?? null;
    }

    /**
     * The verified applicants of a batch, highest priority first: rank, points, reasons, waiting since, and
     * whether they still qualify. The older senior comes first on a tie, then whoever applied earlier.
     */
    public static function ranking(int $batchId, string $step = SeniorIncentives::VERIFIED): Collection
    {
        $mobility = Schema::hasColumn('seniors', 'mobility_status');
        $rows = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('service_applications.application_batch_id', $batchId)
            ->where('service_applications.service_slug', 'like', self::PROGRAM . '_incentive_%')
            ->where('service_applications.step_status', $step)
            ->get(array_merge([
                'service_applications.id as application_id', 'service_applications.applied_at', 'service_applications.created_at',
                'seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.active', 'seniors.is_deceased', 'seniors.status',
                'barangays.name as barangay_name',
            ], self::columns(), Schema::hasColumn('seniors', 'is_pwd') ? ['seniors.is_pwd'] : [], $mobility ? ['seniors.mobility_status'] : []));
        $illnesses = Schema::hasTable('senior_illnesses')
            ? DB::table('senior_illnesses')->whereIn('senior_id', $rows->pluck('id'))->get(['senior_id', 'illness_name'])->groupBy('senior_id')
            : collect();

        return $rows->map(function ($row) use ($illnesses) {
            $age = SeniorIncentives::ageOf($row);
            $since = Carbon::parse($row->applied_at ?? $row->created_at);
            $months = max(0, (int) $since->diffInMonths(now()));
            $conditions = collect([
                !empty($row->is_pwd) ? 'PWD' : null,
                ($row->mobility_status ?? null) === 'Bedridden' ? 'Bedridden' : null,
            ])->merge($illnesses->get($row->id, collect())->pluck('illness_name')->filter(fn ($name) => preg_match(self::SERIOUS_ILLNESS, (string) $name)))
                ->filter()->unique()->values();

            $row->full_name = "{$row->last_name}, {$row->first_name}";
            $row->current_age = $age;
            $row->since = $since;
            $row->age_points = min(self::POINTS['age_max'], max(0, $age - 60) * self::POINTS['age_per_year']);
            $row->condition_points = $conditions->isNotEmpty() ? self::POINTS['condition'] : 0;
            $row->wait_points = min(self::POINTS['wait_max'], $months * self::POINTS['wait_per_month']);
            $row->points = $row->age_points + $row->condition_points + $row->wait_points;
            $row->conditions = $conditions->implode(', ');
            $row->months = $months;
            // Their situation may have changed while waiting.
            $row->problem = match (true) {
                !empty($row->is_deceased) || !$row->active || $row->status !== 'Approved' => 'Record is no longer active',
                self::standing($row) === 'pensioner' => 'Already a social pensioner',
                self::standing($row) !== 'qualified' => 'No longer meets the 4 conditions',
                default => null,
            };

            return $row;
        })->sort(fn ($a, $b) => [$a->problem !== null, -$a->points, $a->birthdate, $a->since->timestamp, $a->application_id]
            <=> [$b->problem !== null, -$b->points, $b->birthdate, $b->since->timestamp, $b->application_id])
            ->values()->each(fn ($row, $index) => $row->rank = $index + 1);
    }

    /** Application ids the ranking suggests for the slots of a batch. */
    public static function suggested(object $batch, ?Collection $ranking = null): array
    {
        $ranking ??= self::ranking((int) $batch->id);

        return $ranking->whereNull('problem')->when($batch->slots ?? null, fn ($rows, $slots) => $rows->take((int) $slots))
            ->pluck('application_id')->map(fn ($id) => (int) $id)->values()->all();
    }

    /** Everyone still waiting joins the new batch and keeps the date they applied. Returns how many. */
    public static function carryOver(int $batchId): int
    {
        $waiting = DB::table('service_applications')
            ->where('service_slug', 'like', self::PROGRAM . '_incentive_%')
            ->whereIn('step_status', [SeniorIncentives::PENDING, SeniorIncentives::VERIFIED])
            ->where(fn ($q) => $q->whereNull('application_batch_id')->orWhere('application_batch_id', '!=', $batchId))
            ->get(['id', 'senior_id']);
        if ($waiting->isEmpty()) {
            return 0;
        }
        DB::table('service_applications')->whereIn('id', $waiting->pluck('id'))->update(['application_batch_id' => $batchId]);
        Notification::notifySeniors($waiting->pluck('senior_id'), 'status_update', 'Kasama ka pa rin sa Social Pension',
            'May bagong pasahan para sa DSWD Social Pension. Nasa listahan ka na, hindi na kailangang mag-apply ulit.', route('senior.incentives'));

        return $waiting->count();
    }

    /**
     * The DSWD answered: the chosen applications are approved and those seniors become social pensioners.
     * The others go back to the waiting list. Returns [approved, back to the waiting list].
     */
    public static function approve(object $batch, array $approvedIds): array
    {
        $rows = DB::table('service_applications')->where('application_batch_id', $batch->id)
            ->where('service_slug', 'like', self::PROGRAM . '_incentive_%')
            ->where('step_status', SeniorIncentives::ENDORSED)->get(['id', 'senior_id']);
        $approved = $back = 0;
        foreach ($rows as $row) {
            if (in_array((int) $row->id, $approvedIds, true)) {
                if (SeniorIncentives::approveSocialPension((int) $row->id)) {
                    DB::table('seniors')->where('id', $row->senior_id)->update(['social_pensioner' => 'Yes']);
                    $approved++;
                }
            } elseif (SeniorIncentives::backToWaitingList((int) $row->id)) {
                $back++;
            }
        }

        return [$approved, $back];
    }
}
