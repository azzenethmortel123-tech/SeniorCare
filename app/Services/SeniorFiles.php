<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Personal files of seniors (valid IDs, photos, requirements, proofs). They are kept outside the public
 * folder and opened through /files/{path}, which checks who is asking (SeniorFileController).
 * Event photos and OSCA officer photos stay on the public disk.
 */
class SeniorFiles
{
    public const DISK = 'senior_files';

    private const FOLDERS = ['documents', 'service-applications', 'birthday-documents'];

    public static function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::DISK);
    }

    public static function storeAs(UploadedFile $file, string $directory, string $name): string
    {
        return $file->storeAs($directory, $name, self::DISK);
    }

    public static function url(?string $path): ?string
    {
        return $path ? route('files.show', ['path' => ltrim($path, '/')]) : null;
    }

    public static function isPersonalFile(string $path): bool
    {
        return !str_contains($path, '..')
            && collect(self::FOLDERS)->contains(fn ($folder) => str_starts_with($path, $folder . '/'));
    }

    /** The disk that holds the file; older uploads stay on the public disk until they are moved. */
    public static function diskFor(string $path): ?string
    {
        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    /** Which senior a file belongs to, or null when no record points to it. */
    public static function ownerOf(string $path): ?int
    {
        foreach ([
            ['senior_documents', 'file_path'],
            ['senior_birthday_incentives', 'proof_document_path'],
            ['allowances', 'proof_document_path'],
            ['pension_no_show_follow_up_claims', 'proof_document_path'],
            ['senior_archive_requests', 'proof_document_path'],
            ['discount_reports', 'receipt_path'],
        ] as [$table, $column]) {
            if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                $owner = DB::table($table)->where($column, $path)->value('senior_id');
                if ($owner) {
                    return (int) $owner;
                }
            }
        }

        if (Schema::hasTable('service_applications')) {
            // One path, or a JSON list of paths when several files were uploaded (slashes are escaped there).
            $candidates = DB::table('service_applications')
                ->where('requirement_file_path', 'like', '%' . addcslashes(basename($path), '%_\\') . '%')
                ->get(['senior_id', 'requirement_file_path']);
            foreach ($candidates as $application) {
                $files = json_decode((string) $application->requirement_file_path, true);
                if (in_array($path, is_array($files) ? $files : [$application->requirement_file_path], true)) {
                    return (int) $application->senior_id;
                }
            }
        }

        return null;
    }

    /** Moves uploads left on the public disk into the private folder. Returns how many were moved. */
    public static function moveOldFiles(int $limit = 500): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk(self::DISK);
        $moved = 0;

        foreach (self::FOLDERS as $folder) {
            foreach ($public->allFiles($folder) as $path) {
                if ($moved >= $limit) {
                    return $moved;
                }
                if ($private->exists($path) || $private->put($path, $public->readStream($path))) {
                    $public->delete($path);
                    $moved++;
                }
            }
        }

        return $moved;
    }

    public static function oldFilesLeft(): int
    {
        return collect(self::FOLDERS)->sum(fn ($folder) => count(Storage::disk('public')->allFiles($folder)));
    }
}
