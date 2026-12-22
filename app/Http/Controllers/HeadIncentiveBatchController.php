<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\IncentiveBatches;
use App\Services\IncentiveSeniorCheck;
use App\Services\SeniorIncentives;
use App\Services\SocialPension;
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
            $batch->applicants = IncentiveBatches::isOpen($batch) ? IncentiveBatches::applicants($batch) : collect();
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
            'slots' => ['nullable', Rule::requiredIf(SocialPension::is($request->input('program'))), 'integer', 'min:1', 'max:5000'],
            'notes' => 'nullable|string|max:1000',
        ], ['brackets.required' => 'Choose at least one age bracket.', 'slots.required' => 'Enter how many slots the DSWD gave.']);
        if (!array_intersect(array_keys(IncentiveBatches::bracketChoices($data['program'])), array_map('intval', $data['brackets']))) {
            return back()->withInput()->withErrors(['brackets' => 'Choose at least one age bracket of this incentive.']);
        }

        $batch = IncentiveBatches::create($data);
        if (!$batch) {
            return back()->with('error', 'This incentive already has an open batch. Close it first, or change its deadline.');
        }
        $this->audit('incentive_batch_opened', $batch->id, "Opened \"{$batch->title}\" until {$batch->deadline}; {$batch->notified_count} senior(s) notified.");

        return redirect()->route('admin.head.incentive_batches.show', $batch->id)
            ->with('success', "Applications are open. {$batch->notified_count} eligible senior(s) were notified."
                . ($batch->carried ? " {$batch->carried} from the waiting list are already included." : ''));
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

        $isPension = SocialPension::is($record->program);
        $stage = IncentiveBatches::stage($record, $progress->total);
        $ranking = $isPension ? SocialPension::ranking($batch) : collect();

        $masterlist = SeniorIncentives::listRows(['application_batch_id' => $batch]);

        return view('admin.head.incentives.batch', [
            'batch' => $record,
            'isPension' => $isPension,
            'ranking' => $ranking,
            'suggested' => $isPension ? SocialPension::suggested($record, $ranking) : [],
            'withAgency' => $isPension ? SocialPension::ranking($batch, SeniorIncentives::ENDORSED) : collect(),
            'program' => SeniorIncentives::program($record->program),
            'isOpen' => IncentiveBatches::isOpen($record),
            'progress' => $progress,
            'stage' => $stage,
            'masterlist' => $masterlist,
            'budget' => IncentiveBatches::budget($record, $masterlist),
            'applicants' => IncentiveBatches::applicants($record),
            // Deceased, moved away, archived or reported: shown before the agency answer and the payout.
            'problems' => IncentiveSeniorCheck::problems($masterlist->whereIn('step_status', [SeniorIncentives::VERIFIED, SeniorIncentives::ENDORSED])->pluck('senior_id')),
            'payouts' => $payouts,
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    /** The live applicants table reads this every 30 seconds. */
    public function applicants(int $batch)
    {
        return response()->json(['rows' => IncentiveBatches::applicants($this->batch($batch)), 'updated' => now()->format('g:i:s A')]);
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
    public function submit(Request $request, int $batch)
    {
        $record = $this->batch($batch);
        if (SocialPension::is($record->program)) {
            return $this->submitForSlots($request, $record);
        }
        $result = IncentiveBatches::submit($record);
        if (!$result) {
            return back()->with('error', 'The list can be submitted once the batch is closed and the Encoder has checked every application.');
        }
        [$submitted, $leftOut] = $result;
        $this->audit('incentive_batch_submitted', $batch, "Masterlist of \"{$record->title}\": {$submitted} senior(s) submitted, {$leftOut} incomplete left out.");

        return back()->with('success', "{$submitted} senior(s) are in the list. Print the masterlist and bring it to the agency.");
    }

    /** Social Pension: the Head chooses who fills the slots. The ranking only suggests; another choice needs a reason. */
    private function submitForSlots(Request $request, object $record)
    {
        $data = $request->validate([
            'applications' => 'required|array|min:1',
            'applications.*' => 'integer',
            'reason' => 'nullable|string|max:500',
        ], ['applications.required' => 'Choose at least one senior.']);
        $ranking = SocialPension::ranking((int) $record->id);
        $chosen = $ranking->whereNull('problem')->whereIn('application_id', array_map('intval', $data['applications']))->pluck('application_id')->map(fn ($id) => (int) $id);
        if ($chosen->count() !== count(array_unique($data['applications']))) {
            return back()->withErrors(['applications' => 'The list changed. Check the choices again.']);
        }
        if ($record->slots && $chosen->count() > $record->slots) {
            return back()->withErrors(['applications' => "Only {$record->slots} slot(s) are available. You chose {$chosen->count()}."]);
        }
        $suggested = collect(SocialPension::suggested($record, $ranking));
        $changed = $chosen->diff($suggested)->isNotEmpty() || $suggested->diff($chosen)->isNotEmpty();
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($changed && $reason === '') {
            return back()->withErrors(['reason' => 'You changed the suggested list. Enter the reason.']);
        }

        $result = IncentiveBatches::submit($record, $chosen->all());
        if (!$result) {
            return back()->with('error', 'The list can be submitted once the batch is closed and the Encoder has checked every application.');
        }
        [$submitted, $leftOut] = $result;
        $waiting = $ranking->count() - $submitted;
        $names = $ranking->whereIn('application_id', $chosen)->map(fn ($row) => "#{$row->rank} {$row->full_name} ({$row->points})")->implode('; ');
        $this->audit('social_pension_list_submitted', (int) $record->id, "\"{$record->title}\": {$submitted} submitted to the DSWD, {$waiting} on the waiting list, {$leftOut} incomplete left out. "
            . ($changed ? "Changed from the suggested ranking: {$reason}. " : 'Followed the ranking. ') . $names);

        return back()->with('success', "{$submitted} senior(s) are in the list to the DSWD. {$waiting} stay on the waiting list.");
    }

    /** The DSWD's answer on a submitted Social Pension list. */
    public function approve(Request $request, int $batch)
    {
        $record = $this->batch($batch);
        abort_unless(SocialPension::is($record->program), 404);
        $data = $request->validate([
            'go_signal' => 'accepted',
            'approved' => 'nullable|array',
            'approved.*' => 'integer',
        ], ['go_signal.accepted' => 'Confirm that this is the official answer of the DSWD.']);
        [$approved, $back] = SocialPension::approve($record, array_map('intval', $data['approved'] ?? []));
        if (!$approved && !$back) {
            return back()->with('error', 'No submitted application of this batch is waiting for the DSWD.');
        }
        $this->audit('social_pension_approved', $batch, "DSWD answer for \"{$record->title}\": {$approved} approved, {$back} back to the waiting list.");

        return back()->with('success', ($approved ? "{$approved} senior(s) are now social pensioners. Include them in the next pension roster." : 'No one was approved this time.') . ($back ? " {$back} went back to the waiting list." : ''));
    }

    /** The agency's answer on the submitted masterlist (age incentives): who was approved, and why the others were not. */
    public function agencyAnswer(Request $request, int $batch)
    {
        $record = $this->batch($batch);
        abort_if(SocialPension::is($record->program) || !SeniorIncentives::tracksAgency(), 404);
        $data = $request->validate([
            'answer_confirmed' => 'accepted',
            'approved' => 'nullable|array',
            'approved.*' => 'integer',
            'reason' => 'nullable|string|max:300',
        ], ['answer_confirmed.accepted' => 'Confirm that this is the official answer of the agency.']);
        $approvedIds = array_map('intval', $data['approved'] ?? []);
        $waiting = DB::table('service_applications')->where('application_batch_id', $batch)
            ->where('step_status', SeniorIncentives::ENDORSED)->whereNull('agency_approved_at')->pluck('id')->map(fn ($id) => (int) $id);
        if ($waiting->isEmpty()) {
            return back()->with('error', 'No submitted application of this batch is waiting for the agency.');
        }
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($waiting->diff($approvedIds)->isNotEmpty() && $reason === '') {
            return back()->withInput()->withErrors(['reason' => 'Some seniors were not ticked. Enter the reason the agency gave.']);
        }

        [$approved, $notApproved] = SeniorIncentives::recordAgencyAnswer($record, $approvedIds, $reason);
        $this->audit('incentive_agency_answer', $batch, "Agency answer for \"{$record->title}\": {$approved} approved, {$notApproved} not approved"
            . ($notApproved ? " ({$reason})." : '.'));

        return back()->with('success', "{$approved} senior(s) approved." . ($notApproved ? " {$notApproved} not approved were notified with the reason." : '')
            . ($approved ? ' You can now set the payout.' : ''));
    }

    /** After the agency approved: sets the bulk payout and tells the seniors, barangays and Federation. */
    public function payout(Request $request, int $batch)
    {
        $record = $this->batch($batch);
        abort_if(SocialPension::is($record->program), 404); // paid through the pension roster
        $data = $request->validate([
            'go_signal' => 'accepted',
            'title' => 'required|string|max:150',
            'payout_date' => 'required|date|after_or_equal:tomorrow',
            'payout_time' => 'nullable|string|max:40',
            'venue' => 'required|string|max:255',
            'mode' => ['required', Rule::in(array_keys(SeniorIncentives::PAYOUT_MODES))],
            'barangay_id' => 'nullable|integer|exists:barangays,id',
            'notes' => 'nullable|string|max:1000',
        ], ['go_signal.accepted' => 'Confirm that you give the go signal for this payout.']);

        $waiting = DB::table('service_applications')->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where('application_batch_id', $batch)->where('step_status', SeniorIncentives::ENDORSED)
            ->when(SeniorIncentives::tracksAgency(), fn ($q) => $q->whereNotNull('agency_approved_at'))
            ->when($data['barangay_id'] ?? null, fn ($q, $barangayId) => $q->where('seniors.barangay_id', $barangayId));
        if (!$waiting->exists()) {
            return back()->withInput()->with('error', 'No senior approved by the agency is waiting for a payout there.');
        }
        if (empty($data['barangay_id']) && SeniorIncentives::withoutBarangay($record->program, $batch)) {
            return back()->withInput()->with('error', 'Every senior in the payout must have a barangay first, because the barangay gives it.');
        }
        [, $count, $stopped, $held] = SeniorIncentives::schedulePayout(['program' => $record->program, 'application_batch_id' => $batch] + $data);
        $this->audit('incentive_payout_approved', $batch, "Go signal given by the OSCA Head. Payout \"{$data['title']}\" on {$data['payout_date']}: {$count} senior(s)"
            . ($stopped ? ", {$stopped} removed (deceased or no longer in Bansud)" : '') . ($held ? ", {$held} held (reported by the barangay)" : '') . '.');
        $notes = ($stopped ? " {$stopped} senior(s) were removed because they are deceased or no longer in Bansud." : '')
            . ($held ? " {$held} senior(s) were not included: the barangay reported them and the Encoder has not confirmed it yet." : '');
        if (!$count) {
            return back()->withInput()->with('error', 'No one was scheduled.' . $notes);
        }

        return back()->with('success', "{$count} senior(s) were scheduled and notified." . $notes);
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
