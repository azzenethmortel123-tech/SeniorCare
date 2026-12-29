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
                    'photo' => AdminPhoto::url('barangay_admin_accounts', $row),
                ] + self::birthday($row->brgy_staff_name ?: $row->username, $row->birthdate ?? null);
            }

            $row = DB::table('admins')->where('id', $id)->first();
            if (!$row) {
                return null;
            }
            $position = AdminRoles::designation($row->position ?? null);

            return [
                'name' => $row->full_name ?: $row->username,
                'position' => $position ?: AdminRoles::label($row->role),
                'contact' => Schema::hasColumn('admins', 'contact_number') ? $row->contact_number : null,
                'email' => $row->email ?? null,
                'address' => $row->address ?? null,
                'username' => $row->username,
                'photo' => AdminPhoto::url('admins', $row),
            ] + self::birthday($row->full_name ?: $row->username, $row->birthdate ?? null);
        }, null, false);
    }

    /** Birthday, age, and (from 60) where the admin stands as a senior citizen. */
    public static function birthday(?string $name, ?string $birthdate): array
    {
        $date = $birthdate ? \Illuminate\Support\Carbon::parse($birthdate) : null;

        return [
            'birthdate' => $date?->toDateString(),
            'birthday_text' => $date ? $date->format('M j, Y') . ' (' . $date->age . ' years old)' : null,
            'senior' => AdminSeniorLink::for($name, $birthdate),
        ];
    }
}
