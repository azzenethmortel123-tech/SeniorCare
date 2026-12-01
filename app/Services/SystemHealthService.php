<?php

namespace App\Services;

use App\Models\SystemActivityLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Read-only technical status for the System Admin: database, storage, email,
 * backups, security events, and recent application errors.
 */
class SystemHealthService
{
    public const BACKUP_DIRECTORY = 'app/private/system-backups';

    /** Backups older than this are flagged. */
    private const BACKUP_STALE_DAYS = 7;

    /** Only the end of a large log file is read. */
    private const LOG_TAIL_BYTES = 512 * 1024;

    public function database(): array
    {
        try {
            $started = microtime(true);
            DB::select('select 1');
            $latencyMs = (int) round((microtime(true) - $started) * 1000);
            $driver = DB::connection()->getDriverName();
            $sizeBytes = null;
            $tableCount = null;

            if ($driver === 'mysql') {
                $database = DB::connection()->getDatabaseName();
                $row = DB::selectOne(
                    'select count(*) as tables_count, coalesce(sum(data_length + index_length), 0) as size_bytes
                     from information_schema.tables where table_schema = ?',
                    [$database]
                );
                $tableCount = (int) ($row->tables_count ?? 0);
                $sizeBytes = (int) ($row->size_bytes ?? 0);
            }

            return [
                'ok' => true,
                'driver' => $driver,
                'latency_ms' => $latencyMs,
                'tables' => $tableCount,
                'size_bytes' => $sizeBytes,
                'message' => "Connected ({$latencyMs} ms)",
            ];
        } catch (Throwable $exception) {
            return ['ok' => false, 'driver' => config('database.default'), 'message' => 'Cannot connect to the database.'];
        }
    }

    public function storage(): array
    {
        $path = storage_path();
        // Free hosting may disable these functions; then the disk figures are just left blank.
        $free = function_exists('disk_free_space') ? rescue(fn () => @disk_free_space($path) ?: null, null, false) : null;
        $total = function_exists('disk_total_space') ? rescue(fn () => @disk_total_space($path) ?: null, null, false) : null;
        $usedPercent = ($free !== null && $total) ? (int) round(100 - ($free / $total * 100)) : null;

        return [
            'ok' => is_writable(storage_path('logs')) && is_writable(storage_path('app')) && ($usedPercent === null || $usedPercent < 90),
            'free_bytes' => $free,
            'total_bytes' => $total,
            'used_percent' => $usedPercent,
            'logs_writable' => is_writable(storage_path('logs')),
            'app_writable' => is_writable(storage_path('app')),
            'public_link' => File::exists(public_path('storage')),
        ];
    }

    public function mail(): array
    {
        $enabled = SystemSettingsService::get('smtp_enabled', '0') === '1';
        $host = SystemSettingsService::get('smtp_host', '');

        return [
            'ok' => $enabled && $host !== '',
            'enabled' => $enabled,
            'message' => !$enabled ? 'Naka-off ang SMTP' : ($host === '' ? 'Walang SMTP host' : "SMTP: {$host}"),
        ];
    }

    public function backups(): array
    {
        $directory = storage_path(self::BACKUP_DIRECTORY);
        $latest = File::isDirectory($directory)
            ? collect(File::files($directory))
                ->filter(fn ($file) => str_ends_with($file->getFilename(), '.sql'))
                ->sortByDesc(fn ($file) => $file->getMTime())
                ->first()
            : null;
        $at = $latest ? Carbon::createFromTimestamp($latest->getMTime()) : null;

        return [
            'ok' => $at !== null && $at->gt(now()->subDays(self::BACKUP_STALE_DAYS)),
            'last_at' => $at,
            'last_file' => $latest?->getFilename(),
            'message' => $at
                ? 'Huling backup ' . $at->diffForHumans()
                : 'Wala pang backup',
        ];
    }

    public function security(): array
    {
        $since = now()->subDay();
        $failedLogins = $this->safeCount(fn () => SystemActivityLog::where('action', 'login_failed')->where('created_at', '>=', $since)->count());
        $lockouts = $this->safeCount(fn () => SystemActivityLog::where('action', 'account_locked')->where('created_at', '>=', $since)->count());

        $lockedNow = 0;
        foreach (['admins', 'barangay_admin_accounts', 'seniors'] as $table) {
            $lockedNow += $this->safeCount(fn () => Schema::hasColumn($table, 'login_locked_until')
                ? DB::table($table)->where('login_locked_until', '>', now())->count()
                : 0);
        }

        $pendingUnlocks = $this->safeCount(fn () => Schema::hasTable('senior_unlock_requests')
            ? DB::table('senior_unlock_requests')->where('status', 'Pending')->count()
            : 0);

        $recentEvents = rescue(fn () => SystemActivityLog::whereIn('action', SystemActivityLog::SECURITY_ACTIONS)
            ->orderByDesc('created_at')
            ->limit(8)
            ->get(), collect(), false);

        return [
            'failed_logins_24h' => $failedLogins,
            'lockouts_24h' => $lockouts,
            'locked_now' => $lockedNow,
            'pending_unlocks' => $pendingUnlocks,
            'recent_events' => $recentEvents,
        ];
    }

    /**
     * Recent ERROR/CRITICAL entries from the Laravel log (newest first).
     *
     * @return array{entries: array<int, array{at: ?Carbon, level: string, message: string}>, count_24h: int, readable: bool}
     */
    public function recentErrors(int $limit = 15): array
    {
        $file = storage_path('logs/laravel.log');
        if (!File::isFile($file) || !is_readable($file)) {
            return ['entries' => [], 'count_24h' => 0, 'readable' => File::isFile($file) ? false : true];
        }

        $size = File::size($file);
        $handle = fopen($file, 'rb');
        if ($size > self::LOG_TAIL_BYTES) {
            fseek($handle, -self::LOG_TAIL_BYTES, SEEK_END);
        }
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        preg_match_all(
            '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\]\s+\w+\.(ERROR|CRITICAL|ALERT|EMERGENCY):\s+(.*)$/m',
            $content,
            $matches,
            PREG_SET_ORDER
        );

        $since = now()->subDay();
        $entries = [];
        $count24h = 0;
        foreach (array_reverse($matches) as [, $timestamp, $level, $message]) {
            $at = rescue(fn () => Carbon::parse($timestamp), null, false);
            if ($at && $at->gte($since)) {
                $count24h++;
            }
            if (count($entries) < $limit) {
                // Keep the first sentence only; stack traces and context stay in the file.
                $message = preg_replace('/\s*\{"(?:exception|userId)".*$/s', '', $message);
                $entries[] = ['at' => $at, 'level' => $level, 'message' => mb_strimwidth(trim($message), 0, 240, '…')];
            }
        }

        return ['entries' => $entries, 'count_24h' => $count24h, 'readable' => true];
    }

    public function application(): array
    {
        return [
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'maintenance' => SystemSettingsService::isMaintenanceMode(),
            'timezone' => config('app.timezone'),
        ];
    }

    /** Everything for the System Health page and dashboard. */
    public function snapshot(): array
    {
        return [
            'database' => $this->database(),
            'storage' => $this->storage(),
            'mail' => $this->mail(),
            'backups' => $this->backups(),
            'security' => $this->security(),
            'errors' => $this->recentErrors(),
            'app' => $this->application(),
        ];
    }

    private function safeCount(callable $callback): int
    {
        return (int) rescue($callback, 0, false);
    }
}
