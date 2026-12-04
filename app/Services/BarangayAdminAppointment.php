<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

/**
 * A barangay has one Barangay Admin. Appointing a new one archives (and deactivates) the current one of
 * that barangay only. Used by the account form of the System Admin and by the appoint page.
 */
class BarangayAdminAppointment
{
    /**
     * @param  array{name: string, username: string, password: string, email?: ?string, phone?: ?string, address?: ?string}  $data
     */
    public static function appoint(int $barangayId, array $data): int
    {
        return DB::transaction(function () use ($barangayId, $data) {
            DB::table('barangay_admin_accounts')
                ->where('barangay_id', $barangayId)
                ->where('role', 'barangay_admin')
                ->whereNull('archived_at')
                ->update(['status' => 'Inactive', 'archived_at' => now()]);

            $row = [
                'barangay_id' => $barangayId,
                'username' => $data['username'],
                'password' => Hash::make($data['password']),
                'brgy_staff_name' => $data['name'],
                'role' => 'barangay_admin',
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'status' => 'Active',
                'created_at' => now(),
            ];
            if (!empty($data['address']) && Schema::hasColumn('barangay_admin_accounts', 'address')) {
                $row['address'] = $data['address'];
            }

            return DB::table('barangay_admin_accounts')->insertGetId($row);
        });
    }
}
