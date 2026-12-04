<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Notifications for the logged-in admin: who may see which rows, where each
 * one links to, how it is labelled, and which ones still need a pop-up.
 * Used by the bell, the notifications page, and the read/open actions.
 */
class AdminNotificationInbox
{
    /** Session key holding the newest notification id already shown as a pop-up. */
    private const TOASTED_KEY = 'admin_notifications_toasted_upto';

    /** type => [label, icon, tone] */
    private const TYPES = [
        'federation_broadcast' => ['Federation broadcast', 'bi-broadcast', 'teal'],
        'federation_broadcast_reminder' => ['Reminder today', 'bi-alarm-fill', 'gold'],
        'masterlist_reminder' => ['Masterlist reminder', 'bi-send-exclamation', 'gold'],
        'monthly_report_ready' => ['Monthly report', 'bi-file-earmark-bar-graph-fill', 'teal'],
        'birthday_list_ready' => ['Birthday list', 'bi-cake2-fill', 'gold'],
        'incentive_list_ready' => ['Incentive list', 'bi-gift-fill', 'gold'],
        'mswdo_announcement' => ['MSWDO announcement', 'bi-megaphone-fill', 'teal'],
        'osca_report' => ['Office report', 'bi-inbox-fill', 'gold'],
        'incentive_ready' => ['Provincial Incentive', 'bi-gift-fill', 'green'],
        'new_registration' => ['Registration', 'bi-person-plus-fill', 'green'],
        'account_verification' => ['Account verification', 'bi-person-check-fill', 'teal'],
        'senior_ready_for_id' => ['OSCA ID', 'bi-person-vcard-fill', 'green'],
        'senior_registration_approved' => ['Registration', 'bi-patch-check-fill', 'green'],
        'senior_id_issued' => ['OSCA ID', 'bi-person-vcard-fill', 'green'],
        'senior_id_ready_for_pickup' => ['OSCA ID', 'bi-box-seam-fill', 'gold'],
        'senior_id_ready' => ['OSCA ID', 'bi-box-seam-fill', 'gold'],
        'health_referral' => ['Health', 'bi-clipboard2-pulse-fill', 'red'],
        'new_application' => ['Service', 'bi-clipboard2-check-fill', 'teal'],
        'announcement_pending_review' => ['For review', 'bi-megaphone-fill', 'gold'],
        'event_pending_review' => ['For review', 'bi-calendar-event-fill', 'gold'],
        'new_announcement' => ['Announcement', 'bi-megaphone-fill', 'teal'],
        'masterlist_submitted' => ['Masterlist', 'bi-send-check-fill', 'teal'],
        'masterlist_reviewed' => ['Masterlist', 'bi-clipboard-check-fill', 'green'],
        'senior_list_report' => ['Report', 'bi-file-earmark-text-fill', 'teal'],
        'senior_unlock_request' => ['Security', 'bi-unlock-fill', 'red'],
        'archive_request' => ['Archive', 'bi-archive-fill', 'slate'],
        'allowance_release' => ['Allowance release', 'bi-cash-stack', 'green'],
        'pension_quarter_reminder' => ['Pension', 'bi-calendar-check-fill', 'gold'],
        'pension_payout_proposed' => ['Pension payout', 'bi-calendar-event-fill', 'gold'],
        'pension_payout_agreed' => ['Pension payout', 'bi-calendar-check-fill', 'green'],
        'pension_funds_released' => ['Pension funds', 'bi-bank2', 'green'],
        'record_account_created' => ['New record', 'bi-person-vcard-fill', 'teal'],
        'support_ticket' => ['Help desk', 'bi-headset', 'red'],
        'announcement' => ['Announcement', 'bi-megaphone-fill', 'teal'],
        'senior_moved_barangay' => ['Senior moved', 'bi-arrow-left-right', 'slate'],
        'senior_moved_in' => ['Senior moved in', 'bi-box-arrow-in-right', 'slate'],
        'senior_moved_out' => ['Senior moved out', 'bi-box-arrow-right', 'slate'],
        'senior_sitio_changed' => ['Address change', 'bi-geo-alt-fill', 'slate'],
    ];

    public function query(): Builder
    {
        $role = session('role');
        $query = DB::table('notifications')->where('recipient_type', 'admin');

        if ($role && Schema::hasColumn('notifications', 'recipient_role')) {
            $query->where(fn ($q) => $q->where('recipient_role', $role)->orWhereNull('recipient_role'));
        }

        if ($role === 'barangay_admin' && Schema::hasColumn('notifications', 'recipient_barangay_id')) {
            $barangayId = $this->barangayId();
            $query->where(fn ($q) => $q->whereNull('recipient_barangay_id')->orWhere('recipient_barangay_id', $barangayId ?? -1));
        }

        return $query;
    }

    /** The notification if this admin may see it, otherwise null. */
    public function find(int $id): ?object
    {
        return $this->query()->where('id', $id)->first();
    }

    public function unreadCount(): int
    {
        return $this->query()->where('is_read', 0)->count();
    }

    public function recent(int $limit = 8): Collection
    {
        return $this->decorate($this->query()->orderByDesc('created_at')->orderByDesc('id')->limit($limit)->get());
    }

    /**
     * Unread notifications that have not been shown as a pop-up yet. Each one
     * pops up once per login session instead of on every page load.
     */
    public function takeNewToasts(int $limit = 3): Collection
    {
        $seenUpTo = session(self::TOASTED_KEY);
        $query = $this->query()->where('is_read', 0);

        // First page after login: only pop up things from the last day.
        $seenUpTo === null
            ? $query->where('created_at', '>=', now()->subDay())
            : $query->where('id', '>', (int) $seenUpTo);

        $toasts = $query->orderByDesc('id')->limit($limit)->get();
        $newest = $this->query()->max('id');
        session([self::TOASTED_KEY => max((int) $seenUpTo, (int) $newest)]);

        return $this->decorate($toasts);
    }

    public function markRead(?array $ids = null): int
    {
        $query = $this->query()->where('is_read', 0);
        if ($ids !== null) {
            $query->whereIn('id', $ids);
        }

        return $query->update(['is_read' => 1]);
    }

    /** Adds label, icon, tone and a safe in-app link to each row. */
    public function decorate(Collection $rows): Collection
    {
        return $rows->map(function ($row) {
            [$row->type_label, $row->icon, $row->tone] = self::TYPES[$row->type] ?? ['Notice', 'bi-bell-fill', 'slate'];
            $row->target = $this->safeLink($row->link ?? null);

            return $row;
        });
    }

    /** type => label, for the filter on the notifications page. */
    public static function typeOptions(): array
    {
        return collect(self::TYPES)->mapWithKeys(fn ($meta, $type) => [$type => $meta[0]])->unique()->all();
    }

    /**
     * Links were saved as full URLs from whatever host was in use (localhost,
     * ngrok, …) and some older ones repeat a path segment. Keep only the path
     * on this site so the link works wherever the system is opened.
     */
    public function safeLink(?string $link): ?string
    {
        if (!$link) {
            return null;
        }

        $parts = parse_url($link);
        $path = $parts['path'] ?? '';
        if ($path === '' || !str_starts_with($path, '/')) {
            return null;
        }

        $path = preg_replace('#^/admin/encoder/admin/encoder/#', '/admin/encoder/', $path);
        $query = isset($parts['query']) ? '?' . $parts['query'] : '';

        return url($path . $query);
    }

    public static function dashboardRoute(): string
    {
        return match (session('role')) {
            'head_admin' => 'admin.head.dashboard',
            'encoder' => 'admin.encoder.dashboard',
            'staff' => 'staff.dashboard',
            'barangay_admin' => 'barangay.dashboard',
            'system_admin' => 'admin.system.dashboard',
            'federation_president' => 'admin.federation.dashboard',
            'mswdo_president' => 'admin.mswdo.reports',
            'lgu_admin' => 'admin.lgu.rosters',
            'treasurer' => 'admin.treasurer.index',
            default => 'admin.login',
        };
    }

    private function barangayId(): ?int
    {
        if (session('role') !== 'barangay_admin' || !session('admin_id')) {
            return null;
        }

        $barangayId = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->value('barangay_id');

        return $barangayId ? (int) $barangayId : null;
    }
}
