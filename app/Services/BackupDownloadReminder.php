<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The backups live on the same server as the system, so the System Admin is reminded to download
 * the newest database and files backup (to keep on another device) at least once a week.
 * A download is known from the "downloaded_backup" entry in the activity log.
 */
class BackupDownloadReminder
{
    public const EVERY_DAYS = 7;

    /** @return array<string, string> kind ("database" / "files") => label */
    public const KINDS = ['database' => 'Database', 'files' => 'Files'];

    /**
     * Per kind: the newest backup, when a backup of that kind was last downloaded, and whether it is due.
     *
     * @return array<string, array{label: string, latest: ?string, last_download: ?Carbon, due: bool}>
     */
    public function status(): array
    {
        $latest = [
            'database' => app(DatabaseBackupService::class)->files()->first()?->getFilename(),
            'files' => app(FileBackupService::class)->files()->first()?->getFilename(),
        ];
        $downloads = $this->lastDownloads();

        $status = [];
        foreach (self::KINDS as $kind => $label) {
            $last = $downloads[$kind] ?? null;
            $status[$kind] = [
                'label' => $label,
                'latest' => $latest[$kind],
                'last_download' => $last,
                // Only when there is something to download and nothing was kept this week.
                'due' => $latest[$kind] !== null && ($last === null || $last->lt(now()->subDays(self::EVERY_DAYS))),
            ];
        }

        return $status;
    }

    public function dueCount(): int
    {
        return collect($this->status())->where('due', true)->count();
    }

    /** @return list<string> file names that were downloaded at least once */
    public function downloadedFiles(): array
    {
        if (!Schema::hasTable('system_activity_logs')) {
            return [];
        }

        return DB::table('system_activity_logs')->where('action', 'downloaded_backup')
            ->whereNotNull('target_name')->distinct()->pluck('target_name')->all();
    }

    /** @return array<string, Carbon> kind => last download */
    private function lastDownloads(): array
    {
        if (!Schema::hasTable('system_activity_logs')) {
            return [];
        }

        return DB::table('system_activity_logs')->where('action', 'downloaded_backup')
            ->whereIn('target_type', array_keys(self::KINDS))
            ->groupBy('target_type')
            ->selectRaw('target_type, MAX(created_at) as last_at')
            ->pluck('last_at', 'target_type')
            ->map(fn ($at) => Carbon::parse($at))
            ->all();
    }
}
