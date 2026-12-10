<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Flags on the files of a service application, for the admin who checks them.
 * - auto: what the upload check could not confirm, saved when the senior applies
 * - admin: an admin's own flag on a file (suspicious, wrong ID, not an ID) with a note
 * Saved in service_applications.document_flags as { "<file index>": { "auto": [codes], "admin": {...} } }.
 * The flags help the admin; the original is still checked at the office.
 */
class DocumentFlags
{
    /** code => text shown to the admin */
    public const AUTO = [
        'no_check' => 'Did not go through the upload check. Look at it closely.',
        'unread' => 'The text on it could not be read by the system.',
        'partial' => 'Only the name or only the birthday matched the senior\'s record.',
        'mismatch' => 'The name and birthday did not match the senior\'s record.',
        'pdf' => 'PDF file: not checked by the system.',
        'back_unchecked' => 'The back could not be checked by the system.',
        'same_as_front' => 'The back is the same file as the front.',
        'used_by_other' => 'The same file is in another senior\'s documents.',
    ];

    /** Flags an admin may put on a file. */
    public const REASONS = [
        'suspicious' => 'Suspicious',
        'wrong_id' => 'Wrong ID',
        'not_an_id' => 'Does not look like an ID',
        'unclear' => 'Unclear / hard to read',
    ];

    public static function ready(): bool
    {
        return Schema::hasColumn('service_applications', 'document_flags');
    }

    /** @return array<string, array{auto?: array, admin?: array}> */
    public static function of(?object $application): array
    {
        $flags = json_decode((string) ($application->document_flags ?? ''), true);

        return is_array($flags) ? $flags : [];
    }

    /**
     * The upload check result ("clear:partial", "not_checked", ...) as flag codes.
     * $check null = no result was sent (the check did not run).
     */
    public static function fromCheck(?string $check, bool $isPdf, bool $isBack = false): array
    {
        if ($isPdf) {
            return ['pdf'];
        }
        $check = trim((string) $check);
        if ($check === '') {
            return ['no_check'];
        }
        [$status, $match] = array_pad(explode(':', $check, 2), 2, '');
        $codes = [];
        if ($status === 'not_checked') {
            $codes[] = $isBack ? 'back_unchecked' : 'unread';
        } elseif (!in_array($status, ['clear'], true)) {
            $codes[] = 'no_check';
        }
        if ($match === 'partial') {
            $codes[] = 'partial';
        } elseif ($match === 'mismatch') {
            $codes[] = 'mismatch';
        }

        return $codes;
    }

    /** Number of files with a flag (automatic or the admin's). */
    public static function count(?object $application): int
    {
        return count(array_filter(self::of($application), fn ($row) => !empty($row['auto']) || !empty($row['admin'])));
    }

    /** True when an admin flagged one of the files. */
    public static function hasAdminFlag(?object $application): bool
    {
        return collect(self::of($application))->contains(fn ($row) => !empty($row['admin']));
    }

    /** Sets or clears ($reason null) the admin's flag on one file. */
    public static function setAdminFlag(object $application, int $index, ?string $reason, ?string $note): void
    {
        $flags = self::of($application);
        $row = $flags[(string) $index] ?? [];
        if ($reason === null) {
            unset($row['admin']);
        } else {
            $row['admin'] = [
                'reason' => $reason,
                'note' => $note !== null && trim($note) !== '' ? mb_substr(trim($note), 0, 300) : null,
                'by' => session('full_name') ?: session('admin'),
                'role' => session('role'),
                'at' => now()->toDateTimeString(),
            ];
        }
        if ($row) {
            $flags[(string) $index] = $row;
        } else {
            unset($flags[(string) $index]);
        }
        DB::table('service_applications')->where('id', $application->id)->update([
            'document_flags' => $flags ? json_encode($flags) : null,
            'updated_at' => now(),
        ]);
    }
}
