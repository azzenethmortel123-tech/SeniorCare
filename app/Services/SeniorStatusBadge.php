<?php

namespace App\Services;

/**
 * One colour and icon per status, used on every senior page:
 * gold = waiting, teal = being processed, green = ready or done, red = rejected, grey = other.
 */
class SeniorStatusBadge
{
    private const MAP = [
        // waiting for OSCA or for the senior
        'Pending' => ['tone-gold', 'bi-hourglass-split'],
        'For Review' => ['tone-gold', 'bi-hourglass-split'],
        // being processed
        'Interview' => ['tone-teal', 'bi-people'],
        'Received' => ['tone-teal', 'bi-inbox'],
        'Verified' => ['tone-teal', 'bi-patch-check'],
        'Forwarded' => ['tone-teal', 'bi-send'],
        "At Mayor's Office" => ['tone-teal', 'bi-building'],
        'Endorsed' => ['tone-teal', 'bi-send-check'],
        'With DSWD' => ['tone-teal', 'bi-send-check'],
        'Waiting list' => ['tone-teal', 'bi-list-ol'],
        'Processing' => ['tone-teal', 'bi-arrow-repeat'],
        'In progress' => ['tone-teal', 'bi-arrow-repeat'],
        'Requirements Completed' => ['tone-teal', 'bi-clipboard-check'],
        'Requirements Partial' => ['tone-gold', 'bi-clipboard-minus'],
        // ready or done
        'Approved' => ['tone-green', 'bi-check2'],
        'Available' => ['tone-green', 'bi-check2'],
        'Scheduled' => ['tone-green', 'bi-calendar-check'],
        'Ready for Pickup' => ['tone-green', 'bi-bag-check'],
        'Ready for Claim' => ['tone-green', 'bi-bag-check'],
        'Claimed' => ['tone-green', 'bi-check2-circle'],
        'Collected' => ['tone-green', 'bi-check2-circle'],
        // stopped
        'Rejected' => ['tone-red', 'bi-x-circle'],
        'Returned' => ['tone-red', 'bi-arrow-return-left'],
        'Not yet open' => ['tone-gold', 'bi-hourglass-split'],
        'Not Eligible' => ['tone-slate', 'bi-slash-circle'],
    ];

    private const SEMANTIC = [
        'tone-gold' => 'warning',
        'tone-teal' => 'info',
        'tone-green' => 'success',
        'tone-red' => 'danger',
        'tone-slate' => 'neutral',
    ];

    /**
     * The shared colour name (success, warning, info, danger, neutral) for a status this map knows,
     * so the admin badge (<x-status-badge>) shows a status in the same colour as the senior pages.
     */
    public static function semantic(?string $status): ?string
    {
        $tone = self::MAP[(string) $status][0] ?? null;

        return $tone ? self::SEMANTIC[$tone] : null;
    }

    /** @return array{0: string, 1: string} [tone class, Bootstrap icon] */
    public static function for(?string $status): array
    {
        return self::MAP[(string) $status] ?? ['tone-slate', 'bi-dot'];
    }
}
