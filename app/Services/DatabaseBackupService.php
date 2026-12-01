<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * MySQL dumps into storage/app/private/system-backups. Used by the System Admin "Backup now" button
 * and by the nightly automation.
 */
class DatabaseBackupService
{
    public const FILENAME_PATTERN = '/^osca-db-\d{8}-\d{6}-[a-z0-9]{6}\.sql$/';

    /** @param string|null $directory another folder (tests); defaults to the private backup folder */
    public function __construct(private ?string $directory = null)
    {
    }

    public function directory(): string
    {
        return $this->directory ?? storage_path(SystemHealthService::BACKUP_DIRECTORY);
    }

    /**
     * Creates a backup and returns its file name.
     *
     * @throws RuntimeException with a message that can be shown to the System Admin
     */
    public function create(): string
    {
        if (config('database.default') !== 'mysql') {
            throw new RuntimeException('MySQL database backup lang ang suportado ng kasalukuyang backup tool.');
        }

        $binary = $this->mysqldumpBinary();
        if (!$binary) {
            throw new RuntimeException('Hindi makita ang mysqldump. Itakda ang MYSQLDUMP_BINARY o i-install ang MySQL client tools.');
        }

        $connection = config('database.connections.mysql');
        if (empty($connection['database'])) {
            throw new RuntimeException('Walang nakatakdang MySQL database name para sa backup.');
        }

        File::ensureDirectoryExists($this->directory(), 0700, true);
        $filename = 'osca-db-' . now()->format('Ymd-His') . '-' . strtolower(str()->random(6)) . '.sql';
        $path = $this->directory() . DIRECTORY_SEPARATOR . $filename;

        $process = new Process([
            $binary,
            '--single-transaction',
            '--skip-lock-tables',
            '--default-character-set=utf8mb4',
            '--host=' . ($connection['host'] ?: '127.0.0.1'),
            '--port=' . ($connection['port'] ?: 3306),
            '--user=' . ($connection['username'] ?? ''),
            '--result-file=' . $path,
            $connection['database'],
        ]);
        $process->setTimeout(300);
        $process->setEnv(['MYSQL_PWD' => (string) ($connection['password'] ?? '')]);

        try {
            $process->mustRun();
            if (!File::exists($path) || File::size($path) === 0) {
                throw new RuntimeException('The database dump was empty.');
            }
        } catch (Throwable $exception) {
            if (File::exists($path)) {
                File::delete($path);
            }
            report($exception);

            throw new RuntimeException('Hindi nagawa ang backup. Suriin ang database connection at mysqldump permissions.', 0, $exception);
        }

        return $filename;
    }

    /** True when mysqldump can be found (backups possible on this server). */
    public function isAvailable(): bool
    {
        return config('database.default') === 'mysql' && $this->mysqldumpBinary() !== null;
    }

    /** Hours since the newest backup, or null when there is none. */
    public function hoursSinceLatest(): ?float
    {
        $latest = $this->files()->first();

        return $latest ? (time() - $latest->getMTime()) / 3600 : null;
    }

    /** Keeps the newest $keep backups and deletes older ones. Returns how many were deleted. */
    public function prune(int $keep): int
    {
        $old = $this->files()->slice(max(1, $keep));
        $old->each(fn ($file) => File::delete($file->getPathname()));

        return $old->count();
    }

    /** Backup files, newest first. */
    public function files()
    {
        if (!File::isDirectory($this->directory())) {
            return collect();
        }

        return collect(File::files($this->directory()))
            ->filter(fn ($file) => preg_match(self::FILENAME_PATTERN, $file->getFilename()))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values();
    }

    private function mysqldumpBinary(): ?string
    {
        // Shared hosting (e.g. InfinityFree) disables running programs and limits which folders PHP may
        // look into; then backups are simply "not available" instead of breaking the page.
        if (!function_exists('proc_open')) {
            return null;
        }

        try {
            $configured = env('MYSQLDUMP_BINARY');
            if ($configured && File::isFile($configured)) {
                return $configured;
            }

            $finder = new ExecutableFinder();
            $xamppDump = 'C:\\xampp\\mysql\\bin\\mysqldump.exe';

            return $finder->find('mysqldump.exe')
                ?: $finder->find('mysqldump')
                ?: (PHP_OS_FAMILY === 'Windows' && File::isFile($xamppDump) ? $xamppDump : null);
        } catch (Throwable) {
            return null;
        }
    }
}
