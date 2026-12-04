<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the OSCA Head dashboard shows at a glance: the four numbers, registrations waiting for a
 * decision, the DSS priority list, open assistance requests, quarterly health check completion by
 * barangay, and how many admin accounts there are. Each part fails quietly so one missing table never
 * breaks the dashboard.
 */
class HeadDashboardData
{
    private const ENDED_STEPS = ['Claimed', 'Rejected', 'Cancelled'];

    public static function build(): array
    {
        $quarter = (int) ceil(now()->month / 3);
        $year = now()->year;

        return [
            'stats' => self::safe(fn () => self::stats($quarter, $year), ['registered' => 0, 'pending' => 0, 'open_requests' => 0, 'health_due' => 0]),
            'pending' => self::safe(fn () => self::pendingRegistrations(), collect()),
            'priority' => self::safe(fn () => self::priority(), collect()),
            'requests' => self::safe(fn () => self::openRequests(), collect()),
            'health' => self::safe(fn () => self::healthCompletion($quarter, $year), collect()),
            'accounts' => self::safe(fn () => self::accounts(), []),
            'quarter' => $quarter,
            'year' => $year,
        ];
    }

    private static function safe(callable $build, $fallback)
    {
        return rescue($build, $fallback, false);
    }

    private static function activeSeniors()
    {
        return DB::table('seniors')->where('status', 'Approved')->where('active', 1)
            ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0));
    }

    private static function stats(int $quarter, int $year): array
    {
        $updated = Schema::hasTable('senior_health_updates')
            ? DB::table('senior_health_updates')->where('quarter', $quarter)->where('year', $year)->distinct()->pluck('senior_id')
            : collect();

        return [
            'registered' => self::activeSeniors()->count(),
            'pending' => DB::table('seniors')->where('active', 1)->whereIn('status', ['Pending', 'Interview'])->count(),
            'open_requests' => Schema::hasTable('service_applications')
                ? DB::table('service_applications')->whereNotIn('step_status', self::ENDED_STEPS)->where('created_at', '>=', now()->startOfMonth())->count()
                : 0,
            'health_due' => self::activeSeniors()->whereNotIn('id', $updated)->count(),
        ];
    }

    private static function pendingRegistrations(): Collection
    {
        $by = ['encoder' => 'Encoder', 'barangay_admin' => 'Barangay Admin', 'senior' => 'Online', 'head_admin' => 'OSCA Head'];

        return DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.active', 1)
            ->whereIn('seniors.status', ['Pending', 'Interview'])
            ->orderByDesc('seniors.created_at')
            ->limit(5)
            ->get(['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.status', 'seniors.registered_by_type', 'barangays.name as barangay'])
            ->map(fn ($row) => (object) [
                'id' => $row->id,
                'name' => trim($row->last_name . ', ' . $row->first_name),
                'barangay' => $row->barangay ?: '—',
                'by' => $by[$row->registered_by_type ?? ''] ?? 'Online',
                'status' => $row->status === 'Interview' ? 'For interview' : 'For approval',
            ]);
    }

    private static function priority(): Collection
    {
        if (!Schema::hasTable('beneficiary_priorities')) {
            return collect();
        }

        return DB::table('beneficiary_priorities')
            ->join('seniors', 'seniors.id', '=', 'beneficiary_priorities.senior_id')
            ->where('beneficiary_priorities.program_key', 'general')
            ->where('seniors.status', 'Approved')->where('seniors.active', 1)
            ->orderByDesc('beneficiary_priorities.score')
            ->limit(4)
            ->get(['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.birthdate', 'beneficiary_priorities.priority_band', 'beneficiary_priorities.reasons'])
            ->map(function ($row) {
                $reasons = collect(json_decode((string) $row->reasons, true) ?: [])
                    ->map(fn ($reason) => is_array($reason) ? ($reason['label'] ?? $reason['reason'] ?? null) : $reason)
                    ->filter()->take(2)->implode(' · ');
                $age = $row->birthdate ? \Carbon\Carbon::parse($row->birthdate)->age : null;

                return (object) [
                    'id' => $row->id,
                    'name' => trim($row->first_name . ' ' . $row->last_name),
                    'detail' => trim(($age ? $age . ' yrs old' : '') . ($reasons ? ' · ' . $reasons : ''), ' ·'),
                    'band' => ucfirst((string) ($row->priority_band ?: 'medium')),
                ];
            });
    }

    private static function openRequests(): Collection
    {
        if (!Schema::hasTable('service_applications')) {
            return collect();
        }

        return DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->whereNotIn('service_applications.step_status', self::ENDED_STEPS)
            ->orderByDesc('service_applications.created_at')
            ->limit(4)
            ->get(['service_applications.id', 'service_applications.service_name', 'service_applications.step_status', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay'])
            ->map(fn ($row) => (object) [
                'id' => $row->id,
                'service' => $row->service_name,
                'who' => trim($row->first_name . ' ' . $row->last_name) . ($row->barangay ? ' · ' . $row->barangay : ''),
                'step' => $row->step_status ?: 'Pending',
            ]);
    }

    private static function healthCompletion(int $quarter, int $year): Collection
    {
        $approved = self::activeSeniors()->select('barangay_id', DB::raw('COUNT(*) as total'))->groupBy('barangay_id')->pluck('total', 'barangay_id');
        $updated = Schema::hasTable('senior_health_updates')
            ? DB::table('senior_health_updates')->join('seniors', 'seniors.id', '=', 'senior_health_updates.senior_id')
                ->where('senior_health_updates.quarter', $quarter)->where('senior_health_updates.year', $year)
                ->select('seniors.barangay_id', DB::raw('COUNT(DISTINCT senior_health_updates.senior_id) as done'))->groupBy('seniors.barangay_id')->pluck('done', 'seniors.barangay_id')
            : collect();

        return DB::table('barangays')->orderBy('name')->get(['id', 'name'])
            ->filter(fn ($barangay) => (int) ($approved[$barangay->id] ?? 0) > 0)
            ->map(fn ($barangay) => (object) [
                'name' => $barangay->name,
                'percent' => (int) round(100 * (int) ($updated[$barangay->id] ?? 0) / max(1, (int) $approved[$barangay->id])),
            ])
            ->sortByDesc('percent')->take(6)->values();
    }

    private static function accounts(): array
    {
        $roles = DB::table('admins')->where(fn ($q) => $q->whereNull('active')->orWhere('active', 1))
            ->select('role', DB::raw('COUNT(*) as total'))->groupBy('role')->pluck('total', 'role');

        return [
            'Encoders' => (int) ($roles['encoder'] ?? 0),
            'Barangay Admins' => DB::table('barangay_admin_accounts')->where('role', 'barangay_admin')->where('status', 'Active')->whereNull('archived_at')->count(),
            'Federation President' => (int) ($roles['federation_president'] ?? 0),
            'System Admins' => (int) ($roles['system_admin'] ?? 0),
        ];
    }
}
