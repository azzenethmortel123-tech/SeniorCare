<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * How fast and how widely the office serves seniors, from records the system already keeps:
 * processing times (registration, service applications, OSCA ID), reach per barangay, and
 * pension claim rates. Read only. Records without the needed history are left out of the
 * averages and the number counted is always shown.
 */
class PerformanceReport
{
    private Carbon $from;

    private Carbon $to;

    public function __construct(Carbon $from, Carbon $to, private ?int $barangayId = null)
    {
        $this->from = $from->copy()->startOfDay();
        $this->to = $to->copy()->endOfDay();
    }

    /** @return array{from: Carbon, to: Carbon, label: string} */
    public static function period(?string $preset, ?string $fromDate, ?string $toDate): array
    {
        $today = today();
        [$from, $to, $label] = match ($preset) {
            'month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth(), $today->format('F Y')],
            'quarter' => [$today->copy()->startOfQuarter(), $today->copy()->endOfQuarter(), 'Q' . $today->quarter . ' ' . $today->year],
            'last_year' => [$today->copy()->subYear()->startOfYear(), $today->copy()->subYear()->endOfYear(), (string) ($today->year - 1)],
            'custom' => [null, null, null],
            default => [$today->copy()->startOfYear(), $today->copy()->endOfYear(), (string) $today->year],
        };
        if ($preset === 'custom') {
            $from = rescue(fn () => Carbon::parse((string) $fromDate), null, false) ?? $today->copy()->startOfYear();
            $to = rescue(fn () => Carbon::parse((string) $toDate), null, false) ?? $today->copy();
            if ($to->lt($from)) {
                [$from, $to] = [$to, $from];
            }
            $label = $from->format('M j, Y') . ' – ' . $to->format('M j, Y');
        }

        return ['from' => $from, 'to' => $to, 'label' => $label];
    }

    public function build(): array
    {
        return [
            'registration' => $this->registrationTimes(),
            'services' => $this->serviceTimes(),
            'ids' => $this->idTimes(),
            'reach' => $this->reach(),
            'pension' => $this->pension(),
            'feedback' => ServiceFeedback::report($this->from, $this->to, $this->barangayId),
        ];
    }

    /** Submitted → Interview → Approved, for registrations approved in the period. */
    private function registrationTimes(): array
    {
        if (!Schema::hasTable('senior_status_logs')) {
            return ['ready' => false];
        }
        $logs = DB::table('senior_status_logs')
            ->join('seniors', 'seniors.id', '=', 'senior_status_logs.senior_id')
            ->whereIn('senior_status_logs.new_status', ['Interview', 'Approved'])
            ->when($this->barangayId, fn ($q) => $q->where('seniors.barangay_id', $this->barangayId))
            ->where(fn ($q) => $q->whereNull('seniors.registration_type')->orWhere('seniors.registration_type', '!=', 'import'))
            ->orderBy('senior_status_logs.id')
            ->get(['senior_status_logs.senior_id', 'senior_status_logs.new_status', 'senior_status_logs.created_at as at', 'seniors.created_at as submitted_at'])
            ->groupBy('senior_id');

        $toInterview = [];
        $interviewToApproved = [];
        $total = [];
        foreach ($logs as $rows) {
            $approved = $rows->where('new_status', 'Approved')->last();
            if (!$approved || !$approved->at || !$this->inPeriod($approved->at)) {
                continue;
            }
            $interview = $rows->where('new_status', 'Interview')->first();
            $submitted = $rows->first()->submitted_at;
            if ($submitted) {
                $total[] = $this->days($submitted, $approved->at);
            }
            if ($interview && $interview->at) {
                if ($submitted) {
                    $toInterview[] = $this->days($submitted, $interview->at);
                }
                $interviewToApproved[] = $this->days($interview->at, $approved->at);
            }
        }

        return ['ready' => true, 'rows' => [
            $this->stat('Submitted → Interview', $toInterview),
            $this->stat('Interview → Approved', $interviewToApproved),
            $this->stat('Submitted → Approved (whole process)', $total),
        ]];
    }

    /** Applied → Claimed for applications claimed in the period, and the time spent at each step. */
    private function serviceTimes(): array
    {
        if (!Schema::hasTable('service_applications')) {
            return ['ready' => false];
        }
        $hasLogs = Schema::hasTable('service_application_status_logs');
        $applications = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->when($this->barangayId, fn ($q) => $q->where('seniors.barangay_id', $this->barangayId))
            ->where('service_applications.step_status', 'Claimed')
            ->get(['service_applications.id', 'service_applications.service_name', 'service_applications.applied_at', 'service_applications.created_at', 'service_applications.claimed_at']);
        $logs = $hasLogs && $applications->isNotEmpty()
            ? DB::table('service_application_status_logs')->whereIn('application_id', $applications->pluck('id'))
                ->orderBy('created_at')->orderBy('id')->get(['application_id', 'to_step_status', 'created_at'])->groupBy('application_id')
            : collect();

        $whole = [];
        $perService = [];
        $perStep = [];
        foreach ($applications as $application) {
            $events = $logs->get($application->id, collect());
            $claimedAt = $application->claimed_at ?: $events->where('to_step_status', 'Claimed')->last()?->created_at;
            $appliedAt = $application->applied_at ?: $application->created_at;
            if (!$claimedAt || !$appliedAt || !$this->inPeriod($claimedAt)) {
                continue;
            }
            $days = $this->days($appliedAt, $claimedAt);
            $whole[] = $days;
            $perService[$application->service_name ?: 'Other'][] = $days;

            // Time at each step: from entering it until the next change.
            $timeline = collect([['step' => 'Pending', 'at' => $appliedAt]])
                ->concat($events->map(fn ($e) => ['step' => $e->to_step_status, 'at' => $e->created_at]))->values();
            foreach ($timeline as $i => $point) {
                $next = $timeline[$i + 1] ?? null;
                if ($next && !in_array($point['step'], ['Claimed', 'Rejected'], true)) {
                    $perStep[$point['step']][] = $this->days($point['at'], $next['at']);
                }
            }
        }

        ksort($perService);

        return [
            'ready' => true,
            'whole' => $this->stat('Applied → Claimed (all services)', $whole),
            'per_service' => collect($perService)->map(fn ($days, $name) => $this->stat($name, $days))->values()->all(),
            'per_step' => $hasLogs ? collect($perStep)->map(fn ($days, $step) => $this->stat($step, $days))->values()->all() : [],
        ];
    }

    /** ID number given → ready for pickup → collected. */
    private function idTimes(): array
    {
        if (!Schema::hasTable('senior_id_handoffs')) {
            return ['ready' => false];
        }
        $handoffs = DB::table('senior_id_handoffs')
            ->join('seniors', 'seniors.id', '=', 'senior_id_handoffs.senior_id')
            ->when($this->barangayId, fn ($q) => $q->where('seniors.barangay_id', $this->barangayId))
            ->get(['senior_id_handoffs.created_at', 'senior_id_handoffs.id_ready_at', 'senior_id_handoffs.collected_at']);

        $toReady = [];
        $toCollected = [];
        foreach ($handoffs as $handoff) {
            if ($handoff->created_at && $handoff->id_ready_at && $this->inPeriod($handoff->id_ready_at)) {
                $toReady[] = $this->days($handoff->created_at, $handoff->id_ready_at);
            }
            if ($handoff->id_ready_at && $handoff->collected_at && $this->inPeriod($handoff->collected_at)) {
                $toCollected[] = $this->days($handoff->id_ready_at, $handoff->collected_at);
            }
        }

        return ['ready' => true, 'rows' => [
            $this->stat('ID number given → Ready for pickup', $toReady),
            $this->stat('Ready for pickup → Collected by the senior', $toCollected),
        ]];
    }

    /** Per barangay: approved seniors, online accounts (now), new registrations by channel and seniors served (period). */
    private function reach(): array
    {
        $seniors = DB::table('seniors')
            ->when($this->barangayId, fn ($q) => $q->where('barangay_id', $this->barangayId))
            ->get(['id', 'barangay_id', 'status', 'active', 'is_deceased', 'username', 'registered_by_type', 'registration_type', 'created_at']);
        $served = $this->servedSeniorIds();
        $names = DB::table('barangays')->pluck('name', 'id');

        $rows = $seniors->groupBy(fn ($s) => (int) $s->barangay_id)->map(function (Collection $group, $barangayId) use ($served, $names) {
            $members = $group->filter(fn ($s) => $s->status === 'Approved' && (int) $s->active === 1 && (int) $s->is_deceased === 0);
            $registered = $group->filter(fn ($s) => $s->created_at && $this->inPeriod($s->created_at) && ($s->registration_type ?? null) !== 'import');

            return [
                'barangay' => $names[$barangayId] ?? 'No barangay',
                'members' => $members->count(),
                'with_account' => $members->filter(fn ($s) => filled($s->username))->count(),
                'registered_online' => $registered->where('registered_by_type', 'senior')->count(),
                // Older records have no source recorded; they are left out rather than guessed.
                'registered_by_staff' => $registered->filter(fn ($s) => filled($s->registered_by_type) && $s->registered_by_type !== 'senior')->count(),
                'served' => $members->filter(fn ($s) => isset($served[$s->id]))->count(),
            ];
        })->sortBy('barangay')->values();

        $totals = [
            'barangay' => 'Total',
            'members' => $rows->sum('members'),
            'with_account' => $rows->sum('with_account'),
            'registered_online' => $rows->sum('registered_online'),
            'registered_by_staff' => $rows->sum('registered_by_staff'),
            'served' => $rows->sum('served'),
        ];

        return ['rows' => $rows->all(), 'totals' => $totals];
    }

    /** Seniors who received a service or a pension / allowance in the period. @return array<int, true> */
    private function servedSeniorIds(): array
    {
        $ids = [];
        if (Schema::hasTable('service_applications')) {
            DB::table('service_applications')->where('step_status', 'Claimed')->get(['senior_id', 'claimed_at', 'updated_at'])
                ->each(function ($row) use (&$ids) {
                    $at = $row->claimed_at ?: $row->updated_at;
                    if ($at && $this->inPeriod($at)) {
                        $ids[(int) $row->senior_id] = true;
                    }
                });
        }
        if (Schema::hasTable('allowances')) {
            DB::table('allowances')->where('status', 'Claimed')->get(['senior_id', 'claimed_at', 'date_released'])
                ->each(function ($row) use (&$ids) {
                    $at = $row->claimed_at ?: $row->date_released;
                    if ($at && $this->inPeriod($at)) {
                        $ids[(int) $row->senior_id] = true;
                    }
                });
        }

        return $ids;
    }

    /** Social Pension releases with a payout date in the period: claimed on the day, at the follow-up, or not. */
    private function pension(): array
    {
        if (!Schema::hasTable('allowance_releases') || !Schema::hasTable('allowances')
            || !Schema::hasColumn('allowance_releases', 'social_pension_roster_import_id')) {
            return ['ready' => false];
        }
        $releases = DB::table('allowance_releases')
            ->whereNotNull('social_pension_roster_import_id')
            ->whereBetween('date_released', [$this->from->toDateString(), $this->to->toDateString()])
            ->orderBy('date_released')
            ->get(['id', 'title', 'date_released']);
        $followUps = Schema::hasTable('pension_no_show_follow_up_claims') && $releases->isNotEmpty()
            ? DB::table('pension_no_show_follow_up_claims')
                ->join('allowances', 'allowances.id', '=', 'pension_no_show_follow_up_claims.allowance_id')
                ->whereIn('allowances.allowance_release_id', $releases->pluck('id'))
                ->get(['pension_no_show_follow_up_claims.allowance_id', 'pension_no_show_follow_up_claims.representative_name'])
                ->keyBy('allowance_id')
            : collect();

        $rows = $releases->map(function ($release) use ($followUps) {
            $allowances = DB::table('allowances')
                ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
                ->where('allowances.allowance_release_id', $release->id)
                ->when($this->barangayId, fn ($q) => $q->where('seniors.barangay_id', $this->barangayId))
                ->get(['allowances.id', 'allowances.status', 'allowances.representative_name']);
            $atFollowUp = $allowances->filter(fn ($a) => $followUps->has($a->id));
            $onTheDay = $allowances->filter(fn ($a) => $a->status === 'Claimed' && !$followUps->has($a->id));
            $byRepresentative = $onTheDay->filter(fn ($a) => filled($a->representative_name))->count()
                + $atFollowUp->filter(fn ($a) => filled($followUps[$a->id]->representative_name ?? null))->count();
            $claimed = $onTheDay->count() + $atFollowUp->count();

            return [
                'title' => $release->title,
                'date' => $release->date_released,
                'listed' => $allowances->count(),
                'on_the_day' => $onTheDay->count(),
                'at_follow_up' => $atFollowUp->count(),
                'not_claimed' => $allowances->count() - $claimed,
                'by_representative' => $byRepresentative,
                'claim_rate' => $allowances->count() ? round($claimed / $allowances->count() * 100, 1) : null,
            ];
        })->filter(fn ($row) => $row['listed'] > 0)->values();

        $listed = $rows->sum('listed');
        $claimed = $rows->sum('on_the_day') + $rows->sum('at_follow_up');

        return ['ready' => true, 'rows' => $rows->all(), 'totals' => [
            'listed' => $listed,
            'on_the_day' => $rows->sum('on_the_day'),
            'at_follow_up' => $rows->sum('at_follow_up'),
            'not_claimed' => $rows->sum('not_claimed'),
            'by_representative' => $rows->sum('by_representative'),
            'claim_rate' => $listed ? round($claimed / $listed * 100, 1) : null,
        ]];
    }

    /** @param list<float> $days */
    private function stat(string $label, array $days): array
    {
        sort($days);
        $count = count($days);
        $median = null;
        if ($count) {
            $middle = intdiv($count, 2);
            $median = $count % 2 ? $days[$middle] : ($days[$middle - 1] + $days[$middle]) / 2;
        }

        return [
            'label' => $label,
            'count' => $count,
            'average' => $count ? round(array_sum($days) / $count, 1) : null,
            'median' => $median !== null ? round($median, 1) : null,
            'longest' => $count ? round(max($days), 1) : null,
        ];
    }

    private function days(string $from, string $to): float
    {
        return max(0, (Carbon::parse($to)->getTimestamp() - Carbon::parse($from)->getTimestamp()) / 86400);
    }

    private function inPeriod(string $at): bool
    {
        return Carbon::parse($at)->betweenIncluded($this->from, $this->to);
    }
}
