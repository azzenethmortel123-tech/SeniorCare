<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Routine work the system does by itself once a day, so staff do not have to remember it:
 *  - nightly database backup (keeps the newest N files)
 *  - day-of reminders for Federation broadcasts
 *  - masterlist reminder to the Encoder from the 25th when nothing was sent to the LGU this month
 *  - on the 1st: last month's report is announced as ready, and this month's incentive list goes out
 *
 * Runs from the scheduler (`php artisan osca:daily-automation`) and, because the office PC may not run
 * cron, also after the first admin page of the day. Every task is safe to run twice: monthly tasks remember
 * the month they last ran in system_settings.
 */
class DailyAutomation
{
    public const BACKUP_EVERY_HOURS = 20;

    public function __construct(
        private DatabaseBackupService $backups,
        private FederationBroadcastReminders $broadcastReminders,
    ) {
    }

    /** Called from admin pages: runs today's tasks after the response, at most once per day. */
    public function runAfterResponseOncePerDay(): void
    {
        if (app()->runningUnitTests()) {
            return; // tests call run() or the tasks directly
        }
        if (!Cache::add('osca-daily-automation:' . today()->toDateString(), true, now()->endOfDay())) {
            return;
        }

        app()->terminating(fn () => $this->run());
    }

    /** @return array<string, string> what each task did, for the console and the activity log */
    public function run(): array
    {
        $results = [];
        foreach ([
            'secure_uploads' => fn () => SeniorFiles::moveOldFiles() . ' old upload(s) moved to private storage',
            'backup' => fn () => $this->nightlyBackup(),
            'broadcast_reminders' => fn () => $this->broadcastReminders->sendDue() . ' broadcast reminder(s)',
            'masterlist_reminder' => fn () => $this->masterlistReminder(),
            'monthly_report' => fn () => $this->monthlyReportReady(),
            'incentive_list' => fn () => $this->monthlyIncentiveList(),
            'pension_quarter_reminder' => fn () => PensionPayoutSchedule::quarterlyReminder(),
        ] as $task => $callback) {
            try {
                $results[$task] = (string) $callback();
            } catch (Throwable $exception) {
                report($exception);
                $results[$task] = 'error: ' . $exception->getMessage();
            }
        }

        SystemSettingsService::set('automation_last_run_at', now()->toDateTimeString());
        SystemSettingsService::set('automation_last_results', json_encode($results));

        return $results;
    }

    public function nightlyBackup(): string
    {
        if (SystemSettingsService::get('automation_backup_enabled', '1') !== '1') {
            return 'skipped: turned off';
        }
        if (!$this->backups->isAvailable()) {
            return 'skipped: mysqldump not available';
        }
        $hours = $this->backups->hoursSinceLatest();
        if ($hours !== null && $hours < self::BACKUP_EVERY_HOURS) {
            return 'skipped: latest backup is ' . round($hours, 1) . 'h old';
        }

        $filename = $this->backups->create();
        $removed = $this->backups->prune((int) SystemSettingsService::get('automation_backup_keep', '14'));
        $this->log('automatic_database_backup', 'database', $filename, 'Automatic backup' . ($removed ? "; removed {$removed} old backup(s)." : '.'));

        return "created {$filename}" . ($removed ? ", pruned {$removed}" : '');
    }

    public function masterlistReminder(): string
    {
        if (!ReportCalendar::monthlyMasterlistReminderOn()) {
            return 'skipped: turned off in settings';
        }
        if (today()->day < 25 || !Schema::hasTable('masterlist_submissions')) {
            return 'skipped: not yet the 25th';
        }
        $month = today()->format('Y-m');
        if (SystemSettingsService::get('automation_masterlist_reminder_month') === $month) {
            return 'skipped: already reminded this month';
        }
        if (DB::table('masterlist_submissions')->where('submitted_at', '>=', today()->startOfMonth())->exists()) {
            return 'skipped: masterlist already submitted this month';
        }

        $monthName = today()->format('F');
        Notification::notifyAdminsForRole(
            'encoder',
            'masterlist_reminder',
            "Reminder: submit the {$monthName} masterlist",
            'No senior masterlist has been submitted to the LGU this month. Review and submit it before ' . today()->endOfMonth()->format('M d') . '.',
            route('admin.encoder.masterlists')
        );
        Notification::notifyAdminsForRole(
            'head_admin',
            'masterlist_reminder',
            "No masterlist yet for {$monthName}",
            'The Encoder has been reminded to submit this month\'s masterlist to the LGU.',
            route('admin.head.masterlists')
        );
        SystemSettingsService::set('automation_masterlist_reminder_month', $month);

        return 'reminded encoder';
    }

    /** On the first run of a month, tells the Head Admin that last month's report is ready, with the key numbers. */
    public function monthlyReportReady(): string
    {
        $month = today()->format('Y-m');
        if (SystemSettingsService::get('automation_monthly_report_month') === $month) {
            return 'skipped: already done this month';
        }

        $last = today()->subMonthNoOverflow();
        $start = $last->copy()->startOfMonth();
        $end = $last->copy()->endOfMonth()->endOfDay();
        $count = fn (string $table, string $column) => Schema::hasTable($table)
            ? DB::table($table)->whereBetween($column, [$start, $end])->count()
            : 0;

        $numbers = [
            'new registration(s)' => $count('seniors', 'created_at'),
            'event(s)' => $count('events', 'date'),
            'service application(s)' => $count('service_applications', 'created_at'),
            'claimed allowance(s)' => Schema::hasTable('allowances') ? DB::table('allowances')->where('status', 'Claimed')->whereBetween('claimed_at', [$start, $end])->count() : 0,
        ];
        $summary = collect($numbers)->map(fn ($value, $label) => "{$value} {$label}")->implode(' · ');

        Notification::notifyAdminsForRole(
            'head_admin',
            'monthly_report_ready',
            'Monthly report ready: ' . $last->format('F Y'),
            $summary . '. Open it to print or download.',
            route('admin.reports.monthly', ['month' => $last->format('Y-m')])
        );
        SystemSettingsService::set('automation_monthly_report_month', $month);

        return 'announced ' . $last->format('Y-m') . " ({$summary})";
    }

    /** On the first run of a month, tells everyone about the incentives seniors can apply for this month. */
    public function monthlyIncentiveList(): string
    {
        $month = today()->format('Y-m');
        if (SystemSettingsService::get('automation_birthday_list_month') === $month) {
            return 'skipped: already done this month';
        }

        $reaching = SeniorIncentives::reachingThisMonth();
        $monthName = today()->format('F');
        if ($reaching->isNotEmpty()) {
            Notification::notifyAdminsForRole(
                'head_admin',
                'incentive_list_ready',
                "{$monthName} incentive list: {$reaching->count()} incentive(s) to apply for",
                'Seniors entering a new age bracket this month, and seniors who can apply early for the ECAP cash gift.',
                route('admin.reports.incentives', ['status' => 'available'])
            );
            $reaching->groupBy('barangay_id')->each(function ($group, $barangayId) use ($monthName) {
                if ($barangayId) {
                    Notification::notifyBarangayAdmins(
                        (int) $barangayId,
                        'incentive_list_ready',
                        "{$group->count()} incentive(s) your seniors can apply for in {$monthName}",
                        'Help them apply on the portal or at OSCA. ECAP can be applied for before the birthday.',
                        null
                    );
                }
            });
            Notification::notifySeniors(
                $reaching->pluck('id')->unique(),
                'status_update',
                'May incentive kang puwedeng applyan',
                'Tingnan ang Incentives sa Services para sa mga puwede mong i-apply at ang requirements.',
                route('senior.services'),
                email: true
            );
        }
        SystemSettingsService::set('automation_birthday_list_month', $month);

        return "{$reaching->count()} incentive(s) to apply for";
    }

    private function log(string $action, string $targetType, ?string $targetName, string $description): void
    {
        rescue(fn () => \App\Models\SystemActivityLog::create([
            'actor_admin_id' => null,
            'actor_name' => 'System (automation)',
            'action' => $action,
            'target_type' => $targetType,
            'target_name' => $targetName,
            'description' => $description,
            'created_at' => now(),
        ]));
    }
}
