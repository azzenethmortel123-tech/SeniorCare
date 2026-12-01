<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\DB;

trait ManagesAdminAccess
{
    protected function currentAdminRole(): ?string
    {
        return session('role');
    }

    protected function currentAdminId(): ?int
    {
        return session('admin_id');
    }

    protected function currentBarangayId(): ?int
    {
        if ($this->currentAdminRole() === 'barangay_admin') {
            $adminId = $this->currentAdminId();

            if (!$adminId) {
                return null;
            }

            $barangayId = DB::table('barangay_admin_accounts')
                ->where('id', $adminId)
                ->where('role', 'barangay_admin')
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->value('barangay_id');

            return $barangayId ? (int) $barangayId : null;
        }

        $barangayId = session('barangay_id');

        if ($barangayId !== null) {
            return (int) $barangayId;
        }

        $adminId = $this->currentAdminId();

        if (!$adminId) {
            return null;
        }

        return (int) DB::table('admins')
            ->where('id', $adminId)
            ->value('barangay_id');
    }

    protected function requireAdminAccess(string $requiredRole): void
    {
        $role = $this->currentAdminRole();

        $roleMatches = $role === $requiredRole;

        if (!$roleMatches) {
            abort(403, 'You do not have access to this resource.');
        }
    }

    protected function ensureBarangayAccessForSenior(int $seniorBarangayId): void
    {
        $role = $this->currentAdminRole();

        if ($role !== 'barangay_admin') {
            return;
        }

        $allowedBarangayId = $this->currentBarangayId();

        if ($allowedBarangayId === null || (int) $seniorBarangayId !== (int) $allowedBarangayId) {
            abort(403, 'You do not have access to this senior.');
        }
    }
}
