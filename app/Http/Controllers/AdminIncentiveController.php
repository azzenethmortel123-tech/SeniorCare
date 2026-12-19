<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminIncentiveController extends Controller
{
    public function index(Request $request)
    {
        $program = isset(SeniorIncentives::programs()[$request->input('program')]) ? $request->input('program') : null;
        $all = SeniorIncentives::report([
            'program' => $program,
            'barangay_id' => $request->input('barangay'),
            'search' => $request->input('search'),
            'mobility' => $request->input('mobility'),
        ]);
        $counts = $all->countBy('bucket');
        $counts['ending_soon'] = $all->where('ending_soon', true)->count();
        $status = $request->input('status');
        $records = match (true) {
            $status === 'ending_soon' => $all->where('ending_soon', true)->values(),
            filled($status) => $all->where('bucket', $status)->values(),
            default => $all,
        };
        $barangays = DB::table('barangays')->orderBy('name')->get();
        $outcomes = SeniorIncentives::outcomes();
        $ready = SeniorIncentives::ready();
        $batches = $ready
            ? DB::table('incentive_payout_batches')
                ->when($program, fn ($q) => $q->where('program', $program))
                ->orderByDesc('payout_date')->limit(8)->get()
                ->map(function ($batch) {
                    $batch->count = DB::table('service_applications')->where('payout_batch_id', $batch->id)->count();
                    $batch->claimed = DB::table('service_applications')->where('payout_batch_id', $batch->id)->where('step_status', SeniorIncentives::CLAIMED)->count();

                    return $batch;
                })
            : collect();
        $verifiedCounts = collect(SeniorIncentives::programs())->map(fn ($rules) => DB::table('service_applications')
            ->where('service_slug', 'like', $rules['prefix'] . '%')->where('step_status', SeniorIncentives::VERIFIED)->count());
        $endorsedCounts = collect(SeniorIncentives::programs())->map(fn ($rules) => DB::table('service_applications')
            ->where('service_slug', 'like', $rules['prefix'] . '%')->where('step_status', SeniorIncentives::ENDORSED)->count());
        $quarter = SeniorIncentives::quarterLabel();

        return view('admin.head.reports.incentives', compact(
            'records', 'counts', 'barangays', 'outcomes', 'program', 'ready', 'batches', 'verifiedCounts', 'endorsedCounts', 'quarter'
        ));
    }

    public function verify(int $application)
    {
        if (!SeniorIncentives::verify($application)) {
            return back()->with('error', 'Only a pending incentive application can be verified.');
        }
        $this->audit('incentive_verified', $application, 'Incentive requirements verified.');

        return back()->with('success', 'Verified. It will be in the next list to the agency.');
    }

    public function returnToSenior(Request $request, int $application)
    {
        $data = $request->validate(['reason' => 'required|string|max:500'], ['reason.required' => 'Tell the senior what to correct or add.']);
        if (!SeniorIncentives::returnToSenior($application, $data['reason'])) {
            return back()->with('error', 'Only an application not yet verified can be returned.');
        }
        $this->audit('incentive_returned', $application, 'Returned for correction: ' . $data['reason']);

        return back()->with('success', 'Returned. The senior was notified and can upload the corrected file.');
    }

    public function reject(Request $request, int $application)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        if (!SeniorIncentives::reject($application, $data['reason'])) {
            return back()->with('error', 'This application can no longer be rejected.');
        }
        $this->audit('incentive_rejected', $application, 'Incentive application rejected: ' . $data['reason']);

        return back()->with('success', 'Rejected. The senior was told the reason and can apply again.');
    }

    public function endorse(Request $request)
    {
        $data = $request->validate(['program' => ['required', Rule::in(array_keys(SeniorIncentives::programs()))]]);
        abort_unless(SeniorIncentives::ready(), 409, 'Run the incentive payout SQL first.');

        $count = SeniorIncentives::endorse($data['program']);
        $this->audit('incentive_endorsed', null, "{$count} {$data['program']} incentive application(s) endorsed for " . SeniorIncentives::quarterLabel() . '.');

        return redirect()
            ->route('admin.reports.incentives', ['program' => $data['program'], 'status' => 'endorsed'])
            ->with('success', "{$count} application(s) added to the " . SeniorIncentives::quarterLabel() . ' list. Print it from "Lists to submit".');
    }

    public function schedule(Request $request)
    {
        abort_unless(SeniorIncentives::ready(), 409, 'Run the incentive payout SQL first.');
        $data = $request->validate([
            'program' => ['required', Rule::in(array_keys(SeniorIncentives::programs()))],
            'title' => 'required|string|max:150',
            'payout_date' => 'required|date|after_or_equal:tomorrow',
            'payout_time' => 'nullable|string|max:40',
            'venue' => 'required|string|max:255',
            'mode' => ['required', Rule::in(array_keys(SeniorIncentives::PAYOUT_MODES))],
            'barangay_id' => 'nullable|integer|exists:barangays,id',
            'notes' => 'nullable|string|max:1000',
        ]);

        [$batchId, $count] = SeniorIncentives::schedulePayout($data);
        $this->audit('incentive_payout_scheduled', $batchId, "Payout \"{$data['title']}\" on {$data['payout_date']}: {$count} senior(s).");

        return redirect()
            ->route('admin.reports.incentives', ['program' => $data['program'], 'status' => 'scheduled'])
            ->with($count ? 'success' : 'error', $count
                ? "{$count} senior(s) scheduled and notified."
                : 'The payout was saved, but no endorsed application matched it.');
    }

    public function recordClaim(Request $request, int $application)
    {
        $data = $this->claimData($request);
        if (!SeniorIncentives::recordClaim($application, 'OSCA Office', $data['claimed_by'], $data['representative_name'] ?? null, $data['representative_relation'] ?? null)) {
            return back()->with('error', 'Only a scheduled incentive can be recorded as received.');
        }
        $this->audit('incentive_claim_confirmed', $application, 'Incentive recorded as received by the ' . $data['claimed_by'] . '.');

        return back()->with('success', 'Recorded as received.');
    }

    public function recordPastClaim(Request $request, int $senior)
    {
        $data = $request->validate(['program' => ['required', Rule::in(array_keys(SeniorIncentives::programs()))]]);
        $record = DB::table('seniors')->where('id', $senior)->first();
        $milestone = SeniorIncentives::claimableIn($data['program'], $record);
        if (!$milestone) {
            return back()->with('error', 'This senior has no incentive left to record.');
        }

        $applicationId = SeniorIncentives::recordPastClaim($record, $data['program'], $milestone);
        $this->audit('incentive_past_claim_recorded', $applicationId, "{$data['program']} incentive (age {$milestone}) recorded as already claimed.");

        return back()->with('success', 'Recorded as already claimed.');
    }

    /** Printable list: a quarter's endorsement to the agency, or a payout batch with signature lines. */
    public function printList(Request $request)
    {
        abort_unless(SeniorIncentives::ready(), 409, 'Run the incentive payout SQL first.');
        $batch = $request->filled('batch')
            ? DB::table('incentive_payout_batches')->where('id', $request->integer('batch'))->first()
            : null;
        abort_if($request->filled('batch') && !$batch, 404);

        $program = $batch->program ?? $request->input('program');
        abort_unless(isset(SeniorIncentives::programs()[$program]), 404);
        $period = $batch ? null : ($request->input('period') ?: SeniorIncentives::quarterLabel());

        $rows = SeniorIncentives::listRows(['program' => $program, 'period' => $period, 'batch_id' => $batch->id ?? null]);
        $rules = SeniorIncentives::program($program);
        $signatory = DB::table('osca_members')
            ->where('group_key', 'office_leader')
            ->where('position', 'like', '%OSCA Head%')
            ->whereNull('archived_at')
            ->first(['member_name', 'position']);

        return view('admin.head.reports.incentive_list', compact('rows', 'rules', 'batch', 'period', 'signatory'));
    }

    public function file(Request $request, int $application)
    {
        $record = DB::table('service_applications')->where('id', $application)->first();
        abort_unless($record && SeniorIncentives::isIncentive($record->service_slug), 404);

        return app(FederationPresidentController::class)->downloadServiceApplicationDocument($request, $application);
    }

    private function claimData(Request $request): array
    {
        return $request->validate([
            'claimed_by' => 'required|in:senior,representative',
            'representative_name' => 'required_if:claimed_by,representative|nullable|string|max:150',
            'representative_relation' => 'nullable|string|max:80',
        ], [
            'representative_name.required_if' => 'Enter the name of the representative.',
        ]);
    }

    private function audit(string $action, ?int $targetId, string $description): void
    {
        app(AuditLogService::class)->log($action, 'service_application', $targetId, null, $description);
    }
}
