<?php

namespace App\Services;

use App\Models\SystemActivityLog;
use Illuminate\Support\Facades\DB;

class AuditLogService
{
    public function log(string $action, ?string $targetType = null, $targetId = null, ?string $targetName = null, ?string $description = null): SystemActivityLog
    {
        $actorId = session('account_source') === 'barangay_admin' ? null : session('admin_id');
        $actorName = session('full_name') ?? session('username') ?? session('senior_name');

        if ($targetType === 'senior' && $targetId !== null && empty($targetName)) {
            $targetName = DB::table('seniors')
                ->where('id', $targetId)
                ->select('first_name', 'last_name')
                ->first();

            if ($targetName) {
                $targetName = trim(($targetName->first_name ?? '') . ' ' . ($targetName->last_name ?? ''));
            }
        }

        if (empty($actorName) && $targetType === 'senior' && $targetId !== null) {
            $senior = DB::table('seniors')
                ->where('id', $targetId)
                ->select('first_name', 'last_name')
                ->first();

            if ($senior) {
                $actorName = trim(($senior->first_name ?? '') . ' ' . ($senior->last_name ?? ''));
            }
        }

        $actorName ??= 'System';

        return SystemActivityLog::create([
            'actor_admin_id' => $actorId,
            'actor_name' => $actorName,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'target_name' => $targetName,
            'description' => $description,
            'created_at' => now(),
        ]);
    }
}
