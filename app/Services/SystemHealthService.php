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
     * Database updates added by SQL files on hosts without artisan: is each one applied?
     * Each: [label, SQL file to run, applied?].
     */
    public function databaseUpdates(): array
    {
        $has = fn (callable $check) => (bool) rescue($check, false, false);
        $updates = [
            ['Services and requirements', 'infinityfree_services_treasurer.sql',
                $has(fn () => Schema::hasTable('osca_services') && Schema::hasTable('osca_service_requirements'))],
            ['Help desk tickets and archive proof', 'infinityfree_helpdesk.sql',
                $has(fn () => Schema::hasTable('support_tickets') && Schema::hasTable('support_ticket_messages'))],
            ['Admin positions', 'infinityfree_admin_positions.sql',
                $has(fn () => Schema::hasColumn('admins', 'position'))],
            ['Service categories and downloadable forms', 'infinityfree_service_categories.sql',
                $has(fn () => Schema::hasColumn('osca_services', 'category') && Schema::hasColumn('osca_services', 'form_path'))],
            ['Service classifications, sub-classes and incentives in the database', 'infinityfree_service_classes.sql',
                $has(fn () => Schema::hasTable('service_classifications') && Schema::hasTable('osca_service_tiers') && Schema::hasColumn('osca_services', 'age_rule'))],
            ['Age groups and how often a service can be availed', 'database/sql/2026_12_05_service_age_groups_and_frequency.sql',
                $has(fn () => Schema::hasColumn('osca_service_tiers', 'age_to') && Schema::hasColumn('osca_services', 'claim_frequency'))],
            ['Printable forms (Forms Library)', 'database/sql/2026_12_06_printable_forms.sql',
                $has(fn () => Schema::hasTable('printable_forms'))],
            ['Admin contact details (profile box)', 'database/sql/2026_12_07_admin_contact_details.sql',
                $has(fn () => Schema::hasColumn('admins', 'address') && Schema::hasColumn('barangay_admin_accounts', 'address'))],
            ['Health referral monitoring', 'database/sql/2026_12_08_health_referrals.sql',
                $has(fn () => Schema::hasTable('health_referrals') && Schema::hasTable('health_referral_files'))],
            ['PhilHealth of seniors', 'database/sql/2026_12_09_senior_philhealth.sql',
                $has(fn () => Schema::hasColumn('seniors', 'has_philhealth'))],
            ['Admin roles (Staff merged into Encoder)', 'database/sql/2026_12_10_admin_roles.sql',
                $has(fn () => !DB::table('admins')->where('role', 'staff')->exists())],
            ['LGU accounts and their tables removed', 'database/sql/2026_12_11_remove_lgu.sql',
                $has(fn () => !Schema::hasTable('masterlist_submissions') && !DB::table('admins')->whereIn('role', ['mswdo_president', 'lgu_admin', 'treasurer', 'budget'])->exists())],
        ];
        $missing = array_values(array_filter($updates, fn ($update) => !$update[2]));

        return [
            'ok' => $missing === [],
            'total' => count($updates),
            'applied' => count($updates) - count($missing),
            'missing' => $missing,
            'updates' => $updates,
        ];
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
                'value' => $updates['ok'] ? 'Up to date' : count($updates['missing']) . ' SQL file(s) to run',
                'detail' => $updates['applied'] . ' of ' . $updates['total'] . ' applied',
                'url' => '#updates', 'fix' => 'Run in phpMyAdmin: ' . implode(', ', array_map(fn ($update) => $update[1], $updates['missing'])) . '.'],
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
        ];
    }

    private function safeCount(callable $callback): int
    {
        return (int) rescue($callback, 0, false);
    }
}
