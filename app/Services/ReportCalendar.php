<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The reports the OSCA Encoder submits on a schedule, where each one goes, and whether the
 * current period's copy was submitted. Two can be printed from the system; the rest are prepared
 * outside it and only recorded here.
 */
class ReportCalendar
{
    /** Days before the end of a period when its report shows as due. */
    public const DUE_SOON_DAYS = 10;

    public const REPORTS = [
        'accomplishment' => [
            'label' => 'Accomplishment report & travel order of the OSCA Head',
            'frequency' => 'monthly',
            'submit_to' => 'LGU account (for MSWDO, Mayor\'s Office, Budget, Accounting, Treasurer\'s Office)',
            'source' => null,
            'to_lgu' => true,
        ],
        'supplies' => [
            'label' => 'Office supplies & cleaning materials',
            'frequency' => 'quarterly',
            'submit_to' => 'LGU account (for GSO, Mayor\'s Office, Budget, Accounting, Treasurer\'s Office)',
            'source' => null,
            'to_lgu' => true,
        ],
        'pmrf' => [
            'label' => 'PMRF applicants',
            'frequency' => 'quarterly',
            'submit_to' => 'PhilHealth Office',
            'source' => null,
        ],
        'incentive_75' => [
            'label' => '75 years old & above qualified applicants (Provincial Incentive)',
            'frequency' => 'quarterly',
            'submit_to' => 'PSWDO',
            'source' => 'incentive_list',
        ],
        'masterlist' => [
            'label' => 'Senior Citizen Masterlist',
            'frequency' => 'annually',
            'submit_to' => 'Office file',
            'source' => 'masterlist',
        ],
    ];

    public static function ready(): bool
    {
        return Schema::hasTable('report_submissions');
    }

    /** Whether the report is sent to the LGU account in the system (and the LGU marks it received). */
    public static function goesToLgu(string $key): bool
    {
        return (bool) (self::REPORTS[$key]['to_lgu'] ?? false);
    }

    /** Reports the LGU account receives, newest first. */
    public static function forLgu(): Collection
    {
        return self::ready()
            ? DB::table('report_submissions')
                ->whereIn('report_key', array_keys(array_filter(self::REPORTS, fn ($report) => !empty($report['to_lgu']))))
                ->orderByRaw('CASE WHEN received_at IS NULL THEN 0 ELSE 1 END')
                ->orderByDesc('submitted_on')
                ->orderByDesc('id')
                ->get()
            : collect();
    }

    public static function lguReady(): bool
    {
        return self::ready() && Schema::hasColumn('report_submissions', 'received_at');
    }

    /** [label, first day, last day] of the period a date falls in. */
    public static function period(string $frequency, ?Carbon $date = null): array
    {
        $date = ($date ?? today())->copy();

        return match ($frequency) {
            'monthly' => [$date->format('Y-m'), $date->copy()->startOfMonth(), $date->copy()->endOfMonth()],
            'quarterly' => [$date->year . '-Q' . $date->quarter, $date->copy()->firstOfQuarter(), $date->copy()->lastOfQuarter()],
            default => [(string) $date->year, $date->copy()->startOfYear(), $date->copy()->endOfYear()],
        };
    }

    /** Every report with this period's status, plus whether last period's copy is still missing. */
    public static function rows(): Collection
    {
        $submitted = self::ready()
            ? DB::table('report_submissions')->get()->groupBy(fn ($row) => $row->report_key . '|' . $row->period)
            : collect();

        return collect(self::REPORTS)->map(function ($report, $key) use ($submitted) {
            [$period, $start, $end] = self::period($report['frequency']);
            [$previous] = self::period($report['frequency'], $start->copy()->subDay());
            $done = $submitted[$key . '|' . $period][0] ?? null;

            return (object) array_merge($report, [
                'key' => $key,
                'period' => $period,
                'due' => $end,
                'submission' => $done,
                'due_soon' => !$done && today()->diffInDays($end, false) <= self::DUE_SOON_DAYS,
                'previous_period' => $previous,
                'previous_missing' => !isset($submitted[$key . '|' . $previous]),
            ]);
        });
    }

    /** How many reports need attention now: due soon this period, or missing from the last one. */
    public static function attentionCount(): int
    {
        if (!self::ready()) {
            return 0;
        }

        return self::rows()->filter(fn ($row) => $row->due_soon || $row->previous_missing)->count();
    }

    public static function history(int $limit = 30): Collection
    {
        return self::ready()
            ? DB::table('report_submissions')->orderByDesc('submitted_on')->orderByDesc('id')->limit($limit)->get()
            : collect();
    }

    /** Whether the monthly reminder to submit the masterlist to the LGU is on (System Admin can turn it off). */
    public static function monthlyMasterlistReminderOn(): bool
    {
        return SystemSettingsService::get('automation_masterlist_reminder_enabled', '1') === '1';
    }
}
