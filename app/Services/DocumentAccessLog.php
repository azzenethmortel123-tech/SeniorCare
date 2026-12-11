<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Data Privacy Act: records which officer opened which document of a senior, and when.
 * Not recorded: the senior opening their own files, and face photos shown as avatars in lists.
 * One record per officer and file every 30 minutes, so reloading a page does not fill the log.
 */
class DocumentAccessLog
{
    public const REPEAT_MINUTES = 30;

    /** Kept this long, then removed by the daily automation. */
    public const KEEP_YEARS = 3;

    private const FACE_PHOTOS = ['Profile Photo', 'ID Photo'];

    public static function ready(): bool
    {
        try {
            return Schema::hasTable('document_access_logs');
        } catch (Throwable) {
            return false;
        }
    }

    /** Called after the file was allowed to open. Never stops the file from opening. */
    public static function record(string $path, int $seniorId): void
    {
        try {
            $role = (string) session('role');
            $viewerId = (int) session('admin_id');
            if (!self::ready() || !$role || !$viewerId || (int) session('senior_id') === $seniorId) {
                return;
            }
            $label = self::label($path);
            if ($label === null) {
                return; // a face photo
            }
            $recent = DB::table('document_access_logs')
                ->where('viewer_role', $role)->where('viewer_id', $viewerId)->where('file_path', $path)
                ->where('viewed_at', '>', now()->subMinutes(self::REPEAT_MINUTES))
                ->exists();
            if ($recent) {
                return;
            }
            DB::table('document_access_logs')->insert([
                'senior_id' => $seniorId,
                'file_path' => mb_substr($path, 0, 255),
                'document_label' => mb_substr($label, 0, 150),
                'viewer_role' => mb_substr($role, 0, 40),
                'viewer_id' => $viewerId,
                'viewer_name' => mb_substr(self::viewerName($role, $viewerId), 0, 190),
                'ip_address' => request()->ip(),
                'viewed_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /** What the file is, in words; null for a face photo (not recorded). */
    public static function label(string $path): ?string
    {
        if (str_starts_with($path, 'documents/photos/')) {
            return null;
        }
        if (Schema::hasTable('senior_documents')) {
            // The back of an ID is its own row ("Valid ID - UMID (likod)").
            $type = DB::table('senior_documents')->where('file_path', $path)->value('doc_type');
            if ($type !== null) {
                return in_array($type, self::FACE_PHOTOS, true) ? null : (string) $type;
            }
        }
        if (Schema::hasTable('allowances') && Schema::hasColumn('allowances', 'proof_document_path')
            && DB::table('allowances')->where('proof_document_path', $path)->exists()) {
            return 'Payout proof';
        }
        if (Schema::hasTable('senior_archive_requests') && Schema::hasColumn('senior_archive_requests', 'proof_document_path')
            && DB::table('senior_archive_requests')->where('proof_document_path', $path)->exists()) {
            return 'Death / transfer proof';
        }
        if (Schema::hasTable('senior_birthday_incentives') && Schema::hasColumn('senior_birthday_incentives', 'proof_document_path')
            && DB::table('senior_birthday_incentives')->where('proof_document_path', $path)->exists()) {
            return 'Incentive proof';
        }
        if (Schema::hasTable('service_applications')) {
            $service = DB::table('service_applications')
                ->where('requirement_file_path', 'like', '%' . addcslashes(basename($path), '%_\\') . '%')
                ->value('service_name');
            if ($service) {
                return 'Application file: ' . $service;
            }
        }

        return 'Document';
    }

    public static function viewerName(string $role, int $id): string
    {
        if ($role === 'barangay_admin') {
            $account = DB::table('barangay_admin_accounts')
                ->leftJoin('barangays', 'barangays.id', '=', 'barangay_admin_accounts.barangay_id')
                ->where('barangay_admin_accounts.id', $id)
                ->first(['barangay_admin_accounts.brgy_staff_name', 'barangays.name as barangay']);

            return trim(($account->brgy_staff_name ?? '') ?: 'Barangay Admin') . ($account && $account->barangay ? ' (Brgy. ' . $account->barangay . ')' : '');
        }

        return (string) (session('full_name') ?: DB::table('admins')->where('id', $id)->value('full_name') ?: 'Admin #' . $id);
    }

    /** Removes records older than the keeping period. Returns how many. */
    public static function prune(): int
    {
        return self::ready()
            ? DB::table('document_access_logs')->where('viewed_at', '<', now()->subYears(self::KEEP_YEARS))->delete()
            : 0;
    }

    public static function roleLabel(string $role): string
    {
        return [
            'head_admin' => 'OSCA Head',
            'encoder' => 'Encoder',
            'system_admin' => 'System Admin',
            'federation_president' => 'Federation President',
            'barangay_admin' => 'Barangay Admin',
        ][$role] ?? ucwords(str_replace('_', ' ', $role));
    }
}
