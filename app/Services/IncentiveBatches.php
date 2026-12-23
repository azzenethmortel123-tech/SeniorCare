<?php

namespace App\Services;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Application batches of the financial incentives. Seniors always see their bracket and amount, but
 * they can only apply while the OSCA Head has a batch open for that program and bracket.
 * A batch closes by itself after its deadline, or earlier when the Head closes it. Whoever was not
 * able to submit waits for the next batch.
 */
class IncentiveBatches
{
    private const CACHE = self::class . '.open';

    /** Where a batch is now, from the first application to the last payout. */
    public const STAGES = [
        'open' => 'Accepting applications',
        'checking' => 'Encoder is checking',
        'ready' => 'Ready to submit',
        'submitted' => 'Waiting for the agency',
        'approved' => 'Approved by the agency',
        'payout' => 'Payout scheduled',
        'done' => 'Completed',
        'empty' => 'No qualified application',
    ];

    /** Words for a stage; the pension waits for the DSWD, not for a payout go signal. */
    public static function stageLabel(object $batch, string $stage): string
    {
        return $stage === 'submitted' && SocialPension::is($batch->program) ? 'Waiting for the DSWD' : self::STAGES[$stage];
    }

    /** False until the migration is run: incentives then stay open the whole year, as before. */
    public static function ready(): bool
    {
        return Schema::hasTable('incentive_application_batches') && Schema::hasColumn('service_applications', 'application_batch_id');
    }

    /** Open batches by program key (one at a time per program). */
    public static function open(): Collection
    {
        if (!app()->bound(self::CACHE)) {
            app()->instance(self::CACHE, self::ready()
                ? DB::table('incentive_application_batches')->whereNull('closed_at')
                    ->whereDate('deadline', '>=', today()->toDateString())->orderBy('id')->get()->keyBy('program')
                : collect());
        }

        return app(self::CACHE);
    }

    public static function openFor(string $program): ?object
    {
        return self::open()->get($program);
    }

    /** Read again after a batch is opened, closed or moved (and between tests). */
    public static function flush(): void
    {
        app()->forgetInstance(self::CACHE);
    }

    /** True when an application for this bracket can be sent now. */
    public static function accepts(string $program, int $milestone): bool
    {
        if (!self::ready()) {
            return true;
        }
        $batch = self::openFor($program);

        return $batch && self::covers($batch, $milestone);
    }

    public static function isOpen(object $batch): bool
    {
        return empty($batch->closed_at) && Carbon::parse($batch->deadline)->gte(today());
    }

    /** First ages of the brackets a batch is for; an empty list means every bracket. */
    public static function bracketsOf(object $batch): array
    {
        return array_map('intval', json_decode((string) $batch->brackets, true) ?: []);
    }

    public static function covers(object $batch, int $milestone): bool
    {
        $brackets = self::bracketsOf($batch);
        if ($brackets === [] || in_array($milestone, $brackets, true)) {
            return true;
        }
        // "101 and up" is one choice for every yearly age.
        $yearlyFrom = SeniorIncentives::program($batch->program)['yearly_from'];

        return $yearlyFrom && $milestone >= $yearlyFrom && in_array($yearlyFrom, $brackets, true);
    }

    /** Bracket choices of a program: first age => "85-89 · ₱2,000.00". */
    public static function bracketChoices(string $program): array
    {
        $rules = SeniorIncentives::program($program);
        $choices = [];
        foreach (array_keys($rules['tiers']) as $age) {
            $choices[$age] = SeniorIncentives::bracketLabel($program, $age) . ' · ' . SeniorIncentives::amountLabel($program, $age);
        }
        if ($rules['yearly_from']) {
            $choices[$rules['yearly_from']] = $rules['yearly_from'] . ' and up · ' . SeniorIncentives::amountLabel($program, $rules['yearly_from']);
        }

        return $choices;
    }

    /** "All age brackets" or "Age 85-89, 90-94". */
    public static function bracketText(object $batch): string
    {
        if (SocialPension::is($batch->program)) {
            return 'Age 60 and up, meets the 4 conditions';
        }
        $brackets = self::bracketsOf($batch);
        $yearlyFrom = SeniorIncentives::program($batch->program)['yearly_from'];

        return $brackets === [] ? 'All age brackets' : 'Age ' . implode(', ', array_map(
            fn ($age) => $age === $yearlyFrom ? $age . ' and up' : SeniorIncentives::bracketLabel($batch->program, $age), $brackets));
    }

    /** Seniors who can apply in this batch and have not yet: the senior row with milestone, bracket and amount. */
    /**
     * Texts the qualified seniors of a batch. Seniors with an online account get $key (apply in SeniorCare);
     * seniors without one (imported records) get "{$key}_offline": bring the requirements to the Barangay or
     * the OSCA Office, or open an account. Seniors who turned off SMS in Account Settings are skipped.
     */
    private static function textSeniors(object $batch, Collection $seniors, string $key): int
    {
        if ($seniors->isEmpty() || !SmsService::enabled() || !Schema::hasColumn('seniors', 'phone')) {
            return 0;
        }
        $columns = array_values(array_filter(['id', 'phone', 'username', 'password'], fn ($column) => Schema::hasColumn('seniors', $column)));
        $hasAccount = DB::table('seniors')->whereIn('id', $seniors->pluck('id'))->get($columns)->keyBy('id');
        $rows = SeniorNoticeSettings::keep($seniors->map(function ($senior) use ($hasAccount) {
            $record = $hasAccount[$senior->id] ?? null;
            $senior->phone = $record->phone ?? null;
            $senior->online = $record && filled($record->username ?? null) && filled($record->password ?? null);

            return $senior;
        }), 'sms');

        $program = SeniorIncentives::program($batch->program)['label'];
        $values = ['program' => $program, 'deadline' => Carbon::parse($batch->deadline)->format('M d, Y')];
        $amount = fn ($senior) => ['amount' => 'P' . number_format(SeniorIncentives::amount($batch->program, (int) $senior->milestone))
            . (SocialPension::is($batch->program) ? ' kada buwan' : '')];

        return SmsService::toSeniors($rows->where('online', true), $key, $values, $amount)
            + SmsService::toSeniors($rows->where('online', false), $key . '_offline', $values, $amount);
    }

    public static function notYetApplied(object $batch, ?int $barangayId = null): Collection
    {
        return DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.status', 'Approved')->where('seniors.active', 1)
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->whereNotNull('seniors.birthdate')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->orderBy('seniors.last_name')->orderBy('seniors.first_name')
            ->get(['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.status', 'seniors.active', 'seniors.is_deceased', 'seniors.barangay_id', 'barangays.name as barangay_name',
                ...(SocialPension::is($batch->program) ? SocialPension::columns() : [])])
            ->map(function ($senior) use ($batch) {
                $milestone = SeniorIncentives::claimableIn($batch->program, $senior);
                if (!$milestone || !self::covers($batch, $milestone)) {
                    return null;
                }
                $senior->milestone = $milestone;
                $senior->bracket = SeniorIncentives::bracketLabel($batch->program, $milestone);
                $senior->amount_label = SeniorIncentives::amountLabel($batch->program, $milestone);
                $senior->late = SeniorIncentives::isLate($batch->program, $milestone, $senior);
                // ECAP: can apply months before the birthday (set in the service setup).
                $senior->early = $milestone > SeniorIncentives::ageOf($senior);

                return $senior;
            })->filter()->values();
    }

    /** Opens a batch and tells every senior who can apply, their barangay and the Federation. Null when one is already open. */
    public static function create(array $data): ?object
    {
        $program = $data['program'];
        $choices = array_keys(self::bracketChoices($program));
        $brackets = array_values(array_intersect($choices, array_map('intval', $data['brackets'] ?? [])));

        $id = DB::transaction(function () use ($data, $program, $brackets, $choices) {
            // The service row is locked so a double click cannot open two batches.
            DB::table('osca_services')->where('program_key', $program)->lockForUpdate()->first();
            self::flush();
            if (self::openFor($program)) {
                return null;
            }

            return DB::table('incentive_application_batches')->insertGetId([
                'program' => $program,
                'title' => $data['title'],
                'brackets' => $brackets === [] || count($brackets) === count($choices) ? null : json_encode($brackets),
                'deadline' => $data['deadline'],
                'notes' => $data['notes'] ?? null,
                'created_by' => session('admin_id'),
                'created_at' => now(),
                'updated_at' => now(),
            ] + (SocialPension::is($program) ? ['slots' => $data['slots'] ?? null] : []));
        });
        self::flush();
        if (!$id) {
            return null;
        }

        $batch = DB::table('incentive_application_batches')->find($id);
        $batch->carried = SocialPension::is($program) ? SocialPension::carryOver((int) $id) : 0;
        $seniors = self::notYetApplied($batch);
        $rules = SeniorIncentives::program($program);
        $deadline = Carbon::parse($batch->deadline)->format('M d, Y');
        Notification::notifySeniors(
            $seniors->pluck('id'),
            'status_update',
            "Bukas na ang pasahan ng {$rules['label']}",
            (SocialPension::is($program) ? 'Pasok ka sa mga kondisyon.' : 'Pasok ang edad mo.') . " Puwede ka nang mag-apply at magpasa ng requirements hanggang {$deadline}. Kapag hindi umabot, hihintayin ang susunod na pagbubukas.",
            route('senior.incentives'),
            email: true,
            sms: false
        );
        self::textSeniors($batch, $seniors, 'incentive_open');
        $seniors->groupBy('barangay_id')->each(function ($group, $barangayId) use ($rules, $deadline) {
            if ($barangayId) {
                Notification::notifyBarangayAdmins((int) $barangayId, 'incentive_list_ready', "{$rules['label']}: applications are open",
                    "{$group->count()} senior(s) from your barangay can apply until {$deadline}. Help them prepare the requirements.", route('barangay.incentives'));
            }
        });
        Notification::notifyAdminsForRole('federation_president', 'incentive_list_ready', "{$rules['label']}: applications are open",
            "{$seniors->count()} senior(s) can apply until {$deadline}.", route('admin.federation.incentives', ['batch' => $id]));
        DB::table('incentive_application_batches')->where('id', $id)->update(['notified_count' => $seniors->count()]);
        $batch->notified_count = $seniors->count();

        return $batch;
    }

    /** Stops accepting applications now. Those already sent continue. */
    public static function close(int $id): bool
    {
        $closed = DB::table('incentive_application_batches')->where('id', $id)->whereNull('closed_at')
            ->whereDate('deadline', '>=', today()->toDateString())
            ->update(['closed_at' => now(), 'updated_at' => now()]);
        self::flush();

        return (bool) $closed;
    }

    /** Moves the deadline of a batch that is still open and tells the seniors who have not applied. */
    public static function moveDeadline(object $batch, string $deadline): bool
    {
        if (!self::isOpen($batch)) {
            return false;
        }
        DB::table('incentive_application_batches')->where('id', $batch->id)->update(['deadline' => $deadline, 'updated_at' => now()]
            + (Schema::hasColumn('incentive_application_batches', 'deadline_reminded_at') ? ['deadline_reminded_at' => null] : []));
        self::flush();
        $label = SeniorIncentives::program($batch->program)['label'];
        Notification::notifySeniors(self::notYetApplied($batch)->pluck('id'), 'status_update', "Bagong deadline: {$label}",
            'Hanggang ' . Carbon::parse($deadline)->format('M d, Y') . ' na ang pagpasa ng requirements.', route('senior.incentives'));

        return true;
    }

    /** Words of each applicant status in the live table, in the order of the flow. */
    public const APPLICANT_STATES = [
        'to_verify' => 'To verify', 'returned' => 'Returned', 'verified' => 'Verified', 'submitted' => 'Submitted',
        'approved' => 'Approved', 'scheduled' => 'Scheduled', 'received' => 'Received', 'rejected' => 'Rejected',
    ];

    /**
     * Every application in a batch, for the live table of the OSCA Head: plain arrays (also sent as JSON),
     * newest first. late: a bracket that already ended; early: ECAP applied for before the birthday.
     */
    public static function applicants(object $batch): Collection
    {
        $pension = SocialPension::is($batch->program);

        return DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('service_applications.application_batch_id', $batch->id)
            ->orderByDesc('service_applications.applied_at')->orderByDesc('service_applications.id')
            ->get(array_merge([
                'service_applications.id', 'service_applications.service_slug', 'service_applications.step_status', 'service_applications.applied_at',
                'service_applications.reject_reason', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'seniors.age', 'barangays.name as barangay_name',
            ], SeniorIncentives::tracksAgency() ? ['service_applications.agency_approved_at'] : [],
                SeniorIncentives::canReturn() ? ['service_applications.document_request', 'service_applications.document_request_fulfilled_at'] : []))
            ->map(function ($row) use ($batch, $pension) {
                $milestone = SeniorIncentives::milestoneOf($row->service_slug);
                $age = SeniorIncentives::ageOf($row);
                $state = match ($row->step_status) {
                    SeniorIncentives::PENDING => filled($row->document_request ?? null) && empty($row->document_request_fulfilled_at) ? 'returned' : 'to_verify',
                    SeniorIncentives::VERIFIED => 'verified',
                    SeniorIncentives::ENDORSED => !empty($row->agency_approved_at) ? 'approved' : 'submitted',
                    SeniorIncentives::SCHEDULED => 'scheduled',
                    SeniorIncentives::CLAIMED => $pension ? 'approved' : 'received',
                    SeniorIncentives::REJECTED => 'rejected',
                    default => 'to_verify',
                };

                return [
                    'id' => (int) $row->id,
                    'name' => trim("{$row->last_name}, {$row->first_name}"),
                    'barangay' => $row->barangay_name ?? 'No barangay',
                    'age' => $age,
                    'bracket' => SeniorIncentives::bracketLabel($batch->program, $milestone),
                    'amount' => SeniorIncentives::amount($batch->program, $milestone),
                    'applied_at' => $row->applied_at ? Carbon::parse($row->applied_at)->toIso8601String() : null,
                    'applied_label' => $row->applied_at ? Carbon::parse($row->applied_at)->format('M d, Y g:i A') : '—',
                    'state' => $state,
                    'state_label' => self::APPLICANT_STATES[$state],
                    'note' => $state === 'returned' ? (string) $row->document_request : ($state === 'rejected' ? (string) $row->reject_reason : ''),
                    'late' => !$pension && SeniorIncentives::isLate($batch->program, $milestone, $row),
                    'early' => !$pension && $milestone > $age,
                ];
            })->values();
    }

    /** Days before the deadline of a batch when the seniors who have not applied get a reminder. */
    public const REMIND_DAYS_BEFORE = 3;

    /**
     * Daily: for every open batch whose deadline is near, reminds the seniors who have not applied
     * (in the app and by email) and their barangay, once per batch. Returns the number of seniors reminded.
     */
    public static function remindDeadlines(): int
    {
        if (!self::ready() || !Schema::hasColumn('incentive_application_batches', 'deadline_reminded_at')) {
            return 0;
        }
        $batches = DB::table('incentive_application_batches')
            ->whereNull('closed_at')->whereNull('deadline_reminded_at')
            ->whereDate('deadline', '>=', today()->toDateString())
            ->whereDate('deadline', '<=', today()->addDays(self::REMIND_DAYS_BEFORE)->toDateString())
            ->get();
        $reminded = 0;
        foreach ($batches as $batch) {
            // Marked first so a second run on the same day cannot send it twice.
            $marked = DB::table('incentive_application_batches')->where('id', $batch->id)->whereNull('deadline_reminded_at')
                ->update(['deadline_reminded_at' => now()]);
            if (!$marked) {
                continue;
            }
            $seniors = self::notYetApplied($batch);
            if ($seniors->isEmpty()) {
                continue;
            }
            $label = SeniorIncentives::program($batch->program)['label'];
            $deadline = Carbon::parse($batch->deadline);
            $days = (int) today()->diffInDays($deadline);
            $when = $days === 0 ? 'ngayong araw na' : ($days === 1 ? 'bukas na' : "sa loob ng {$days} araw");
            Notification::notifySeniors($seniors->pluck('id'), 'status_update', "Paalala: {$label}",
                "Hindi ka pa nakakapag-apply. Matatapos ang pasahan {$when} ({$deadline->format('M d, Y')}). Magpasa na ng requirements o lumapit sa inyong Barangay.",
                route('senior.incentives'), email: true, sms: false);
            self::textSeniors($batch, $seniors, 'incentive_deadline');
            $seniors->groupBy('barangay_id')->each(function ($group, $barangayId) use ($label, $deadline) {
                if ($barangayId) {
                    Notification::notifyBarangayAdmins((int) $barangayId, 'incentive_list_ready', "{$label}: deadline is near",
                        "{$group->count()} senior(s) from your barangay have not applied yet. Applications close on {$deadline->format('M d, Y')}.", route('barangay.incentives'));
                }
            });
            $reminded += $seniors->count();
        }

        return $reminded;
    }

    /** Counts of one batch, overall and per barangay (or of one barangay only). */
    public static function progress(object $batch, ?int $barangayId = null): object
    {
        $applied = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('service_applications.application_batch_id', $batch->id)
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->get(array_merge(['service_applications.step_status', 'barangays.name as barangay_name'],
                SeniorIncentives::tracksAgency() ? ['service_applications.agency_approved_at'] : [],
                SeniorIncentives::canReturn() ? ['service_applications.document_request', 'service_applications.document_request_fulfilled_at'] : []))
            ->each(function ($row) {
                // Waiting for the senior's correction.
                $row->returned = $row->step_status === SeniorIncentives::PENDING
                    && filled($row->document_request ?? null) && empty($row->document_request_fulfilled_at);
            });
        // After closing, "not applied" is no longer tracked: ages and brackets keep changing.
        $waiting = self::isOpen($batch) ? self::notYetApplied($batch, $barangayId) : collect();

        $count = fn ($rows, $left) => (object) [
            'applied' => $rows->count(),
            'to_verify' => $rows->where('step_status', SeniorIncentives::PENDING)->where('returned', false)->count(),
            'returned' => $rows->where('returned', true)->count(),
            'verified' => $rows->whereIn('step_status', [SeniorIncentives::VERIFIED, SeniorIncentives::ENDORSED, SeniorIncentives::SCHEDULED, SeniorIncentives::CLAIMED])->count(),
            'rejected' => $rows->where('step_status', SeniorIncentives::REJECTED)->count(),
            // "Verified" split by how far they are.
            'ready' => $rows->where('step_status', SeniorIncentives::VERIFIED)->count(),
            'endorsed' => $rows->where('step_status', SeniorIncentives::ENDORSED)->count(),
            // Submitted and approved by the agency, not yet in a payout.
            'approved' => $rows->where('step_status', SeniorIncentives::ENDORSED)->filter(fn ($row) => !empty($row->agency_approved_at))->count(),
            'scheduled' => $rows->where('step_status', SeniorIncentives::SCHEDULED)->count(),
            'claimed' => $rows->where('step_status', SeniorIncentives::CLAIMED)->count(),
            'waiting' => $left->count(),
        ];
        $name = fn ($row) => $row->barangay_name ?? 'No barangay';
        $byApplied = $applied->groupBy($name);
        $byWaiting = $waiting->groupBy($name);

        return (object) [
            'total' => $count($applied, $waiting),
            'barangays' => $byApplied->keys()->merge($byWaiting->keys())->unique()->sort()
                ->mapWithKeys(fn ($key) => [$key => $count($byApplied->get($key, collect()), $byWaiting->get($key, collect()))]),
            'waiting' => $waiting,
        ];
    }

    /**
     * How much money a batch needs, per bracket: what is in the masterlist (to ask the agency for), what the
     * agency approved, what was already given, and what the applications still being checked would add.
     * $masterlist: SeniorIncentives::listRows(['application_batch_id' => ...]). Social Pension amounts are a month.
     */
    public static function budget(object $batch, Collection $masterlist): object
    {
        $approved = fn ($row) => in_array($row->step_status, [SeniorIncentives::SCHEDULED, SeniorIncentives::CLAIMED], true)
            || ($row->step_status === SeniorIncentives::ENDORSED && (!empty($row->agency_approved_at) || SocialPension::is($batch->program)));
        $checking = DB::table('service_applications')->where('application_batch_id', $batch->id)
            ->where('step_status', SeniorIncentives::PENDING)->pluck('service_slug');

        $rows = $masterlist->groupBy('bracket')->map(fn ($group, $bracket) => (object) [
            'bracket' => $bracket,
            'amount' => (int) $group->first()->amount,
            'seniors' => $group->count(),
            'total' => (int) $group->sum('amount'),
        ])->sortBy('amount')->values();
        $checkingTotal = $checking->sum(fn ($slug) => SeniorIncentives::amount($batch->program, SeniorIncentives::milestoneOf($slug)));

        return (object) [
            'rows' => $rows,
            'listed' => (int) $masterlist->sum('amount'),
            'approved' => (int) $masterlist->filter($approved)->sum('amount'),
            'given' => (int) $masterlist->where('step_status', SeniorIncentives::CLAIMED)->sum('amount'),
            'checking' => (int) $checkingTotal,
            'checking_count' => $checking->count(),
            'per' => SocialPension::is($batch->program) ? ' a month' : '',
        ];
    }

    /** Key of STAGES, from the batch and its total counts (progress()->total). */
    public static function stage(object $batch, object $total): string
    {
        return match (true) {
            self::isOpen($batch) => 'open',
            $total->to_verify > 0 => 'checking',
            // Social Pension: those still "verified" after the list was submitted are the waiting list.
            SocialPension::is($batch->program) && $total->endorsed > 0 => 'submitted',
            SocialPension::is($batch->program) && $total->claimed > 0 => 'done',
            $total->ready > 0 => 'ready',
            // Before the agency answered (or on hosts without the column): waiting for the agency.
            $total->endorsed > $total->approved || ($total->endorsed > 0 && !SeniorIncentives::tracksAgency()) => 'submitted',
            $total->endorsed > 0 => 'approved',
            $total->scheduled > 0 => 'payout',
            $total->claimed > 0 => 'done',
            $total->returned > 0 => 'checking',
            default => 'empty',
        };
    }

    /** Closed batches the OSCA Head has to act on now: a list to submit, or a payout to approve. */
    public static function inStage(string $stage): int
    {
        return self::ready()
            ? DB::table('incentive_application_batches')
                ->whereIn('id', DB::table('service_applications')->whereNotNull('application_batch_id')
                    ->where('step_status', $stage === 'ready' ? SeniorIncentives::VERIFIED : SeniorIncentives::ENDORSED)->select('application_batch_id'))
                ->get()->filter(fn ($batch) => self::stage($batch, self::progress($batch)->total) === $stage)->count()
            : 0;
    }

    /**
     * Submits the masterlist of a closed batch: the verified applications are endorsed, and the returned ones that
     * were not corrected are left out, so those seniors can apply again. Returns [submitted, left out], or null
     * while the batch is open, still being checked or has nothing to submit. $onlyIds: the applications chosen
     * for the slots (Social Pension); the others stay on the waiting list.
     */
    public static function submit(object $batch, ?array $onlyIds = null): ?array
    {
        if (self::stage($batch, self::progress($batch)->total) !== 'ready') {
            return null;
        }
        $leftOut = DB::table('service_applications')->where('application_batch_id', $batch->id)
            ->where('step_status', SeniorIncentives::PENDING)->pluck('id')
            ->filter(fn ($id) => SeniorIncentives::reject((int) $id,
                'Hindi nakumpleto ang requirements bago naipasa ang listahan. Puwede kang mag-apply ulit sa susunod na pagbubukas.', [SeniorIncentives::PENDING]))
            ->count();

        return [SeniorIncentives::endorse($batch->program, (int) $batch->id, $onlyIds), $leftOut];
    }
}
