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
        // Applications of a batch are submitted and paid on the batch page; these are the older ones without a batch.
        $noBatch = fn ($q) => \App\Services\IncentiveBatches::ready() ? $q->whereNull('application_batch_id') : $q;
        $verifiedCounts = collect(SeniorIncentives::programs())->map(fn ($rules) => DB::table('service_applications')
            ->where('service_slug', 'like', $rules['prefix'] . '%')->where('step_status', SeniorIncentives::VERIFIED)->tap($noBatch)->count());
        $endorsedCounts = collect(SeniorIncentives::programs())->map(fn ($rules) => DB::table('service_applications')
            ->where('service_slug', 'like', $rules['prefix'] . '%')->where('step_status', SeniorIncentives::ENDORSED)->tap($noBatch)->count());
        $quarter = SeniorIncentives::quarterLabel();

        return view('admin.head.reports.incentives', compact(
            'records', 'counts', 'barangays', 'outcomes', 'program', 'ready', 'batches', 'verifiedCounts', 'endorsedCounts', 'quarter'
        ));
    }

    /** A verified application found not qualified later; the Encoder handles the ones not yet verified. */
    public function reject(Request $request, int $application)
    {
        $data = $request->validate(['reason' => 'required|string|max:255']);
        if (!SeniorIncentives::reject($application, $data['reason'], [SeniorIncentives::VERIFIED, SeniorIncentives::ENDORSED])) {
            return back()->with('error', 'Only a verified or endorsed application can be rejected here. The Encoder checks the new ones.');
        }
        $this->audit('incentive_rejected', $application, 'Incentive application rejected: ' . $data['reason']);

        return back()->with('success', 'Rejected. The senior was told the reason and can apply again.');
    }

    public function endorse(Request $request)
    {
        // The Social Pension is submitted on its batch page, by slots.
        $data = $request->validate(['program' => ['required', Rule::in(array_diff(array_keys(SeniorIncentives::programs()), [\App\Services\SocialPension::PROGRAM]))]]);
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

        if (empty($data['barangay_id']) && SeniorIncentives::withoutBarangay($data['program'], null)) {
            return back()->withInput()->with('error', 'Every senior in the payout must have a barangay first, because the barangay gives it.');
        }
        [$batchId, $count, $stopped, $held] = SeniorIncentives::schedulePayout($data);
        if (!$batchId) {
            return back()->withInput()->with('error', 'No one can be scheduled: ' . ($stopped ? "{$stopped} senior(s) are deceased or no longer in Bansud and were removed. " : '')
                . ($held ? "{$held} senior(s) were reported by the barangay and are waiting for the Encoder." : 'no endorsed application matched it.'));
        }
        $this->audit('incentive_payout_scheduled', $batchId, "Payout \"{$data['title']}\" on {$data['payout_date']}: {$count} senior(s); {$stopped} stopped, {$held} held.");

        return redirect()
            ->route('admin.reports.incentives', ['program' => $data['program'], 'status' => 'scheduled'])
            ->with($count ? 'success' : 'error', $count
                ? "{$count} senior(s) scheduled and notified."
                : 'The payout was saved, but no endorsed application matched it.');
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

    /** Printable list: the masterlist of a batch or a quarter's list to the agency, or a payout with signature lines. */
    public function printList(Request $request)
    {
        abort_unless(SeniorIncentives::ready(), 409, 'Run the incentive payout SQL first.');
        $batch = $request->filled('batch')
            ? DB::table('incentive_payout_batches')->where('id', $request->integer('batch'))->first()
            : null;
        abort_if($request->filled('batch') && !$batch, 404);

        $applicationBatch = $request->filled('application_batch') && \App\Services\IncentiveBatches::ready()
            ? DB::table('incentive_application_batches')->find($request->integer('application_batch'))
            : null;
        abort_if($request->filled('application_batch') && !$applicationBatch, 404);

        $program = $batch->program ?? $applicationBatch->program ?? $request->input('program');
        abort_unless(isset(SeniorIncentives::programs()[$program]), 404);
        $period = match (true) {
            (bool) $batch => null,
            (bool) $applicationBatch => $applicationBatch->title,
            default => $request->input('period') ?: SeniorIncentives::quarterLabel(),
        };

        $rows = SeniorIncentives::listRows($applicationBatch
            ? ['application_batch_id' => $applicationBatch->id]
            : ['program' => $program, 'period' => $period, 'batch_id' => $batch->id ?? null]);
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

    private function audit(string $action, ?int $targetId, string $description): void
    {
        app(AuditLogService::class)->log($action, 'service_application', $targetId, null, $description);
    }
}
