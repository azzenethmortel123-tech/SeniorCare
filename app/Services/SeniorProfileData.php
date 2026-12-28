<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Everything the one shared senior profile view needs, so every admin sees
 * a senior's record in the same format.
 */
class SeniorProfileData
{
    public static function for(object $senior): array
    {
        $id = (int) $senior->id;

        return [
            'senior' => $senior,
            'barangayName' => data_get($senior, 'barangay.name')
                ?? ($senior->barangay_id ? DB::table('barangays')->where('id', $senior->barangay_id)->value('name') : null),
            'illnesses' => self::rows('senior_illnesses', $id),
            'assistances' => self::rows('senior_assistances', $id),
            'serviceHistory' => self::rows('service_applications', $id, 'created_at'),
            'activityHistory' => self::activity($id),
            'representatives' => SeniorRepresentatives::for($id),
            'benefitsReceived' => SeniorBenefitsReceived::for($id),
        ];
    }

    /** The role's masterlist with this senior's pop-up opened again (?view=ID). */
    public static function masterlistUrl(?string $role, int $seniorId): string
    {
        $route = match ($role) {
            'barangay_admin' => 'barangay.seniors',
            'encoder' => 'admin.encoder.senior_management.search.records',
            default => 'admin.head.seniors',
        };

        return route($route, ['view' => $seniorId]);
    }

    private static function rows(string $table, int $seniorId, ?string $latestFirst = null): Collection
    {
        if (!Schema::hasTable($table)) {
            return collect();
        }

        $query = DB::table($table)->where('senior_id', $seniorId);
        if ($latestFirst) {
            $query->orderByDesc($latestFirst);
        }

        return $query->get();
    }

    /** Status changes and logged actions (with who did them), newest first. */
    private static function activity(int $seniorId): Collection
    {
        $items = collect();

        if (Schema::hasTable('system_activity_logs')) {
            $items = DB::table('system_activity_logs')
                ->where('target_type', 'senior')
                ->where('target_id', $seniorId)
                ->orderByDesc('created_at')
                ->limit(30)
                ->get()
                ->map(fn ($log) => [
                    'title' => match ($log->action ?? null) {
                        'created_account' => 'Account created',
                        'updated_account' => 'Account updated',
                        'activated_account' => 'Account activated',
                        'deactivated_account' => 'Account deactivated',
                        'reset_password' => 'Password reset',
                        'senior_info_updated' => 'Information edited',
                        'health_profile_updated' => 'Health profile updated',
                        default => ucfirst(str_replace('_', ' ', $log->action ?? 'Record update')),
                    },
                    'description' => $log->description ?: 'No details provided.',
                    'by' => $log->actor_name ?? null,
                    'date' => $log->created_at,
                    'tone' => in_array($log->action ?? null, ['senior_info_updated', 'health_profile_updated'], true) ? 'warning' : 'info',
                ]);
        }

        if (Schema::hasTable('senior_status_logs')) {
            $items = $items->merge(
                DB::table('senior_status_logs')
                    ->where('senior_id', $seniorId)
                    ->orderByDesc('created_at')
                    ->limit(30)
                    ->get()
                    ->map(fn ($log) => [
                        'title' => 'Status updated',
                        'description' => trim(($log->old_status ?? '—') . ' → ' . ($log->new_status ?? '—'))
                            . (!empty($log->reason) ? ' · ' . $log->reason : ''),
                        'by' => null,
                        'date' => $log->created_at,
                        'tone' => 'success',
                    ])
            );
        }

        return $items->sortByDesc('date')->take(20)->values();
    }
}
