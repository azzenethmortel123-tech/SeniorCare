<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use PDO;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * MySQL dumps into storage/app/private/system-backups. Used by the System Admin "Backup now" button
 * and by the nightly automation. Uses mysqldump when the server can run it; otherwise (shared hosting
 * such as Hostinger, where proc_open is disabled) the dump is written by PHP through the database connection.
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
            throw new RuntimeException('The current backup tool supports MySQL databases only.');
        }

        $connection = config('database.connections.mysql');
        if (empty($connection['database'])) {
            throw new RuntimeException('No MySQL database name is set for the backup.');
        }

        File::ensureDirectoryExists($this->directory(), 0700, true);
        $filename = 'osca-db-' . now()->format('Ymd-His') . '-' . strtolower(str()->random(6)) . '.sql';
        $path = $this->directory() . DIRECTORY_SEPARATOR . $filename;

        $binary = $this->mysqldumpBinary();
        if (!$binary) {
            $this->dumpWithPhp($path);

            return $filename;
        }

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
        // Windows needs SystemRoot to open a network socket; a web server may not pass it on.
        $process->setEnv(['MYSQL_PWD' => (string) ($connection['password'] ?? '')]
            + (PHP_OS_FAMILY === 'Windows' ? ['SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows'] : []));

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

            // mysqldump could not run here; the PHP dump reads through the app's own connection.
            try {
                $this->dumpWithPhp($path);
            } catch (Throwable $fallback) {
                if (File::exists($path)) {
                    File::delete($path);
                }
                report($fallback);

                throw new RuntimeException('The backup failed. Check the database connection and mysqldump permissions.', 0, $fallback);
            }
        }

        return $filename;
    }

    /** True when backups are possible: any MySQL database (mysqldump, or PHP when it cannot run). */
    public function isAvailable(): bool
    {
        return config('database.default') === 'mysql';
    }

    /** "mysqldump" or "php": what makes the backup on this server. */
    public function method(): string
    {
        return $this->mysqldumpBinary() ? 'mysqldump' : 'php';
    }

    /**
     * Writes the dump with PHP: every table (structure, then rows in batches of 200), then the views.
     * Read inside one consistent snapshot, like mysqldump --single-transaction.
     */
    private function dumpWithPhp(string $path): void
    {
        $db = DB::connection('mysql');
        $pdo = $db->getPdo();
        $out = fopen($path, 'wb');
        if (!$out) {
            throw new RuntimeException('The backup file cannot be written. Check the storage folder permissions.');
        }
        $buffered = $pdo->getAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY);
        $write = function (string $text) use ($out) {
            if (fwrite($out, $text) === false) {
                throw new RuntimeException('Writing the backup file failed (is the disk full?).');
            }
        };
        $name = fn (string $identifier) => '`' . str_replace('`', '``', $identifier) . '`';
        $value = function ($v) use ($pdo) {
            if ($v === null) {
                return 'NULL';
            }
            if (is_int($v) || is_float($v)) {
                return (string) $v;
            }
            $v = (string) $v;

            // Binary data is written as hex so the file stays valid UTF-8.
            return mb_check_encoding($v, 'UTF-8') ? $pdo->quote($v) : '0x' . bin2hex($v);
        };

        try {
            @set_time_limit(600);
            $pdo->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            $pdo->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

            $write("-- OSCA SeniorCare database backup (PHP)\n-- Database: " . config('database.connections.mysql.database') . "\n-- Created: " . now()->toDateTimeString() . "\n\n");
            $write("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET UNIQUE_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");

            $tables = [];
            $views = [];
            foreach ($pdo->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$table, $type]) {
                if (strtoupper((string) $type) === 'VIEW') {
                    $views[] = $table;
                } else {
                    $tables[] = $table;
                }
            }

            foreach ($tables as $table) {
                $create = $pdo->query('SHOW CREATE TABLE ' . $name($table))->fetch(PDO::FETCH_NUM)[1];
                $write("-- Table {$table}\nDROP TABLE IF EXISTS {$name($table)};\n{$create};\n\n");

                // Unbuffered: rows stream to the file instead of being held in memory.
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
                $rows = $pdo->query('SELECT * FROM ' . $name($table));
                $batch = [];
                $columns = null;
                while (($row = $rows->fetch(PDO::FETCH_ASSOC)) !== false) {
                    $columns ??= implode(', ', array_map($name, array_keys($row)));
                    $batch[] = '(' . implode(', ', array_map($value, $row)) . ')';
                    if (count($batch) === 200) {
                        $write("INSERT INTO {$name($table)} ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch) {
                    $write("INSERT INTO {$name($table)} ({$columns}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                $rows->closeCursor();
                $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
                $write("\n");
            }

            foreach ($views as $view) {
                $create = $pdo->query('SHOW CREATE VIEW ' . $name($view))->fetch(PDO::FETCH_NUM)[1];
                // Without DEFINER, so the view can be restored under another database user.
                $create = preg_replace('/\sDEFINER=`[^`]*`@`[^`]*`/', '', $create);
                $write("-- View {$view}\nDROP VIEW IF EXISTS {$name($view)};\n{$create};\n\n");
            }

            $write("SET FOREIGN_KEY_CHECKS=1;\nSET UNIQUE_CHECKS=1;\n-- End of backup\n");
            $pdo->exec('COMMIT');
            fclose($out);
            $out = null;

            if (File::size($path) === 0) {
                throw new RuntimeException('The database dump was empty.');
            }
        } catch (Throwable $exception) {
            $pdo->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, $buffered);
            rescue(fn () => $pdo->exec('ROLLBACK'), null, false);
            if ($out) {
                fclose($out);
            }
            if (File::exists($path)) {
                File::delete($path);
            }
            report($exception);

            throw new RuntimeException('The backup failed. Check the database connection and the storage folder.', 0, $exception);
        }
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
        // Shared hosting (e.g. Hostinger) disables running programs and limits which folders PHP may
        // look into; then the backup is written by PHP instead.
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
