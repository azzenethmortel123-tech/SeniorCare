<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The OSCA people shown on the public OSCA page and the senior "About OSCA" page: one list, one photo per person
 * (osca_members.photo_path, the same photo the admin profile box and OSCA Members use).
 */
class OscaDirectory
{
    /** Office members grouped by group_key (executive, office_leader, office_staff), archived ones left out. */
    public static function officeMembers(): Collection
    {
        return DB::table('osca_members')
            ->whereIn('group_key', ['executive', 'office_leader', 'office_staff'])
            ->whereNull('archived_at')
            ->orderBy('group_key')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn ($member) => self::withPhoto($member))
            ->groupBy('group_key');
    }

    /** One row per barangay: its representative (OSCA Members first, else the active Barangay Admin's name) and photo. */
    public static function barangayPresidents(): Collection
    {
        $representatives = DB::table('osca_members')
            ->where('group_key', 'barangay')
            ->whereNull('archived_at')
            ->whereNotNull('barangay_id')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->unique('barangay_id')
            ->keyBy('barangay_id');

        $accounts = Schema::hasTable('barangay_admin_accounts')
            ? DB::table('barangay_admin_accounts')
                ->where('status', 'Active')
                ->when(Schema::hasColumn('barangay_admin_accounts', 'archived_at'), fn ($q) => $q->whereNull('archived_at'))
                ->orderBy('id')
                ->get(['barangay_id', 'brgy_staff_name'])
                ->unique('barangay_id')
                ->keyBy('barangay_id')
            : collect();

        return DB::table('barangays')->orderBy('name')->get(['id', 'name'])->map(function ($barangay) use ($representatives, $accounts) {
            $member = $representatives->get($barangay->id);
            $name = trim((string) ($member->member_name ?? '')) ?: trim((string) ($accounts->get($barangay->id)->brgy_staff_name ?? ''));

            return (object) [
                'barangay_id' => $barangay->id,
                'barangay' => $barangay->name,
                'name' => $name !== '' ? $name : null,
                'photo_path' => $member->photo_path ?? null,
                'photo_url' => !empty($member->photo_path) ? asset('storage/' . $member->photo_path) : null,
            ];
        });
    }

    private static function withPhoto(object $member): object
    {
        $member->photo_url = !empty($member->photo_path) ? asset('storage/' . $member->photo_path) : null;

        return $member;
    }
}
