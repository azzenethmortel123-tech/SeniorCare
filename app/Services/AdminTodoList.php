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
            'system_admin' => $this->systemAdmin(),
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
            $this->item('head_issue_ids', 'OSCA IDs to issue', 'New and transfer seniors approved by the Barangay, no OSCA ID yet.', 'bi-person-vcard-fill', 'green', 'Issue',
                fn () => \App\Http\Controllers\SeniorIdHandoffController::issuanceQueue()->count(),
                'admin.head.senior_id_issuance', [], ['seniors']),
            $this->item('head_ready_ids', 'IDs to mark "Ready for pickup"', 'Issued but the barangay has not been told yet.', 'bi-box-seam-fill', 'teal', 'Open',
                fn () => DB::table('senior_id_handoffs')->whereNull('id_ready_at')->count(),
                'admin.head.senior_id_issuance', [], ['senior_id_handoffs']),
            $this->item('head_pension_rosters', 'Pension rosters to finish', 'Fix the rows that do not match, set the amounts and the payout date.', 'bi-cash-stack', 'gold', 'Open',
                fn () => DB::table('social_pension_roster_imports')->where(fn ($q) => $q->where('status', 'submitted')
                    ->orWhere(fn ($own) => $own->where('created_by', session('admin_id'))->whereIn('status', ['preview', 'returned'])))->count(),
                'admin.head.allowances.create', [], ['social_pension_roster_imports']),
            $this->item('head_payouts_close', 'Finished payouts to close', 'The payout day is over. Close it: whoever did not claim becomes a No Show.', 'bi-cash-coin', 'gold', 'Close',
                fn () => DB::table('allowance_releases')->where('archived', 0)->where('approval_status', 'approved')->whereDate('date_released', '<', today()->toDateString())->count(),
                'admin.head.allowances', [], ['allowance_releases'], ['allowance_releases' => 'approval_status']),
            $this->item('head_no_show_schedule', 'No-shows waiting for a new date', 'Set the follow-up date. The barangay gives it on that day.', 'bi-calendar-plus', 'red', 'Schedule',
                fn () => PensionModuleCounts::forHead()['follow_up'],
                'admin.head.pension_no_show_schedules', [], ['allowance_releases', 'pension_no_show_schedules']),
            $this->birthdaysToday('head_birthdays', 'admin.head.seniors'),
            $this->item('head_incentives_submit', 'Incentive lists to submit', 'The batch is closed and checked. Submit the masterlist to the agency.', 'bi-gift-fill', 'gold', 'Submit',
                fn () => \App\Services\IncentiveBatches::inStage('ready'),
                'admin.head.incentive_batches', [], ['incentive_application_batches', 'service_applications']),
            $this->item('head_incentives_go_signal', 'Incentive lists waiting for the agency', 'Once the agency answers, record who was approved.', 'bi-hourglass-split', 'slate', 'Open',
                fn () => \App\Services\IncentiveBatches::inStage('submitted'),
                'admin.head.incentive_batches', [], ['incentive_application_batches', 'service_applications']),
            $this->item('head_incentives_payout', 'Approved incentives to schedule', 'The agency approved the list. Set the payout date.', 'bi-calendar-check', 'gold', 'Schedule',
                fn () => \App\Services\IncentiveBatches::inStage('approved'),
                'admin.head.incentive_batches', [], ['incentive_application_batches', 'service_applications']),
            $this->item('head_pension_new_on_roster', 'New social pensioners not on the roster', 'The DSWD approved them. Add them to the next pension roster so they get the payout.', 'bi-person-plus', 'gold', 'Add',
                fn () => count(\App\Services\SocialPension::notOnRoster()),
                'admin.head.allowances.create', ['kind' => 'pension'], ['seniors']),
            $this->item('head_incentives_ending', 'Incentives ending soon, not applied', 'Ask the barangay to help these seniors apply before their age bracket ends.', 'bi-hourglass-bottom', 'red', 'View',
                fn () => SeniorIncentives::report()->where('ending_soon', true)->count(),
                'admin.reports.incentives', ['status' => 'ending_soon'], ['service_applications', 'seniors', 'barangays'], ['service_applications' => 'service_slug', 'seniors' => 'birthdate']),
        ];
    }

    private function encoder(): array
    {
        // Services of the OSCA Office itself: the Encoder processes them (not the Federation).
        $osca = fn (string $status) => fn () => ApplicationRouting::scopeOscaOffice(DB::table('service_applications'))->where('step_status', $status)->count();

        return [
            $this->item('encoder_pension_held', 'Payouts held at the office', 'Unclaimed after the follow-up. Record the claim when the senior or a representative comes.', 'bi-safe2-fill', 'gold', 'Open',
                fn () => PensionHeldAtOffice::count(), 'admin.encoder.pension_held', [], ['pension_no_show_follow_up_claims', 'pension_no_show_consolidations']),
            $this->item('encoder_new_applications', 'New OSCA Office service applications', 'Check the requirements, then mark Received or reject.', 'bi-file-earmark-plus-fill', 'gold', 'Review',
                $osca('Pending'), 'admin.encoder.service_applications.service', ['service' => 'all', 'step' => 'Pending'], ['service_applications']),
            $this->item('encoder_incentives_verify', 'Incentive applications to verify', 'Check the uploaded requirements, then verify or return.', 'bi-gift-fill', 'gold', 'Verify',
                fn () => SeniorIncentives::toVerifyCount(),
                'admin.encoder.incentives', [], ['service_applications'], ['service_applications' => 'service_slug']),
            $this->item('encoder_incentive_originals', 'Originals to follow up (incentives)', 'Required originals not yet handed in at the office. Mark them received on the application documents page.', 'bi-building', 'gold', 'Follow up',
                fn () => DB::table('service_applications')->where('originals_pending', '>', 0)
                    ->whereNotIn('step_status', ['Rejected', 'Claimed'])
                    ->where(fn ($q) => SeniorIncentives::onlyIncentives($q))
                    ->count(),
                'admin.encoder.incentives', ['status' => 'all'], ['service_applications'], ['service_applications' => 'originals_pending']),
            $this->item('encoder_received_applications', 'OSCA Office applications at "Received"', 'Mark Ready for Pickup once it is done.', 'bi-arrow-right-circle-fill', 'teal', 'Continue',
                $osca('Received'), 'admin.encoder.service_applications.service', ['service' => 'all', 'step' => 'Received'], ['service_applications']),
            $this->item('encoder_pickup_applications', 'OSCA Office applications ready for pickup', 'Mark Claimed once the senior collects it.', 'bi-bag-check-fill', 'green', 'Open',
                $osca('Ready for Pickup'), 'admin.encoder.service_applications.service', ['service' => 'all', 'step' => 'Ready for Pickup'], ['service_applications']),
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
            $this->item('encoder_issued_on_check', 'OSCA ID Date Issued to check', 'Given by the senior with a copy of the ID. Compare, then confirm or correct.', 'bi-calendar-check', 'gold', 'Check',
                fn () => DB::table('seniors')->where('osca_id_issued_on_to_check', true)->count(),
                'admin.encoder.senior_management.search.records', ['issued' => 'check'], ['seniors'], ['seniors' => 'osca_id_issued_on_to_check']),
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
            $this->item('barangay_payouts', 'Payouts to give and record', 'Pension, allowance or incentive. Record each senior or representative who received it.', 'bi-cash-coin', 'green', 'Record',
                fn () => DB::table('allowances')->join('allowance_releases as releases', 'releases.id', '=', 'allowances.allowance_release_id')
                    ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')->where('seniors.barangay_id', $barangayId)
                    ->where('allowances.status', 'Not Yet Claimed')->where('releases.archived', 0)->where('releases.approval_status', 'approved')
                    ->whereDate('releases.date_released', '<=', today()->toDateString())
                    ->where(fn ($q) => $q->whereNull('releases.social_pension_roster_import_id')->orWhereNotNull('releases.federation_distributed_at'))
                    ->count(),
                'barangay.allowances', [], ['allowances', 'allowance_releases'], ['allowance_releases' => 'federation_distributed_at']),
            $this->item('barangay_incentives_returned', 'Incentive requirements returned', 'Help the senior correct or add the document.', 'bi-arrow-return-left', 'red', 'Help',
                fn () => SeniorIncentives::report(['barangay_id' => $barangayId, 'applications_only' => true])->where('bucket', 'returned')->count(),
                'barangay.incentives', ['status' => 'returned'], ['service_applications'], ['service_applications' => 'document_request']),
            $this->item('barangay_incentives_open', 'Seniors who can apply for an incentive', 'A batch is open. Help them prepare the requirements before the deadline.', 'bi-gift-fill', 'gold', 'View',
                fn () => \App\Services\IncentiveBatches::open()->sum(fn ($batch) => \App\Services\IncentiveBatches::notYetApplied($batch, $barangayId)->count()),
                'barangay.incentives', [], ['incentive_application_batches', 'service_applications']),
            $this->item('barangay_pension_questions', 'Seniors to ask for the Social Pension', 'A batch is open. Answer the 4 questions ("Pension check") so those who qualify can apply.', 'bi-clipboard2-check', 'gold', 'Answer',
                fn () => \App\Services\IncentiveBatches::openFor(SocialPension::PROGRAM) ? SocialPension::notAsked($barangayId) : 0,
                'barangay.seniors', ['pension_check' => 'none'], ['incentive_application_batches'], ['seniors' => 'social_pension_no_other_pension']),
            $this->item('barangay_id_pickup', 'OSCA IDs ready for pickup', 'Tell the senior and mark it once collected.', 'bi-person-vcard-fill', 'green', 'Open',
                fn () => DB::table('senior_id_handoffs')->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
                    ->where('seniors.barangay_id', $barangayId)
                    ->whereNotNull('senior_id_handoffs.id_ready_at')
                    ->whereNull('senior_id_handoffs.collected_at')
                    ->count(),
                'barangay.id_notifications', [], ['senior_id_handoffs', 'seniors'], ['senior_id_handoffs' => 'collected_at']),
            // The senior was texted twice already (or has no phone): someone from the barangay tells them in person.
            $this->item('barangay_pickup_waiting', 'Ready for pickup ' . \App\Services\PickupReminders::DAYS[1] . '+ days, not claimed', 'The senior was already reminded by text. Tell them in person, especially those without a phone.', 'bi-bag-check-fill', 'gold', 'Open',
                fn () => \App\Services\PickupReminders::waiting($barangayId)->where('days_waiting', '>=', \App\Services\PickupReminders::DAYS[1])->count(),
                'barangay.applications.service', ['service' => 'all', 'step' => 'Ready for Pickup'], ['service_applications'], ['service_applications' => 'pickup_reminders']),
            $this->item('barangay_issued_on_check', 'OSCA ID Date Issued to check', 'Given by the senior with a copy of the ID. Compare, then confirm or correct.', 'bi-calendar-check', 'gold', 'Check',
                fn () => DB::table('seniors')->where('barangay_id', $barangayId)->where('osca_id_issued_on_to_check', true)->count(),
                'barangay.seniors', ['issued' => 'check'], ['seniors'], ['seniors' => 'osca_id_issued_on_to_check']),
            $this->item('barangay_broadcasts', 'Federation messages to acknowledge', 'Read them and press Acknowledge.', 'bi-broadcast', 'slate', 'Read',
                fn () => DB::table('federation_broadcast_recipients')->where('barangay_id', $barangayId)->whereNull('acknowledged_at')->count(),
                'barangay.broadcasts', [], ['federation_broadcast_recipients']),
            // Head and Encoder only view these requests, so only the Barangay gets the to-do.
            $this->item('barangay_account_verifications', 'Senior accounts to verify', 'Seniors with an OSCA ID asking for an online account. Link the request to their record.', 'bi-person-check-fill', 'teal', 'Verify',
                fn () => \App\Services\AccountVerifications::openCountFor($barangayId),
                'barangay.account_verifications', [], ['senior_account_claims']),
            $this->item('barangay_validation', 'Seniors to validate this year', 'Confirm each senior is living and still lives in the barangay.', 'bi-clipboard2-check-fill', 'gold', 'Validate',
                fn () => \App\Services\SeniorValidation::remainingCount($barangayId),
                'barangay.validation', [], ['senior_validation_rounds', 'senior_validations']),
            $this->birthdaysToday('barangay_birthdays', 'barangay.seniors', $barangayId),
        ];
    }

    private function federation(): array
    {
        // OSCA Office services are left out: the Encoder processes them, the Federation only views them.
        $regular = fn () => ApplicationRouting::scopeOscaOffice(SeniorIncentives::excludeFrom(DB::table('service_applications')), false);
        $stage = fn (string $status) => fn () => $regular()->where('step_status', $status)->count();
        // Waiting on another office: counted when the last status change is a week old or more.
        $stalled = fn (string $status) => fn () => $regular()
            ->where('step_status', $status)
            ->whereRaw(
                'COALESCE((SELECT MAX(l.created_at) FROM service_application_status_logs l WHERE l.application_id = service_applications.id), service_applications.updated_at, service_applications.created_at) <= ?',
                [now()->subDays(self::STALLED_DAYS)->toDateTimeString()]
            )
            ->count();

        return [
            $this->item('federation_new_applications', 'New service applications', 'Check the requirements, then mark Received or reject.', 'bi-file-earmark-plus-fill', 'gold', 'Review',
                $stage('Pending'), 'admin.federation.service_applications.service', ['service' => 'all', 'step' => 'Pending'], ['service_applications']),
            $this->item('federation_received', 'Applications at "Received"', 'Forward them or mark Ready for Pickup.', 'bi-arrow-right-circle-fill', 'teal', 'Continue',
                $stage('Received'), 'admin.federation.service_applications.service', ['service' => 'all', 'step' => 'Received'], ['service_applications']),
            $this->item('federation_stalled_forwarded', 'Forwarded ' . self::STALLED_DAYS . '+ days ago, no update', 'Follow up with the receiving office, then move it on.', 'bi-clock-history', 'gold', 'Follow up',
                $stalled('Forwarded'), 'admin.federation.service_applications.service', ['service' => 'all', 'step' => 'Forwarded'], ['service_applications', 'service_application_status_logs']),
            $this->item('federation_stalled_mayor', "At the Mayor's Office " . self::STALLED_DAYS . '+ days', "Ask the Mayor's Office about these, then mark Ready for Pickup.", 'bi-building-exclamation', 'gold', 'Follow up',
                $stalled("At Mayor's Office"), 'admin.federation.service_applications.service', ['service' => 'all', 'step' => "At Mayor's Office"], ['service_applications', 'service_application_status_logs']),
            $this->item('federation_originals', 'Originals to follow up', 'Required originals not yet handed in at the office. Mark them received on the application documents page.', 'bi-building', 'gold', 'Follow up',
                fn () => $regular()->where('originals_pending', '>', 0)
                    ->whereNotIn('step_status', ['Rejected', 'Claimed'])->count(),
                'admin.federation.service_applications.service', ['service' => 'all', 'stage' => 'processing', 'originals' => 'pending'], ['service_applications'], ['service_applications' => 'originals_pending']),
            $this->item('federation_pickup', 'Ready for pickup, not yet claimed', 'Mark Claimed once the senior collects it.', 'bi-bag-check-fill', 'green', 'Open',
                $stage('Ready for Pickup'), 'admin.federation.service_applications.service', ['service' => 'all', 'step' => 'Ready for Pickup'], ['service_applications']),
            $this->item('federation_events_to_forward', 'Approved events to forward', 'Send them to the Barangays so they can prepare attendance.', 'bi-calendar-event-fill', 'gold', 'Forward',
                fn () => DB::table('events')->where('approval_status', 'approved')->where('archived', 0)
                    ->whereNull('federation_forwarded_at')->whereDate('date', '>=', today())->count(),
                'admin.federation.events', [], ['events'], ['events' => 'federation_forwarded_at']),
            $this->item('federation_archive_reports', 'New barangay reports', 'Deceased or transferred seniors. For your information; the Encoder implements them.', 'bi-archive-fill', 'slate', 'View',
                fn () => DB::table('senior_archive_requests')->where('status', 'Pending')->whereNull('federation_forwarded_at')->count(),
                'admin.federation.archive_reports', [], ['senior_archive_requests']),
        ];
    }

    private function systemAdmin(): array
    {
        return [
            $this->item('system_support_open', 'Help desk tickets to answer', 'New or ongoing concerns from seniors: answer, or use an override.', 'bi-headset', 'gold', 'Open',
                fn () => DB::table('support_tickets')->whereIn('status', ['open', 'in_progress', 'escalated'])->count(),
                'admin.system.support.index', [], ['support_tickets']),
            $this->item('system_backup_download', 'Download a backup to keep off the server', 'No database or files backup was downloaded this week. Download the newest one and keep it on another device.', 'bi-cloud-download-fill', 'gold', 'Download',
                fn () => app(\App\Services\BackupDownloadReminder::class)->dueCount(),
                'admin.system.settings', ['section' => 'backup'], ['system_activity_logs']),
            $this->item('system_unlock', 'Account unlock requests', 'Locked accounts asking to be unlocked.', 'bi-unlock-fill', 'gold', 'Review',
                fn () => DB::table('senior_unlock_requests')->where('status', 'Pending')->count(),
                'admin.system.unlock_requests', [], ['senior_unlock_requests']),
            $this->item('system_locked', 'Accounts locked in the last 24 hours', 'Check for possible break-in attempts.', 'bi-shield-lock-fill', 'red', 'View',
                fn () => DB::table('system_activity_logs')->where('action', 'account_locked')->where('created_at', '>=', now()->subDay())->count(),
                'admin.system.activity', ['action' => 'account_locked'], ['system_activity_logs']),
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
