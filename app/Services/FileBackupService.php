<?php

namespace App\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * A ZIP of every uploaded file (senior IDs and documents, health referral files, admin photos,
 * forms, event and officer photos). The database backup has only the file paths, so both are
 * needed to restore the system. Saved next to the database backups in private storage.
 */
class FileBackupService
{
    public const FILENAME_PATTERN = '/^osca-files-\d{8}-\d{6}-[a-z0-9]{6}\.zip$/';

    /** Once a week is enough: uploads change slowly and each ZIP holds every file. */
    public const EVERY_HOURS = 24 * 7 - 2;

    /** Each ZIP is a full copy, so only a few are kept to spare the disk. */
    public const KEEP = 3;

    /** Already-compressed files are stored as they are (faster, and they would not get smaller). */
    private const STORED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'pdf', 'zip', 'docx', 'xlsx', 'mp4'];

    /**
     * @param string|null $directory where the ZIPs go (tests); defaults to the private backup folder
     * @param array<string, string>|null $sources ZIP folder => folder on disk (tests)
     */
    public function __construct(private ?string $directory = null, private ?array $sources = null)
    {
    }

    public function directory(): string
    {
        return $this->directory ?? storage_path(SystemHealthService::BACKUP_DIRECTORY);
    }

    /** @return array<string, string> "private" = storage/app/private, "public" = the public uploads disk */
    public function sources(): array
    {
        return $this->sources ?? [
            'private' => storage_path('app/private'),
            'public' => Storage::disk('public')->path(''),
        ];
    }

    /**
     * Creates the ZIP and returns its file name.
     *
     * @throws RuntimeException with a message that can be shown to the System Admin
     */
    public function create(): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('The server has no ZIP support (PHP zip extension), so files cannot be backed up here.');
        }

        File::ensureDirectoryExists($this->directory(), 0700, true);
        $filename = 'osca-files-' . now()->format('Ymd-His') . '-' . strtolower(str()->random(6)) . '.zip';
        $path = $this->directory() . DIRECTORY_SEPARATOR . $filename;
        $skip = realpath($this->directory()) ?: $this->directory();

        $zip = new ZipArchive();
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new RuntimeException('The backup file cannot be written. Check the storage folder permissions.');
        }

        $counts = [];
        $bytes = 0;
        try {
            @set_time_limit(900);
            foreach ($this->sources() as $prefix => $root) {
                $counts[$prefix] = 0;
                $root = realpath($root);
                if (!$root || !is_dir($root)) {
                    continue;
                }
                $files = new \RecursiveIteratorIterator(
                    new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
                    \RecursiveIteratorIterator::LEAVES_ONLY
                );
                foreach ($files as $file) {
                    $real = $file->getRealPath();
                    // Never the backups themselves, and nothing outside the folder (links).
                    if (!$real || !$file->isFile() || str_starts_with($real, $skip . DIRECTORY_SEPARATOR)
                        || !str_starts_with($real, $root . DIRECTORY_SEPARATOR) || $file->getFilename() === '.gitignore') {
                        continue;
                    }
                    $name = $prefix . '/' . str_replace(DIRECTORY_SEPARATOR, '/', substr($real, strlen($root) + 1));
                    if (!$zip->addFile($real, $name)) {
                        throw new RuntimeException("Could not add {$name} to the backup.");
                    }
                    if (in_array(strtolower($file->getExtension()), self::STORED_EXTENSIONS, true)) {
                        $zip->setCompressionName($name, ZipArchive::CM_STORE);
                    }
                    $counts[$prefix]++;
                    $bytes += $file->getSize();
                }
            }

            $zip->addFromString('BACKUP-INFO.txt', implode("\n", [
                'OSCA SeniorCare - uploaded files backup',
                'Created: ' . now()->toDateTimeString(),
                'Files: ' . array_sum($counts) . ' (' . collect($counts)->map(fn ($n, $k) => "{$k}: {$n}")->implode(', ') . '), '
                    . number_format($bytes / 1048576, 2) . ' MB before zipping',
                '',
                'To restore: copy the "private" folder into storage/app/private and the "public" folder',
                'into the public uploads folder (storage/app/public, or public/storage on the live host).',
                'Restore the database backup (osca-db-...sql) from the same day as well: it has the file paths.',
                '',
            ]));

            if (!$zip->close()) {
                throw new RuntimeException('Writing the backup file failed (is the disk full?).');
            }
        } catch (Throwable $exception) {
            @$zip->close();
            if (File::exists($path)) {
                File::delete($path);
            }
            report($exception);

            throw $exception instanceof RuntimeException
                ? $exception
                : new RuntimeException('The files backup failed. Check the storage folder and the free disk space.', 0, $exception);
        }

        return $filename;
    }

    /** Hours since the newest files backup, or null when there is none. */
    public function hoursSinceLatest(): ?float
    {
        $latest = $this->files()->first();

        return $latest ? (time() - $latest->getMTime()) / 3600 : null;
    }

    /** Keeps the newest $keep ZIPs and deletes older ones. Returns how many were deleted. */
    public function prune(int $keep = self::KEEP): int
    {
        $old = $this->files()->slice(max(1, $keep));
        $old->each(fn ($file) => File::delete($file->getPathname()));

        return $old->count();
    }

    /** Files backups, newest first. */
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
}
