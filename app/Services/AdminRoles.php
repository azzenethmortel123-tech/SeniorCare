<?php

namespace App\Services;

/**
 * The admin roles, with their labels and the page each role opens after signing in. The System Admin
 * sets the role of each account; at login the person picks it, and it must be one the account has.
 */
class AdminRoles
{
    public const GROUPS = [
        'osca' => ['OSCA', ['head_admin', 'encoder', 'system_admin', 'federation_president', 'barangay_admin']],
    ];

    /** role => [label, short note shown in the account form, icon] */
    public const ROLES = [
        'head_admin' => ['OSCA Head', 'Approves, endorses and schedules.', 'bi-person-badge-fill'],
        'encoder' => ['Encoder', 'Encodes and keeps the senior records.', 'bi-pencil-square'],
        'system_admin' => ['System Admin', 'Accounts, settings and the help desk.', 'bi-gear-fill'],
        'federation_president' => ['Federation President', 'Coordinates the barangays.', 'bi-diagram-3-fill'],
        'barangay_admin' => ['Barangay Admin', 'Keeps the seniors of one barangay.', 'bi-house-door-fill'],
    ];

    /**
     * The second role an account may switch to with its password: an Encoder who is also the System Admin, and back.
     * Saved in admins.switch_role; the account keeps one username, password and PIN.
     */
    public const SWITCHES = [
        'encoder' => 'system_admin',
        'system_admin' => 'encoder',
    ];

    /** The page each role opens after signing in. */
    public const HOME = [
        'head_admin' => 'admin.head.dashboard',
        'encoder' => 'admin.encoder.dashboard',
        'system_admin' => 'admin.system.dashboard',
        'federation_president' => 'admin.federation.dashboard',
        'barangay_admin' => 'barangay.dashboard',
    ];

    /** Positions saved by the older account form, shown as plain words. */
    private const OLD_POSITIONS = [
        'osca_head' => 'OSCA Head',
        'job_order' => 'Job Order (JO) Personnel',
        'assistant_secretary' => 'Assistant Secretary',
        'executive' => 'Executive / Officer',
        'federation' => 'Federation President',
        'it_admin' => 'IT / System Administrator',
    ];

    public static function switchTarget(?string $role): ?string
    {
        return self::SWITCHES[$role] ?? null;
    }

    /** The roles an admins row may be signed in as: its role and the one it may switch to. */
    public static function rolesOf(object $account): array
    {
        return array_values(array_filter([$account->role ?? null, $account->switch_role ?? null]));
    }

    public static function all(): array
    {
        return array_keys(self::ROLES);
    }

    /** Roles kept in the admins table (the Barangay Admin has its own table). */
    public static function officeRoles(): array
    {
        return array_values(array_diff(self::all(), ['barangay_admin']));
    }

    public static function label(?string $role): string
    {
        return self::ROLES[$role][0] ?? ucwords(str_replace('_', ' ', (string) $role));
    }

    public static function groupOf(?string $role): ?string
    {
        foreach (self::GROUPS as $key => [, $roles]) {
            if (in_array($role, $roles, true)) {
                return $key;
            }
        }

        return null;
    }

    public static function home(?string $role): string
    {
        return self::HOME[$role] ?? 'admin.login';
    }

    /** The designation typed by the System Admin, or the old position key in words. */
    public static function designation(?string $position): ?string
    {
        if ($position === null || trim($position) === '') {
            return null;
        }

        return self::OLD_POSITIONS[$position] ?? $position;
    }
}
