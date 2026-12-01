<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * The "To-do" list shown on every admin dashboard: work that is waiting
 * on the signed-in role, counted from the same statuses the work pages use,
 * with a button that opens the page where it is done.
 */
class AdminTodoList
{
    /** Days without a status change before a Forwarded / At Mayor's Office application needs a follow-up. */
    public const STALLED_DAYS = 7;

    /**
     * @return Collection<int, array{key: string, label: string, hint: string, count: int, icon: string, tone: string, url: string, action: string}>
     */
    public function forCurrentAdmin(): Collection
    {
        $items = match (session('role')) {
            'head_admin' => $this->headAdmin(),
            'encoder' => $this->encoder(),
            'barangay_admin' => $this->barangayAdmin(),
            'federation_president' => $this->federation(),
            'staff' => $this->staff(),
            'system_admin' => $this->systemAdmin(),
            'lgu_admin' => $this->lguAdmin(),
            'mswdo_president' => $this->mswdo(),
            'treasurer' => $this->treasurer(),
            'support_agent' => [
                $this->item('support_open', 'Tickets to answer', 'New or ongoing concerns from seniors.', 'bi-headset', 'gold', 'Open',
                    fn () => DB::table('support_tickets')->whereIn('status', ['open', 'in_progress'])->count(),
                    'admin.support.index', [], ['support_tickets']),
            ],
            default => [],
        };

        return collect($items)
            ->map(fn (array $item) => $this->resolve($item))
            ->filter(fn (?array $item) => $item && $item['count'] > 0)
            ->values();
    }

    private function headAdmin(): array
    {
        return [
            $this->item('head_announcements', 'Announcements to review', 'From the Encoder, waiting for Publish or Reject.', 'bi-megaphone-fill', 'gold', 'Review',
                fn () => DB::table('announcements')->where('archived', 0)->where('approval_status', 'pending')->count(),
                'admin.head.announcements', ['status' => 'pending'], ['announcements']),
            $this->item('head_events', 'Events to review', 'Events not yet approved.', 'bi-calendar-event-fill', 'gold', 'Review',
                fn () => DB::table('events')->where('archived', 0)->where('approval_status', 'pending')->count(),
                'admin.head.events', ['status' => 'pending'], ['events']),
            $this->item('head_issue_ids', 'OSCA IDs to issue', 'Approved and validated, no OSCA ID yet.', 'bi-person-vcard-fill', 'green', 'Issue',
                fn () => DB::table('seniors')->where('status', 'Approved')->where('is_validated', 1)
                    ->where(fn ($q) => $q->whereNull('has_osca_id')->orWhere('has_osca_id', 0))
                    ->where(fn ($q) => $q->whereNull('osca_id_no')->orWhere('osca_id_no', ''))
                    ->count(),
                'admin.head.senior_id_issuance', [], ['seniors']),
            $this->item('head_ready_ids', 'IDs to mark "Ready for pickup"', 'Issued but the barangay has not been told yet.', 'bi-box-seam-fill', 'teal', 'Open',
                fn () => DB::table('senior_id_handoffs')->whereNull('id_ready_at')->count(),
                'admin.head.senior_id_issuance', [], ['senior_id_handoffs']),
            $this->item('head_pension_rosters', 'LGU pension rosters to review', 'Schedule the release or return the roster to the LGU with a note.', 'bi-cash-stack', 'gold', 'Review',
                fn () => DB::table('social_pension_roster_imports')->where('status', 'submitted')->count(),
                'admin.head.allowances.create', [], ['social_pension_roster_imports']),
            $this->item('head_returned_masterlists', 'Masterlists returned by the LGU', 'The Encoder needs to correct and resubmit.', 'bi-arrow-counterclockwise', 'red', 'View',
                fn () => DB::table('masterlist_submissions')->where('status', 'returned')->count(),
                'admin.head.masterlists', ['status' => 'returned'], ['masterlist_submissions']),
            $this->birthdaysToday('head_birthdays', 'admin.head.seniors'),
            $this->item('head_incentives_verify', 'Incentive applications to verify', 'Check the uploaded requirements, then verify or reject.', 'bi-gift-fill', 'gold', 'Verify',
                fn () => DB::table('service_applications')->where('step_status', SeniorIncentives::PENDING)
                    ->where(fn ($q) => collect(SeniorIncentives::PROGRAMS)->each(fn ($program) => $q->orWhere('service_slug', 'like', $program['prefix'] . '%')))
                    ->count(),
                'admin.reports.incentives', ['status' => 'pending'], ['service_applications'], ['service_applications' => 'service_slug']),
            $this->item('head_incentives_ending', 'Incentives ending soon, not applied', 'Ask the barangay to help these seniors apply before their age bracket ends.', 'bi-hourglass-bottom', 'red', 'View',
                fn () => SeniorIncentives::report()->where('ending_soon', true)->count(),
                'admin.reports.incentives', ['status' => 'ending_soon'], ['service_applications', 'seniors', 'barangays'], ['service_applications' => 'service_slug', 'seniors' => 'birthdate']),
        ];
    }

    private function encoder(): array
    {
        return [
            $this->item('encoder_returned_masterlists', 'Masterlists returned by the LGU', 'Read the LGU remarks, correct, and resubmit.', 'bi-arrow-counterclockwise', 'red', 'Fix',
                fn () => DB::table('masterlist_submissions')->where('status', 'returned')->count(),
                'admin.encoder.masterlists', ['status' => 'returned'], ['masterlist_submissions']),
            $this->item('encoder_reports_due', 'Office reports to submit', 'Due soon this period, or last period not yet recorded.', 'bi-calendar2-check', 'gold', 'Open',
                fn () => ReportCalendar::attentionCount(),
                'admin.encoder.report_calendar', [], ['report_submissions']),
            $this->item('encoder_monthly_masterlist', now()->format('F') . ' masterlist', 'No masterlist has been submitted to the LGU this month.', 'bi-send-fill', 'gold', 'Submit',
                fn () => !ReportCalendar::monthlyMasterlistReminderOn() || DB::table('masterlist_submissions')->where('submitted_at', '>=', now()->startOfMonth())->exists() ? 0 : 1,
                'admin.encoder.masterlists', [], ['masterlist_submissions']),
            $this->item('encoder_transfer_duplicates', 'Transfers with an OSCA ID already in the system', 'Check if they are the same person as the existing record before approval.', 'bi-exclamation-octagon-fill', 'red', 'Check',
                fn () => DB::table('seniors')->where('active', 1)->whereIn('status', ['Pending', 'Interview'])->whereNotNull('osca_id_duplicate_of')->count(),
                'admin.encoder.senior_management.search.records', ['status' => 'Pending'], ['seniors'], ['seniors' => 'osca_id_duplicate_of']),
            $this->item('encoder_id_flags', 'Registrations flagged by the ID check', 'Name or birthday does not match the uploaded ID. Check the original ID.', 'bi-shield-exclamation', 'red', 'Check',
                fn () => DB::table('seniors')->where('active', 1)->whereIn('status', ['Pending', 'Interview'])
                    ->whereIn('id_ocr_status', ['partial', 'mismatch', 'unreadable', 'underage'])->count(),
                'admin.encoder.senior_management.search.records', ['status' => 'Pending'], ['seniors'], ['seniors' => 'id_ocr_status']),
            $this->item('encoder_rejected_announcements', 'Rejected announcements', 'Returned by the Head Admin. Fix or archive them.', 'bi-megaphone', 'slate', 'View',
                fn () => DB::table('announcements')->where('archived', 0)->where('approval_status', 'rejected')->count(),
                'admin.encoder.announcements', ['status' => 'rejected'], ['announcements']),
            $this->item('encoder_rejected_events', 'Rejected events', 'Returned by the Head Admin. Fix or archive them.', 'bi-calendar-x', 'slate', 'View',
                fn () => DB::table('events')->where('archived', 0)->where('approval_status', 'rejected')->count(),
                'admin.encoder.events', ['status' => 'rejected'], ['events']),
            $this->item('encoder_profile_changes', 'Contact detail changes to approve', 'Seniors asked to update their email, phone, barangay or sitio.', 'bi-person-lines-fill', 'teal', 'Review',
                fn () => DB::table('senior_profile_change_requests')->where('status', 'pending')->count(),
                'admin.encoder.profile_changes', [], ['senior_profile_change_requests']),
            $this->item('encoder_archive', 'Barangay reports to implement', 'Deceased, transferred or restored seniors. Update the record.', 'bi-inbox-fill', 'red', 'Implement',
                fn () => DB::table('senior_archive_requests')->where('status', 'Pending')->count(),
                'admin.encoder.archive_requests', [], ['senior_archive_requests']),
        ];
    }

    private function barangayAdmin(): array
    {
        $barangayId = $this->barangayId();
        if (!$barangayId) {
            return [];
        }

        return [
            $this->item('barangay_ip_review', 'IP status to confirm', 'Approved seniors with an unverified or unknown IP status. Only verified IP gets priority.', 'bi-people-fill', 'gold', 'Confirm',
                fn () => DB::table('seniors')->where('barangay_id', session('barangay_id'))->where('status', 'Approved')->where('active', 1)
                    ->where(fn ($q) => $q->whereNull('ip_status')->orWhere('ip_status', '')
                        ->orWhere(fn ($sub) => $sub->where('ip_status', 'Yes')->whereNull('ip_verified_at')))
                    ->count(),
                'barangay.seniors', ['ip' => 'review'], ['seniors'], ['seniors' => 'ip_verified_at']),
            $this->item('barangay_pending', 'New registrations to interview', 'Move to "Interview" once scheduled, or return if details are missing.', 'bi-person-plus-fill', 'gold', 'Open',
                fn () => DB::table('seniors')->where('barangay_id', $barangayId)->where('active', 1)->where('status', 'Pending')->count(),
                'barangay.seniors', ['status' => 'Pending'], ['seniors']),
            $this->item('barangay_interview', 'Interviewed, waiting for a decision', 'Approve or reject after the interview.', 'bi-chat-square-text-fill', 'teal', 'Decide',
                fn () => DB::table('seniors')->where('barangay_id', $barangayId)->where('active', 1)->where('status', 'Interview')->count(),
                'barangay.seniors', ['status' => 'Interview'], ['seniors']),
            $this->item('barangay_id_pickup', 'OSCA IDs ready for pickup', 'Tell the senior and mark it once collected.', 'bi-person-vcard-fill', 'green', 'Open',
                fn () => DB::table('senior_id_handoffs')->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
                    ->where('seniors.barangay_id', $barangayId)
                    ->whereNotNull('senior_id_handoffs.id_ready_at')
                    ->whereNull('senior_id_handoffs.collected_at')
                    ->count(),
                'barangay.id_notifications', [], ['senior_id_handoffs', 'seniors'], ['senior_id_handoffs' => 'collected_at']),
            $this->item('barangay_broadcasts', 'Federation messages to acknowledge', 'Read them and press Acknowledge.', 'bi-broadcast', 'slate', 'Read',
                fn () => DB::table('federation_broadcast_recipients')->where('barangay_id', $barangayId)->whereNull('acknowledged_at')->count(),
                'barangay.broadcasts', [], ['federation_broadcast_recipients']),
            // Head and Encoder only view these requests, so only the Barangay gets the to-do.
            $this->item('barangay_account_verifications', 'Senior accounts to verify', 'Seniors with an OSCA ID asking for an online account. Link the request to their record.', 'bi-person-check-fill', 'teal', 'Verify',
                fn () => \App\Services\AccountVerifications::openCountFor($barangayId),
                'barangay.account_verifications', [], ['senior_account_claims']),
            $this->birthdaysToday('barangay_birthdays', 'barangay.seniors', $barangayId),
        ];
    }

    private function federation(): array
    {
        $stage = fn (string $status) => fn () => SeniorIncentives::excludeFrom(DB::table('service_applications'))->where('step_status', $status)->count();
        // Waiting on another office: counted when the last status change is a week old or more.
        $stalled = fn (string $status) => fn () => SeniorIncentives::excludeFrom(DB::table('service_applications'))
            ->where('step_status', $status)
            ->whereRaw(
                'COALESCE((SELECT MAX(l.created_at) FROM service_application_status_logs l WHERE l.application_id = service_applications.id), service_applications.updated_at, service_applications.created_at) <= ?',
                [now()->subDays(self::STALLED_DAYS)->toDateTimeString()]
            )
            ->count();

        return [
            $this->item('federation_new_applications', 'New service applications', 'Check the requirements, then mark Received or reject.', 'bi-file-earmark-plus-fill', 'gold', 'Review',
                $stage('Pending'), 'admin.federation.service_applications.index', ['stage' => 'Pending'], ['service_applications']),
            $this->item('federation_received', 'Applications at "Received"', 'Forward them or mark Ready for Pickup.', 'bi-arrow-right-circle-fill', 'teal', 'Continue',
                $stage('Received'), 'admin.federation.service_applications.index', ['stage' => 'Received'], ['service_applications']),
            $this->item('federation_stalled_forwarded', 'Forwarded ' . self::STALLED_DAYS . '+ days ago, no update', 'Follow up with the receiving office, then move it on.', 'bi-clock-history', 'gold', 'Follow up',
                $stalled('Forwarded'), 'admin.federation.service_applications.index', ['stage' => 'Forwarded'], ['service_applications', 'service_application_status_logs']),
            $this->item('federation_stalled_mayor', "At the Mayor's Office " . self::STALLED_DAYS . '+ days', "Ask the Mayor's Office about these, then mark Ready for Pickup.", 'bi-building-exclamation', 'gold', 'Follow up',
                $stalled("At Mayor's Office"), 'admin.federation.service_applications.index', ['stage' => "At Mayor's Office"], ['service_applications', 'service_application_status_logs']),
            $this->item('federation_pickup', 'Ready for pickup, not yet claimed', 'Mark Claimed once the senior collects it.', 'bi-bag-check-fill', 'green', 'Open',
                $stage('Ready for Pickup'), 'admin.federation.service_applications.index', ['stage' => 'Ready for Pickup'], ['service_applications']),
            $this->item('federation_mswdo_announcements', 'MSWDO announcements to forward', 'Send them to the Barangay Presidents.', 'bi-forward-fill', 'gold', 'Forward',
                fn () => DB::table('mswdo_announcements')->whereNull('forwarded_at')->count(),
                'admin.federation.broadcasts', [], ['mswdo_announcements']),
            $this->item('federation_events_to_forward', 'Approved events to forward', 'Send them to the Barangays so they can prepare attendance.', 'bi-calendar-event-fill', 'gold', 'Forward',
                fn () => DB::table('events')->where('approval_status', 'approved')->where('archived', 0)
                    ->whereNull('federation_forwarded_at')->whereDate('date', '>=', today())->count(),
                'admin.federation.events', [], ['events'], ['events' => 'federation_forwarded_at']),
            $this->item('federation_archive_reports', 'New barangay reports', 'Deceased or transferred seniors. For your information; the Encoder implements them.', 'bi-archive-fill', 'slate', 'View',
                fn () => DB::table('senior_archive_requests')->where('status', 'Pending')->whereNull('federation_forwarded_at')->count(),
                'admin.federation.archive_reports', [], ['senior_archive_requests']),
        ];
    }

    private function staff(): array
    {
        return [
            $this->item('staff_attendance', 'Events today', 'Take the attendance of participants.', 'bi-clipboard-check-fill', 'gold', 'Attendance',
                fn () => DB::table('events')->where('archived', 0)->where('approval_status', 'approved')->whereDate('date', today())->count(),
                'staff.attendance', [], ['events']),
            $this->item('staff_unclaimed', 'Unclaimed allowances', 'Seniors marked "Not Yet Claimed" in payouts.', 'bi-cash-coin', 'teal', 'Open',
                fn () => DB::table('allowances')->where('status', 'Not Yet Claimed')->count(),
                'staff.allowances', [], ['allowances']),
        ];
    }

    private function systemAdmin(): array
    {
        return [
            $this->item('system_support_escalated', 'Tickets escalated to you', 'Concerns that need an override: access, password or record.', 'bi-headset', 'red', 'Open',
                fn () => DB::table('support_tickets')->where('status', 'escalated')->count(),
                'admin.system.support.index', [], ['support_tickets']),
            $this->item('system_unlock', 'Account unlock requests', 'Locked accounts asking to be unlocked.', 'bi-unlock-fill', 'gold', 'Review',
                fn () => DB::table('senior_unlock_requests')->where('status', 'Pending')->count(),
                'admin.system.unlock_requests', [], ['senior_unlock_requests']),
            $this->item('system_locked', 'Accounts locked in the last 24 hours', 'Check for possible break-in attempts.', 'bi-shield-lock-fill', 'red', 'View',
                fn () => DB::table('system_activity_logs')->where('action', 'account_locked')->where('created_at', '>=', now()->subDay())->count(),
                'admin.system.activity', ['action' => 'account_locked'], ['system_activity_logs']),
        ];
    }

    /** Pension rosters waiting for this role's payout date: to set, to propose, or to answer. */
    private function payoutDatesFor(string $role): array
    {
        return $this->item($role . '_payout_dates', 'Pension payout dates to set or answer', 'The date must be tomorrow or later. LGU-funded: the MSWDO sets it. DSWD: agree on it with the other side.', 'bi-calendar-check-fill', 'gold', 'Open',
            fn () => \App\Services\PensionPayoutSchedule::open()->filter(function ($batch) use ($role) {
                $action = \App\Services\PensionPayoutSchedule::actionFor($batch, $role);

                return $action === 'accept' || (in_array($action, ['set', 'propose'], true) && empty($batch->payout_status));
            })->count(),
            $role === 'lgu_admin' ? 'admin.lgu.payouts' : 'admin.mswdo.payouts', [], ['social_pension_roster_imports'], ['social_pension_roster_imports' => 'payout_date']);
    }

    private function treasurer(): array
    {
        return [
            $this->item('treasurer_funds', 'Pension payouts to fund', 'Prepare the payroll and record when the funds are released.', 'bi-cash-coin', 'gold', 'Open',
                fn () => DB::table('allowance_releases')->where('release_type', 'pension')->whereNull('funds_released_at')
                    ->where(fn ($q) => $q->whereNull('archived')->orWhere('archived', 0))->count(),
                'admin.treasurer.index', [], ['allowance_releases'], ['allowance_releases' => 'funds_released_at']),
        ];
    }

    private function lguAdmin(): array
    {
        return [
            $this->payoutDatesFor('lgu_admin'),
            $this->item('lgu_osca_reports', 'Reports from OSCA to receive', 'Open each report, then mark it received.', 'bi-inbox-fill', 'gold', 'Open',
                fn () => ReportCalendar::forLgu()->whereNull('received_at')->count(),
                'admin.lgu.osca_reports', [], ['report_submissions'], ['report_submissions' => 'received_at']),
            $this->item('lgu_masterlists', 'Masterlists to acknowledge', 'Submitted by the OSCA Encoder. Acknowledge or return with remarks.', 'bi-inbox-fill', 'gold', 'Review',
                fn () => DB::table('masterlist_submissions')->where('status', 'submitted')->count(),
                'admin.lgu.masterlists', ['status' => 'submitted'], ['masterlist_submissions']),
            $this->item('lgu_returned_rosters', 'Pension rosters returned by OSCA', 'Correct the roster using the OSCA note, then submit it again.', 'bi-arrow-counterclockwise', 'red', 'Fix',
                fn () => DB::table('social_pension_roster_imports')->where('status', 'returned')->where('created_by', session('admin_id'))->count(),
                'admin.lgu.rosters', [], ['social_pension_roster_imports']),
        ];
    }

    private function mswdo(): array
    {
        return [
            $this->payoutDatesFor('mswdo_president'),
            $this->item('mswdo_reports', 'New senior list reports (7 days)', 'Reports sent by OSCA this week.', 'bi-file-earmark-bar-graph-fill', 'teal', 'Read',
                fn () => DB::table('senior_list_reports')->where('created_at', '>=', now()->subDays(7))->count(),
                'admin.mswdo.reports', [], ['senior_list_reports']),
            $this->item('mswdo_events', 'Events in the next 7 days', 'Approved OSCA activities.', 'bi-calendar-week-fill', 'green', 'View',
                fn () => DB::table('events')->where('archived', 0)->where('approval_status', 'approved')
                    ->whereBetween('date', [today()->toDateString(), today()->addDays(7)->toDateString()])->count(),
                'admin.mswdo.updates', [], ['events']),
        ];
    }

    private function birthdaysToday(string $key, string $route, ?int $barangayId = null): array
    {
        return $this->item($key, 'Seniors with a birthday today', 'Greet them. From age 75 they can apply for the Provincial Incentive.', 'bi-cake2-fill', 'gold', 'View',
            fn () => DB::table('seniors')->where('active', 1)->where('status', 'Approved')
                ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0))
                ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
                ->whereMonth('birthdate', today()->month)->whereDay('birthdate', today()->day)
                ->count(),
            $route, ['birthday' => 'today', 'status' => 'Approved'], ['seniors'], ['seniors' => 'birthdate']);
    }

    private function item(string $key, string $label, string $hint, string $icon, string $tone, string $action, callable $count, string $route, array $params = [], array $tables = [], array $columns = []): array
    {
        return compact('key', 'label', 'hint', 'icon', 'tone', 'action', 'count', 'route', 'params', 'tables', 'columns');
    }

    /** Counts one item. Items whose tables are missing (not yet migrated) are left out. */
    private function resolve(array $item): ?array
    {
        if (!Route::has($item['route'])) {
            return null;
        }
        foreach ($item['tables'] as $table) {
            if (!Schema::hasTable($table)) {
                return null;
            }
        }
        foreach ($item['columns'] as $table => $column) {
            if (!Schema::hasColumn($table, $column)) {
                return null;
            }
        }

        return [
            'key' => $item['key'],
            'label' => $item['label'],
            'hint' => $item['hint'],
            'icon' => $item['icon'],
            'tone' => $item['tone'],
            'action' => $item['action'],
            'count' => (int) ($item['count'])(),
            'url' => route($item['route'], $item['params']),
        ];
    }

    private function barangayId(): ?int
    {
        if (!session('admin_id')) {
            return null;
        }

        $barangayId = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->value('barangay_id');

        return $barangayId ? (int) $barangayId : null;
    }
}
