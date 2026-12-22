<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Models\SeniorArchiveRequest;
use App\Models\SeniorStatusLog;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HeadArchiveRequestController extends Controller
{
    public function index()
    {
        $requests = SeniorArchiveRequest::with(['senior.barangay', 'barangay', 'requester', 'reviewer'])
            ->orderByRaw("CASE WHEN status = 'Pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20);

        return view(session('role') === 'encoder' ? 'admin.encoder.archive_requests' : 'admin.head.archive_requests', compact('requests'));
    }

    public function approve(int $requestId)
    {
        $archiveRequest = DB::transaction(function () use ($requestId) {
            $archiveRequest = SeniorArchiveRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            abort_if($archiveRequest->status !== 'Pending', 409, 'Only a pending request can be implemented.');
            $senior = Senior::query()->lockForUpdate()->findOrFail($archiveRequest->senior_id);
            $oldStatus = $senior->status;

            if ($archiveRequest->request_type === 'restore') {
                abort_if((bool) $senior->active, 409, 'This senior record is no longer archived.');
                $senior->active = 1;
                $senior->is_deceased = 0;
                $senior->status = 'Approved';
                $senior->deactivation_reason = null;
                $senior->deactivated_at = null;

                $newStatus = 'Restored from archive';
                $logReason = 'Restore request implemented by OSCA Encoder';
            } else {
                abort_if(!(bool) $senior->active, 409, 'This senior record is no longer active.');
                $reason = $archiveRequest->reason === 'Deceased' ? 'Deceased' : 'Transferred';
                $senior->active = 0;
                $senior->is_deceased = $reason === 'Deceased' ? 1 : 0;
                $senior->deactivation_reason = $reason . ($archiveRequest->notes ? ' — ' . $archiveRequest->notes : '');
                $senior->deactivated_at = $archiveRequest->event_date ?: now();
                // The status column has no "Deceased" value (MySQL refused it); is_deceased and active record the death.

                $newStatus = 'Archived — ' . $reason;
                $logReason = $archiveRequest->notes ?: $reason;
            }

            $senior->save();
            if ($archiveRequest->request_type !== 'restore') {
                // No incentive for a senior who died or moved away: stop the ones still in process.
                \App\Services\SeniorIncentives::stopForArchivedSenior((int) $senior->id, $reason === 'Deceased' ? 'deceased' : 'transferred');
            }

            SeniorStatusLog::create([
                'senior_id' => $senior->id,
                'old_status' => $oldStatus,
                'new_status' => $newStatus,
                'reason' => $logReason,
                'changed_by' => session('admin_id'),
            ]);

            $archiveRequest->update([
                'status' => 'Approved',
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
            ]);

            return $archiveRequest->fresh(['senior', 'barangay']);
        });
        $this->notifyFinalDecision($archiveRequest);

        return redirect()
            ->route('admin.encoder.archive_requests')
            ->with('success', 'Report implemented and the senior record was updated.');
    }

    public function reject(Request $request, int $requestId)
    {
        $validated = $request->validate([
            'review_notes' => 'nullable|string|max:255',
        ]);

        $archiveRequest = DB::transaction(function () use ($requestId, $validated) {
            $archiveRequest = SeniorArchiveRequest::query()
                ->lockForUpdate()
                ->findOrFail($requestId);

            abort_if($archiveRequest->status !== 'Pending', 409, 'Only a pending request can be rejected.');

            $archiveRequest->update([
                'status' => 'Rejected',
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
                'review_notes' => $validated['review_notes'] ?? null,
            ]);

            return $archiveRequest->fresh(['senior', 'barangay']);
        });
        $this->notifyFinalDecision($archiveRequest);

        return redirect()
            ->route('admin.encoder.archive_requests')
            ->with('success', 'Report rejected. The Barangay will be notified.');
    }

    private function notifyFinalDecision(SeniorArchiveRequest $archiveRequest): void
    {
        $senior = $archiveRequest->senior;
        $seniorName = $senior
            ? trim($senior->first_name . ' ' . $senior->last_name)
            : 'the senior record';
        $barangayName = $archiveRequest->barangay?->name ?? 'the Barangay';
        $action = $archiveRequest->request_type === 'restore' ? 'restore' : 'archive';
        $message = "{$barangayName}'s {$action} request for {$seniorName} was {$archiveRequest->status} by the OSCA Encoder.";

        if ($archiveRequest->review_notes) {
            $message .= ' Remarks: ' . $archiveRequest->review_notes;
        }

        Notification::notifyBarangayAdmins(
            (int) $archiveRequest->barangay_id,
            'senior_archive_request_decided',
            'Archive / Restore Request ' . $archiveRequest->status,
            $message,
            route('barangay.seniors.archive_requests')
        );
        Notification::notifyAdminsForRole(
            'federation_president',
            'senior_archive_request_decided',
            'Archive / Restore Request ' . $archiveRequest->status,
            $message,
            route('admin.federation.archive_reports')
        );
    }
}
