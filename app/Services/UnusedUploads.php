<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Finds uploaded senior files that no record points to any more (for example after a senior or an
 * application was deleted), so the System Admin can remove them. Only the folders that hold personal
 * senior files and health referral files are checked; event, member, form and site images are left alone.
 * Files newer than a day are skipped, because a file is saved a moment before its record is.
 */
class UnusedUploads
{
    public const MIN_AGE_HOURS = 24;

    /** [disk, folder] pairs that are checked. */
    private const PLACES = [
        ['senior_files', 'documents'],
        ['senior_files', 'service-applications'],
        ['senior_files', 'birthday-documents'],
        ['public', 'documents'],
        ['public', 'service-applications'],
        ['public', 'birthday-documents'],
        [HealthReferrals::DISK, HealthReferrals::FOLDER],
    ];

    /** Columns that hold one file path each. */
    private const PATH_COLUMNS = [
        ['senior_documents', 'file_path'],
        ['seniors', 'document_path'],
        ['senior_birthday_incentives', 'proof_document_path'],
        ['allowances', 'proof_document_path'],
        ['pension_no_show_follow_up_claims', 'proof_document_path'],
        ['senior_archive_requests', 'proof_document_path'],
        ['health_referral_files', 'path'],
    ];

    /**
     * Files with no record, oldest first.
     *
     * @return array<int, array{disk: string, path: string, size: int, modified: int}>
     */
    public static function find(): array
    {
        $used = self::usedPaths();
        $cutoff = now()->subHours(self::MIN_AGE_HOURS)->getTimestamp();
        $unused = [];

        foreach (self::PLACES as [$disk, $folder]) {
            $storage = Storage::disk($disk);
            foreach ($storage->allFiles($folder) as $path) {
                if (isset($used[$path]) || basename($path) === '.gitignore') {
                    continue;
                }
                $modified = (int) $storage->lastModified($path);
                if ($modified > $cutoff) {
                    continue;
                }
                $unused[] = ['disk' => $disk, 'path' => $path, 'size' => (int) $storage->size($path), 'modified' => $modified];
            }
        }

        usort($unused, fn ($a, $b) => $a['modified'] <=> $b['modified']);

        return $unused;
    }

    /** Deletes the files find() returns right now. Returns [how many, bytes freed]. */
    public static function delete(): array
    {
        $count = 0;
        $bytes = 0;
        foreach (self::find() as $file) {
            if (Storage::disk($file['disk'])->delete($file['path'])) {
                $count++;
                $bytes += $file['size'];
            }
        }

        return [$count, $bytes];
    }

    /** Every file path saved in the database, as array keys. */
    private static function usedPaths(): array
    {
        $used = [];

        foreach (self::PATH_COLUMNS as [$table, $column]) {
            if (!Schema::hasTable($table) || !Schema::hasColumn($table, $column)) {
                continue;
            }
            DB::table($table)->whereNotNull($column)->where($column, '!=', '')
                ->orderBy('id')->select(['id', $column])
                ->chunk(1000, function ($rows) use (&$used, $column) {
                    foreach ($rows as $row) {
                        $used[ltrim((string) $row->{$column}, '/')] = true;
                    }
                });
        }

        // One path, or a JSON list of paths when several files were uploaded.
        if (Schema::hasTable('service_applications')) {
            DB::table('service_applications')->whereNotNull('requirement_file_path')
                ->orderBy('id')->select(['id', 'requirement_file_path'])
                ->chunk(1000, function ($rows) use (&$used) {
                    foreach ($rows as $row) {
                        $value = (string) $row->requirement_file_path;
                        $list = json_decode($value, true);
                        foreach (is_array($list) ? $list : [$value] as $path) {
                            if (is_string($path) && $path !== '') {
                                $used[ltrim($path, '/')] = true;
                            }
                        }
                    }
                });
        }

        return $used;
    }

    public static function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1) . ' MB';
        }

        return number_format(max(1, (int) ceil($bytes / 1024))) . ' KB';
    }
}
