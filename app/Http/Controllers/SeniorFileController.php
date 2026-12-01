<?php

namespace App\Http\Controllers;

use App\Services\SeniorFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Opens a senior's private file. Allowed: the senior who owns it, OSCA staff who process records, and the
 * Barangay of that senior. Other admin roles only see the profile photo.
 */
class SeniorFileController extends Controller
{
    private const RECORD_ROLES = ['head_admin', 'encoder', 'staff', 'federation_president'];

    public function show(string $path)
    {
        $path = ltrim($path, '/');
        abort_unless(SeniorFiles::isPersonalFile($path), 404);

        $ownerId = SeniorFiles::ownerOf($path);
        abort_unless($ownerId, 404);
        abort_unless($this->canView($ownerId, $path), 403);

        $disk = SeniorFiles::diskFor($path);
        abort_unless($disk, 404);

        return Storage::disk($disk)->response($path, basename($path), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function canView(int $ownerId, string $path): bool
    {
        if ((int) session('senior_id') === $ownerId) {
            return true;
        }

        $role = session('role');
        $adminId = session('admin_id');
        if (!$role || !$adminId) {
            return false;
        }

        if ($role === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')
                ->where('id', $adminId)->where('role', $role)->where('status', 'Active')->whereNull('archived_at')
                ->value('barangay_id');

            return $barangayId
                && (int) DB::table('seniors')->where('id', $ownerId)->value('barangay_id') === (int) $barangayId;
        }

        $active = DB::table('admins')->where('id', $adminId)->where('role', $role)
            ->where(fn ($query) => $query->whereNull('active')->orWhere('active', 1))
            ->exists();

        if ($active && $role === 'staff' && !str_starts_with($path, 'documents/photos/')) {
            return \App\Services\StaffPermissions::allows('view_documents');
        }

        return $active && (in_array($role, self::RECORD_ROLES, true) || str_starts_with($path, 'documents/photos/'));
    }
}
