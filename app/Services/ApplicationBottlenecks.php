<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * DSS: where service and incentive applications get stuck.
 *  - now(): open applications, how long each has been at its current step and who holds it
 *    (from ApplicationRouting), grouped by who holds them and by step;
 *  - past(): for steps finished in the last 12 months, the average days at each step per service.
 * Read only. The time at a step starts at its status-log entry (the application date for Pending).
 */
class ApplicationBottlenecks
{
    /** Days at one step after which an application counts as stuck. */
    public const STUCK_DAYS = 7;

    public const MONTHS = 12;

    public const KINDS = ['services' => 'Services', 'incentives' => 'Financial incentives', 'all' => 'All'];

    public static function ready(): bool
    {
        return Schema::hasTable('service_applications') && Schema::hasTable('service_application_status_logs');
    }

    /** @return array{rows: Collection, by_holder: Collection, by_step: Collection} */
    public static function now(string $kind = 'services'): array
    {
        if (!self::ready()) {
            return ['rows' => collect(), 'by_holder' => collect(), 'by_step' => collect()];
        }

        $rows = self::kind(DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->whereNotIn('service_applications.step_status', ['Claimed', 'Rejected']), $kind)
            ->get(['service_applications.id', 'service_applications.service_slug', 'service_applications.service_name',
                'service_applications.step_status', 'service_applications.applied_at', 'service_applications.created_at',
                'service_applications.updated_at', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay_name']);

        $entered = $rows->isEmpty() ? collect() : DB::table('service_application_status_logs')
            ->whereIn('application_id', $rows->pluck('id'))
            ->orderBy('created_at')->orderBy('id')
            ->get(['application_id', 'to_step_status', 'created_at'])
            ->groupBy('application_id');

        $today = now();
        $rows = $rows->map(function ($row) use ($entered, $today) {
            $row->step_status = $row->step_status ?: 'Pending';
            // No log for the step (older records): its last change, or the filing date for Pending.
            $at = $entered->get($row->id, collect())->where('to_step_status', $row->step_status)->last()?->created_at
                ?? ($row->step_status === 'Pending' ? null : $row->updated_at)
                ?? $row->applied_at ?? $row->created_at;
            $row->at_step_since = Carbon::parse($at);
            $row->days_at_step = round(max(0, $today->getTimestamp() - $row->at_step_since->getTimestamp()) / 86400, 1);
            $row->holder = ApplicationRouting::for($row)['with'];

            return $row;
        })->sortByDesc('days_at_step')->values();

        $group = fn (Collection $items, string $label) => (object) [
            'label' => $label,
            'count' => $items->count(),
            'average' => round($items->avg('days_at_step') ?? 0, 1),
            'longest' => round($items->max('days_at_step') ?? 0, 1),
            'stuck' => $items->where('days_at_step', '>=', self::STUCK_DAYS)->count(),
        ];

        return [
            'rows' => $rows,
            'by_holder' => $rows->groupBy('holder')->map(fn ($items, $holder) => $group($items, (string) $holder))
                ->sortByDesc(fn ($g) => [$g->stuck, $g->average])->values(),
            'by_step' => $rows->groupBy(fn ($r) => $r->service_name . '|' . $r->step_status)
                ->map(function ($items, $key) use ($group) {
                    [$service, $step] = explode('|', $key, 2);
                    $g = $group($items, $service);
                    $g->step = $step;
                    $g->holder = $items->first()->holder;

                    return $g;
                })->sortByDesc('average')->values(),
        ];
    }

    /**
     * Steps finished in the last MONTHS months: per service, the average days at each step, and its slowest step.
     *
     * @return array{steps: string[], services: Collection}
     */
    public static function past(string $kind = 'services'): array
    {
        if (!self::ready()) {
            return ['steps' => [], 'services' => collect()];
        }
        $since = now()->subMonths(self::MONTHS);
        $logs = DB::table('service_application_status_logs')
            ->join('service_applications', 'service_applications.id', '=', 'service_application_status_logs.application_id')
            ->where('service_application_status_logs.created_at', '>=', $since->copy()->subMonths(6)) // steps that started a bit earlier
            ->orderBy('service_application_status_logs.created_at')->orderBy('service_application_status_logs.id');
        $logs = self::kind($logs, $kind)->get([
            'service_application_status_logs.application_id', 'service_application_status_logs.to_step_status',
            'service_application_status_logs.created_at', 'service_applications.service_name',
            'service_applications.applied_at', 'service_applications.created_at as filed_at',
        ])->groupBy('application_id');

        $days = []; // [service][step] => list of days
        foreach ($logs as $events) {
            $first = $events->first();
            $timeline = collect([['step' => 'Pending', 'at' => $first->applied_at ?? $first->filed_at]])
                ->concat($events->map(fn ($e) => ['step' => $e->to_step_status, 'at' => $e->created_at]))->values();
            foreach ($timeline as $i => $point) {
                $next = $timeline[$i + 1] ?? null;
                if (!$next || !$point['at'] || in_array($point['step'], ['Claimed', 'Rejected'], true)
                    || Carbon::parse($next['at'])->lt($since)) {
                    continue;
                }
                $days[$first->service_name ?: 'Other'][$point['step']][] =
                    max(0, Carbon::parse($next['at'])->getTimestamp() - Carbon::parse($point['at'])->getTimestamp()) / 86400;
            }
        }

        $order = array_flip(ServiceApplicationBoard::STEPS);
        $steps = collect($days)->flatMap(fn ($bySteps) => array_keys($bySteps))->unique()
            ->sortBy(fn ($step) => $order[$step] ?? 99)->values()->all();

        $services = collect($days)->map(function ($bySteps, $service) {
            $cells = collect($bySteps)->map(fn ($list) => ['average' => round(array_sum($list) / count($list), 1), 'count' => count($list)]);
            $slowest = $cells->sortByDesc('average')->keys()->first();

            return (object) ['service' => $service, 'cells' => $cells->all(), 'slowest' => $slowest,
                'total' => round($cells->sum('average'), 1)];
        })->sortByDesc('total')->values();

        return ['steps' => $steps, 'services' => $services];
    }

    private static function kind($query, string $kind)
    {
        return match ($kind) {
            'incentives' => SeniorIncentives::onlyIncentives($query, 'service_applications.service_slug'),
            'all' => $query,
            default => SeniorIncentives::excludeFrom($query, 'service_applications.service_slug'),
        };
    }
}
