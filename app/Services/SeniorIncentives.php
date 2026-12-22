<?php

namespace App\Services;

use App\Mail\ServiceApplicationUpdateMail;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

/**
 * Age-based cash incentives from three programs. A senior may receive all three.
 *  - Provincial (PSWDO): one claim per age bracket from 85 (85-89, 90-94, 95-99) and once at 100.
 *  - Municipal (MSWDO Bansud): one claim per age bracket from 85, then every year from 101.
 *  - National ECAP (NCSC): exact ages 80, 85, 90, 95 and 100; can be applied for 6 months before the birthday.
 *
 * Claims are service applications (slug {program}_incentive_{first age of the bracket}) handled by OSCA:
 * Pending > Verified > Endorsed (masterlist of the batch to the agency) > Scheduled (payout) > Claimed.
 * The bracket the senior is in now can be applied for. A bracket that ended without a claim (for example
 * because no batch opened in time) can still be applied for during LATE_GRACE_MONTHS after it ended.
 */
class SeniorIncentives
{
    /** Requirement text of each program: label, plus the copy asked for (photocopy, original). */
    private const COPY_LABELS = ['photocopy' => 'photocopy', 'original' => 'original'];

    /**
     * Every age incentive the OSCA Head set up (osca_services with service_type "age_incentive"),
     * keyed by program key: label, source, agency, prefix, tiers (first age => amount), until, yearly_from,
     * yearly_amount, exact, apply_months_before, requirements (labels), requirement_rows, active, service_id.
     * Nothing is written in the code: brackets and amounts come from osca_service_tiers.
     */
    public static function programs(bool $activeOnly = false): array
    {
        $id = self::class . '.programs';
        if (!app()->bound($id)) {
            app()->instance($id, self::loadPrograms());
        }
        $programs = app($id);

        return $activeOnly ? array_filter($programs, fn ($program) => $program['active']) : $programs;
    }

    /** Read again after the Head changes a service (and between tests). */
    public static function flush(): void
    {
        app()->forgetInstance(self::class . '.programs');
    }

    private static function loadPrograms(): array
    {
        if (!Schema::hasTable('osca_service_tiers') || !Schema::hasColumn('osca_services', 'program_key')) {
            return [];
        }
        $services = DB::table('osca_services')
            ->leftJoin('service_subclasses', 'service_subclasses.id', '=', 'osca_services.subclass_id')
            ->where('osca_services.service_type', 'age_incentive')
            ->whereNotNull('osca_services.program_key')
            ->orderBy('service_subclasses.sort_order')
            ->orderBy('osca_services.id')
            ->get(['osca_services.*', 'service_subclasses.name as subclass_name', 'service_subclasses.agency as subclass_agency', 'service_subclasses.is_active as subclass_active']);
        $tiers = DB::table('osca_service_tiers')->whereIn('service_id', $services->pluck('id'))->orderBy('age_from')->get()->groupBy('service_id');
        $requirements = DB::table('osca_service_requirements')->whereIn('service_id', $services->pluck('id'))
            ->orderBy('sort_order')->orderBy('id')->get()->groupBy('service_id');

        $programs = [];
        foreach ($services as $service) {
            $rows = collect($requirements->get($service->id, []))->values();
            $programs[$service->program_key] = [
                'label' => $service->title,
                'source' => $service->source ?: ($service->subclass_name ?? $service->title),
                'agency' => $service->subclass_agency ?: ($service->office ?: 'OSCA'),
                'description' => (string) $service->description,
                'prefix' => $service->program_key . '_incentive_',
                'tiers' => collect($tiers->get($service->id, []))->mapWithKeys(fn ($tier) => [(int) $tier->age_from => (float) $tier->amount])->all(),
                // Age groups (60-69, 70-79): where each one ends. Brackets have none (they run to the next one).
                'tier_ends' => collect($tiers->get($service->id, []))->filter(fn ($tier) => isset($tier->age_to) && $tier->age_to !== null)
                    ->mapWithKeys(fn ($tier) => [(int) $tier->age_from => (int) $tier->age_to])->all(),
                'until' => $service->until_age ? (int) $service->until_age : null,
                'yearly_from' => $service->yearly_from ? (int) $service->yearly_from : null,
                'yearly_amount' => (float) ($service->yearly_amount ?? 0),
                'plaque_at' => null,
                'exact' => (bool) $service->exact_ages,
                'apply_months_before' => (int) $service->apply_months_before,
                'requirements' => $rows->pluck('label')->all(),
                'requirement_rows' => $rows->all(),
                'active' => $service->status === 'Active' && ($service->subclass_active ?? 1),
                'age_rule' => $service->age_rule ?? ($service->exact_ages ? 'specific' : 'brackets'),
                'service_id' => (int) $service->id,
                'location' => $service->location ?? null,
                'form_name' => filled($service->form_path ?? null) ? ($service->form_name ?: basename($service->form_path)) : null,
                'subclass_id' => $service->subclass_id ? (int) $service->subclass_id : null,
            ];
        }

        return $programs;
    }

    public const PENDING = 'Pending';
    public const VERIFIED = 'Verified';
    public const ENDORSED = 'Endorsed';
    public const SCHEDULED = 'Scheduled';
    public const CLAIMED = 'Claimed';
    public const REJECTED = 'Rejected';

    /** The steps a senior sees on an incentive application. */
    public const FLOW = [self::PENDING, self::VERIFIED, self::ENDORSED, self::SCHEDULED, self::CLAIMED];

    /** Still being processed (older statuses included for applications made before this flow). */
    public const IN_PROCESS = [self::PENDING, self::VERIFIED, self::ENDORSED, 'Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup'];

    public const PAYOUT_MODES = ['onsite' => 'On-site payout', 'house_to_house' => 'House-to-house (bedridden)', 'digital' => 'Bank / e-wallet transfer'];

    /** Days before a bracket ends when an unclaimed one is listed as "ending soon". */
    public const ENDING_SOON_DAYS = 60;

    /** Days a senior has to upload a returned requirement (never ending before the batch deadline). */
    public const CORRECTION_DAYS = 7;

    /**
     * Months after a bracket ends when an unclaimed one can still be applied for (late claim). For the national
     * cash gift this follows RA 11982 (claim "within one (1) year from reaching the ages"); the provincial and
     * municipal programs use the same period until their own rules are confirmed.
     */
    public const LATE_GRACE_MONTHS = 12;

    // ---------------------------------------------------------------- program rules

    public static function program(string $program): array
    {
        return self::rules($program);
    }

    /** Rules of a program; a program that was removed gives empty rules instead of an error. */
    private static function rules(?string $program): array
    {
        return self::programs()[$program ?? ''] ?? [
            'label' => 'Incentive', 'source' => '', 'agency' => 'OSCA', 'description' => '', 'prefix' => ($program ?? 'none') . '_incentive_',
            'tiers' => [], 'tier_ends' => [], 'until' => null, 'yearly_from' => null, 'yearly_amount' => 0, 'plaque_at' => null, 'exact' => false,
            'apply_months_before' => 0, 'requirements' => [], 'requirement_rows' => [], 'active' => false, 'service_id' => null, 'subclass_id' => null, 'age_rule' => 'all',
        ];
    }

    public static function programOf(?string $slug): ?string
    {
        foreach (self::programs() as $key => $program) {
            if (str_starts_with((string) $slug, $program['prefix'])) {
                return $key;
            }
        }

        return null;
    }

    public static function isIncentive(?string $slug): bool
    {
        return self::programOf($slug) !== null;
    }

    public static function slug(string $program, int $milestone): string
    {
        return self::rules($program)['prefix'] . $milestone;
    }

    public static function milestoneOf(?string $slug): ?int
    {
        $program = self::programOf($slug);

        return $program ? (int) substr($slug, strlen(self::rules($program)['prefix'])) : null;
    }

    /** Leaves incentive applications out of a service_applications query (they are handled by OSCA, not the Federation). */
    public static function excludeFrom($query, string $column = 'service_slug')
    {
        $prefixes = array_column(self::programs(), 'prefix');
        if ($prefixes === []) {
            return $query;
        }

        return $query->where(function ($outer) use ($column, $prefixes) {
            $outer->whereNull($column)->orWhere(function ($inner) use ($column, $prefixes) {
                foreach ($prefixes as $prefix) {
                    $inner->where($column, 'not like', $prefix . '%');
                }
            });
        });
    }

    /** Only incentive applications (of the given programs, or all). Matches nothing when there are none. */
    public static function onlyIncentives($query, string $column = 'service_slug', ?array $programKeys = null)
    {
        $programs = self::programs();
        $prefixes = collect($programKeys ?? array_keys($programs))
            ->map(fn ($key) => $programs[$key]['prefix'] ?? null)->filter()->values()->all();

        return $query->where(function ($q) use ($column, $prefixes) {
            if ($prefixes === []) {
                $q->whereRaw('1 = 0');
            }
            foreach ($prefixes as $prefix) {
                $q->orWhere($column, 'like', $prefix . '%');
            }
        });
    }

    public static function ageOf(?object $senior): int
    {
        if (!empty($senior->birthdate)) {
            return Carbon::parse($senior->birthdate)->age;
        }

        return (int) ($senior->age ?? 0);
    }

    /** First age of the bracket this age falls in, or null when the program gives nothing at this age. */
    public static function bracketFor(string $program, int $age): ?int
    {
        $rules = self::rules($program);
        if ($rules['exact']) {
            return isset($rules['tiers'][$age]) ? $age : null;
        }
        if ($rules['yearly_from'] && $age >= $rules['yearly_from']) {
            return $age;
        }
        // A program that stops at an age (Provincial: the last grant is at 100).
        if (!empty($rules['until']) && $age > $rules['until']) {
            return null;
        }

        $start = collect(array_keys($rules['tiers']))->filter(fn ($start) => $start <= $age)->last();
        // Between two age groups (e.g. 70-74 and 80-84), a 77-year-old gets nothing.
        if ($start !== null && isset($rules['tier_ends'][$start]) && $age > $rules['tier_ends'][$start]) {
            return null;
        }

        return $start;
    }

    /** The age right after the bracket ends ("75-79" ends at 80). */
    private static function bracketEnd(string $program, int $milestone): int
    {
        if (SocialPension::is($program)) {
            return 200; // every age from 60
        }
        $rules = self::rules($program);
        if ($rules['exact'] || $milestone >= ($rules['yearly_from'] ?? PHP_INT_MAX)) {
            return $milestone + 1;
        }
        if (isset($rules['tier_ends'][$milestone])) {
            return $rules['tier_ends'][$milestone] + 1;
        }

        return collect(array_keys($rules['tiers']))->first(fn ($start) => $start > $milestone)
            ?? ($rules['yearly_from'] ?? $milestone + 1);
    }

    /** "75-79", "99", "103" */
    public static function bracketLabel(string $program, int $milestone): string
    {
        if (SocialPension::is($program)) {
            return "{$milestone} and up";
        }
        $last = self::bracketEnd($program, $milestone) - 1;

        return $last === $milestone ? (string) $milestone : "{$milestone}-{$last}";
    }

    public static function amount(string $program, int $milestone): int
    {
        return self::rules($program)['tiers'][$milestone] ?? self::rules($program)['yearly_amount'];
    }

    public static function amountLabel(string $program, int $milestone): string
    {
        $label = '₱' . number_format(self::amount($program, $milestone), 2) . (SocialPension::is($program) ? ' a month' : '');

        return self::rules($program)['plaque_at'] === $milestone ? $label . ' & plaque of recognition' : $label;
    }

    /** Catalog entry for an incentive slug, or null for any other service. */
    public static function service(?string $slug): ?array
    {
        $program = self::programOf($slug);
        if (!$program) {
            return null;
        }
        $rules = self::rules($program);
        $milestone = self::milestoneOf($slug);
        $bracket = self::bracketLabel($program, $milestone);
        $pension = SocialPension::is($program);

        return [
            'title' => $pension ? $rules['label'] : "{$rules['label']} ({$bracket} years old) - " . self::amountLabel($program, $milestone),
            'description' => $pension ? $rules['description'] . " May limitadong slots ang {$rules['agency']}; ang hindi pa napili ay mananatili sa waiting list." : "One-time na cash incentive mula sa {$rules['source']} ({$rules['agency']}) para sa mga senior na edad {$bracket}. Ipapasa ito ng OSCA sa {$rules['agency']}, at aabisuhan ka sa schedule ng payout.",
            'office' => 'OSCA Office',
            'agency' => $rules['agency'],
            'location' => $rules['location'] ?? null,
            'form_name' => $rules['form_name'] ?? null,
            'service_id' => $rules['service_id'] ?? null,
            'requirements' => $rules['requirements'],
            'requirement_rows' => $rules['requirement_rows'] ?? [],
            'program' => $program,
        ];
    }

    // ---------------------------------------------------------------- what a senior can apply for

    private static function taken(int $seniorId, string $slug): bool
    {
        return DB::table('service_applications')
            ->where('senior_id', $seniorId)
            ->where('service_slug', $slug)
            ->where('step_status', '!=', self::REJECTED)
            ->exists();
    }

    /** Age on a given day, from the birthdate. */
    private static function ageOn(string $birthdate, Carbon $day): int
    {
        $birth = Carbon::parse($birthdate);

        return $day->year - $birth->year - ($day->format('md') < $birth->format('md') ? 1 : 0);
    }

    /**
     * The bracket this senior left within the last LATE_GRACE_MONTHS, or null. It can still be applied for
     * until the grace period ends (see lateUntil()).
     */
    public static function lateBracketFor(string $program, ?object $senior): ?int
    {
        if (SocialPension::is($program) || empty($senior->birthdate)) {
            return null;
        }
        $past = self::bracketFor($program, self::ageOn($senior->birthdate, today()->subMonths(self::LATE_GRACE_MONTHS)));
        if (!$past || $past === self::bracketFor($program, self::ageOf($senior))) {
            return null;
        }

        return self::lateUntil($program, $past, $senior->birthdate)->gte(today()) ? $past : null;
    }

    /** Last day a bracket can be applied for: the day it ends plus the grace period. */
    public static function lateUntil(string $program, int $milestone, string $birthdate): Carbon
    {
        return Carbon::parse($birthdate)->addYears(self::bracketEnd($program, $milestone))->addMonths(self::LATE_GRACE_MONTHS)->subDay();
    }

    /** True when this milestone is a late claim for the senior (the bracket has already ended). */
    public static function isLate(string $program, int $milestone, ?object $senior): bool
    {
        return !empty($senior->birthdate) && !SocialPension::is($program)
            && Carbon::parse($senior->birthdate)->addYears(self::bracketEnd($program, $milestone))->lte(today());
    }

    /** The milestone this senior can apply for now in one program, or null. */
    public static function claimableIn(string $program, ?object $senior): ?int
    {
        if (!(self::rules($program)['active'] ?? false)) {
            return null;
        }
        if (!$senior || ($senior->status ?? null) !== 'Approved' || !($senior->active ?? 1) || !empty($senior->is_deceased)) {
            return null;
        }

        $age = self::ageOf($senior);
        $current = self::bracketFor($program, $age);
        if (SocialPension::is($program)) {
            return $current && SocialPension::standing($senior) === 'qualified' && !self::taken($senior->id, self::slug($program, $current)) ? $current : null;
        }
        // A bracket that ended without a claim comes first: its grace period runs out sooner.
        $late = self::lateBracketFor($program, $senior);
        if ($late && !self::taken($senior->id, self::slug($program, $late))) {
            return $late;
        }
        if ($current && !self::taken($senior->id, self::slug($program, $current))) {
            return $current;
        }

        // ECAP: the next milestone can be applied for months before the birthday.
        $monthsBefore = self::rules($program)['apply_months_before'];
        if ($monthsBefore && !empty($senior->birthdate) && isset(self::rules($program)['tiers'][$age + 1])) {
            $nextBirthday = Carbon::parse($senior->birthdate)->addYears($age + 1);
            if ($nextBirthday->lte(today()->addMonths($monthsBefore)) && !self::taken($senior->id, self::slug($program, $age + 1))) {
                return $age + 1;
            }
        }

        return null;
    }

    /** program => milestone, for every program this senior can apply for now. */
    public static function claimable(?object $senior): array
    {
        return collect(array_keys(self::programs(true)))
            ->mapWithKeys(fn ($program) => [$program => self::claimableIn($program, $senior)])
            ->filter()
            ->all();
    }

    /** The same, but only where the OSCA Head has an open application batch for the bracket. */
    public static function openClaimable(?object $senior): array
    {
        return array_filter(self::claimable($senior), fn ($milestone, $program) => IncentiveBatches::accepts($program, $milestone), ARRAY_FILTER_USE_BOTH);
    }

    /** Catalog entries (slug => service) for the Services page: what can be sent now. */
    public static function catalogFor(?object $senior): array
    {
        $catalog = [];
        foreach (self::openClaimable($senior) as $program => $milestone) {
            $slug = self::slug($program, $milestone);
            $catalog[$slug] = self::service($slug) + ['eligible' => true, 'ineligible_reason' => null];
        }

        return $catalog;
    }

    /** What the pop-up lists, or null when there is nothing to apply for. */
    public static function popupFor(?object $senior): ?array
    {
        $claimable = self::openClaimable($senior);
        if (!$claimable) {
            return null;
        }

        $age = self::ageOf($senior);

        return [
            'items' => collect($claimable)->map(fn ($milestone, $program) => [
                'slug' => self::slug($program, $milestone),
                'label' => self::rules($program)['label'],
                'agency' => self::rules($program)['agency'],
                'bracket' => self::bracketLabel($program, $milestone),
                'amount' => self::amountLabel($program, $milestone),
                'upcoming' => $milestone > $age,
            ])->values()->all(),
            'is_birthday' => !empty($senior->birthdate) && Carbon::parse($senior->birthdate)->isBirthday(today()),
        ];
    }

    /** program => rows of every bracket and where this senior stands on it. */
    public static function ladderFor(object $senior): array
    {
        $age = self::ageOf($senior);
        $claimable = self::claimable($senior);
        $statuses = DB::table('service_applications')
            ->where('senior_id', $senior->id)
            ->where(fn ($q) => self::onlyIncentives($q))
            ->orderBy('id')
            ->get(['service_slug', 'step_status'])
            ->pluck('step_status', 'service_slug');

        $ladders = [];
        foreach (self::programs(true) as $key => $rules) {
            // The brackets, plus each yearly age that is current or was applied for.
            $milestones = array_keys($rules['tiers']);
            if ($rules['yearly_from'] && $age >= $rules['yearly_from']) {
                $milestones[] = $age;
            }
            foreach ($statuses->keys() as $slug) {
                if (self::programOf($slug) === $key) {
                    $milestones[] = self::milestoneOf($slug);
                }
            }
            if (!empty($claimable[$key])) {
                $milestones[] = $claimable[$key]; // a late yearly age
            }
            $milestones = array_unique($milestones);
            sort($milestones);

            $rows = array_map(function ($milestone) use ($key, $rules, $age, $claimable, $statuses) {
                // An application made under an older bracket that the OSCA Head has since changed.
                $current = isset($rules['tiers'][$milestone]) || ($rules['yearly_from'] && $milestone >= $rules['yearly_from']);
                $row = self::ladderRow($key, $milestone, $current ? self::bracketLabel($key, $milestone) : $milestone . ' (old bracket)', $age, $claimable[$key] ?? null, $statuses);

                return $current ? $row : ['amount' => '—'] + $row;
            }, $milestones);
            if ($rules['yearly_from'] && $age < $rules['yearly_from']) {
                $rows[] = self::ladderRow($key, $rules['yearly_from'], $rules['yearly_from'] . '+', $age, null, $statuses);
            }
            $ladders[$key] = $rows;
        }

        return $ladders;
    }

    /**
     * What the Financial Incentives page shows per program: the senior's bracket and amount, and whether
     * they can apply. state: open, waiting (no open batch), applied, next (a later bracket) or none.
     */
    public static function cardsFor(object $senior): array
    {
        $age = self::ageOf($senior);
        $claimable = self::claimable($senior);
        $ladders = self::ladderFor($senior);
        $cards = [];
        foreach (self::programs(true) as $key => $rules) {
            $milestone = $claimable[$key] ?? null;
            $open = $milestone && IncentiveBatches::accepts($key, $milestone);
            $state = $open ? 'open' : ($milestone ? 'waiting' : null);
            if (!$milestone && $milestone = self::bracketFor($key, $age)) {
                // Only approved, active seniors can apply; otherwise the bracket was already applied for.
                $state = self::taken((int) $senior->id, self::slug($key, $milestone)) ? 'applied' : 'waiting';
            }
            if (!$milestone) {
                $milestone = collect(array_keys($rules['tiers']))->first(fn ($start) => $start > $age);
                $state = $milestone ? 'next' : 'none';
            }
            // Social Pension: why they cannot apply (already a pensioner, not asked yet, or not qualified).
            if (SocialPension::is($key) && $state === 'waiting' && empty($claimable[$key])) {
                $state = SocialPension::standing($senior);
            }
            $cards[$key] = [
                'rules' => $rules,
                'state' => $state,
                'slug' => $milestone ? self::slug($key, $milestone) : null,
                'bracket' => $milestone ? self::bracketLabel($key, $milestone) : null,
                'amount' => $milestone ? self::amountLabel($key, $milestone) : null,
                'deadline' => $open ? (IncentiveBatches::openFor($key)->deadline ?? null) : null,
                // A bracket that already ended: the last day it can still be applied for.
                'late_until' => !empty($claimable[$key]) && self::isLate($key, $claimable[$key], $senior) ? self::lateUntil($key, $claimable[$key], $senior->birthdate) : null,
                'ladder' => $ladders[$key] ?? [],
            ];
        }

        return $cards;
    }

    private static function ladderRow(string $program, int $milestone, string $ageLabel, int $age, ?int $claimable, Collection $statuses): array
    {
        $status = $statuses[self::slug($program, $milestone)] ?? null;
        $state = match (true) {
            $milestone === $claimable => IncentiveBatches::accepts($program, $milestone) ? 'Available' : 'Not yet open',
            $status === self::CLAIMED => SocialPension::is($program) ? 'Approved' : 'Claimed',
            $status === self::SCHEDULED => 'Scheduled',
            in_array($status, self::IN_PROCESS, true) => 'In progress',
            $milestone > $age => 'Not eligible', // not old enough for this bracket yet
            SocialPension::is($program) => 'Not applied',
            default => 'Not claimed',
        };

        return ['age' => $ageLabel, 'amount' => self::amountLabel($program, $milestone), 'state' => $state];
    }

    // ---------------------------------------------------------------- OSCA list (decision support)

    /**
     * Seniors who can apply now (with the ones whose bracket is ending soon), seniors who can apply
     * early (ECAP), and every incentive application.
     */
    public static function report(array $filters = []): Collection
    {
        $programs = !empty($filters['program']) && isset(self::programs()[$filters['program']])
            ? [$filters['program']]
            : array_keys(self::programs());
        $barangayId = $filters['barangay_id'] ?? null;
        $search = trim((string) ($filters['search'] ?? ''));
        $seniorColumns = ['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.age', 'seniors.osca_id_no', 'seniors.barangay_id', 'barangays.name as barangay_name'];
        if (Schema::hasColumn('seniors', 'mobility_status')) {
            $seniorColumns[] = 'seniors.mobility_status';
        }
        if (Schema::hasColumn('seniors', 'phone')) {
            $seniorColumns[] = 'seniors.phone';
        }
        if (in_array(SocialPension::PROGRAM, $programs, true)) {
            array_push($seniorColumns, ...SocialPension::columns());
        }
        $youngest = collect($programs)->map(fn ($key) => collect(array_keys(self::rules($key)['tiers']))->min())->filter()->min() ?? 75;
        $hasPayout = self::ready();

        $applications = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->when($hasPayout, fn ($q) => $q->leftJoin('incentive_payout_batches as batches', 'batches.id', '=', 'service_applications.payout_batch_id'))
            ->where(fn ($q) => self::onlyIncentives($q, 'service_applications.service_slug', $programs))
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->orderByDesc('service_applications.id')
            ->get(array_merge($seniorColumns, [
                'service_applications.id as application_id', 'service_applications.service_slug', 'service_applications.step_status',
                'service_applications.reject_reason', 'service_applications.requirement_file_path', 'service_applications.requirement_file_name',
            ], self::canReturn() ? ['service_applications.document_request', 'service_applications.document_requested_at', 'service_applications.document_request_fulfilled_at'] : [],
                IncentiveBatches::ready() ? ['service_applications.application_batch_id'] : [],
                Schema::hasColumn('service_applications', 'originals_pending') ? ['service_applications.originals_pending'] : [], $hasPayout ? [
                'service_applications.claimed_by', 'service_applications.representative_name', 'service_applications.endorsement_period', 'service_applications.payout_batch_id',
                'batches.title as batch_title', 'batches.payout_date', 'batches.payout_time', 'batches.venue',
            ] : []));

        $taken = $applications->where('step_status', '!=', self::REJECTED)
            ->map(fn ($row) => $row->id . '|' . $row->service_slug)
            ->flip();

        $open = !empty($filters['applications_only']) ? collect() : DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->whereNotNull('seniors.birthdate')
            ->whereDate('seniors.birthdate', '<=', today()->subYears(min(74, $youngest - 1))->toDateString())
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->get($seniorColumns)
            ->flatMap(function ($senior) use ($programs, $taken) {
                $senior->status = 'Approved';
                $senior->active = 1;
                $rows = [];
                foreach ($programs as $program) {
                    $milestone = self::claimableIn($program, $senior);
                    if (!$milestone || isset($taken[$senior->id . '|' . self::slug($program, $milestone)])) {
                        continue;
                    }
                    $row = clone $senior;
                    $row->application_id = null;
                    $row->service_slug = self::slug($program, $milestone);
                    $row->step_status = null;
                    $row->reject_reason = null;
                    $rows[] = $row;
                }

                return $rows;
            });

        return $open->concat($applications)
            ->map(function ($row) {
                $program = self::programOf($row->service_slug);
                $milestone = self::milestoneOf($row->service_slug);
                $age = self::ageOf($row);
                $row->program = $program;
                $row->program_label = self::rules($program)['label'];
                $row->agency = self::rules($program)['agency'];
                $row->full_name = trim($row->first_name . ' ' . $row->last_name);
                $row->current_age = $age;
                $row->milestone = $milestone;
                $row->bracket = self::bracketLabel($program, $milestone);
                $row->amount_label = self::amountLabel($program, $milestone);
                $row->files = self::filesOf($row->requirement_file_path ?? null, $row->requirement_file_name ?? null);
                $row->step_label = (SocialPension::is($program) ? SocialPension::stepLabel($row->step_status) : null) ?? $row->step_status;
                // Last day to apply: the day the senior leaves this bracket plus the grace period for a late claim.
                $row->deadline = !empty($row->birthdate) && !SocialPension::is($program) ? self::lateUntil($program, $milestone, $row->birthdate) : null;
                $row->late = self::isLate($program, $milestone, $row);
                $row->bucket = match (true) {
                    $row->step_status === null => $milestone > $age ? 'upcoming' : 'available',
                    $row->step_status === self::CLAIMED => 'claimed',
                    $row->step_status === self::SCHEDULED => 'scheduled',
                    $row->step_status === self::ENDORSED => 'endorsed',
                    $row->step_status === self::VERIFIED => 'verified',
                    $row->step_status === self::REJECTED => 'rejected',
                    filled($row->document_request ?? null) && empty($row->document_request_fulfilled_at) => 'returned',
                    default => 'pending',
                };
                $row->ending_soon = $row->bucket === 'available' && $row->deadline && $row->deadline->lte(today()->addDays(self::ENDING_SOON_DAYS));

                return $row;
            })
            ->when($search !== '', fn ($rows) => $rows->filter(fn ($row) => stripos($row->full_name, $search) !== false))
            ->when(!empty($filters['mobility']), fn ($rows) => $rows->filter(fn ($row) => ($row->mobility_status ?? null) === $filters['mobility']))
            ->sortBy(fn ($row) => [
                array_search($row->bucket, ['pending', 'returned', 'verified', 'endorsed', 'scheduled', 'available', 'upcoming', 'rejected', 'claimed'], true),
                $row->ending_soon ? 0 : 1,
                $row->last_name,
            ])
            ->values();
    }

    /** Uploaded requirement files of an application: list of names. */
    public static function filesOf($paths, $names = null): array
    {
        $decodedPaths = json_decode((string) $paths, true);
        $decodedNames = json_decode((string) $names, true);
        $files = is_array($decodedPaths) ? $decodedPaths : (!empty($paths) ? [$paths] : []);
        $labels = is_array($decodedNames) ? $decodedNames : (!empty($names) ? [$names] : []);

        return collect($files)->keys()->map(fn ($index) => $labels[$index] ?? basename((string) $files[$index]))->all();
    }

    /** Counts and the amount paid out so far, overall and per program. */
    public static function outcomes(): object
    {
        $applications = DB::table('service_applications')
            ->where(fn ($q) => self::onlyIncentives($q))
            ->get(['service_slug', 'step_status']);
        $claimed = $applications->where('step_status', self::CLAIMED);
        // An approved Social Pension is not money received yet: its payouts are counted with the pension.
        $amount = fn ($rows) => $rows->reject(fn ($row) => SocialPension::isSlug($row->service_slug))->sum(fn ($row) => self::amount(self::programOf($row->service_slug), self::milestoneOf($row->service_slug)));

        return (object) [
            'claimed' => $claimed->reject(fn ($row) => SocialPension::isSlug($row->service_slug))->count(),
            'claimed_amount' => $amount($claimed),
            'in_process' => $applications->whereIn('step_status', [...self::IN_PROCESS, self::SCHEDULED])->count(),
            'rejected' => $applications->where('step_status', self::REJECTED)->count(),
            'by_program' => collect(self::programs())->map(fn ($rules, $key) => (object) [
                'label' => $rules['label'],
                'claimed' => $claimed->filter(fn ($row) => self::programOf($row->service_slug) === $key)->count(),
                'claimed_amount' => $amount($claimed->filter(fn ($row) => self::programOf($row->service_slug) === $key)),
            ])->all(),
        ];
    }

    // ---------------------------------------------------------------- processing

    /** True once the payout table and columns exist (run the SQL on hosts without artisan). */
    public static function ready(): bool
    {
        return Schema::hasTable('incentive_payout_batches') && Schema::hasColumn('service_applications', 'payout_batch_id');
    }

    public static function quarterLabel(?Carbon $date = null): string
    {
        $date ??= now();

        return $date->year . '-Q' . $date->quarter;
    }

    /**
     * Moves one incentive application to the next step, logs it and tells the senior.
     * Returns false when the application is not an incentive at the expected step.
     */
    private static function move(int $applicationId, array $from, string $to, string $note, array $extra = [], ?int $barangayId = null): ?object
    {
        $application = DB::transaction(function () use ($applicationId, $from, $to, $note, $extra, $barangayId) {
            $application = DB::table('service_applications')
                ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
                ->where('service_applications.id', $applicationId)
                ->lockForUpdate()
                ->first(['service_applications.*', 'seniors.barangay_id']);

            if (!$application || !self::isIncentive($application->service_slug) || !in_array($application->step_status, $from, true)) {
                return null;
            }
            if ($barangayId && (int) $application->barangay_id !== $barangayId) {
                return null;
            }

            DB::table('service_applications')->where('id', $applicationId)->update(array_merge([
                'step_status' => $to,
                'status' => in_array($to, [self::CLAIMED, self::REJECTED], true) ? ($to === self::CLAIMED ? 'Completed' : 'Rejected') : 'Pending',
                'updated_at' => now(),
            ], $extra));
            DB::table('service_application_status_logs')->insert([
                'application_id' => $applicationId,
                'from_step_status' => $application->step_status,
                'to_step_status' => $to,
                'changed_by' => session('admin_id'),
                'note' => $note,
                'created_at' => now(),
            ]);
            ApplicationRouting::audit($applicationId, $application->step_status ?: 'Pending', $to, $note);

            return $application;
        });

        return $application ?: null;
    }

    private static function tellSenior(object $application, string $status, string $message): void
    {
        Notification::notifySenior($application->senior_id, 'status_update', "Update sa Aplikasyon: {$application->service_name}", $message, route('senior.incentives'), email: false);

        $senior = DB::table('seniors')->where('id', $application->senior_id)->first();
        SmsService::toSenior($senior, 'service_update', ['service' => $application->service_name, 'status' => $status, 'message' => $message]);
        if (!empty($senior?->email)) {
            try {
                $service = self::service($application->service_slug);
                Mail::to($senior->email)->send(new ServiceApplicationUpdateMail($senior->first_name, $application->service_name, 'OSCA Office', $service['requirements'] ?? [], $status, $message));
            } catch (\Throwable $e) {
                Log::warning('Hindi naipadala ang incentive email sa senior #' . $senior->id . ': ' . $e->getMessage());
            }
        }
    }

    /** OSCA checked the requirements. */
    public static function verify(int $applicationId): bool
    {
        $application = self::move($applicationId, [self::PENDING], self::VERIFIED, 'Requirements checked by OSCA',
            // Verified without a new upload: the senior is no longer asked for it.
            self::canReturn() ? ['document_request_fulfilled_at' => DB::raw('CASE WHEN document_request IS NULL THEN NULL ELSE COALESCE(document_request_fulfilled_at, updated_at) END')] : []);
        if ($application) {
            $agency = self::rules(self::programOf($application->service_slug))['agency'];
            self::tellSenior($application, self::VERIFIED, EmailTemplates::text('incentive_steps', 'inc_verified', ['agency' => $agency]));
        }

        return (bool) $application;
    }

    /** New or corrected applications the Encoder has to check (not the ones waiting for the senior). */
    public static function toVerifyCount(): int
    {
        return (int) rescue(fn () => DB::table('service_applications')->where('step_status', self::PENDING)
            ->where(fn ($q) => self::onlyIncentives($q))
            ->when(self::canReturn(), fn ($q) => $q->where(fn ($open) => $open->whereNull('document_request')->orWhereNotNull('document_request_fulfilled_at')))
            ->count(), 0, false);
    }

    /** True when an application can be sent back for a missing or wrong document. */
    public static function canReturn(): bool
    {
        return Schema::hasColumn('service_applications', 'document_request_fulfilled_at');
    }

    /**
     * Last day to upload a returned requirement: CORRECTION_DAYS after it was returned, or the batch
     * deadline when that is later. Null when the application is not a returned incentive.
     */
    public static function correctionDue(object $application): ?Carbon
    {
        if (!self::isIncentive($application->service_slug ?? null) || empty($application->document_requested_at)) {
            return null;
        }
        $due = Carbon::parse($application->document_requested_at)->startOfDay()->addDays(self::CORRECTION_DAYS);
        $deadline = !empty($application->application_batch_id) && IncentiveBatches::ready()
            ? DB::table('incentive_application_batches')->where('id', $application->application_batch_id)->value('deadline')
            : null;

        return $deadline && Carbon::parse($deadline)->gt($due) ? Carbon::parse($deadline)->startOfDay() : $due;
    }

    /** True when the time to upload a returned requirement has passed. */
    public static function correctionClosed(object $application): bool
    {
        $due = self::correctionDue($application);

        return $due !== null && $due->lt(today());
    }

    /**
     * Daily: rejects returned applications whose correction time has passed, so the masterlist is not held
     * up and the senior knows to apply again at the next opening. Returns how many.
     */
    public static function closeLateCorrections(): int
    {
        if (!self::canReturn()) {
            return 0;
        }

        return DB::table('service_applications')
            ->where('step_status', self::PENDING)
            ->where(fn ($q) => self::onlyIncentives($q))
            ->whereNotNull('document_request')->whereNull('document_request_fulfilled_at')->whereNotNull('document_requested_at')
            ->get(['id', 'service_slug', 'document_requested_at', ...(Schema::hasColumn('service_applications', 'application_batch_id') ? ['application_batch_id'] : [])])
            ->filter(fn ($application) => self::correctionClosed($application))
            ->filter(fn ($application) => self::reject((int) $application->id,
                'Hindi naipasa ang inayos na requirements hanggang ' . self::correctionDue($application)->format('M d, Y') . '. Puwede kang mag-apply ulit sa susunod na pagbubukas.',
                [self::PENDING]))
            ->count();
    }

    /**
     * Sends a pending application back: the senior uploads the missing or corrected file on it within
     * CORRECTION_DAYS, also after the batch deadline, since it was submitted on time.
     */
    public static function returnToSenior(int $applicationId, string $reason): bool
    {
        $application = DB::table('service_applications')->where('id', $applicationId)->first();
        if (!self::canReturn() || !$application || !self::isIncentive($application->service_slug) || $application->step_status !== self::PENDING) {
            return false;
        }
        DB::table('service_applications')->where('id', $applicationId)->update([
            'document_request' => $reason,
            'document_requested_at' => now(),
            'document_request_fulfilled_at' => null,
            'updated_at' => now(),
        ]);
        $due = self::correctionDue((object) (['document_requested_at' => now()] + (array) $application))->format('M d, Y');
        Notification::notifySenior((int) $application->senior_id, 'document_requested', "Ibinalik ang requirements: {$application->service_name}",
            "Kailangang ayusin o idagdag: {$reason}. I-upload ito sa Financial Incentives hanggang {$due}.", route('senior.incentives') . '#application-' . $applicationId);
        $senior = DB::table('seniors')->where('id', $application->senior_id)->first(['first_name', 'last_name', 'barangay_id']);
        if ($senior?->barangay_id) {
            Notification::notifyBarangayAdmins((int) $senior->barangay_id, 'document_requested', 'Incentive requirements returned',
                "{$senior->last_name}, {$senior->first_name} ({$application->service_name}): {$reason}. Upload until {$due}.", route('barangay.incentives', ['status' => 'returned']));
        }

        return true;
    }

    /** $from: the steps it may be rejected at (the Encoder before verifying, the OSCA Head after). */
    public static function reject(int $applicationId, string $reason, array $from = [self::PENDING, self::VERIFIED, self::ENDORSED], bool $notify = true): bool
    {
        $application = self::move($applicationId, $from, self::REJECTED, 'Dahilan: ' . $reason, ['reject_reason' => $reason]);
        if ($application && $notify) {
            self::tellSenior($application, self::REJECTED, EmailTemplates::text('incentive_steps', 'inc_rejected', ['reason' => $reason]));
        }

        return (bool) $application;
    }

    /** Applications of one application batch, or (null) the ones sent before there were batches. */
    private static function inBatch($query, ?int $batchId)
    {
        return $query->when(IncentiveBatches::ready(), fn ($q) => $batchId
            ? $q->where('service_applications.application_batch_id', $batchId)
            : $q->whereNull('service_applications.application_batch_id'));
    }

    /** Puts the verified applications of a batch (or those without a batch) on the list to the agency. Returns how many. */
    public static function endorse(string $program, ?int $applicationBatchId = null, ?array $onlyIds = null): int
    {
        $period = self::quarterLabel();
        $agency = self::rules($program)['agency'];
        $ids = self::inBatch(DB::table('service_applications'), $applicationBatchId)
            ->where('service_slug', 'like', self::rules($program)['prefix'] . '%')
            ->where('step_status', self::VERIFIED)
            ->when($onlyIds !== null, fn ($q) => $q->whereIn('id', $onlyIds))
            ->pluck('id');

        $done = 0;
        foreach ($ids as $id) {
            $application = self::move((int) $id, [self::VERIFIED], self::ENDORSED, "Included in the {$period} list to the {$agency}", [
                'endorsed_at' => now(),
                'endorsement_period' => $period,
            ]);
            if ($application) {
                self::tellSenior($application, SocialPension::is($program) ? 'With DSWD' : self::ENDORSED, SocialPension::is($program)
                    ? "Naipasa na ng OSCA ang pangalan mo sa {$agency}. Maaaring bisitahin ka nila para sa validation interview. Aabisuhan ka kapag may sagot na sila."
                    : EmailTemplates::text('incentive_steps', 'inc_endorsed', ['agency' => $agency]));
                $done++;
            }
        }

        return $done;
    }

    /** The DSWD approved this Social Pension application (use SocialPension::approve). */
    public static function approveSocialPension(int $applicationId): bool
    {
        $application = self::move($applicationId, [self::ENDORSED], self::CLAIMED, 'Approved by the DSWD');
        if ($application) {
            self::tellSenior($application, 'Approved', 'Inaprubahan ng DSWD ang iyong Social Pension. Aabisuhan ka ng iyong Barangay sa petsa ng unang payout.');
        }

        return (bool) $application;
    }

    /** Submitted to the DSWD but not approved this time: keeps their place and the date they applied. */
    public static function backToWaitingList(int $applicationId): bool
    {
        $application = self::move($applicationId, [self::ENDORSED], self::VERIFIED, 'Not yet approved by the DSWD; back to the waiting list', ['endorsed_at' => null, 'endorsement_period' => null]);
        if ($application) {
            self::tellSenior($application, 'Waiting list', 'Hindi ka pa napasama sa inaprubahan ng DSWD ngayon. Nasa waiting list ka pa rin at hindi na kailangang mag-apply ulit.');
        }

        return (bool) $application;
    }

    /** True once service_applications.agency_approved_at exists (the agency's answer per senior). */
    public static function tracksAgency(): bool
    {
        return Schema::hasColumn('service_applications', 'agency_approved_at');
    }

    /**
     * The agency's answer on a submitted masterlist (age incentives): the ticked applications are approved and
     * can be put in a payout; the others are rejected with the agency's reason. Returns [approved, not approved].
     */
    public static function recordAgencyAnswer(object $batch, array $approvedIds, string $reason): array
    {
        $agency = self::rules($batch->program)['agency'];
        $waiting = DB::table('service_applications')->where('application_batch_id', $batch->id)
            ->where('step_status', self::ENDORSED)->whereNull('agency_approved_at')->pluck('id');
        $approved = 0;
        $notApproved = 0;
        foreach ($waiting as $id) {
            if (in_array((int) $id, $approvedIds, true)) {
                $application = self::move((int) $id, [self::ENDORSED], self::ENDORSED, "Approved by the {$agency}", ['agency_approved_at' => now()]);
                if ($application) {
                    self::tellSenior($application, 'Approved', "Inaprubahan ng {$agency} ang iyong incentive. Aabisuhan ka ng petsa at lugar ng payout.");
                    $approved++;
                }
            } else {
                $notApproved += (int) self::reject((int) $id, "Hindi inaprubahan ng {$agency}: {$reason}", [self::ENDORSED]);
            }
        }

        return [$approved, $notApproved];
    }

    /**
     * The senior was archived (deceased, moved to another municipality): every incentive still in process is
     * stopped, and an unclaimed payout entry is taken off the barangay's list. Returns how many were stopped.
     */
    public static function stopForArchivedSenior(int $seniorId, string $problem): int
    {
        if (!Schema::hasTable('service_applications')) {
            return 0;
        }
        $reason = IncentiveSeniorCheck::REASONS[$problem] ?? IncentiveSeniorCheck::REASONS['archived'];
        $open = DB::table('service_applications')->where('senior_id', $seniorId)
            ->whereIn('step_status', [self::PENDING, self::VERIFIED, self::ENDORSED, self::SCHEDULED])
            ->where(fn ($q) => self::onlyIncentives($q))
            ->get(['id', 'step_status', 'payout_batch_id']);
        $stopped = 0;
        foreach ($open as $application) {
            if (!self::reject((int) $application->id, $reason, [$application->step_status], $problem !== 'deceased')) {
                continue;
            }
            $stopped++;
            $releaseId = $application->payout_batch_id ? IncentivePayouts::releaseId((int) $application->payout_batch_id) : null;
            if ($releaseId) {
                DB::table('allowances')->where('allowance_release_id', $releaseId)->where('senior_id', $seniorId)->where('status', 'Not Yet Claimed')->delete();
                $left = DB::table('allowances')->where('allowance_release_id', $releaseId);
                DB::table('allowance_releases')->where('id', $releaseId)->update([
                    'total_budget' => (clone $left)->sum('amount'),
                    'beneficiary_slots' => $left->count(),
                    'updated_at' => now(),
                ]);
            }
        }

        return $stopped;
    }

    /**
     * Creates a payout batch and schedules the endorsed applications of the application batch in it
     * (only one barangay when given; without application_batch_id, those sent before there were batches).
     * Returns [batch id or null, how many were scheduled, how many were stopped (deceased, moved, archived),
     * how many were held (reported by the barangay, not yet confirmed)].
     */
    public static function schedulePayout(array $data): array
    {
        $program = $data['program'];
        $batchOf = $data['application_batch_id'] ?? null;
        $rows = self::inBatch(DB::table('service_applications'), $batchOf)
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where('service_applications.service_slug', 'like', self::rules($program)['prefix'] . '%')
            ->where('service_applications.step_status', self::ENDORSED)
            // A batch is paid only for the seniors the agency approved.
            ->when($batchOf && self::tracksAgency(), fn ($q) => $q->whereNotNull('service_applications.agency_approved_at'))
            ->when($data['barangay_id'] ?? null, fn ($q, $barangayId) => $q->where('seniors.barangay_id', $barangayId))
            ->get(['service_applications.id', 'service_applications.senior_id']);

        // Deceased, moved away or archived: no payout. Reported but not yet confirmed: wait for the Encoder.
        $problems = IncentiveSeniorCheck::problems($rows->pluck('senior_id'));
        $stopped = 0;
        $held = 0;
        foreach ($rows as $row) {
            $problem = $problems[$row->senior_id] ?? null;
            if (IncentiveSeniorCheck::isFinal($problem)) {
                $stopped += (int) self::reject((int) $row->id, IncentiveSeniorCheck::REASONS[$problem], [self::ENDORSED], $problem !== 'deceased');
            } elseif ($problem) {
                $held++;
            }
        }
        $ids = $rows->reject(fn ($row) => isset($problems[$row->senior_id]))->pluck('id');
        if ($ids->isEmpty()) {
            return [null, 0, $stopped, $held];
        }

        $batchId = DB::table('incentive_payout_batches')->insertGetId([
            'program' => $program,
            'title' => $data['title'],
            'payout_date' => $data['payout_date'],
            'payout_time' => $data['payout_time'] ?? null,
            'venue' => $data['venue'],
            'mode' => $data['mode'],
            'barangay_id' => $data['barangay_id'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => session('admin_id'),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $when = Carbon::parse($data['payout_date'])->format('F d, Y') . (!empty($data['payout_time']) ? ', ' . $data['payout_time'] : '');
        $how = match ($data['mode']) {
            'house_to_house' => EmailTemplates::text('incentive_steps', 'inc_how_house'),
            'digital' => EmailTemplates::text('incentive_steps', 'inc_how_digital'),
            default => EmailTemplates::text('incentive_steps', 'inc_how_pickup', ['venue' => $data['venue']]),
        };
        $scheduled = collect();
        foreach ($ids as $id) {
            $application = self::move((int) $id, [self::ENDORSED], self::SCHEDULED, "Payout: {$data['title']}", ['payout_batch_id' => $batchId]);
            if ($application) {
                self::tellSenior($application, self::SCHEDULED, EmailTemplates::text('incentive_steps', 'inc_scheduled', ['when' => $when, 'how' => $how]));
                $scheduled->push($application);
            }
        }

        // The Barangay gives and records it like any other payout.
        $releaseId = IncentivePayouts::createRelease($batchId, $data, $scheduled);
        $scheduled->groupBy('barangay_id')->each(function ($group, $barangayId) use ($data, $when, $releaseId) {
            if ($barangayId) {
                Notification::notifyBarangayAdmins(
                    (int) $barangayId,
                    'incentive_ready',
                    self::rules($data['program'])['label'] . ' payout scheduled',
                    "{$group->count()} senior(s) from your barangay are in the payout on {$when} ({$data['venue']}). Give the incentive and record each claim on the payout day.",
                    $releaseId ? route('barangay.allowances', ['release_id' => $releaseId]) : route('barangay.applications.service', ['service' => 'all', 'step' => self::SCHEDULED])
                );
            }
        });

        if ($scheduled->isNotEmpty()) {
            Notification::notifyAdminsForRole('federation_president', 'incentive_ready', self::rules($program)['label'] . ' payout scheduled',
                "{$scheduled->count()} senior(s) on {$when} ({$data['venue']}). The barangays will give it and record each claim.", route('admin.federation.pension_releases', ['type' => 'allowance']));
        }

        return [$batchId, $scheduled->count(), $stopped, $held];
    }

    /** Records that the incentive was received, by the senior or a representative. A barangay can only do its own seniors. */
    public static function recordClaim(int $applicationId, string $validatedBy, string $claimedBy = 'senior', ?string $representative = null, ?string $relation = null, ?int $barangayId = null): bool
    {
        $by = $claimedBy === 'representative' ? "representative {$representative}" . ($relation ? " ({$relation})" : '') : 'the senior';
        $extra = self::ready() ? [
            'claimed_at' => now(),
            'claimed_by' => $claimedBy === 'representative' ? 'representative' : 'senior',
            'representative_name' => $claimedBy === 'representative' ? $representative : null,
            'representative_relation' => $claimedBy === 'representative' ? $relation : null,
        ] : [];
        $application = self::move($applicationId, [self::SCHEDULED, 'Ready for Pickup'], self::CLAIMED, "Received by {$by}. Recorded by {$validatedBy}", $extra, $barangayId);
        if ($application) {
            self::tellSenior($application, self::CLAIMED, EmailTemplates::text('incentive_steps', 'inc_claimed'));
        }

        return (bool) $application;
    }

    /** Takes back a claim recorded by mistake on the payout day. */
    public static function undoClaim(int $applicationId): bool
    {
        return (bool) self::move($applicationId, [self::CLAIMED], self::SCHEDULED, 'Claim recorded by mistake, taken back by the Barangay',
            self::ready() ? ['claimed_at' => null, 'claimed_by' => null, 'representative_name' => null, 'representative_relation' => null] : []);
    }

    /** Seniors to be scheduled who have no barangay yet: nobody could give them the payout. */
    public static function withoutBarangay(string $program, ?int $applicationBatchId): int
    {
        return self::inBatch(DB::table('service_applications'), $applicationBatchId)
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where('service_applications.service_slug', 'like', self::rules($program)['prefix'] . '%')
            ->where('service_applications.step_status', self::ENDORSED)
            ->when($applicationBatchId && self::tracksAgency(), fn ($q) => $q->whereNotNull('service_applications.agency_approved_at'))
            ->whereNull('seniors.barangay_id')
            ->count();
    }

    /** Records a claim given before this system, so the senior is no longer asked to apply. */
    public static function recordPastClaim(object $senior, string $program, int $milestone): int
    {
        $slug = self::slug($program, $milestone);
        $applicationId = DB::table('service_applications')->insertGetId([
            'senior_id' => $senior->id,
            'service_slug' => $slug,
            'service_name' => self::service($slug)['title'],
            'status' => 'Completed',
            'step_status' => self::CLAIMED,
            'applied_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('service_application_status_logs')->insert([
            'application_id' => $applicationId,
            'from_step_status' => null,
            'to_step_status' => self::CLAIMED,
            'changed_by' => session('admin_id'),
            'note' => 'Recorded by the OSCA Office: already claimed before',
            'created_at' => now(),
        ]);
        if (SocialPension::is($program)) {
            DB::table('seniors')->where('id', $senior->id)->update(['social_pensioner' => 'Yes']);
        }

        return $applicationId;
    }

    /** Rows for a printed list: a quarter's endorsement to an agency, or one payout batch. */
    public static function listRows(array $filters): Collection
    {
        return DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->when($filters['program'] ?? null, fn ($q, $program) => $q->where('service_applications.service_slug', 'like', self::rules($program)['prefix'] . '%'))
            ->when($filters['period'] ?? null, fn ($q, $period) => $q->where('service_applications.endorsement_period', $period)->where('service_applications.step_status', '!=', self::REJECTED))
            // Masterlist of an application batch: only the complete and verified ones.
            ->when($filters['application_batch_id'] ?? null, fn ($q, $batchId) => $q->where('service_applications.application_batch_id', $batchId)
                ->whereIn('service_applications.step_status', [self::VERIFIED, self::ENDORSED, self::SCHEDULED, self::CLAIMED])
                // Social Pension: only those chosen for the slots, not the waiting list.
                ->where(fn ($chosen) => $chosen->where('service_applications.step_status', '!=', self::VERIFIED)
                    ->orWhere('service_applications.service_slug', 'not like', SocialPension::PROGRAM . '%')))
            ->when($filters['batch_id'] ?? null, fn ($q, $batchId) => $q->where('service_applications.payout_batch_id', $batchId))
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get([
                'service_applications.id', 'service_applications.senior_id', 'service_applications.service_slug', 'service_applications.step_status',
                ...(self::tracksAgency() ? ['service_applications.agency_approved_at'] : []),
                'service_applications.claimed_by', 'service_applications.representative_name',
                'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.age',
                'seniors.osca_id_no', 'seniors.gender', 'barangays.name as barangay_name',
                ...(Schema::hasColumn('seniors', 'mobility_status') ? ['seniors.mobility_status'] : []),
            ])
            ->map(function ($row) {
                $program = self::programOf($row->service_slug);
                $milestone = self::milestoneOf($row->service_slug);
                $row->full_name = trim("{$row->last_name}, {$row->first_name} " . ($row->middle_name ?? ''));
                $row->current_age = self::ageOf($row);
                $row->bracket = self::bracketLabel($program, $milestone);
                $row->amount = self::amount($program, $milestone);
                $row->amount_label = self::amountLabel($program, $milestone);
                $row->step_label = (SocialPension::is($program) ? SocialPension::stepLabel($row->step_status) : null) ?? $row->step_status;

                return $row;
            });
    }

    /**
     * Seniors to tell this month: those entering a bracket (provincial, municipal) and those six months
     * before an ECAP age, who have not applied yet. Rows: senior id, barangay, program, milestone.
     */
    public static function reachingThisMonth(): Collection
    {
        $seniors = DB::table('seniors')
            ->where('active', 1)
            ->where('status', 'Approved')
            ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0))
            ->whereNotNull('birthdate')
            ->get(['id', 'barangay_id', 'birthdate']);

        $rows = collect();
        foreach (self::programs(true) as $program => $rules) {
            if (SocialPension::is($program)) {
                continue; // by need, not by birthday
            }
            // ECAP is applied for ahead, so its notice goes out months before the birthday month.
            $month = today()->addMonths($rules['apply_months_before']);
            foreach ($seniors as $senior) {
                $birthdate = Carbon::parse($senior->birthdate);
                if ($birthdate->month !== $month->month) {
                    continue;
                }
                $turning = $month->year - $birthdate->year;
                if (self::bracketFor($program, $turning) !== $turning || self::taken($senior->id, self::slug($program, $turning))) {
                    continue;
                }
                $rows->push((object) ['id' => $senior->id, 'barangay_id' => $senior->barangay_id, 'program' => $program, 'milestone' => $turning]);
            }
        }

        return $rows;
    }
}
