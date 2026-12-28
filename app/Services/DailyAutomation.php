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
 *  - on the 1st: last month's report is announced as ready, and this month's incentive list goes out
 *  - a senior whose saved valid ID expires within 30 days is told to renew it (once per ID)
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
            'files_backup' => fn () => $this->weeklyFilesBackup(),
            'broadcast_reminders' => fn () => $this->broadcastReminders->sendDue() . ' broadcast reminder(s)',
            'monthly_report' => fn () => $this->monthlyReportReady(),
            'incentive_list' => fn () => $this->monthlyIncentiveList(),
            'incentive_deadline' => fn () => IncentiveBatches::remindDeadlines() . ' senior(s) reminded of an incentive deadline',
            'incentive_corrections' => fn () => SeniorIncentives::closeLateCorrections() . ' uncorrected incentive application(s) closed',
            'id_expiry' => fn () => $this->idExpiryReminders(),
            'rsvp_reminders' => fn () => \App\Services\SeniorRsvp::ready() ? \App\Services\SeniorRsvp::remindDue() . ' senior(s) reminded of tomorrow\'s event or payout' : 'not set up',
            'pickup_reminders' => fn () => \App\Services\PickupReminders::ready() ? \App\Services\PickupReminders::sendDue() . ' senior(s) reminded to claim a ready application' : 'not set up',
            'validation_reminder' => fn () => \App\Services\SeniorValidation::ready() ? \App\Services\SeniorValidation::remindDue() : 'not set up',
            'access_log' => fn () => \App\Services\DocumentAccessLog::prune() . ' old document access record(s) removed',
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

    /** Once a week, a ZIP of the uploaded files (IDs, documents, photos); the database backup has only their paths. */
    public function weeklyFilesBackup(): string
    {
        if (SystemSettingsService::get('automation_backup_enabled', '1') !== '1') {
            return 'skipped: turned off';
        }
        $files = app(FileBackupService::class);
        $hours = $files->hoursSinceLatest();
        if ($hours !== null && $hours < FileBackupService::EVERY_HOURS) {
            return 'skipped: latest files backup is ' . round($hours / 24, 1) . ' day(s) old';
        }

        $filename = $files->create();
        $removed = $files->prune();
        $this->log('automatic_files_backup', 'files', $filename, 'Automatic backup of uploaded files' . ($removed ? "; removed {$removed} old one(s)." : '.'));

        return "created {$filename}" . ($removed ? ", pruned {$removed}" : '');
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
                        IncentiveBatches::ready()
                            ? 'Help them prepare the requirements. They can apply once the OSCA Head opens a batch.'
                            : 'Help them apply on the portal or at OSCA. ECAP can be applied for before the birthday.',
                        null
                    );
                }
            });
            Notification::notifySeniors(
                $reaching->pluck('id')->unique(),
                'status_update',
                IncentiveBatches::ready() ? 'Pasok ka na sa isang incentive' : 'May incentive kang puwedeng applyan',
                IncentiveBatches::ready()
                    ? 'Tingnan sa Financial Incentives ang halaga at ihanda na ang requirements. Makakapag-apply ka kapag bukas ang pasahan.'
                    : 'Tingnan ang Financial Incentives para sa mga puwede mong i-apply at ang requirements.',
                route('senior.incentives'),
                email: true
            );
        }
        SystemSettingsService::set('automation_birthday_list_month', $month);

        return "{$reaching->count()} incentive(s) to apply for";
    }

    /**
     * Tells each senior, once per ID, that a saved valid ID expires within 30 days: in the portal, by email,
     * and by SMS ("Valid ID expires soon"; skipped when "Other notices" already texts the same notice).
     * An ID already replaced by a newer one of the same kind is only marked.
     */
    public function idExpiryReminders(): string
    {
        if (!Schema::hasTable('senior_documents') || !Schema::hasColumn('senior_documents', 'expiry_reminded_at')) {
            return 'skipped (run the migrations)';
        }

        $rows = DB::table('senior_documents')
            ->join('seniors', 'seniors.id', '=', 'senior_documents.senior_id')
            ->whereNull('senior_documents.expiry_reminded_at')
            ->whereNotNull('senior_documents.id_expiry')
            ->whereBetween('senior_documents.id_expiry', [today()->toDateString(), today()->addDays(30)->toDateString()])
            ->where('senior_documents.doc_type', 'like', 'Valid ID%')
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->get(['senior_documents.id', 'senior_documents.senior_id', 'senior_documents.doc_type', 'senior_documents.id_expiry',
                'seniors.first_name', 'seniors.phone']);

        $sent = 0;
        foreach ($rows as $row) {
            $newer = DB::table('senior_documents')->where('senior_id', $row->senior_id)
                ->where('doc_type', $row->doc_type)->where('id', '>', $row->id)->exists();
            if (!$newer) {
                $kind = str_contains($row->doc_type, RequirementDocuments::SUBTYPE_SEPARATOR)
                    ? explode(RequirementDocuments::SUBTYPE_SEPARATOR, $row->doc_type, 2)[1] : 'valid ID';
                $date = Carbon::parse($row->id_expiry)->format('M d, Y');
                Notification::notifySenior(
                    (int) $row->senior_id,
                    'status_update',
                    'Malapit nang mag-expire ang iyong ID',
                    "Mag-e-expire ang iyong {$kind} sa {$date}. Mag-renew at i-upload ang bagong ID sa My Profile para hindi maantala ang iyong mga application.",
                    route('senior.profile'),
                    email: true
                );
                if (!SmsTemplates::isOn('notice')) {
                    SmsService::toSenior($row, 'id_expiring', ['id' => $kind, 'date' => $date]);
                }
                $sent++;
            }
            DB::table('senior_documents')->where('id', $row->id)->update(['expiry_reminded_at' => now()]);
        }

        return "{$sent} ID expiry reminder(s)";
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
