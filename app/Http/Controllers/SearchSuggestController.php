<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Suggestions while an admin types in a search box (like Facebook): seniors whose name or OSCA ID
 * starts with or contains what was typed. A Barangay Admin only sees the seniors of their barangay.
 */
class SearchSuggestController extends Controller
{
    public function seniors(Request $request)
    {
        $term = trim((string) $request->query('q', ''));
        if (mb_strlen($term) < 2) {
            return response()->json([]);
        }
        $role = (string) session('role');
        // A Barangay Admin only sees the seniors of the barangay of their account.
        $barangayId = $role === 'barangay_admin'
            ? (int) DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->where('role', 'barangay_admin')
                ->where('status', 'Active')->whereNull('archived_at')->value('barangay_id')
            : null;
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';
        $starts = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $term) . '%';

        $rows = DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->when($barangayId !== null, fn ($q) => $q->where('seniors.barangay_id', $barangayId ?: -1))
            ->where(function ($q) use ($like) {
                $q->where('seniors.first_name', 'like', $like)
                    ->orWhere('seniors.last_name', 'like', $like)
                    ->orWhere('seniors.middle_name', 'like', $like)
                    ->orWhere('seniors.osca_id_no', 'like', $like)
                    ->orWhereRaw(self::joined(['seniors.first_name', "' '", 'seniors.last_name']) . ' LIKE ?', [$like])
                    ->orWhereRaw(self::joined(['seniors.last_name', "', '", 'seniors.first_name']) . ' LIKE ?', [$like]);
            })
            // Names that start with what was typed come first.
            ->orderByRaw('CASE WHEN seniors.last_name LIKE ? OR seniors.first_name LIKE ? OR seniors.osca_id_no LIKE ? THEN 0 ELSE 1 END', [$starts, $starts, $starts])
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->limit(8)
            ->get(['seniors.id', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no', 'seniors.status', 'barangays.name as barangay']);

        return response()->json($rows->map(fn ($row) => [
            'label' => trim("{$row->last_name}, {$row->first_name} " . ($row->middle_name ? mb_substr($row->middle_name, 0, 1) . '.' : '')),
            'value' => trim("{$row->first_name} {$row->last_name}"),
            'sub' => collect([$row->osca_id_no ? 'OSCA ID ' . $row->osca_id_no : null, $row->barangay, $row->status])->filter()->implode(' · '),
            'url' => $this->seniorUrl($role, (int) $row->id),
        ])->values());
    }

    /** CONCAT(...) on MySQL, a || b on SQLite (tests). */
    private static function joined(array $parts): string
    {
        return DB::getDriverName() === 'sqlite'
            ? '(' . implode(' || ', $parts) . ')'
            : 'CONCAT(' . implode(', ', $parts) . ')';
    }

    private function seniorUrl(string $role, int $id): ?string
    {
        return match ($role) {
            'head_admin' => route('admin.seniors.show', $id, false),
            'encoder' => route('admin.encoder.senior_management.show', $id, false),
            'barangay_admin' => route('barangay.seniors.show', $id, false),
            'staff' => route('staff.seniors.show', $id, false),
            'mswdo_president' => route('admin.mswdo.seniors.show', $id, false),
            default => null,
        };
    }
}
