<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Encoder > Financial Incentives: check the files of each application. Payouts are given and recorded by the Barangay. */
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

    private function audit(string $action, int $id, string $description): void
    {
        app(AuditLogService::class)->log($action, 'service_application', $id, null, $description);
    }
}
