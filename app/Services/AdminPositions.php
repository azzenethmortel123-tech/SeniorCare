<?php

namespace App\Services;

/**
 * Positions in the municipality and the system role each one gets.
 * The System Admin picks the position when creating an account; the role follows from it.
 */
class AdminPositions
{
    /** key => [position label, system role, short note shown in the form] */
    public const LIST = [
        'osca_head' => ['OSCA Head', 'head_admin', 'Approves, endorses and schedules.'],
        'job_order' => ['Job Order (JO) Personnel', 'encoder', 'Encodes senior records.'],
        'assistant_secretary' => ['Assistant Secretary', 'encoder', 'Records, minutes and encoding.'],
        'executive' => ['Executive / Officer', 'staff', 'View access the Head allows: health, documents, masterlist.'],
        'mswdo' => ['MSWDO President / Officer', 'mswdo_president', 'Sets pension payout dates.'],
        'federation' => ['Federation President', 'federation_president', 'Coordinates the barangays.'],
        'lgu_roster' => ['LGU Roster Officer', 'lgu_admin', 'Submits pension rosters.'],
        'treasurer' => ["Municipal Treasurer's Office", 'treasurer', 'Holds the payroll and the funds.'],
        'it_admin' => ['IT / System Administrator', 'system_admin', 'Accounts, settings and the help desk.'],
    ];

    public const ROLE_LABELS = [
        'head_admin' => 'Head Admin',
        'encoder' => 'Encoder',
        'staff' => 'Staff',
        'mswdo_president' => 'MSWDO President',
        'federation_president' => 'Federation President',
        'lgu_admin' => 'LGU Roster Officer',
        'treasurer' => "Treasurer's Office",
        'system_admin' => 'System Admin',
    ];

    public static function keys(): array
    {
        return array_keys(self::LIST);
    }

    public static function roleFor(string $position): ?string
    {
        return self::LIST[$position][1] ?? null;
    }

    public static function label(?string $position): ?string
    {
        return $position !== null ? (self::LIST[$position][0] ?? null) : null;
    }

    /** The position to show for an older account that has none yet: the first one with its role. */
    public static function defaultFor(?string $role): ?string
    {
        foreach (self::LIST as $key => [, $positionRole]) {
            if ($positionRole === $role) {
                return $key;
            }
        }

        return null;
    }
}
