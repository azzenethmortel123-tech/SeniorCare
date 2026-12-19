<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Encoder > Financial Incentives: check the files of each application, then on the payout day record who received it. */
class EncoderIncentiveController extends Controller
{
    private const TABS = ['pending', 'returned', 'verified', 'payout', 'claimed', 'all'];

    public function index(Request $request)
    {
        $tab = in_array($request->input('status'), self::TABS, true) ? $request->input('status') : 'pending';
        $program = isset(SeniorIncentives::programs()[$request->input('program')]) ? $request->input('program') : null;
        $all = SeniorIncentives::report([
            'program' => $program,
            'barangay_id' => $request->input('barangay'),
            'search' => $request->input('search'),
            'applications_only' => true,
        ]);
        $groups = [
            'pending' => $all->where('bucket', 'pending')->sortBy('application_id')->values(),
            'returned' => $all->where('bucket', 'returned')->values(),
            // With the OSCA Head: waiting for the masterlist, the go signal or a payout date.
            'verified' => $all->whereIn('bucket', ['verified', 'endorsed'])->values(),
            'payout' => $all->where('bucket', 'scheduled')->sortBy([['payout_date', 'asc'], ['barangay_name', 'asc'], ['last_name', 'asc'], ['first_name', 'asc']])->values(),
            'claimed' => $all->where('bucket', 'claimed')->values(),
            'all' => $all,
        ];

        return view('admin.encoder.incentives', [
            'tab' => $tab,
            'records' => $groups[$tab],
            'counts' => array_map(fn ($rows) => $rows->count(), $groups),
            'program' => $program,
            'programs' => SeniorIncentives::programs(),
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
            'canReturn' => SeniorIncentives::canReturn(),
        ]);
    }

    public function verify(int $application)
    {
        if (!SeniorIncentives::verify($application)) {
            return back()->with('error', 'Only a pending incentive application can be verified.');
        }
        $this->audit('incentive_verified', $application, 'Incentive requirements verified.');

        return back()->with('success', 'Verified. The senior was notified and it is now in the masterlist of the batch.');
    }

    public function returnToSenior(Request $request, int $application)
    {
        $data = $request->validate(['reason' => 'required|string|max:500'], ['reason.required' => 'Tell the senior what to correct or add.']);
        if (!SeniorIncentives::returnToSenior($application, $data['reason'])) {
            return back()->with('error', 'Only an application not yet verified can be returned.');
        }
        $this->audit('incentive_returned', $application, 'Returned for correction: ' . $data['reason']);

        return back()->with('success', 'Returned. The senior and the barangay were notified.');
    }

    public function reject(Request $request, int $application)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        if (!SeniorIncentives::reject($application, $data['reason'], [SeniorIncentives::PENDING])) {
            return back()->with('error', 'Only an application not yet verified can be rejected here.');
        }
        $this->audit('incentive_rejected', $application, 'Incentive application rejected: ' . $data['reason']);

        return back()->with('success', 'Rejected. The senior was told the reason.');
    }

    /** Records one or more seniors as received. A representative is recorded one senior at a time. */
    public function recordClaims(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer',
            'claimed_by' => 'required|in:senior,representative',
            'representative_name' => 'required_if:claimed_by,representative|nullable|string|max:150',
            'representative_relation' => 'nullable|string|max:80',
        ], [
            'ids.required' => 'Select at least one senior.',
            'representative_name.required_if' => 'Enter the name of the representative.',
        ]);
        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        if ($data['claimed_by'] === 'representative' && count($ids) > 1) {
            return back()->with('error', 'Record a representative one senior at a time.');
        }
        // Nobody can be recorded before the payout day.
        $due = DB::table('service_applications')
            ->join('incentive_payout_batches', 'incentive_payout_batches.id', '=', 'service_applications.payout_batch_id')
            ->whereIn('service_applications.id', $ids)
            ->whereDate('incentive_payout_batches.payout_date', '<=', today()->toDateString())
            ->pluck('service_applications.id');

        $done = 0;
        foreach ($due as $id) {
            if (SeniorIncentives::recordClaim((int) $id, 'OSCA Office', $data['claimed_by'], $data['representative_name'] ?? null, $data['representative_relation'] ?? null)) {
                $this->audit('incentive_claim_confirmed', (int) $id, 'Incentive recorded as received by the ' . $data['claimed_by'] . '.');
                $done++;
            }
        }

        return $done
            ? back()->with('success', "{$done} senior(s) recorded as received.")
            : back()->with('error', 'Nothing was recorded. Only seniors in a payout on or before today can be recorded.');
    }

    private function audit(string $action, int $id, string $description): void
    {
        app(AuditLogService::class)->log($action, 'service_application', $id, null, $description);
    }
}
