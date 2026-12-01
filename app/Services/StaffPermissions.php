<?php

namespace App\Services;

/**
 * Extra access the Head Admin can give a Staff account. Staff is view-only by default; these
 * only widen what they can see or print, never what they can change.
 * Stored per account in system_settings (key "staff_permissions:{id}"), so no table is needed.
 */
class StaffPermissions
{
    /** key => [label, what it allows] */
    public const ALL = [
        'view_health' => ['Health information', 'See each senior\'s illnesses and whether they are treated.'],
        'view_documents' => ['ID and uploaded documents', 'Open the valid ID and other documents of a senior.'],
        'print_masterlist' => ['Print the masterlist', 'Print the senior masterlist with the filters used.'],
    ];

    public static function granted(int $adminId): array
    {
        $saved = json_decode((string) SystemSettingsService::get('staff_permissions:' . $adminId, '[]'), true);

        return array_values(array_intersect(array_keys(self::ALL), is_array($saved) ? $saved : []));
    }

    /** Whether the signed-in Staff account may do this. Other roles are not limited by these switches. */
    public static function allows(string $key): bool
    {
        if (session('role') !== 'staff') {
            return true;
        }

        return session('admin_id') && in_array($key, self::granted((int) session('admin_id')), true);
    }

    public static function save(int $adminId, array $keys): void
    {
        SystemSettingsService::set('staff_permissions:' . $adminId, json_encode(array_values(array_intersect(array_keys(self::ALL), $keys))));
    }
}
