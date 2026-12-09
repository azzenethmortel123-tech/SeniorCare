<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * One photo per person. An account linked to an OSCA member (an office account through admins.osca_member_id,
 * a Barangay Admin through the barangay's representative) uses the member's photo, so a photo uploaded from the
 * profile box, OSCA Members or anywhere else shows on every page. Accounts without a member keep their own photo.
 */
class AdminPhoto
{
    public const DISK = 'public';
    public const FOLDER = 'osca/members';

    /** The osca_members row whose photo is this account's photo. */
    public static function member(string $table, object $account): ?object
    {
        if (!Schema::hasTable('osca_members')) {
            return null;
        }
        if ($table === 'barangay_admin_accounts') {
            return empty($account->barangay_id) ? null : DB::table('osca_members')
                ->where('group_key', 'barangay')->where('barangay_id', $account->barangay_id)
                ->orderByRaw('archived_at is not null')->orderBy('id')->first();
        }

        return empty($account->osca_member_id) ? null : DB::table('osca_members')->where('id', $account->osca_member_id)->first();
    }

    public static function url(string $table, object $account): ?string
    {
        $member = self::member($table, $account);
        if ($member && $member->photo_path) {
            return asset('storage/' . $member->photo_path);
        }

        return \App\Http\Controllers\AdminProfilePhotoController::urlFor($table, (int) $account->id, $account->photo_path ?? null);
    }

    /** Saves the photo where every page reads it; returns its URL. */
    public static function save(string $table, object $account, UploadedFile $file): ?string
    {
        $member = self::member($table, $account) ?? self::newBarangayMember($table, $account);
        if (!$member) {
            $path = $file->store(\App\Http\Controllers\AdminProfilePhotoController::FOLDER, \App\Http\Controllers\AdminProfilePhotoController::DISK);
            self::setOwnPhoto($table, $account, $path);

            return \App\Http\Controllers\AdminProfilePhotoController::urlFor($table, (int) $account->id, $path);
        }

        $path = $file->store(self::FOLDER, self::DISK);
        DB::table('osca_members')->where('id', $member->id)->update(['photo_path' => $path, 'updated_at' => now()]);
        if ($member->photo_path) {
            Storage::disk(self::DISK)->delete($member->photo_path);
        }
        self::setOwnPhoto($table, $account, null);

        return asset('storage/' . $path);
    }

    public static function remove(string $table, object $account): void
    {
        $member = self::member($table, $account);
        if ($member && $member->photo_path) {
            DB::table('osca_members')->where('id', $member->id)->update(['photo_path' => null, 'updated_at' => now()]);
            Storage::disk(self::DISK)->delete($member->photo_path);
        }
        self::setOwnPhoto($table, $account, null);
    }

    /** A Barangay Admin whose barangay has no representative yet becomes it. */
    private static function newBarangayMember(string $table, object $account): ?object
    {
        if ($table !== 'barangay_admin_accounts' || empty($account->barangay_id) || !Schema::hasTable('osca_members')) {
            return null;
        }
        $id = DB::table('osca_members')->insertGetId([
            'group_key' => 'barangay',
            'position' => 'Barangay President',
            'member_name' => $account->brgy_staff_name ?? '',
            'photo_path' => null,
            'barangay_id' => $account->barangay_id,
            'sort_order' => (int) $account->barangay_id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return DB::table('osca_members')->where('id', $id)->first();
    }

    /** The account's own (private) photo; the old file is deleted when it changes. */
    private static function setOwnPhoto(string $table, object $account, ?string $path): void
    {
        if (!Schema::hasColumn($table, 'photo_path')) {
            return;
        }
        $old = DB::table($table)->where('id', $account->id)->value('photo_path');
        DB::table($table)->where('id', $account->id)->update(['photo_path' => $path]);
        if ($old && $old !== $path) {
            Storage::disk(\App\Http\Controllers\AdminProfilePhotoController::DISK)->delete($old);
        }
    }
}
