<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use App\Services\IncentiveBatches;
use App\Services\RequirementDocuments;
use App\Services\SeniorIncentives;
use App\Services\ServiceApplicationSubmission;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Who has applied in the incentive batches. The Barangay sees its own seniors, so it can help them
 * prepare the requirements; the Federation only sees the counts of every barangay.
 */
class IncentiveProgressController extends Controller
{
    private const TABS = ['waiting', 'returned', 'applied'];

    public function barangay(Request $request)
    {
        [$barangayId, $barangayName] = $this->barangayOfAdmin();
        $all = SeniorIncentives::report(['barangay_id' => $barangayId, 'search' => $request->input('search')]);
        $groups = [
            // Only those who can apply now: a batch is open for their bracket.
            'waiting' => $all->whereNull('step_status')->filter(fn ($row) => IncentiveBatches::accepts($row->program, $row->milestone))->values(),
            'returned' => $all->where('bucket', 'returned')->values(),
            'applied' => $all->whereNotNull('step_status')->values(),
        ];
        $tab = in_array($request->input('status'), self::TABS, true) ? $request->input('status') : 'waiting';

        return view('barangay.incentives', [
            'barangayName' => $barangayName,
            'batches' => IncentiveBatches::open()->map(function ($batch) use ($barangayId) {
                $batch = clone $batch;
                $batch->counts = IncentiveBatches::progress($batch, $barangayId)->total;
                $batch->reminded = Cache::has($this->reminderKey($batch->id, $barangayId));

                return $batch;
            }),
            // Social Pension is open, but these seniors cannot apply until the four questions are answered.
            'notAsked' => IncentiveBatches::openFor(\App\Services\SocialPension::PROGRAM) ? \App\Services\SocialPension::notAsked($barangayId) : 0,
            'tab' => $tab,
            'records' => $groups[$tab],
            'counts' => array_map(fn ($rows) => $rows->count(), $groups),
        ]);
    }

    /** Sends one reminder a day to the barangay's seniors who have not applied in an open batch. */
    public function remind(int $batch)
    {
        [$barangayId, $barangayName] = $this->barangayOfAdmin();
        $record = IncentiveBatches::open()->firstWhere('id', $batch);
        if (!$record) {
            return back()->with('error', 'This batch is already closed.');
        }
        $seniors = IncentiveBatches::notYetApplied($record, $barangayId);
        if ($seniors->isEmpty()) {
            return back()->with('error', 'All your eligible seniors have already applied.');
        }
        if (!Cache::add($this->reminderKey($batch, $barangayId), true, now()->endOfDay())) {
            return back()->with('error', 'A reminder was already sent today. You can send another tomorrow.');
        }

        $label = SeniorIncentives::program($record->program)['label'];
        $deadline = Carbon::parse($record->deadline)->format('M d, Y');
        Notification::notifySeniors($seniors->pluck('id'), 'status_update', "Paalala: {$label}",
            "Hindi ka pa nakakapag-apply. Hanggang {$deadline} na lang ang pagpasa ng requirements. Kung kailangan mo ng tulong, pumunta sa iyong barangay.",
            route('senior.incentives'), email: true);
        app(AuditLogService::class)->log('incentive_reminder_sent', 'incentive_application_batch', $batch, $record->title,
            "{$seniors->count()} senior(s) of {$barangayName} reminded to apply.");

        return back()->with('success', "Reminder sent to {$seniors->count()} senior(s).");
    }

    /** The requirements of one open incentive, for the barangay to send for its senior. */
    public function applyForm(int $senior, string $program)
    {
        [, $barangayName] = $this->barangayOfAdmin();
        [$record, $slug, $service] = $this->openFor($senior, $program);
        if (!$service) {
            return redirect()->route('barangay.incentives')->with('error', 'This senior cannot apply for that incentive now. It may be closed, or already applied for.');
        }

        return view('barangay.incentive_apply', [
            'barangayName' => $barangayName,
            'senior' => $record,
            'program' => $program,
            'service' => $service,
            'batch' => IncentiveBatches::openFor($program),
            'slots' => RequirementDocuments::plan($service['requirements'], $senior, null, $service['requirement_rows'])['slots'],
        ]);
    }

    public function apply(Request $request, int $senior, string $program)
    {
        [, $barangayName] = $this->barangayOfAdmin();
        [$record, $slug, $service] = $this->openFor($senior, $program);
        $request->validate([
            'consent' => 'accepted',
            'requirement_files' => 'nullable|array',
            'requirement_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'requirement_backs.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'requirement_second.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'requirement_second_backs.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'consent.accepted' => 'Confirm that the senior agreed.',
            '*.*.mimes' => 'Only PDF, JPG or PNG files are accepted.',
            '*.*.max' => 'Each file must be 10 MB or smaller.',
        ]);
        $sent = $service ? ServiceApplicationSubmission::submit($request, $senior, $slug, $service, "Barangay {$barangayName}") : null;
        if (!$sent) {
            return redirect()->route('barangay.incentives')->with('error', 'Not sent. The incentive is closed, or this senior has already applied.');
        }

        return redirect()->route('barangay.incentives', ['status' => 'applied'])
            ->with('success', "Sent for {$record->first_name} {$record->last_name}. Tracking number: {$sent->tracking_no}.{$sent->bring_originals}");
    }

    /** The corrected or missing document of a returned application. */
    public function upload(Request $request, int $application)
    {
        [$barangayId, $barangayName] = $this->barangayOfAdmin();
        $record = DB::table('service_applications')->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where('service_applications.id', $application)->where('seniors.barangay_id', $barangayId)
            ->first(['service_applications.*']);
        abort_unless($record && SeniorIncentives::isIncentive($record->service_slug), 404);
        if (!ServiceApplicationSubmission::isWaitingForFiles($record)) {
            return back()->with('error', 'This application is not waiting for a document.');
        }
        ServiceApplicationSubmission::addRequestedFiles($request, $record, $barangayName);
        app(AuditLogService::class)->log('incentive_document_uploaded', 'service_application', $application, null, "Barangay {$barangayName} uploaded the corrected document.");

        return back()->with('success', 'Sent. The Encoder will check it again.');
    }

    /** @return array{0: object, 1: ?string, 2: ?array} senior of this barangay, slug and service when it can be applied for now */
    private function openFor(int $seniorId, string $program): array
    {
        [$barangayId] = $this->barangayOfAdmin();
        $senior = DB::table('seniors')->where('id', $seniorId)->where('barangay_id', $barangayId)->first();
        abort_unless($senior, 404);
        $milestone = IncentiveBatches::openFor($program) ? (SeniorIncentives::openClaimable($senior)[$program] ?? null) : null;
        $slug = $milestone ? SeniorIncentives::slug($program, $milestone) : null;

        return [$senior, $slug, $slug ? SeniorIncentives::service($slug) : null];
    }

    /** View only. Opens on the newest batch that is still accepting applications. */
    public function federation(Request $request)
    {
        $batches = IncentiveBatches::ready() ? DB::table('incentive_application_batches')->orderByDesc('id')->get() : collect();
        $batch = $batches->firstWhere('id', $request->integer('batch'))
            ?? $batches->first(fn ($row) => IncentiveBatches::isOpen($row))
            ?? $batches->first();

        return view('admin.federation.incentives', [
            'batches' => $batches,
            'batch' => $batch,
            'isOpen' => $batch && IncentiveBatches::isOpen($batch),
            'progress' => $batch ? IncentiveBatches::progress($batch) : null,
        ]);
    }

    /** @return array{0: int, 1: string} */
    private function barangayOfAdmin(): array
    {
        $barangay = DB::table('barangay_admin_accounts')
            ->join('barangays', 'barangays.id', '=', 'barangay_admin_accounts.barangay_id')
            ->where('barangay_admin_accounts.id', session('admin_id'))
            ->where('barangay_admin_accounts.role', 'barangay_admin')
            ->where('barangay_admin_accounts.status', 'Active')
            ->whereNull('barangay_admin_accounts.archived_at')
            ->first(['barangays.id', 'barangays.name']);
        abort_unless($barangay, 403, 'This account is not linked to a Barangay.');

        return [(int) $barangay->id, $barangay->name];
    }

    private function reminderKey(int $batchId, int $barangayId): string
    {
        return "incentive-reminder:{$batchId}:{$barangayId}";
    }
}
