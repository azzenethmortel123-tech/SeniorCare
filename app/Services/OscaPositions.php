<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The positions an OSCA member may hold. Only these people are listed under About OSCA and only they can get an
 * office account; the position decides the role:
 *  - OSCA Head            -> OSCA Head
 *  - Federation President -> Federation President
 *  - Assistant Secretary  -> Encoder (or System Admin, which is chosen from the encoders)
 *  - Job Order            -> Encoder (or System Admin)
 * Barangay Admins are not here: each barangay keeps its own Barangay Admin account.
 */
class OscaPositions
{
    /** key => [label, About OSCA group, allowed roles (the first is the usual one), only one person at a time] */
    public const POSITIONS = [
        'osca_head' => ['OSCA Head', 'office_leader', ['head_admin'], true],
        'federation_president' => ['Federation President', 'office_leader', ['federation_president'], true],
        'assistant_secretary' => ['Assistant Secretary', 'office_staff', ['encoder', 'system_admin'], false],
        'job_order' => ['Job Order', 'office_staff', ['encoder', 'system_admin'], false],
    ];

    public static function keys(): array
    {
        return array_keys(self::POSITIONS);
    }

    public static function label(?string $key): ?string
    {
        return self::POSITIONS[$key][0] ?? null;
    }

    public static function group(string $key): string
    {
        return self::POSITIONS[$key][1];
    }

    /** @return string[] */
    public static function roles(?string $key): array
    {
        return self::POSITIONS[$key][2] ?? [];
    }

    public static function isSingle(string $key): bool
    {
        return (bool) (self::POSITIONS[$key][3] ?? false);
    }

    public static function allows(?string $key, ?string $role): bool
    {
        return in_array($role, self::roles($key), true);
    }

    public static function ready(): bool
    {
        return Schema::hasTable('osca_members')
            && Schema::hasColumn('osca_members', 'position_key')
            && Schema::hasColumn('admins', 'osca_member_id');
    }

    /** The office account linked to a member, if any. */
    public static function accountOf(int $memberId): ?object
    {
        return self::ready() ? DB::table('admins')->where('osca_member_id', $memberId)->first() : null;
    }

    /**
     * Current members who may get an account: they hold an account position and have no account yet.
     * $keepMemberId stays in the list even when linked (the account being edited).
     */
    public static function membersForAccounts(?int $keepMemberId = null): Collection
    {
        if (!self::ready()) {
            return collect();
        }

        return DB::table('osca_members')
            ->whereNull('archived_at')
            ->whereIn('position_key', self::keys())
            ->where(function ($query) use ($keepMemberId) {
                $query->whereNotIn('id', DB::table('admins')->whereNotNull('osca_member_id')->select('osca_member_id'));
                if ($keepMemberId) {
                    $query->orWhere('id', $keepMemberId);
                }
            })
            ->orderByRaw("CASE position_key WHEN 'osca_head' THEN 1 WHEN 'federation_president' THEN 2 WHEN 'assistant_secretary' THEN 3 ELSE 4 END")
            ->orderBy('member_name')
            ->get(['id', 'member_name', 'position_key'])
            ->map(function ($member) {
                $member->position_label = self::label($member->position_key);
                $member->roles = self::roles($member->position_key);

                return $member;
            });
    }
}
