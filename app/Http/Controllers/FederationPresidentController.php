<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\SeniorArchiveRequest;
use App\Mail\ServiceApplicationUpdateMail;
use App\Services\AuditLogService;
use App\Services\SeniorIncentives;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class FederationPresidentController extends Controller
{
    public const BROADCAST_PURPOSES = [
        'meeting' => 'Meeting',
        'event' => 'Event / Activity',
        'payout' => 'Payout / Distribution',
        'deadline' => 'Report or requirements deadline',
        'reminder' => 'Reminder',
        'advisory' => 'Advisory',
        'other' => 'Other',
    ];

    /** Purposes that always happen on a date, so the date is required. */
    public const SCHEDULED_BROADCAST_PURPOSES = ['meeting', 'event', 'payout', 'deadline'];

    private const APP_STAGES = ['Pending', 'Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup', 'Claimed', 'Rejected'];

    public function dashboard()
    {
        $summary = [
            'barangays' => DB::table('barangays')->count(),
            'incoming_reports' => SeniorArchiveRequest::whereNull('federation_forwarded_at')->count(),
            'forwarded_reports' => SeniorArchiveRequest::whereNotNull('federation_forwarded_at')->count(),
            'pending_id_handoffs' => DB::table('senior_id_handoffs')
                ->whereNotNull('federation_notified_at')
                ->whereNull('id_ready_at')
                ->count(),
            'published_announcements' => DB::table('announcements')
                ->where('approval_status', 'approved')
                ->where('archived', 0)
                ->count(),
        ];
        $recentRegistrationActivities = DB::table('senior_status_logs')
            ->join('seniors', 'senior_status_logs.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereIn('senior_status_logs.new_status', ['Approved', 'Rejected'])
            ->select(
                'senior_status_logs.new_status',
                'senior_status_logs.reason',
                'senior_status_logs.created_at',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name'
            )
            ->orderByDesc('senior_status_logs.created_at')
            ->limit(10)
            ->get();

        return view('admin.federation.dashboard', compact('summary', 'recentRegistrationActivities'));
    }

    /**
     * Releases the Federation hands out, by type (Social Pension or Allowance), each split by barangay
     * and, inside a barangay, by claim category (Claimed, Not yet claimed, No show).
     */
    public function pensionReleases()
    {
        $type = request('type') === 'allowance' ? 'allowance' : 'pension';
        $releases = DB::table('allowance_releases')
            ->when($type === 'pension',
                fn ($q) => $q->where('release_type', 'pension'),
                fn ($q) => $q->where(fn ($w) => $w->whereNull('release_type')->orWhere('release_type', '!=', 'pension')))
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->orderByDesc('date_released')
            ->orderByDesc('id')
            ->get();

        $beneficiariesByRelease = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereIn('allowances.allowance_release_id', $releases->pluck('id'))
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get([
                'allowances.allowance_release_id',
                'allowances.id as allowance_id',
                'allowances.amount',
                'allowances.status',
                'seniors.osca_id_no',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name',
            ])
            ->groupBy('allowance_release_id')
            ->map(fn ($recipients) => $recipients->groupBy(fn ($recipient) => $recipient->barangay_name ?: 'Unassigned'));

        $counts = [
            'pension' => DB::table('allowance_releases')->where('release_type', 'pension')->where('approval_status', 'approved')->where('archived', 0)->count(),
            'allowance' => DB::table('allowance_releases')->where(fn ($w) => $w->whereNull('release_type')->orWhere('release_type', '!=', 'pension'))->where('approval_status', 'approved')->where('archived', 0)->count(),
        ];

        return view('admin.federation.pension_releases', compact('releases', 'beneficiariesByRelease', 'type', 'counts'));
    }

    /** Claim category of a beneficiary, for the Federation's per-barangay lists. */
    public static function claimCategory(?string $status): string
    {
        return match ((string) $status) {
            'Claimed' => 'Claimed',
            'No Show' => 'No show',
            default => 'Not yet claimed',
        };
    }

    public function distributePensionRelease(int $releaseId)
    {
        DB::transaction(function () use ($releaseId) {
            $release = DB::table('allowance_releases')
                ->where('id', $releaseId)
                ->where('release_type', 'pension')
                ->where('approval_status', 'approved')
                ->where('archived', 0)
                ->lockForUpdate()
                ->first();
            abort_if(!$release, 404);
            abort_if($release->federation_distributed_at, 409, 'This pension release was already distributed.');

            $hasUnassignedBeneficiary = DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->where('allowances.allowance_release_id', $releaseId)
                ->whereNull('seniors.barangay_id')
                ->exists();
            abort_if($hasUnassignedBeneficiary, 409, 'Every pension beneficiary must have a Barangay assignment before distribution.');

            $barangays = DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->where('allowances.allowance_release_id', $releaseId)
                ->groupBy('seniors.barangay_id')
                ->orderBy('seniors.barangay_id')
                ->get(['seniors.barangay_id', DB::raw('COUNT(allowances.id) as recipient_count')]);
            abort_if($barangays->isEmpty(), 409, 'This pension release has no beneficiary lists to distribute.');

            foreach ($barangays as $barangay) {
                Notification::notifyBarangayAdmins(
                    (int) $barangay->barangay_id,
                    'pension_release',
                    'Social Pension list ready for distribution',
                    "{$release->title}: {$barangay->recipient_count} beneficiary record(s) are available for the scheduled payout on {$release->date_released}.",
                    route('barangay.allowances', ['release_id' => $releaseId])
                );
            }

            DB::table('allowance_releases')
                ->where('id', $releaseId)
                ->whereNull('federation_distributed_at')
                ->update([
                    'federation_distributed_by' => session('admin_id'),
                    'federation_distributed_at' => now(),
                    'updated_at' => now(),
                ]);

            app(AuditLogService::class)->log(
                'pension_release_distributed_to_barangays',
                'allowance_release',
                $releaseId,
                $release->title,
                'Federation distributed the official pension recipient lists to the affected Barangay Admins.'
            );
        });

        return redirect()
            ->route('admin.federation.pension_releases')
            ->with('success', 'The pension lists were sent to the affected Barangay Admins.');
    }

    /** Service Applications: every service by category with its counts (same layout as the OSCA Head). */
    public function serviceApplicationsIndex(Request $request)
    {
        // Older links (dashboard, to-do list, notifications) filtered this page by step or outcome.
        if ($request->hasAny(['stage', 'outcome', 'search', 'barangay', 'originals'])) {
            $stage = $request->input('outcome') ?: $request->input('stage');
            $step = in_array($request->input('stage'), \App\Services\ServiceApplicationBoard::STEPS, true) ? $request->input('stage') : null;

            return redirect()->route($this->serviceRoutePrefix() . '.service', array_filter([
                'service' => 'all',
                'stage' => \App\Services\ServiceApplicationBoard::stageFromLegacy($stage),
                'step' => $step,
                'search' => $request->input('search'),
                'barangay' => $request->input('barangay'),
                'originals' => $request->input('originals'),
            ]));
        }

        $rows = \App\Services\ServiceApplicationBoard::serviceRows(
            fn ($key) => route($this->serviceRoutePrefix() . '.service', $key),
            null,
            false
        );
        if ($this->handlesOscaOffice()) {
            $rows = array_values(array_filter($rows, fn ($row) => \App\Services\ApplicationRouting::isOscaOffice($row['key'])));
        } else {
            $rows = array_map(fn ($row) => $row + ['note' => \App\Services\ApplicationRouting::isOscaOffice($row['key']) ? 'Encoder processes · view only' : null], $rows);
        }

        return view('admin.federation.service_applications.index', $this->serviceViewData() + [
            'mode' => 'list',
            'rows' => $rows,
            'categories' => \App\Services\ServiceApplicationBoard::categories($rows),
            'totals' => \App\Services\ServiceApplicationBoard::stageCounts($this->scopeServiceBoard(\App\Services\ServiceApplicationBoard::base(null, false))),
        ]);
    }

    /** Applicants of one service ("all" = every service) with the filters and the bulk next step. */
    public function serviceApplicationsFor(Request $request, string $service)
    {
        $board = \App\Services\ServiceApplicationBoard::class;
        $info = $board::describe($service);
        abort_if($service !== 'all' && (!$info || $info['incentive']), 404);
        abort_if($service !== 'all' && $this->handlesOscaOffice() && !\App\Services\ApplicationRouting::isOscaOffice($service), 404);

        [$applications, $stage, $step] = $board::applicants($request, $service, null, false, 20,
            $this->handlesOscaOffice() ? fn ($q) => $this->scopeServiceBoard($q) : null);

        return view('admin.federation.service_applications.index', $this->serviceViewData() + [
            'mode' => 'applicants',
            'serviceKey' => $service,
            'service' => $info,
            'applications' => $applications,
            'totals' => $board::stageCounts($this->scopeServiceBoard($board::forService($board::base(null, false), $service))),
            'stage' => $stage,
            'step' => $step,
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function serviceApplicationShow(int $id)
    {
        $application = DB::table('service_applications')
            ->join('seniors', 'service_applications.senior_id', '=', 'seniors.id')
            ->select('service_applications.*', 'seniors.first_name', 'seniors.last_name', 'seniors.phone', 'seniors.email')
            ->where('service_applications.id', $id)
            ->first();

        abort_if(!$application, 404);
        $this->guardViewing($application);

        $service = SeniorIncentives::service($application->service_slug) ?? \App\Services\ServiceCatalog::find($application->service_slug) ?? [];
        $requirements = $service['requirements'] ?? [];
        $office = $service['office'] ?? null;
        $statusHistory = DB::table('service_application_status_logs')
            ->where('application_id', $application->id)
            ->orderByDesc('created_at')
            ->get();
        $uploadedRequirementFiles = $this->parseRequirementFiles(
            $application->requirement_file_path,
            $application->requirement_file_name
        );
        $isMayorService = str_starts_with((string) $application->service_slug, 'provincial_incentive_');
        $canAct = $this->canHandleApplication($application);
        $isOscaOffice = \App\Services\ApplicationRouting::isOscaOffice($application->service_slug);

        return view('admin.federation.service_applications.show', compact(
            'application',
            'requirements',
            'office',
            'statusHistory',
            'isMayorService',
            'uploadedRequirementFiles',
            'canAct',
            'isOscaOffice'
        ) + $this->serviceViewData());
    }

    /*
     * Who works on which application. Services of the OSCA Office itself do not pass through the
     * Federation: the Encoder processes them (EncoderServiceApplicationController) and the Federation
     * only views them. Every other regular service stays with the Federation.
     */

    /** True for the Encoder's copy of these pages. */
    protected function handlesOscaOffice(): bool
    {
        return false;
    }

    protected function serviceRoutePrefix(): string
    {
        return 'admin.federation.service_applications';
    }

    /** What the shared Service Applications views need to know about this role. */
    protected function serviceViewData(): array
    {
        return [
            'rp' => $this->serviceRoutePrefix(),
            'layout' => 'admin.federation.layout',
            'handlesOscaOffice' => $this->handlesOscaOffice(),
            'canAct' => fn (object $application) => $this->canHandleApplication($application),
        ];
    }

    /** The Encoder's lists only hold OSCA-office services; the Federation sees every service. */
    protected function scopeServiceBoard($query)
    {
        return $this->handlesOscaOffice() ? \App\Services\ApplicationRouting::scopeOscaOffice($query) : $query;
    }

    protected function canHandleApplication(object $application): bool
    {
        return \App\Services\ApplicationRouting::isOscaOffice($application->service_slug ?? null) === $this->handlesOscaOffice();
    }

    /** The Federation may open any regular application (view only for OSCA-office ones); the Encoder only OSCA-office ones. */
    protected function guardViewing(object $application): void
    {
        abort_if($this->handlesOscaOffice() && !$this->canHandleApplication($application), 403, 'This application is handled by the Federation.');
    }

    /** Steps are taken only by the role that handles the application. */
    protected function guardHandling(object $application): void
    {
        abort_unless(
            $this->canHandleApplication($application),
            403,
            $this->handlesOscaOffice()
                ? 'This application is handled by the Federation.'
                : 'This service is handled by the OSCA Office (Encoder). The Federation can only view it.'
        );
    }

    private function parseRequirementFiles($paths, $names = null): array
    {
        $decodedPaths = json_decode((string) $paths, true);
        $decodedNames = json_decode((string) $names, true);
        $files = is_array($decodedPaths) && !empty($decodedPaths)
            ? $decodedPaths
            : (!empty($paths) ? [$paths] : []);
        $namesList = is_array($decodedNames) && !empty($decodedNames)
            ? $decodedNames
            : (!empty($names) ? [$names] : []);

        $result = [];
        foreach ($files as $index => $filePath) {
            $result[] = [
                'path' => $filePath,
                'name' => $namesList[$index] ?? basename((string) $filePath),
            ];
        }

        return $result;
    }

    public function downloadServiceApplicationDocument(Request $request, int $id)
    {
        $request->validate(['file' => 'sometimes|integer|min:0']);
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application || !$application->requirement_file_path, 404);
        $this->guardViewing($application);

        $files = $this->parseRequirementFiles(
            $application->requirement_file_path,
            $application->requirement_file_name
        );
        $fileIndex = (int) $request->input('file', 0);
        abort_if(!isset($files[$fileIndex]), 404);

        $file = $files[$fileIndex];
        $disk = \App\Services\SeniorFiles::diskFor($file['path']);
        abort_unless($disk, 404);

        return Storage::disk($disk)->download($file['path'], $file['name']);
    }

    /** The senior's message for a step, as set in System Settings → Messages → Application step messages. */
    public static function stepMessage(string $stage, ?string $reason = null, ?string $slug = null): string
    {
        // Ready for pickup at the OSCA Office itself (the default message names the Mayor's Office).
        if ($stage === 'Ready for Pickup' && \App\Services\ApplicationRouting::isOscaOffice($slug)) {
            return \App\Services\EmailTemplates::text('service_steps', 'msg_ready_osca');
        }
        $field = [
            'Received' => 'msg_received',
            'Forwarded' => 'msg_forwarded',
            "At Mayor's Office" => 'msg_at_mayor',
            'Ready for Pickup' => 'msg_ready',
            'Claimed' => 'msg_claimed',
            'Rejected' => 'msg_rejected',
        ][$stage];

        return \App\Services\EmailTemplates::withReason('service_steps', $field, $stage === 'Rejected' ? $reason : null);
    }

    public function markApplicationReceived(int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        if (str_starts_with((string) $application->service_slug, 'provincial_incentive_')) {
            return back()->with('error', 'Incentive applications must be forwarded to the Mayor\'s Office first.');
        }

        $this->updateApplicationStage($id, 'Received');
        $this->notifySeniorOfApplicationUpdate(
            $id,
            'Received',
            self::stepMessage('Received')
        );

        return back()->with('success', 'Requirements marked as received.');
    }

    public function rejectApplication(Request $request, int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        $request->validate(['reject_reason' => 'required|string|max:255']);
        $reason = $request->reject_reason;
        if ($reason === 'Iba pa' && $request->filled('reject_reason_other')) {
            $reason = $request->reject_reason_other;
        }

        $this->updateApplicationStage($id, 'Rejected', ['reject_reason' => $reason], 'Dahilan: ' . $reason);
        $this->notifySeniorOfApplicationUpdate($id, 'Rejected', self::stepMessage('Rejected', $reason));

        return redirect()->route($this->serviceRoutePrefix() . '.index', ['stage' => 'Pending'])
            ->with('success', 'Application rejected.');
    }

    public function forwardApplicationToMayor(int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        if (!str_starts_with((string) $application->service_slug, 'provincial_incentive_')) {
            return back()->with('error', 'Mayor\'s Office forwarding is only for incentive applications.');
        }

        $this->updateApplicationStage($id, 'Forwarded');
        $this->notifySeniorOfApplicationUpdate(
            $id,
            'Forwarded',
            self::stepMessage('Forwarded')
        );

        return back()->with('success', "Forwarded to the Mayor's Office.");
    }

    public function markApplicationAtMayorsOffice(int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        $this->updateApplicationStage($id, "At Mayor's Office");
        $this->notifySeniorOfApplicationUpdate(
            $id,
            "At Mayor's Office",
            self::stepMessage("At Mayor's Office")
        );

        return back()->with('success', "Marked as received by the Mayor's Office.");
    }

    public function markApplicationReadyForPickup(int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        $isMayorService = str_starts_with((string) $application->service_slug, 'provincial_incentive_');
        $allowedReadyStages = $isMayorService ? ["At Mayor's Office"] : ['Received', 'Forwarded'];
        if (!in_array($application->step_status, $allowedReadyStages, true)) {
            return back()->with('error', "Cannot mark as Ready for Pickup from {$application->step_status}.");
        }

        $this->updateApplicationStage($id, 'Ready for Pickup', ['status' => 'Completed']);
        $this->notifySeniorOfApplicationUpdate(
            $id,
            'Ready for Pickup',
            self::stepMessage('Ready for Pickup', null, $application->service_slug)
        );

        return back()->with('success', 'Marked as ready for pickup.');
    }

    /** Pickup Schedule: ready applications per day and half-day, the ones whose day passed, and seniors per half-day. */
    public function pickupSchedule()
    {
        abort_unless(\App\Services\PickupSchedule::ready(), 503, 'Run the latest migration first.');
        $osca = $this->handlesOscaOffice();
        $board = \App\Services\PickupSchedule::board(fn ($query) => \App\Services\ApplicationRouting::scopeOscaOffice($query, $osca));
        // Offices of the services this role handles, plus those of applications already scheduled (older slugs too).
        $offices = collect(\App\Services\PickupSchedule::offices(fn ($slug) => \App\Services\ApplicationRouting::isOscaOffice($slug) === $osca))
            ->merge($board['days']->flatten(2)->pluck('office'))->merge($board['missed']->pluck('office'))
            ->filter()->unique()->sort()->values()->all();

        return view('admin.federation.service_applications.pickups', $board + [
            'offices' => collect($offices)->mapWithKeys(fn ($office) => [$office => \App\Services\PickupSchedule::perSlot($office)])->all(),
        ] + $this->serviceViewData());
    }

    public function savePickupCapacity(Request $request)
    {
        $data = $request->validate(['per_slot' => 'required|array', 'per_slot.*' => 'required|integer|min:1|max:500']);
        $osca = $this->handlesOscaOffice();
        $board = \App\Services\PickupSchedule::board(fn ($query) => \App\Services\ApplicationRouting::scopeOscaOffice($query, $osca));
        $allowed = collect(\App\Services\PickupSchedule::offices(fn ($slug) => \App\Services\ApplicationRouting::isOscaOffice($slug) === $osca))
            ->merge($board['days']->flatten(2)->pluck('office'))->merge($board['missed']->pluck('office'))->all();
        foreach ($data['per_slot'] as $office => $count) {
            if (in_array($office, $allowed, true)) {
                \App\Services\PickupSchedule::setPerSlot($office, (int) $count);
            }
        }

        return back()->with('success', 'Seniors per half-day saved. New ready applications follow it.');
    }

    /** Moves the pickup day of one ready application and tells the senior. */
    public function movePickup(Request $request, int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        if ($application->step_status !== 'Ready for Pickup') {
            return back()->with('error', 'Only applications that are Ready for Pickup have a pickup day.');
        }
        $data = $request->validate([
            'pickup_date' => 'required|date|after_or_equal:today',
            'pickup_slot' => 'required|in:' . implode(',', array_keys(\App\Services\PickupSchedule::SLOTS)),
        ]);
        $date = \Illuminate\Support\Carbon::parse($data['pickup_date']);
        if (!\App\Services\PickupSchedule::isWorkingDay($date)) {
            return back()->withErrors(['pickup_date' => 'Choose a weekday (Monday to Friday).'])->withInput();
        }

        \App\Services\PickupSchedule::set($id, $date, $data['pickup_slot']);
        app(\App\Services\AuditLogService::class)->log('pickup_schedule_moved', 'service_application', $id,
            \App\Services\ApplicationTracking::number($application) . ' · ' . $application->service_name,
            'Pickup moved to ' . $date->format('M j, Y') . ' ' . $data['pickup_slot']);
        $this->notifySeniorOfApplicationUpdate($id, 'Ready for Pickup', 'Binago ang araw ng pagkuha.');

        return back()->with('success', 'Pickup day moved to ' . $date->format('D, M j, Y') . ' (' . \App\Services\PickupSchedule::SLOTS[$data['pickup_slot']][0] . '). The senior was told.');
    }

    public function markApplicationClaimed(int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        if ($application->step_status !== 'Ready for Pickup') {
            return back()->with('error', 'Only applications that are Ready for Pickup can be marked as claimed.');
        }

        $this->updateApplicationStage($id, 'Claimed', ['status' => 'Completed']);
        $this->notifySeniorOfApplicationUpdate(
            $id,
            'Claimed',
            self::stepMessage('Claimed')
        );

        return back()->with('success', 'Application marked as claimed.');
    }

    /** Moves several applications to the next stage at once (Received, Ready for Pickup or Claimed). */
    public function bulkAdvanceApplications(Request $request)
    {
        $data = $request->validate([
            'ids' => 'required|array|min:1|max:200',
            'ids.*' => 'integer',
            'stage' => 'required|in:Received,Ready for Pickup,Claimed',
        ], [
            'ids.required' => 'Select at least one application.',
        ]);

        $messages = [
            'Received' => self::stepMessage('Received'),
            'Ready for Pickup' => self::stepMessage('Ready for Pickup'),
            'Claimed' => self::stepMessage('Claimed'),
        ];
        $stage = $data['stage'];
        $done = 0;

        $applications = SeniorIncentives::excludeFrom(DB::table('service_applications'))
            ->whereIn('id', array_unique(array_map('intval', $data['ids'])))
            ->get(['id', 'service_slug', 'step_status']);
        foreach ($applications as $application) {
            if (!$this->canHandleApplication($application)) {
                continue; // handled by the other office (OSCA Office services: the Encoder)
            }
            $isMayorService = str_starts_with((string) $application->service_slug, 'provincial_incentive_');
            // Same rules as the one-by-one buttons.
            $allowed = match ($stage) {
                'Received' => !$isMayorService && $application->step_status === 'Pending',
                'Ready for Pickup' => in_array($application->step_status, $isMayorService ? ["At Mayor's Office"] : ['Received', 'Forwarded'], true),
                'Claimed' => $application->step_status === 'Ready for Pickup',
            };
            if (!$allowed) {
                continue;
            }

            $this->updateApplicationStage((int) $application->id, $stage, $stage === 'Received' ? [] : ['status' => 'Completed']);
            $this->notifySeniorOfApplicationUpdate((int) $application->id, $stage,
                $stage === 'Ready for Pickup' ? self::stepMessage($stage, null, $application->service_slug) : $messages[$stage]);
            $done++;
        }

        $skipped = count(array_unique($data['ids'])) - $done;
        $message = "{$done} application(s) moved to \"{$stage}\".";
        if ($skipped > 0) {
            $message .= " {$skipped} skipped because they cannot move to that stage.";
        }

        return back()->with('success', $message);
    }

    public function resendApplicationUpdate(int $id)
    {
        $application = DB::table('service_applications')->where('id', $id)->first();
        abort_if(!$application, 404);
        $this->guardHandling($application);
        $messages = [
            'Received' => self::stepMessage('Received'),
            'Forwarded' => self::stepMessage('Forwarded'),
            "At Mayor's Office" => self::stepMessage("At Mayor's Office"),
            'Ready for Pickup' => self::stepMessage('Ready for Pickup', null, $application->service_slug),
            'Claimed' => self::stepMessage('Claimed'),
            'Rejected' => self::stepMessage('Rejected', $application->reject_reason),
        ];

        if (!isset($messages[$application->step_status])) {
            return back()->with('error', 'There is no status update to resend yet.');
        }

        $this->notifySeniorOfApplicationUpdate($id, $application->step_status, $messages[$application->step_status]);

        return back()->with('success', 'Service application update resent.');
    }

    private function updateApplicationStage(int $id, string $newStage, array $updates = [], ?string $note = null): void
    {
        DB::transaction(function () use ($id, $newStage, $updates, $note) {
            $application = DB::table('service_applications')
                ->where('id', $id)
                ->lockForUpdate()
                ->first();
            abort_if(!$application, 404);

            $oldStage = $application->step_status ?: 'Pending';
            abort_if($newStage === $oldStage, 409, "This application is already {$oldStage}.");

            $isMayorService = str_starts_with((string) $application->service_slug, 'provincial_incentive_');
            $allowedTransitions = [
                'Pending' => $isMayorService ? ['Forwarded', 'Rejected'] : ['Received', 'Rejected'],
                'Received' => ['Ready for Pickup'],
                'Forwarded' => $isMayorService ? ["At Mayor's Office"] : ['Ready for Pickup'],
                "At Mayor's Office" => ['Ready for Pickup'],
                'Ready for Pickup' => ['Claimed'],
                'Claimed' => [],
                'Rejected' => [],
            ];
            abort_unless(
                in_array($newStage, $allowedTransitions[$oldStage] ?? [], true),
                422,
                "The application cannot move from {$oldStage} to {$newStage}."
            );

            $updates['step_status'] = $newStage;
            $updates['updated_at'] = now();
            DB::table('service_applications')->where('id', $id)->update($updates);

            DB::table('service_application_status_logs')->insert([
                'application_id' => $id,
                'from_step_status' => $oldStage,
                'to_step_status' => $newStage,
                'changed_by' => session('admin_id'),
                'note' => $note,
                'created_at' => now(),
            ]);
            \App\Services\ApplicationRouting::audit($id, $oldStage, $newStage, $note);
            if ($newStage === 'Ready for Pickup') {
                \App\Services\PickupSchedule::assign($id); // a day and half-day, so seniors do not all come at once
            }
        });
    }

    private function notifySeniorOfApplicationUpdate(int $applicationId, string $newStepStatus, string $message): void
    {
        $application = DB::table('service_applications')->where('id', $applicationId)->first();
        if (!$application) {
            return;
        }
        if ($newStepStatus === 'Ready for Pickup' && ($when = \App\Services\PickupSchedule::sentence($application))) {
            $message = trim($message . ' ' . $when);
        }

        Notification::notifySenior(
            $application->senior_id,
            'status_update',
            "Update sa Aplikasyon: {$application->service_name}",
            $message,
            route('senior.my_applications'),
            email: false
        );

        $senior = DB::table('seniors')->where('id', $application->senior_id)->first();
        \App\Services\SmsService::toSenior($senior, 'service_update', ['service' => $application->service_name, 'status' => $newStepStatus, 'message' => $message]);
        if (!$senior || empty($senior->email)) {
            return;
        }

        $service = SeniorIncentives::service($application->service_slug) ?? \App\Services\ServiceCatalog::find($application->service_slug) ?? [];
        $this->sendServiceApplicationEmail(
            $senior,
            $application->service_name,
            $service['office'] ?? 'OSCA Office',
            $service['requirements'] ?? [],
            $newStepStatus,
            $message
        );
    }

    private function sendServiceApplicationEmail(
        $senior,
        string $serviceName,
        string $office,
        array $requirements,
        string $status,
        string $message
    ): void {
        if (empty($senior->email)) {
            return;
        }

        try {
            Mail::to($senior->email)->send(new ServiceApplicationUpdateMail(
                $senior->first_name,
                $serviceName,
                $office,
                $requirements,
                $status,
                $message
            ));
        } catch (\Throwable $exception) {
            Log::warning('Service application email could not be sent to senior #' . $senior->id . ': ' . $exception->getMessage());
        }
    }

    public function barangayArchiveReports()
    {
        $reports = SeniorArchiveRequest::with(['senior.barangay', 'requester'])
            ->orderByRaw('CASE WHEN federation_forwarded_at IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.federation.archive_reports', compact('reports'));
    }

    public function forwardArchiveReport(int $reportId)
    {
        DB::transaction(function () use ($reportId) {
            $report = SeniorArchiveRequest::query()
                ->with(['senior', 'barangay'])
                ->lockForUpdate()
                ->findOrFail($reportId);

            abort_if($report->status !== 'Pending', 409, 'Only pending Barangay reports can be marked as reviewed.');
            abort_if($report->federation_forwarded_at, 409, 'This report was already marked as reviewed.');

            $report->update([
                'federation_forwarded_by' => session('admin_id'),
                'federation_forwarded_at' => now(),
            ]);

            // The Encoder was already told by the Barangay report itself; this only records Federation's review.
        });

        return redirect()
            ->route('admin.federation.archive_reports')
            ->with('success', 'Report marked as reviewed. The Encoder implements it from the Barangay report.');
    }

    public function broadcasts()
    {
        $broadcasts = DB::table('federation_broadcasts')
            ->leftJoin('admins', 'federation_broadcasts.sent_by', '=', 'admins.id')
            ->select('federation_broadcasts.*', 'admins.full_name as sender_name')
            ->orderByDesc('federation_broadcasts.created_at')
            ->paginate(10);
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $barangayCount = $barangays->count();
        $recipientsByBroadcast = DB::table('federation_broadcast_recipients as recipients')
            ->join('barangays', 'recipients.barangay_id', '=', 'barangays.id')
            ->leftJoin('notifications', 'recipients.notification_id', '=', 'notifications.id')
            ->whereIn('recipients.broadcast_id', $broadcasts->getCollection()->pluck('id'))
            ->select(
                'recipients.broadcast_id',
                'barangays.name as barangay_name',
                'notifications.is_read',
                'recipients.acknowledged_at'
            )
            ->orderBy('barangays.name')
            ->get()
            ->groupBy('broadcast_id');

        $broadcasts->getCollection()->transform(function ($broadcast) use ($recipientsByBroadcast) {
            $broadcast->recipients = $recipientsByBroadcast->get($broadcast->id, collect());
            $broadcast->read_count = $broadcast->recipients->where('is_read', 1)->count();
            $broadcast->acknowledged_count = $broadcast->recipients->whereNotNull('acknowledged_at')->count();

            return $broadcast;
        });

        $purposes = self::BROADCAST_PURPOSES;
        return view('admin.federation.broadcasts', compact('broadcasts', 'barangays', 'barangayCount', 'purposes'));
    }

    /** Federation's own reports: the coordination work it is responsible for, per period and per Barangay. */
    public function reports(Request $request)
    {
        $periods = [
            'this_month' => ['This month', now()->startOfMonth(), now()->endOfMonth()],
            'last_month' => ['Last month', now()->subMonthNoOverflow()->startOfMonth(), now()->subMonthNoOverflow()->endOfMonth()],
            'this_year' => ['This year', now()->startOfYear(), now()->endOfYear()],
            'all' => ['All time', null, null],
        ];
        $period = array_key_exists($request->input('period'), $periods) ? $request->input('period') : 'this_month';
        [$periodLabel, $from, $to] = $periods[$period];
        $within = fn ($query, string $column) => $from ? $query->whereBetween($column, [$from, $to]) : $query;
        $has = fn (string $table) => Schema::hasTable($table);

        // Service applications filed in the period, by stage and by service
        $applications = $has('service_applications')
            ? $within(DB::table('service_applications'), 'service_applications.created_at')
            : null;
        $applicationStages = $applications
            ? (clone $applications)->select('step_status', DB::raw('COUNT(*) as total'))->groupBy('step_status')->pluck('total', 'step_status')
            : collect();
        $topServices = $applications
            ? (clone $applications)->select('service_name', DB::raw('COUNT(*) as total'))->groupBy('service_name')->orderByDesc('total')->limit(6)->get()
            : collect();

        // Pension lists Federation distributed in the period, and how the payout went
        $releases = $has('allowance_releases') && Schema::hasColumn('allowance_releases', 'federation_distributed_at')
            ? $within(DB::table('allowance_releases')->whereNotNull('federation_distributed_at'), 'federation_distributed_at')->pluck('id')
            : collect();
        $payout = $releases->isNotEmpty()
            ? DB::table('allowances')->whereIn('allowance_release_id', $releases)
                ->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status')
            : collect();

        // Barangay death / transfer reports
        $archiveReports = $has('senior_archive_requests') ? $within(DB::table('senior_archive_requests'), 'created_at') : null;
        $archive = [
            'submitted' => $archiveReports ? (clone $archiveReports)->count() : 0,
            'to_forward' => $archiveReports ? (clone $archiveReports)->where('status', 'Pending')->whereNull('federation_forwarded_at')->count() : 0,
            'forwarded' => $archiveReports ? (clone $archiveReports)->whereNotNull('federation_forwarded_at')->count() : 0,
            'approved' => $archiveReports ? (clone $archiveReports)->where('status', 'Approved')->count() : 0,
            'rejected' => $archiveReports ? (clone $archiveReports)->where('status', 'Rejected')->count() : 0,
        ];

        // OSCA ID handoffs Federation was told about
        $handoffs = $has('senior_id_handoffs') ? $within(DB::table('senior_id_handoffs')->whereNotNull('federation_notified_at'), 'federation_notified_at') : null;
        $ids = [
            'notified' => $handoffs ? (clone $handoffs)->count() : 0,
            'ready' => $handoffs ? (clone $handoffs)->whereNotNull('id_ready_at')->count() : 0,
            'collected' => $handoffs && Schema::hasColumn('senior_id_handoffs', 'collected_at') ? (clone $handoffs)->whereNotNull('collected_at')->count() : 0,
        ];

        // Broadcasts sent and how many Barangays acknowledged them
        $broadcastIds = $has('federation_broadcasts') ? $within(DB::table('federation_broadcasts'), 'created_at')->pluck('id') : collect();
        $recipients = $broadcastIds->isNotEmpty() ? DB::table('federation_broadcast_recipients')->whereIn('broadcast_id', $broadcastIds) : null;
        $broadcasts = [
            'sent' => $broadcastIds->count(),
            'recipients' => $recipients ? (clone $recipients)->count() : 0,
            'acknowledged' => $recipients ? (clone $recipients)->whereNotNull('acknowledged_at')->count() : 0,
        ];

        // One row per Barangay
        $perBarangay = DB::table('barangays')->orderBy('name')->get(['id', 'name'])->map(function ($barangay) use ($applications, $releases, $archiveReports, $recipients) {
            $claims = $releases->isNotEmpty()
                ? DB::table('allowances')->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                    ->whereIn('allowances.allowance_release_id', $releases)->where('seniors.barangay_id', $barangay->id)
                : null;

            return (object) [
                'name' => $barangay->name,
                'applications' => $applications ? (clone $applications)->join('seniors', 'service_applications.senior_id', '=', 'seniors.id')->where('seniors.barangay_id', $barangay->id)->count() : 0,
                'beneficiaries' => $claims ? (clone $claims)->count() : 0,
                'claimed' => $claims ? (clone $claims)->where('allowances.status', 'Claimed')->count() : 0,
                'no_show' => $claims ? (clone $claims)->where('allowances.status', 'No Show')->count() : 0,
                'archive_reports' => $archiveReports ? (clone $archiveReports)->where('barangay_id', $barangay->id)->count() : 0,
                'broadcasts' => $recipients ? (clone $recipients)->where('barangay_id', $barangay->id)->count() : 0,
                'acknowledged' => $recipients ? (clone $recipients)->where('barangay_id', $barangay->id)->whereNotNull('acknowledged_at')->count() : 0,
            ];
        });

        return view('admin.federation.reports', [
            'periods' => collect($periods)->map(fn ($p) => $p[0]),
            'period' => $period,
            'periodLabel' => $periodLabel,
            'rangeLabel' => $from ? $from->format('M d, Y') . ' – ' . $to->format('M d, Y') : 'All records',
            'stages' => self::APP_STAGES,
            'applicationStages' => $applicationStages,
            'applicationTotal' => $applicationStages->sum(),
            'topServices' => $topServices,
            'releaseCount' => $releases->count(),
            'payout' => $payout,
            'archive' => $archive,
            'ids' => $ids,
            'broadcasts' => $broadcasts,
            'perBarangay' => $perBarangay,
        ]);
    }

    public function announcements()
    {
        $announcements = DB::table('announcements')
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->orderByDesc('date')
            ->paginate(20);

        return view('admin.federation.announcements', compact('announcements'));
    }

    public function events()
    {
        $groupedBarangayNames = DB::connection()->getDriverName() === 'sqlite'
            ? "GROUP_CONCAT(barangays.name, ', ')"
            : "GROUP_CONCAT(barangays.name ORDER BY barangays.name SEPARATOR ', ')";
        $events = DB::table('events')
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->select('events.*')
            ->selectSub(function ($query) use ($groupedBarangayNames) {
                $query->from('event_barangays')
                    ->join('barangays', 'event_barangays.barangay_id', '=', 'barangays.id')
                    ->whereColumn('event_barangays.event_id', 'events.id')
                    ->selectRaw($groupedBarangayNames);
            }, 'barangay_coverage')
            ->orderByDesc('date')
            ->paginate(20);

        return view('admin.federation.events', compact('events'));
    }

    public function forwardEventToBarangays(int $eventId)
    {
        $recipientCount = DB::transaction(function () use ($eventId) {
            $event = DB::table('events')
                ->where('id', $eventId)
                ->lockForUpdate()
                ->first();

            abort_if(!$event || $event->approval_status !== 'approved' || $event->archived, 404);
            abort_if($event->federation_forwarded_at, 409, 'This event was already forwarded to Barangays.');

            $barangayIds = DB::table('event_barangays')
                ->where('event_id', $eventId)
                ->orderBy('barangay_id')
                ->pluck('barangay_id');
            $allBarangaysFallback = $barangayIds->isEmpty();
            if ($allBarangaysFallback) {
                $barangayIds = DB::table('barangays')->orderBy('id')->pluck('id');
            }
            abort_if($barangayIds->isEmpty(), 409, 'No Barangays are available to receive this event.');

            foreach ($barangayIds as $barangayId) {
                $participantRows = DB::table('seniors')
                    ->where('barangay_id', $barangayId)
                    ->where('status', 'Approved')
                    ->where('active', 1)
                    ->where('is_deceased', 0)
                    ->pluck('id')
                    ->map(fn ($seniorId) => [
                        'event_id' => $eventId,
                        'senior_id' => $seniorId,
                        'status' => 'Registered',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ])
                    ->all();

                foreach (array_chunk($participantRows, 500) as $chunk) {
                    DB::table('event_participants')->insertOrIgnore($chunk);
                }

                Notification::notifyBarangayAdmins(
                    (int) $barangayId,
                    'federation_event_forwarded',
                    'New OSCA event',
                    "{$event->title} has been forwarded by Federation. Review the event and mark attendance for eligible seniors in your Barangay.",
                    route('barangay.events')
                );
            }

            DB::table('events')->where('id', $eventId)->update([
                'federation_forwarded_by' => session('admin_id'),
                'federation_forwarded_at' => now(),
                'updated_at' => now(),
            ]);

            return ['count' => $barangayIds->count(), 'all_barangays' => $allBarangaysFallback];
        });

        return redirect()
            ->route('admin.federation.events')
            ->with('success', $recipientCount['all_barangays']
                ? "Event forwarded to all {$recipientCount['count']} Barangay(s)."
                : "Event forwarded to {$recipientCount['count']} assigned Barangay(s).");
    }

    public function sendBroadcast(Request $request)
    {
        $validated = $request->validate([
            'purpose' => ['required', Rule::in(array_keys(self::BROADCAST_PURPOSES))],
            'title' => 'required|string|max:150',
            'message' => 'required|string|max:2000',
            'event_date' => ['nullable', 'date', 'after_or_equal:tomorrow', Rule::requiredIf(in_array($request->input('purpose'), self::SCHEDULED_BROADCAST_PURPOSES, true))],
            'event_time' => 'nullable|date_format:H:i',
            'venue' => 'nullable|string|max:150',
            'recipient_scope' => 'required|in:all,selected',
            'barangay_ids' => 'required_if:recipient_scope,selected|array',
            'barangay_ids.*' => 'integer|exists:barangays,id',
        ], [
            'event_date.required' => 'This type of broadcast needs a date.',
            'event_date.after_or_equal' => 'The date cannot be in the past.',
            'barangay_ids.required_if' => 'Select at least one barangay.',
        ]);

        $barangayIds = $validated['recipient_scope'] === 'all'
            ? DB::table('barangays')->orderBy('id')->pluck('id')
            : collect($validated['barangay_ids'])->map(fn ($id) => (int) $id)->unique()->sort()->values();

        // The notification carries the schedule too, so Barangays see it without opening the page.
        $schedule = collect([
            self::BROADCAST_PURPOSES[$validated['purpose']],
            !empty($validated['event_date']) ? 'Date: ' . \Illuminate\Support\Carbon::parse($validated['event_date'])->format('M d, Y') : null,
            !empty($validated['event_time']) ? 'Time: ' . \Illuminate\Support\Carbon::createFromFormat('H:i', $validated['event_time'])->format('g:i A') : null,
            !empty($validated['venue']) ? 'Venue: ' . $validated['venue'] : null,
        ])->filter()->implode(' · ');
        $notificationTitle = $validated['title'];
        $notificationMessage = $schedule . "\n" . $validated['message'];

        DB::transaction(function () use ($validated, $notificationTitle, $notificationMessage, $barangayIds) {
            $isToday = !empty($validated['event_date']) && \Illuminate\Support\Carbon::parse($validated['event_date'])->isToday();
            $broadcastId = DB::table('federation_broadcasts')->insertGetId([
                'sent_by' => session('admin_id'),
                'purpose' => $validated['purpose'],
                'title' => $validated['title'],
                'message' => $validated['message'],
                'event_date' => $validated['event_date'] ?? null,
                'event_time' => $validated['event_time'] ?? null,
                'venue' => $validated['venue'] ?? null,
                'recipient_scope' => $validated['recipient_scope'],
                // Sent on the day itself: this message already serves as the day-of reminder.
                'reminder_sent_at' => $isToday ? now() : null,
                'created_at' => now(),
            ]);

            foreach ($barangayIds as $barangayId) {
                $notification = Notification::notifyBarangayAdmins(
                    (int) $barangayId,
                    'federation_broadcast',
                    $notificationTitle,
                    $notificationMessage,
                    route('barangay.broadcasts')
                );
                DB::table('federation_broadcast_recipients')->insert([
                    'broadcast_id' => $broadcastId,
                    'barangay_id' => $barangayId,
                    'notification_id' => $notification->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('federation_broadcasts')
                ->where('id', $broadcastId)
                ->update(['recipient_count' => $barangayIds->count()]);
        });

        return redirect()
            ->route('admin.federation.broadcasts')
            ->with('success', $validated['recipient_scope'] === 'all'
                ? 'Broadcast sent to all barangays.'
                : 'Broadcast sent to ' . $barangayIds->count() . ' selected barangay(s).');
    }

    /** Minutes or remarks recorded by the Federation once the scheduled date has arrived. */
    public function saveBroadcastMinutes(Request $request, int $id)
    {
        $broadcast = DB::table('federation_broadcasts')->where('id', $id)->first();
        abort_if(!$broadcast, 404);
        abort_if(
            !$broadcast->event_date || \Illuminate\Support\Carbon::parse($broadcast->event_date)->isFuture(),
            422,
            'Minutes can only be added on or after the scheduled date.'
        );

        $validated = $request->validate([
            'minutes' => 'required|string|max:5000',
        ], [
            'minutes.required' => 'Enter the minutes or remarks.',
        ]);

        DB::table('federation_broadcasts')->where('id', $id)->update([
            'minutes' => $validated['minutes'],
            'minutes_recorded_by' => session('admin_id'),
            'minutes_recorded_at' => now(),
        ]);

        app(AuditLogService::class)->log('recorded_broadcast_minutes', 'federation_broadcast', $id, $broadcast->title, 'Recorded minutes / remarks for a Federation broadcast.');

        return redirect()
            ->route('admin.federation.broadcasts', ['view' => $id])
            ->with('success', 'Minutes / remarks saved.');
    }

}
