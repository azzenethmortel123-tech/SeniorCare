<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\PersonalDataEraser;
use App\Services\RolePermissions;
use App\Services\SystemSettingsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** System Admin > Settings: Data Privacy (removal upon request) and Permissions (role toggles). */
class SystemPrivacyController extends Controller
{
    public function privacy(Request $request)
    {
        $ready = Schema::hasTable('data_removal_logs');
        $search = trim((string) $request->query('q', ''));
        $results = collect();

        if ($ready && mb_strlen($search) >= 2) {
            $like = '%' . str_replace(['%', '_'], ['\%', '\_'], $search) . '%';
            $results = DB::table('seniors')
                ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
                ->where(function ($query) use ($search, $like) {
                    $query->where('seniors.first_name', 'like', $like)
                        ->orWhere('seniors.last_name', 'like', $like)
                        ->orWhereRaw(DB::getDriverName() === 'sqlite' ? "(seniors.first_name || ' ' || seniors.last_name) LIKE ?" : "CONCAT(seniors.first_name, ' ', seniors.last_name) LIKE ?", [$like])
                        ->orWhere('seniors.osca_id_no', 'like', $like);
                    if (ctype_digit(ltrim($search, '#'))) {
                        $query->orWhere('seniors.id', (int) ltrim($search, '#'));
                    }
                })
                ->orderBy('seniors.last_name')
                ->limit(20)
                ->get(['seniors.id', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no', 'seniors.birthdate', 'seniors.status', 'seniors.active', 'barangays.name as barangay_name']);
            $removed = DB::table('data_removal_logs')->whereIn('senior_id', $results->pluck('id'))->pluck('senior_id')->flip();
            $results = $results->map(fn ($senior) => tap($senior, fn ($row) => $row->removed = $removed->has($senior->id)));
        }

        $logs = $ready ? DB::table('data_removal_logs')
            ->leftJoin('barangays', 'barangays.id', '=', 'data_removal_logs.barangay_id')
            ->orderByDesc('data_removal_logs.created_at')
            ->select('data_removal_logs.*', 'barangays.name as barangay_name')
            ->paginate(15)
            ->withQueryString() : null;

        return view('admin.system.privacy', compact('ready', 'search', 'results', 'logs'));
    }

    public function removePersonalData(Request $request, int $seniorId)
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'request_reference' => ['nullable', 'string', 'max:120'],
            'confirm' => ['required', 'in:REMOVE'],
        ], [
            'confirm.in' => 'Type REMOVE in capital letters to confirm.',
            'confirm.required' => 'Type REMOVE in capital letters to confirm.',
        ]);

        if (!Schema::hasTable('data_removal_logs') || !DB::table('seniors')->where('id', $seniorId)->exists()) {
            return back()->with('error', 'That senior record was not found.');
        }
        if (PersonalDataEraser::removed($seniorId)) {
            return back()->with('error', 'The personal data of record #' . $seniorId . ' was already removed.');
        }

        app(PersonalDataEraser::class)->erase(
            $seniorId,
            trim($data['reason']),
            trim((string) ($data['request_reference'] ?? '')) ?: null,
            session('account_source') === 'barangay_admin' ? null : (int) session('admin_id'),
            (string) (session('full_name') ?? session('admin') ?? 'System Admin')
        );
        app(AuditLogService::class)->log('senior_personal_data_removed', 'senior', $seniorId, 'Record #' . $seniorId,
            'Personal data removed upon request (RA 10173). Reason: ' . trim($data['reason']));

        return redirect()->route('admin.system.privacy')
            ->with('success', 'The personal data of record #' . $seniorId . ' was removed. The record stays for the counts and reports.');
    }

    public function permissions()
    {
        $matrix = [];
        foreach (RolePermissions::ACTIONS as $action => $definition) {
            foreach (RolePermissions::ROLES as $role => $roleLabel) {
                $matrix[$action][$role] = isset($definition['roles'][$role])
                    ? ['note' => $definition['roles'][$role][0], 'on' => RolePermissions::allows($action, $role)]
                    : null;
            }
        }

        return view('admin.system.permissions', compact('matrix'));
    }

    public function updatePermissions(Request $request)
    {
        $turnedOn = (array) $request->input('allow', []);
        $changes = [];
        foreach (RolePermissions::ACTIONS as $action => $definition) {
            foreach (array_keys($definition['roles']) as $role) {
                $on = !empty($turnedOn[$role][$action]);
                if ($on !== RolePermissions::allows($action, $role)) {
                    SystemSettingsService::set(RolePermissions::key($role, $action), $on ? '1' : '0');
                    $changes[] = RolePermissions::ROLES[$role] . ': ' . $definition['label'] . ' ' . ($on ? 'on' : 'off');
                }
            }
        }

        if ($changes) {
            app(AuditLogService::class)->log('updated_role_permissions', null, null, null, implode('; ', $changes) . '.');
        }

        return redirect()->route('admin.system.permissions')
            ->with('success', $changes ? 'Permissions saved.' : 'Nothing was changed.');
    }
}
