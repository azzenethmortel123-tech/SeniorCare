<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\IncentiveBatches;
use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** OSCA Head > Financial Incentives > Application Batches: open, follow and close the bulk applications. */
class HeadIncentiveBatchController extends Controller
{
    public function index()
    {
        $ready = IncentiveBatches::ready();
        $all = $ready ? DB::table('incentive_application_batches')->orderByDesc('id')->get() : collect();
        [$open, $closed] = $all->partition(fn ($batch) => IncentiveBatches::isOpen($batch));
        $withCounts = function ($batch) {
            $batch->counts = IncentiveBatches::progress($batch)->total;
            $batch->stage = IncentiveBatches::stage($batch, $batch->counts);

            return $batch;
        };

        return view('admin.head.incentives.batches', [
            'ready' => $ready,
            'programs' => SeniorIncentives::programs(true),
            'allPrograms' => SeniorIncentives::programs(),
            'open' => $open->map($withCounts),
            'closed' => $closed->map($withCounts),
            'openByProgram' => $open->keyBy('program'),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(IncentiveBatches::ready(), 409, 'Run the migrations first.');
        $data = $request->validate([
            'program' => ['required', Rule::in(array_keys(SeniorIncentives::programs(true)))],
            'title' => 'required|string|max:150',
            'deadline' => 'required|date|after_or_equal:today',
            'brackets' => 'required|array|min:1',
            'brackets.*' => 'integer',
            'notes' => 'nullable|string|max:1000',
        ], ['brackets.required' => 'Choose at least one age bracket.']);
        if (!array_intersect(array_keys(IncentiveBatches::bracketChoices($data['program'])), array_map('intval', $data['brackets']))) {
            return back()->withInput()->withErrors(['brackets' => 'Choose at least one age bracket of this incentive.']);
        }

        $batch = IncentiveBatches::create($data);
        if (!$batch) {
            return back()->with('error', 'This incentive already has an open batch. Close it first, or change its deadline.');
        }
        $this->audit('incentive_batch_opened', $batch->id, "Opened \"{$batch->title}\" until {$batch->deadline}; {$batch->notified_count} senior(s) notified.");

        return redirect()->route('admin.head.incentive_batches.show', $batch->id)
            ->with('success', "Applications are open. {$batch->notified_count} eligible senior(s) were notified.");
    }

    public function show(int $batch)
    {
        $record = $this->batch($batch);
        $progress = IncentiveBatches::progress($record);
        $payouts = DB::table('incentive_payout_batches')
            ->whereIn('id', DB::table('service_applications')->where('application_batch_id', $batch)->whereNotNull('payout_batch_id')->select('payout_batch_id'))
            ->orderBy('payout_date')->get()
            ->each(function ($payout) {
                $inPayout = DB::table('service_applications')->where('payout_batch_id', $payout->id);
                $payout->release_id = \App\Services\IncentivePayouts::releaseId((int) $payout->id);
                $payout->total = (clone $inPayout)->count();
                $payout->claimed = $inPayout->where('step_status', SeniorIncentives::CLAIMED)->count();
            });

        return view('admin.head.incentives.batch', [
            'batch' => $record,
            'program' => SeniorIncentives::program($record->program),
            'isOpen' => IncentiveBatches::isOpen($record),
            'progress' => $progress,
            'stage' => IncentiveBatches::stage($record, $progress->total),
            'masterlist' => SeniorIncentives::listRows(['application_batch_id' => $batch]),
            'payouts' => $payouts,
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function deadline(Request $request, int $batch)
    {
        $record = $this->batch($batch);
        $data = $request->validate(['deadline' => 'required|date|after_or_equal:today']);
        if (!IncentiveBatches::moveDeadline($record, $data['deadline'])) {
            return back()->with('error', 'This batch is already closed. Open a new one instead.');
        }
        $this->audit('incentive_batch_deadline_changed', $batch, "Deadline changed from {$record->deadline} to {$data['deadline']}.");

        return back()->with('success', 'The new deadline is saved. Seniors who have not applied were notified.');
    }

    public function close(int $batch)
    {
        $record = $this->batch($batch);
        if (!IncentiveBatches::close($batch)) {
            return back()->with('error', 'This batch is already closed.');
        }
        $this->audit('incentive_batch_closed', $batch, "Closed \"{$record->title}\".");

        return back()->with('success', 'Closed. Applications already sent will continue.');
    }

    /** The masterlist goes to the agency: only complete and verified applications. */
    public function submit(int $batch)
    {
        $record = $this->batch($batch);
        $result = IncentiveBatches::submit($record);
        if (!$result) {
            return back()->with('error', 'The list can be submitted once the batch is closed and the Encoder has checked every application.');
        }
        [$submitted, $leftOut] = $result;
        $this->audit('incentive_batch_submitted', $batch, "Masterlist of \"{$record->title}\": {$submitted} senior(s) submitted, {$leftOut} incomplete left out.");

        return back()->with('success', "{$submitted} senior(s) are in the list. Print the masterlist and bring it to the agency.");
    }

    /** Approved after the agency's go signal: sets the bulk payout and tells the seniors, barangays and Federation. */
    public function payout(Request $request, int $batch)
    {
        $record = $this->batch($batch);
        $data = $request->validate([
            'go_signal' => 'accepted',
            'title' => 'required|string|max:150',
            'payout_date' => 'required|date|after_or_equal:tomorrow',
            'payout_time' => 'nullable|string|max:40',
            'venue' => 'required|string|max:255',
            'mode' => ['required', Rule::in(array_keys(SeniorIncentives::PAYOUT_MODES))],
            'barangay_id' => 'nullable|integer|exists:barangays,id',
            'notes' => 'nullable|string|max:1000',
        ], ['go_signal.accepted' => 'Confirm that the agency gave the go signal.']);

        $waiting = DB::table('service_applications')->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where('application_batch_id', $batch)->where('step_status', SeniorIncentives::ENDORSED)
            ->when($data['barangay_id'] ?? null, fn ($q, $barangayId) => $q->where('seniors.barangay_id', $barangayId));
        if (!$waiting->exists()) {
            return back()->withInput()->with('error', 'No submitted application of this batch is waiting for a payout there.');
        }
        if (empty($data['barangay_id']) && SeniorIncentives::withoutBarangay($record->program, $batch)) {
            return back()->withInput()->with('error', 'Every senior in the payout must have a barangay first, because the barangay gives it.');
        }
        [, $count] = SeniorIncentives::schedulePayout(['program' => $record->program, 'application_batch_id' => $batch] + $data);
        $this->audit('incentive_payout_approved', $batch, "Go signal received. Payout \"{$data['title']}\" on {$data['payout_date']}: {$count} senior(s).");

        return back()->with('success', "Approved. {$count} senior(s) were scheduled and notified.");
    }

    private function batch(int $id): object
    {
        abort_unless(IncentiveBatches::ready(), 404);
        $batch = DB::table('incentive_application_batches')->find($id);
        abort_unless($batch, 404);

        return $batch;
    }

    private function audit(string $action, int $id, string $description): void
    {
        app(AuditLogService::class)->log($action, 'incentive_application_batch', $id, null, $description);
    }
}
