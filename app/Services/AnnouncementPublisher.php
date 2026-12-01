<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Announcements are posted at once to everyone they are for; no other admin approves them.
 * Only the OSCA Head, the Encoder and the MSWDO can post one.
 */
class AnnouncementPublisher
{
    public const ROLES = ['head_admin', 'encoder', 'mswdo_president'];

    public static function rules(): array
    {
        return [
            'title' => 'required|string|max:255',
            'category' => 'required|in:' . implode(',', array_keys(config('portal_content.announcement_categories', []))),
            'purpose' => 'required|string|max:5000',
            'place' => 'required|string|max:255',
            'date' => 'required|date|after_or_equal:tomorrow',
            'time' => 'required',
            'audience' => 'required|in:Officers,Seniors,Panglahatan',
            'barangay_ids' => 'nullable|array',
            'barangay_ids.*' => 'integer|exists:barangays,id',
        ];
    }

    /** Saves the announcement as posted and tells the seniors and officers it is for. Returns its id. */
    public static function publish(array $data, string $role): int
    {
        abort_unless(in_array($role, self::ROLES, true), 403);
        $barangayIds = array_values(array_unique(array_map('intval', $data['barangay_ids'] ?? [])));

        $row = [
            'title' => $data['title'],
            'category' => $data['category'],
            'purpose' => $data['purpose'],
            'place' => $data['place'],
            'date' => $data['date'],
            'time' => $data['time'],
            'audience' => $data['audience'],
            'archived' => 0,
            'approval_status' => 'approved',
            'created_at' => now(),
        ];
        foreach ([
            'barangay_ids' => $barangayIds ? json_encode($barangayIds) : null,
            'submitted_by' => session('admin_id'),
            'reviewed_by' => session('admin_id'),
            'reviewed_at' => now(),
            'posted_by_role' => $role,
        ] as $column => $value) {
            if (Schema::hasColumn('announcements', $column)) {
                $row[$column] = $value;
            }
        }
        $id = DB::table('announcements')->insertGetId($row);

        $when = \Carbon\Carbon::parse($data['date'])->format('F d, Y') . ', ' . $data['time'];
        $by = ['head_admin' => 'OSCA', 'encoder' => 'OSCA', 'mswdo_president' => 'MSWDO'][$role];

        if (in_array($data['audience'], ['Seniors', 'Panglahatan'], true)) {
            $seniors = DB::table('seniors')
                ->where('status', 'Approved')
                ->where('active', 1)
                ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0))
                ->when($barangayIds, fn ($q) => $q->whereIn('barangay_id', $barangayIds))
                ->get(['id', 'first_name', 'email']);
            Notification::notifySeniors(
                $seniors->pluck('id'),
                'announcement',
                'Bagong announcement: ' . $data['title'],
                "Mula sa {$by}. {$when} sa {$data['place']}.",
                Route::has('senior.announcements') ? route('senior.announcements') : null
            );
            app(SeniorEmailNotificationService::class)->sendToSeniors($seniors, 'Bagong Announcement', 'May bagong announcement mula sa ' . $by . '.', [
                'Announcement' => $data['title'],
                'Petsa' => \Carbon\Carbon::parse($data['date'])->format('F d, Y'),
                'Oras' => $data['time'],
                'Lugar' => $data['place'],
                'Detalye' => $data['purpose'],
            ]);
        }

        if (in_array($data['audience'], ['Officers', 'Panglahatan'], true)) {
            $targets = $barangayIds ?: DB::table('barangays')->pluck('id')->map(fn ($v) => (int) $v)->all();
            foreach ($targets as $barangayId) {
                Notification::notifyBarangayAdmins($barangayId, 'announcement', 'New announcement: ' . $data['title'],
                    "From {$by}. {$when} at {$data['place']}.", Route::has('barangay.announcements') ? route('barangay.announcements') : null);
            }
            Notification::notifyAdminsForRole('federation_president', 'announcement', 'New announcement: ' . $data['title'],
                "From {$by}. {$when} at {$data['place']}.", null);
        }

        if (Schema::hasTable('system_activity_logs')) app(AuditLogService::class)->log('announcement_posted', 'announcement', $id, $data['title'], 'Posted by ' . $by . ' to ' . $data['audience'] . '.');

        return $id;
    }
}
