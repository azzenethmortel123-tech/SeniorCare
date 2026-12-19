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
        $applied = $ready
            ? DB::table('service_applications')->whereNotNull('application_batch_id')->groupBy('application_batch_id')
                ->selectRaw('application_batch_id, COUNT(*) as total')->pluck('total', 'application_batch_id')
            : collect();

        return view('admin.head.incentives.batches', [
            'ready' => $ready,
            'programs' => SeniorIncentives::programs(true),
            'allPrograms' => SeniorIncentives::programs(),
            'open' => $open->map(function ($batch) {
                $batch->counts = IncentiveBatches::progress($batch)->total;

                return $batch;
            }),
            'closed' => $closed,
            'applied' => $applied,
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

        return view('admin.head.incentives.batch', [
            'batch' => $record,
            'program' => SeniorIncentives::program($record->program),
            'isOpen' => IncentiveBatches::isOpen($record),
            'progress' => IncentiveBatches::progress($record),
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
