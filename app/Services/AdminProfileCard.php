<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the small profile box under the avatar (upper right of the admin pages) shows: the signed-in
 * admin's name, position, contact number, email and address, as entered by the System Admin.
 */
class AdminProfileCard
{
    public static function current(): ?array
    {
        $role = (string) session('role');
        $id = session('admin_id');
        if ($role === '' || !$id) {
            return null;
        }

        return rescue(function () use ($role, $id) {
            if (session('account_source') === 'barangay_admin' || $role === 'barangay_admin') {
                $row = DB::table('barangay_admin_accounts')->leftJoin('barangays', 'barangays.id', '=', 'barangay_admin_accounts.barangay_id')
                    ->where('barangay_admin_accounts.id', $id)
                    ->first(['barangay_admin_accounts.*', 'barangays.name as barangay_name']);
                if (!$row) {
                    return null;
                }

                return [
                    'name' => $row->brgy_staff_name ?: $row->username,
                    'position' => 'Barangay Admin' . ($row->barangay_name ? ' · ' . $row->barangay_name : ''),
                    'contact' => ($row->phone ?? null) ?: ($row->contact_number ?? null),
                    'email' => $row->email ?? null,
                    'address' => $row->address ?? null,
                    'username' => $row->username,
                    'photo' => \App\Http\Controllers\AdminProfilePhotoController::urlFor('barangay_admin_accounts', (int) $row->id, $row->photo_path ?? null),
                ];
            }

            $row = DB::table('admins')->where('id', $id)->first();
            if (!$row) {
                return null;
            }
            $position = !empty($row->position) ? AdminPositions::label($row->position) : null;

            return [
                'name' => $row->full_name ?: $row->username,
                'position' => $position ?: (AdminPositions::ROLE_LABELS[$row->role] ?? ucwords(str_replace('_', ' ', $row->role))),
                'contact' => Schema::hasColumn('admins', 'contact_number') ? $row->contact_number : null,
                'email' => $row->email ?? null,
                'address' => $row->address ?? null,
                'username' => $row->username,
                'photo' => \App\Http\Controllers\AdminProfilePhotoController::urlFor('admins', (int) $row->id, $row->photo_path ?? null),
            ];
        }, null, false);
    }
}
