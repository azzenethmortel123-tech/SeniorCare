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

    /** Touched every minute by the scheduler (routes/console.php), so we can tell the cron runs. */
    public const HEARTBEAT_FILE = 'framework/osca-scheduler-heartbeat';

    /** The cron runs every minute; older than this means it stopped. */
    private const HEARTBEAT_STALE_MINUTES = 5;

    /** A queued email waiting longer than this means the queue is not being worked. */
    private const QUEUE_STUCK_MINUTES = 10;

    /** PHP extensions the system needs (PDF, Excel import, email, SMS, push). */
    public const REQUIRED_EXTENSIONS = ['pdo_mysql', 'mbstring', 'openssl', 'fileinfo', 'curl', 'zip', 'dom', 'xml', 'gd'];

    /** Called by the scheduler every minute. */
    public static function beat(): void
    {
        File::put(storage_path(self::HEARTBEAT_FILE), now()->toIso8601String());
    }

    /** Is the "php artisan schedule:run" cron running? (Reminders, backups and queued emails need it.) */
    public function scheduler(): array
    {
        $file = storage_path(self::HEARTBEAT_FILE);
        $at = File::isFile($file) ? Carbon::createFromTimestamp(File::lastModified($file)) : null;

        return [
            'ok' => $at !== null && $at->gt(now()->subMinutes(self::HEARTBEAT_STALE_MINUTES)),
            'last_at' => $at,
            'message' => $at ? 'Last run ' . $at->diffForHumans() : 'No run recorded yet',
        ];
    }

    /** Queued emails: how many wait, the oldest one, and failures in the last 24 hours. */
    public function queue(): array
    {
        $connection = (string) config('queue.default');
        if ($connection !== 'database') {
            return ['ok' => true, 'connection' => $connection, 'waiting' => 0, 'oldest_at' => null, 'failed_24h' => 0,
                'message' => "Queue: {$connection}" . ($connection === 'sync' ? ' (sent right away)' : '')];
        }
        $table = (string) config('queue.connections.database.table', 'jobs');
        $waiting = $this->safeCount(fn () => Schema::hasTable($table) ? DB::table($table)->count() : 0);
        $oldest = rescue(fn () => Schema::hasTable($table) ? DB::table($table)->min('created_at') : null, null, false);
        $oldestAt = $oldest ? Carbon::createFromTimestamp((int) $oldest) : null;
        $failed = $this->safeCount(fn () => Schema::hasTable('failed_jobs')
            ? DB::table('failed_jobs')->where('failed_at', '>=', now()->subDay())->count()
            : 0);
        $stuck = $oldestAt !== null && $oldestAt->lt(now()->subMinutes(self::QUEUE_STUCK_MINUTES));

        return [
            'ok' => !$stuck && $failed === 0,
            'connection' => $connection,
            'waiting' => $waiting,
            'oldest_at' => $oldestAt,
            'failed_24h' => $failed,
            'message' => $waiting . ' waiting' . ($oldestAt ? ' (oldest ' . $oldestAt->diffForHumans() . ')' : '') . ' · ' . $failed . ' failed in 24 hours',
        ];
    }

    /** What a deploy should leave behind: production settings, caches, the deployed commit, PHP extensions. */
    public function deployment(): array
    {
        $url = (string) config('app.url');

        return [
            'environment' => app()->environment(),
            'debug' => (bool) config('app.debug'),
            'app_url' => $url,
            'https' => str_starts_with($url, 'https://'),
            'config_cached' => app()->configurationIsCached(),
            'views_compiled' => count(File::glob(storage_path('framework/views/*.php')) ?: []),
            'bootstrap_cache_writable' => is_writable(base_path('bootstrap/cache')),
            'missing_extensions' => array_values(array_filter(self::REQUIRED_EXTENSIONS, fn ($ext) => !extension_loaded($ext))),
            'commit' => $this->deployedCommit(),
            'php' => PHP_VERSION,
        ];
    }

    /** The git commit on the server, read from .git (no shell needed: the host disables proc_open). */
    public function deployedCommit(): ?array
    {
        $git = base_path('.git');
        $head = File::isFile("{$git}/HEAD") ? trim((string) File::get("{$git}/HEAD")) : null;
        if (!$head) {
            return null;
        }
        $branch = null;
        $hash = $head;
        if (str_starts_with($head, 'ref: ')) {
            $ref = substr($head, 5);
            $branch = basename($ref);
            $hash = File::isFile("{$git}/{$ref}") ? trim((string) File::get("{$git}/{$ref}")) : null;
            if (!$hash && File::isFile("{$git}/packed-refs")) {
                foreach (explode("\n", (string) File::get("{$git}/packed-refs")) as $line) {
                    if (str_ends_with(trim($line), ' ' . $ref)) {
                        $hash = strtok(trim($line), ' ');
                    }
                }
            }
        }
        if (!$hash) {
            return null;
        }
        $ref = $branch ? "{$git}/refs/heads/{$branch}" : null;

        return [
            'branch' => $branch,
            'hash' => substr($hash, 0, 7),
            'updated_at' => $ref && File::isFile($ref) ? Carbon::createFromTimestamp(File::lastModified($ref)) : null,
        ];
    }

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
            'message' => !$enabled ? 'SMTP is off' : ($host === '' ? 'No SMTP host' : "SMTP: {$host}"),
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
                ? 'Last backup ' . $at->diffForHumans()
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

    /**
     * Laravel migrations: how many have run, and which are still to run (php artisan migrate --force).
     * pending: names of migrations not run yet; recent: the last ones that ran, newest first.
     */
    public function databaseUpdates(): array
    {
        $result = ['ok' => false, 'total' => 0, 'applied' => 0, 'pending' => [], 'recent' => [], 'error' => null];
        try {
            $migrator = app('migrator');
            $files = array_keys($migrator->getMigrationFiles([database_path('migrations')]));
            $ran = $migrator->getRepository()->repositoryExists() ? $migrator->getRepository()->getRan() : [];
            $result['total'] = count($files);
            $result['pending'] = array_values(array_diff($files, $ran));
            $result['applied'] = $result['total'] - count($result['pending']);
            $result['ok'] = $result['pending'] === [];
            if (Schema::hasTable('migrations')) {
                $result['recent'] = DB::table('migrations')->orderByDesc('id')->limit(5)->get(['migration', 'batch'])->all();
            }
        } catch (\Throwable $e) {
            $result['error'] = 'The migration list cannot be read: ' . $e->getMessage();
        }

        return $result;
    }

    /**
     * Every entry of the application log (newest first), each with its level group:
     * error (error, critical, alert, emergency), warning (warning, notice) or info (info, debug).
     * Repeated messages in a row are grouped; paths inside the project are shortened to [osca].
     */
    public function logEntries(int $limit = 300): array
    {
        $file = storage_path('logs/laravel.log');
        $result = ['entries' => [], 'file' => null, 'size' => 0, 'readable' => true, 'counts' => ['error' => 0, 'warning' => 0, 'info' => 0]];
        if (!File::isFile($file)) {
            return $result;
        }
        $result['file'] = 'storage/logs/laravel.log';
        $result['size'] = (int) File::size($file);
        if (!is_readable($file)) {
            $result['readable'] = false;

            return $result;
        }

        $handle = fopen($file, 'rb');
        if ($result['size'] > self::LOG_TAIL_BYTES) {
            fseek($handle, -self::LOG_TAIL_BYTES, SEEK_END);
        }
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        preg_match_all('/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\]\s+[\w-]+\.([A-Z]+):\s+(.*)$/m', $content, $matches, PREG_SET_ORDER);
        $groups = ['EMERGENCY' => 'error', 'ALERT' => 'error', 'CRITICAL' => 'error', 'ERROR' => 'error',
            'WARNING' => 'warning', 'NOTICE' => 'warning', 'INFO' => 'info', 'DEBUG' => 'info'];
        $base = str_replace('\\', '/', base_path());

        $entries = [];
        foreach (array_reverse($matches) as [, $timestamp, $level, $message]) {
            $group = $groups[$level] ?? 'info';
            $message = preg_replace('/\s*\{"(?:exception|userId)".*$/s', '', $message);
            $message = str_ireplace([$base, str_replace('/', '\\', $base)], '[osca]', trim($message));
            $message = mb_strimwidth($message, 0, 400, '…');
            $result['counts'][$group]++;
            $lastKey = array_key_last($entries);
            // Same message again right after: count it instead of listing it again.
            if ($lastKey !== null && $entries[$lastKey]['message'] === $message && $entries[$lastKey]['level'] === $level) {
                $entries[$lastKey]['repeat']++;
                continue;
            }
            if (count($entries) >= $limit) {
                continue;
            }
            $entries[] = ['at' => rescue(fn () => Carbon::parse($timestamp), null, false), 'level' => $level, 'group' => $group, 'message' => $message, 'repeat' => 1];
        }
        $result['entries'] = $entries;

        return $result;
    }

    /**
     * The System Health page in one go: each check as a tile (ok or check), the overall score,
     * and the list of what needs attention with a link to fix it.
     */
    public function overview(): array
    {
        $snapshot = $this->snapshot();
        $updates = $this->databaseUpdates();
        $security = $snapshot['security'];
        $errors = $snapshot['errors'];
        $db = $snapshot['database'];
        $storage = $snapshot['storage'];
        $size = function ($bytes) {
            if ($bytes === null) {
                return null;
            }
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = 0;
            while ($bytes >= 1024 && $i < count($units) - 1) {
                $bytes /= 1024;
                $i++;
            }

            return number_format($bytes, $i ? 1 : 0) . ' ' . $units[$i];
        };

        $tiles = [
            ['key' => 'database', 'label' => 'Database', 'icon' => 'bi-database', 'ok' => $db['ok'],
                'value' => $db['ok'] ? 'Reachable · ' . $db['latency_ms'] . ' ms' : 'Cannot connect',
                'detail' => $db['ok'] && ($db['size_bytes'] ?? null) !== null ? $size($db['size_bytes']) . ' · ' . $db['tables'] . ' tables' : null,
                'url' => null, 'fix' => 'The database cannot be reached. Check the database settings of the host.'],
            ['key' => 'updates', 'label' => 'Database updates', 'icon' => 'bi-list-check', 'ok' => $updates['ok'],
                'value' => $updates['ok'] ? 'Up to date' : ($updates['error'] ? 'Cannot check' : count($updates['pending']) . ' migration(s) to run'),
                'detail' => $updates['applied'] . ' of ' . $updates['total'] . ' ran',
                'url' => '#updates', 'fix' => 'Run on the server: php artisan migrate --force'],
            ['key' => 'email', 'label' => 'Email', 'icon' => 'bi-envelope', 'ok' => $snapshot['mail']['ok'],
                'value' => $snapshot['mail']['ok'] ? 'Configured' : ($snapshot['mail']['enabled'] ? 'No SMTP host' : 'Off'),
                'detail' => $snapshot['mail']['ok'] ? $snapshot['mail']['message'] : null,
                'url' => route('admin.system.settings', ['section' => 'smtp']), 'fix' => 'Emails to seniors and admins are not sent. Set up SMTP.'],
            ['key' => 'backup', 'label' => 'Last backup', 'icon' => 'bi-cloud-arrow-down', 'ok' => $snapshot['backups']['ok'],
                'value' => $snapshot['backups']['last_at'] ? $snapshot['backups']['last_at']->diffForHumans() : 'Never',
                'detail' => $snapshot['backups']['last_file'],
                'url' => route('admin.system.settings', ['section' => 'backup']),
                'fix' => $snapshot['backups']['last_at'] ? 'The last database backup is more than 7 days old.' : 'No database backup has been made yet.'],
            ['key' => 'storage', 'label' => 'Storage', 'icon' => 'bi-hdd', 'ok' => $storage['ok'],
                'value' => $storage['used_percent'] !== null ? $storage['used_percent'] . '% used' : ($storage['ok'] ? 'Writable' : 'Not writable'),
                'detail' => $storage['free_bytes'] !== null ? $size($storage['free_bytes']) . ' free' : null,
                'url' => null, 'fix' => 'Files cannot be saved, or the disk is almost full.'],
            ['key' => 'errors', 'label' => 'Errors (24 hours)', 'icon' => 'bi-bug', 'ok' => $errors['count_24h'] === 0,
                'value' => $errors['count_24h'] === 0 ? 'None' : number_format($errors['count_24h']) . ' error(s)',
                'detail' => null, 'url' => route('admin.system.errors'), 'fix' => 'The system logged errors in the last 24 hours.'],
            ['key' => 'security', 'label' => 'Security (24 hours)', 'icon' => 'bi-shield-lock', 'ok' => $security['lockouts_24h'] === 0 && $security['pending_unlocks'] === 0,
                'value' => $security['failed_logins_24h'] . ' failed login(s)',
                'detail' => $security['locked_now'] . ' locked · ' . $security['pending_unlocks'] . ' unlock request(s)',
                'url' => route('admin.system.unlock_requests'), 'fix' => 'Accounts were locked, or seniors are asking to be unlocked.'],
            ['key' => 'scheduler', 'label' => 'Scheduler (cron)', 'icon' => 'bi-clock-history', 'ok' => $snapshot['scheduler']['ok'],
                'value' => $snapshot['scheduler']['last_at'] ? 'Ran ' . $snapshot['scheduler']['last_at']->diffForHumans() : 'Not running',
                'detail' => null, 'url' => null,
                'fix' => 'The cron "php artisan schedule:run" is not running: no reminders, nightly backup or queued emails. Check the Cron Jobs of the host.'],
            ['key' => 'queue', 'label' => 'Email queue', 'icon' => 'bi-send', 'ok' => $snapshot['queue']['ok'],
                'value' => $snapshot['queue']['waiting'] . ' waiting',
                'detail' => $snapshot['queue']['failed_24h'] . ' failed in 24 hours', 'url' => null,
                'fix' => 'Queued emails are stuck or failed. Check that the cron runs and that SMTP works (System Settings → Email → send a test).'],
            ['key' => 'maintenance', 'label' => 'Maintenance', 'icon' => 'bi-cone-striped', 'ok' => !$snapshot['app']['maintenance'],
                'value' => $snapshot['app']['maintenance'] ? 'On' : 'Off',
                'detail' => $snapshot['app']['maintenance'] ? 'Users cannot sign in' : null,
                'url' => route('admin.system.settings', ['section' => 'general']), 'fix' => 'Maintenance mode is on: users cannot use the system.'],
        ];
        // Shown for information only; not counted in the score.
        $info = [
            ['key' => 'sms', 'label' => 'SMS', 'icon' => 'bi-phone', 'value' => SmsService::enabled() ? 'On' : 'Off',
                'detail' => SmsService::enabled() ? 'Through IPROG SMS' : 'Turn on in System Settings → SMS',
                'url' => route('admin.system.settings', ['section' => 'sms'])],
        ];
        $attention = array_values(array_filter($tiles, fn ($tile) => !$tile['ok']));
        if ($snapshot['app']['debug'] && $snapshot['app']['environment'] === 'production') {
            $attention[] = ['key' => 'debug', 'label' => 'Debug mode', 'icon' => 'bi-exclamation-octagon', 'url' => null,
                'fix' => 'APP_DEBUG is on in production: the public may see error details. Set APP_DEBUG=false in .env.'];
        }

        return [
            'snapshot' => $snapshot,
            'updates' => $updates,
            'tiles' => $tiles,
            'info' => $info,
            'attention' => $attention,
            'ok_count' => count(array_filter($tiles, fn ($tile) => $tile['ok'])),
            'total' => count($tiles),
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
            'scheduler' => $this->scheduler(),
            'queue' => $this->queue(),
        ];
    }

    private function safeCount(callable $callback): int
    {
        return (int) rescue($callback, 0, false);
    }
}
