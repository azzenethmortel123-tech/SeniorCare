<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * What the Encoder dashboard shows: the records this Encoder entered lately, the records that were
 * returned for correction or flagged as a possible duplicate, and today's numbers. Each part fails
 * quietly so one missing column never breaks the dashboard.
 */
class EncoderDashboardData
{
    public static function build(?int $encoderId): array
    {
        return [
            'recent' => rescue(fn () => self::recent($encoderId), collect(), false),
            'corrections' => rescue(fn () => self::corrections(), collect(), false),
            'today' => rescue(fn () => self::today($encoderId), ['encoded' => 0, 'week' => 0, 'waiting' => 0], false),
        ];
    }

    private static function mine(?int $encoderId)
    {
        return DB::table('seniors')->where('seniors.registered_by_type', 'encoder')
            ->when($encoderId, fn ($q) => $q->where('seniors.registered_by_id', $encoderId));
    }

    private static function recent(?int $encoderId): Collection
    {
        return self::mine($encoderId)
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->orderByDesc('seniors.created_at')
            ->limit(6)
            ->get(['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.status', 'seniors.created_at', 'barangays.name as barangay'])
            ->map(fn ($row) => (object) [
                'id' => $row->id,
                'name' => trim($row->last_name . ', ' . $row->first_name),
                'barangay' => $row->barangay ?: '—',
                'when' => $row->created_at ? \Carbon\Carbon::parse($row->created_at)->diffForHumans() : '—',
                'status' => match ($row->status) {
                    'Approved' => ['Approved', 'is-green'],
                    'Rejected' => ['Returned', 'is-red'],
                    'Interview' => ['For interview', ''],
                    default => ['For approval', ''],
                },
                'editable' => $row->status === 'Pending',
            ]);
    }

    /** Returned registrations (wrong or missing details) and possible duplicate OSCA IDs. */
    private static function corrections(): Collection
    {
        $hasStage = Schema::hasColumn('seniors', 'reject_stage');
        $hasDuplicate = Schema::hasColumn('seniors', 'osca_id_duplicate_of');
        $hasReason = Schema::hasColumn('seniors', 'reject_reason');

        return DB::table('seniors')
            ->where('active', 1)
            ->where(function ($q) use ($hasStage, $hasDuplicate) {
                $q->where(fn ($r) => $r->where('status', 'Rejected')->when($hasStage, fn ($s) => $s->where('reject_stage', 'pending')));
                if ($hasDuplicate) {
                    $q->orWhere(fn ($d) => $d->whereIn('status', ['Pending', 'Interview'])->whereNotNull('osca_id_duplicate_of'));
                }
            })
            ->orderByDesc('updated_at')
            ->limit(4)
            ->get(array_merge(['id', 'first_name', 'last_name', 'status'], $hasReason ? ['reject_reason'] : [], $hasDuplicate ? ['osca_id_duplicate_of'] : []))
            ->map(fn ($row) => (object) [
                'id' => $row->id,
                'name' => trim($row->first_name . ' ' . $row->last_name),
                'issue' => $row->status === 'Rejected'
                    ? (trim((string) ($row->reject_reason ?? '')) ?: 'Returned for correction')
                    : 'Possible duplicate OSCA ID',
            ]);
    }

    private static function today(?int $encoderId): array
    {
        return [
            'encoded' => self::mine($encoderId)->whereDate('seniors.created_at', today())->count(),
            'week' => self::mine($encoderId)->where('seniors.created_at', '>=', now()->startOfWeek())->count(),
            'waiting' => self::mine($encoderId)->where('seniors.active', 1)->whereIn('seniors.status', ['Pending', 'Interview'])->count(),
        ];
    }
}
