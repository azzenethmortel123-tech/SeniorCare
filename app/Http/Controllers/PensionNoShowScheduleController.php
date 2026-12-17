<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use App\Services\SeniorFiles;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PensionNoShowScheduleController extends Controller
{
    public function headIndex()
    {
        $releases = DB::table('allowance_releases')
            ->leftJoin('allowances', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
            ->where('allowance_releases.release_type', 'pension')
            ->where('allowance_releases.archived', 1)
            ->select(
                'allowance_releases.id',
                'allowance_releases.title',
                'allowance_releases.date_released',
                'allowance_releases.funding_agency',
                DB::raw('COUNT(allowances.id) as beneficiary_count'),
                DB::raw("SUM(CASE WHEN allowances.status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count"),
                DB::raw("SUM(CASE WHEN allowances.status = 'No Show' THEN 1 ELSE 0 END) as no_show_count")
            )
            ->groupBy(
                'allowance_releases.id',
                'allowance_releases.title',
                'allowance_releases.date_released',
                'allowance_releases.funding_agency'
            )
            ->orderByDesc('allowance_releases.date_released')
            ->get();
        $releases->each(function ($release) {
            $release->beneficiary_count = (int) $release->beneficiary_count;
            $release->claimed_count = (int) $release->claimed_count;
            $release->no_show_count = (int) $release->no_show_count;
        });

        $schedulesByRelease = DB::table('pension_no_show_schedules')
            ->whereIn('allowance_release_id', $releases->pluck('id'))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('allowance_release_id');
        $schedulesByRelease->each(function ($schedules) {
            $schedules->each(function ($schedule, $index) {
                $schedule->cycle_number = $index + 1;
            });
        });
        $scheduleIds = $schedulesByRelease->flatten()->pluck('id');
        $consolidations = DB::table('pension_no_show_consolidations')
            ->whereIn('schedule_id', $scheduleIds)
            ->get()
            ->each(function ($consolidation) {
                $consolidation->report_snapshot = json_decode($consolidation->report_snapshot, true, 512, JSON_THROW_ON_ERROR);
            })
            ->keyBy('schedule_id');
        $releaseSubmissions = DB::table('pension_release_report_submissions')
            ->whereIn('allowance_release_id', $releases->pluck('id'))
            ->get()
            ->keyBy('allowance_release_id');
        $noShowFreeReleaseIds = $releases
            ->filter(fn ($release) => (int) $release->beneficiary_count > 0
                && (int) $release->claimed_count === (int) $release->beneficiary_count
                && (int) $release->no_show_count === 0)
            ->pluck('id');
        $reviewRowsByRelease = DB::table('allowances')
            ->leftJoin('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereIn('allowances.allowance_release_id', $noShowFreeReleaseIds)
            ->where('allowances.status', 'Claimed')
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get([
                'allowances.allowance_release_id',
                'allowances.amount',
                'allowances.claimed_at',
                'allowances.representative_name',
                'seniors.osca_id_no',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name',
            ])
            ->groupBy('allowance_release_id');

        return view('admin.head.pension_no_show_schedules', compact(
            'releases',
            'schedulesByRelease',
            'consolidations',
            'releaseSubmissions',
            'reviewRowsByRelease'
        ));
    }

    public function create(Request $request)
    {
        $validated = $request->validate([
            'allowance_release_id' => 'required|integer|exists:allowance_releases,id',
            'scheduled_date' => 'required|date|after_or_equal:tomorrow',
            'scheduled_time' => 'nullable|date_format:H:i',
            'venue' => 'required|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        DB::transaction(function () use ($validated) {
            $release = DB::table('allowance_releases')
                ->where('id', $validated['allowance_release_id'])
                ->lockForUpdate()
                ->first();
            abort_if(!$release || $release->release_type !== 'pension', 404);
            abort_if((int) $release->archived !== 1, 409, 'The original pension payout must be closed before scheduling its no-show follow-up.');

            $previousSchedule = DB::table('pension_no_show_schedules')
                ->where('allowance_release_id', $release->id)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($previousSchedule) {
                $previousConsolidation = DB::table('pension_no_show_consolidations')
                    ->where('schedule_id', $previousSchedule->id)
                    ->whereNotNull('reviewed_at')
                    ->first();
                abort_if(
                    !$previousConsolidation,
                    409,
                    'The previous follow-up cycle must be reviewed before scheduling another cycle.'
                );

                $eligibleAllowances = DB::table('pension_no_show_schedule_beneficiaries as members')
                    ->join('pension_no_show_barangay_reports as reports', function ($join) use ($previousSchedule) {
                        $join->on('reports.schedule_id', '=', 'members.schedule_id')
                            ->on('reports.barangay_id', '=', 'members.barangay_id');
                    })
                    ->join('pension_no_show_report_items as report_items', function ($join) {
                        $join->on('report_items.report_id', '=', 'reports.id')
                            ->on('report_items.allowance_id', '=', 'members.allowance_id');
                    })
                    ->join('allowances', 'allowances.id', '=', 'members.allowance_id')
                    ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
                    ->where('members.schedule_id', $previousSchedule->id)
                    ->where('report_items.outcome', 'not_claimed')
                    ->where('allowances.allowance_release_id', $release->id)
                    ->where('allowances.status', 'No Show')
                    ->whereNotExists(function ($query) {
                        $query->selectRaw('1')
                            ->from('pension_no_show_follow_up_claims as prior_claims')
                            ->whereColumn('prior_claims.allowance_id', 'members.allowance_id');
                    })
                    ->orderBy('allowances.id')
                    ->lockForUpdate()
                    ->get([
                        'allowances.id as allowance_id',
                        'seniors.barangay_id',
                    ]);
            } else {
                $eligibleAllowances = DB::table('allowances')
                    ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
                    ->where('allowances.allowance_release_id', $release->id)
                    ->where('allowances.status', 'No Show')
                    ->orderBy('allowances.id')
                    ->lockForUpdate()
                    ->get([
                        'allowances.id as allowance_id',
                        'seniors.barangay_id',
                    ]);
            }

            abort_if(
                $eligibleAllowances->isEmpty(),
                409,
                'There are no unresolved, eligible no-show beneficiaries for another follow-up cycle.'
            );

            $barangayIds = $eligibleAllowances->pluck('barangay_id')->filter()->unique()->values();
            $validBarangayCount = DB::table('barangays')->whereIn('id', $barangayIds)->count();
            $unassignedMembership = $barangayIds->count() !== $eligibleAllowances->count()
                || $validBarangayCount !== $barangayIds->count();
            abort_if(
                $unassignedMembership,
                409,
                'An eligible no-show beneficiary has no valid Barangay assignment.'
            );

            $scheduleId = DB::table('pension_no_show_schedules')->insertGetId([
                'allowance_release_id' => $release->id,
                'scheduled_date' => $validated['scheduled_date'],
                'scheduled_time' => $validated['scheduled_time'] ?? null,
                'venue' => trim($validated['venue']),
                'notes' => $validated['notes'] ?? null,
                'created_by' => session('admin_id'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('pension_no_show_schedule_beneficiaries')->insert(
                $eligibleAllowances->map(fn ($beneficiary) => [
                    'schedule_id' => $scheduleId,
                    'allowance_id' => $beneficiary->allowance_id,
                    'barangay_id' => $beneficiary->barangay_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all()
            );

            Notification::notifyAdminsForRole(
                'federation_president',
                'pension_no_show_schedule',
                'Pension no-show follow-up schedule for coordination',
                "{$release->title}: follow-up collection is scheduled for {$validated['scheduled_date']} at " .
                    ($validated['scheduled_time'] ?? 'a time to be coordinated') . " — {$validated['venue']}. Please notify the affected Barangay Presidents.",
                route('admin.federation.pension_no_show_schedules')
            );
        });

        return redirect()
            ->route('admin.head.pension_no_show_schedules')
            ->with('success', 'The follow-up schedule was sent to Federation for barangay coordination.');
    }

    public function federationIndex()
    {
        $schedules = DB::table('pension_no_show_schedules')
            ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
            ->select('pension_no_show_schedules.*', 'allowance_releases.title as release_title', 'allowance_releases.date_released')
            ->orderByDesc('pension_no_show_schedules.scheduled_date')
            ->get();
        $cycleNumbers = [];
        $schedules->groupBy('allowance_release_id')->each(function ($releaseSchedules) use (&$cycleNumbers) {
            $orderedSchedules = $releaseSchedules->sortBy([
                ['created_at', 'asc'],
                ['id', 'asc'],
            ])->values();
            foreach ($orderedSchedules as $index => $schedule) {
                $cycleNumbers[$schedule->id] = $index + 1;
            }
        });
        $schedules->each(function ($schedule) use ($cycleNumbers) {
            $schedule->cycle_number = $cycleNumbers[$schedule->id];
        });

        $barangaysBySchedule = [];
        foreach ($schedules as $schedule) {
            $barangaysBySchedule[$schedule->id] = DB::table('pension_no_show_schedule_beneficiaries as members')
                ->join('barangays', 'members.barangay_id', '=', 'barangays.id')
                ->leftJoin('pension_no_show_barangay_reports as reports', function ($join) use ($schedule) {
                    $join->on('reports.barangay_id', '=', 'members.barangay_id')
                        ->where('reports.schedule_id', '=', $schedule->id);
                })
                ->leftJoin('pension_no_show_report_items as report_items', function ($join) {
                    $join->on('report_items.report_id', '=', 'reports.id')
                        ->on('report_items.allowance_id', '=', 'members.allowance_id');
                })
                ->where('members.schedule_id', $schedule->id)
                ->groupBy('members.barangay_id', 'barangays.name', 'reports.submitted_at')
                ->orderBy('barangays.name')
                ->get([
                    'members.barangay_id',
                    'barangays.name',
                    DB::raw('COUNT(members.allowance_id) as no_show_count'),
                    DB::raw("SUM(CASE WHEN report_items.outcome = 'claimed' THEN 1 ELSE 0 END) as follow_up_claimed_count"),
                    'reports.submitted_at as report_submitted_at',
                ]);
        }

        $consolidations = DB::table('pension_no_show_consolidations')
            ->whereIn('schedule_id', $schedules->pluck('id'))
            ->get()
            ->keyBy('schedule_id');

        return view('admin.federation.pension_no_show_schedules', compact('schedules', 'barangaysBySchedule', 'consolidations'));
    }

    public function notifyBarangays(int $scheduleId)
    {
        DB::transaction(function () use ($scheduleId) {
            $schedule = DB::table('pension_no_show_schedules')
                ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
                ->where('pension_no_show_schedules.id', $scheduleId)
                ->where('allowance_releases.release_type', 'pension')
                ->lockForUpdate()
                ->first([
                    'pension_no_show_schedules.*',
                    'allowance_releases.title as release_title',
                ]);

            abort_if(!$schedule, 404);
            abort_if($schedule->federation_forwarded_at, 409, 'This schedule was already sent to the affected Barangays.');

            $barangays = DB::table('pension_no_show_schedule_beneficiaries as members')
                ->join('barangays', 'members.barangay_id', '=', 'barangays.id')
                ->where('members.schedule_id', $scheduleId)
                ->groupBy('members.barangay_id', 'barangays.name')
                ->get(['members.barangay_id', 'barangays.name']);

            abort_if($barangays->isEmpty(), 409, 'There are no current no-show beneficiaries to notify.');

            foreach ($barangays as $barangay) {
                Notification::notifyBarangayAdmins(
                    (int) $barangay->barangay_id,
                    'pension_no_show_schedule',
                    'Pension collection follow-up schedule',
                    "{$schedule->release_title}: follow-up collection is scheduled for {$schedule->scheduled_date}" .
                        ($schedule->scheduled_time ? " at {$schedule->scheduled_time}" : '') .
                        " at {$schedule->venue}. Please notify and coordinate with the listed beneficiaries.",
                    route('barangay.pension_no_show_schedules')
                );
            }

            DB::table('pension_no_show_schedules')
                ->where('pension_no_show_schedules.id', $scheduleId)
                ->update([
                    'federation_forwarded_by' => session('admin_id'),
                    'federation_forwarded_at' => now(),
                    'updated_at' => now(),
                ]);
        });

        // The seniors themselves hear when and where to claim, after the schedule is saved.
        rescue(fn () => app(\App\Services\AllowanceReleaseNotices::class)->followUp($scheduleId), null, true);

        return redirect()
            ->route('admin.federation.pension_no_show_schedules')
            ->with('success', 'The follow-up schedule was sent to the affected Barangay Presidents.');
    }

    public function barangayIndex()
    {
        $barangayId = $this->barangayId();

        $beneficiaries = DB::table('pension_no_show_schedules')
            ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
            ->join('pension_no_show_schedule_beneficiaries as members', 'members.schedule_id', '=', 'pension_no_show_schedules.id')
            ->join('allowances', 'members.allowance_id', '=', 'allowances.id')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('pension_no_show_follow_up_claims as follow_up_claims', function ($join) {
                $join->on('follow_up_claims.allowance_id', '=', 'allowances.id')
                    ->on('follow_up_claims.schedule_id', '=', 'pension_no_show_schedules.id');
            })
            ->leftJoin('pension_no_show_barangay_reports as reports', function ($join) use ($barangayId) {
                $join->on('reports.schedule_id', '=', 'pension_no_show_schedules.id')
                    ->where('reports.barangay_id', '=', $barangayId);
            })
            ->leftJoin('pension_no_show_report_items as report_items', function ($join) {
                $join->on('report_items.report_id', '=', 'reports.id')
                    ->on('report_items.allowance_id', '=', 'members.allowance_id');
            })
            ->whereNotNull('pension_no_show_schedules.federation_forwarded_at')
            ->where('members.barangay_id', $barangayId)
            ->where('allowances.status', 'No Show')
            ->orderBy('pension_no_show_schedules.scheduled_date')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get([
                'pension_no_show_schedules.id as schedule_id',
                'pension_no_show_schedules.scheduled_date',
                'pension_no_show_schedules.scheduled_time',
                'pension_no_show_schedules.venue',
                'pension_no_show_schedules.notes',
                'pension_no_show_schedules.federation_forwarded_at',
                'pension_no_show_schedules.id',
                'allowance_releases.title as release_title',
                'members.barangay_id as scheduled_barangay_id',
                'allowances.allowance_release_id',
                'allowances.id as allowance_id',
                'allowances.amount',
                'follow_up_claims.id as follow_up_claim_id',
                'follow_up_claims.claimed_at as follow_up_claimed_at',
                'follow_up_claims.representative_name',
                ...$this->followUpDetailColumns(),
                'reports.id as report_id',
                'reports.submitted_at as report_submitted_at',
                'report_items.outcome as report_outcome',
                'seniors.osca_id_no',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
            ])
            ->groupBy('schedule_id');
        $releaseIds = $beneficiaries->flatten()->pluck('allowance_release_id')->unique()->values();
        $cycleNumbers = [];
        DB::table('pension_no_show_schedules')
            ->whereIn('allowance_release_id', $releaseIds)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get(['id', 'allowance_release_id'])
            ->groupBy('allowance_release_id')
            ->each(function ($releaseSchedules) use (&$cycleNumbers) {
                foreach ($releaseSchedules->values() as $index => $schedule) {
                    $cycleNumbers[$schedule->id] = $index + 1;
                }
            });
        $beneficiaries->each(function ($rows) use ($cycleNumbers) {
            $rows->each(function ($beneficiary) use ($cycleNumbers) {
                $beneficiary->cycle_number = $cycleNumbers[$beneficiary->schedule_id] ?? null;
            });
        });

        return view('barangay.pension_no_show_schedules', compact('beneficiaries'));
    }

    public function recordFollowUpClaim(Request $request, int $scheduleId, int $allowanceId)
    {
        $barangayId = $this->barangayId();
        // Relation and proof are kept once the columns exist (migration 2026_12_31_000001).
        $hasDetails = \Illuminate\Support\Facades\Schema::hasColumn('pension_no_show_follow_up_claims', 'proof_document_path');
        $needs = $hasDetails ? 'required_if:claimed_by_representative,1|nullable' : 'nullable';
        $validated = $request->validate([
            'claimed_by_representative' => 'nullable|boolean',
            'representative_name' => [
                \Illuminate\Validation\Rule::requiredIf(
                    fn () => $request->boolean('claimed_by_representative')
                ),
                'nullable',
                'string',
                'max:255',
            ],
            // Who the representative is to the senior, and the signed authorization with their ID.
            'representative_relation' => $needs . '|string|max:80',
            'proof' => $needs . '|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
        ], [
            'representative_relation.required_if' => 'Choose who the representative is to the senior.',
            'proof.required_if' => 'Attach a photo or scan of the signed authorization form and the representative\'s ID.',
            'proof.mimes' => 'The proof must be a photo or a PDF scan.',
        ]);
        $claimedByRepresentative = $request->boolean('claimed_by_representative');
        $proofPath = $hasDetails && $claimedByRepresentative && $request->hasFile('proof')
            ? SeniorFiles::store($request->file('proof'), 'documents/payouts')
            : null;

        try {
            DB::transaction(function () use ($scheduleId, $allowanceId, $barangayId, $validated, $claimedByRepresentative, $hasDetails, $proofPath) {
                $schedule = DB::table('pension_no_show_schedules')
                    ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
                    ->where('pension_no_show_schedules.id', $scheduleId)
                    ->where('allowance_releases.release_type', 'pension')
                    ->whereNotNull('federation_forwarded_at')
                    ->select('pension_no_show_schedules.*')
                    ->lockForUpdate()
                    ->first();
                abort_if(!$schedule, 404);
                abort_if($schedule->scheduled_date > today()->toDateString(), 409, 'The follow-up collection date has not arrived.');
                abort_if(DB::table('pension_no_show_barangay_reports')
                    ->where('schedule_id', $scheduleId)
                    ->where('barangay_id', $barangayId)
                    ->exists(), 409, 'The Barangay report has already been submitted.');
                abort_if(DB::table('pension_no_show_consolidations')->where('schedule_id', $scheduleId)->exists(), 409, 'The report has already been consolidated.');

                $allowance = DB::table('allowances')
                    ->join('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
                    ->join('pension_no_show_schedule_beneficiaries as members', function ($join) use ($scheduleId) {
                        $join->on('members.allowance_id', '=', 'allowances.id')
                            ->where('members.schedule_id', '=', $scheduleId);
                    })
                    ->where('allowances.id', $allowanceId)
                    ->where('allowances.allowance_release_id', $schedule->allowance_release_id)
                    ->where('allowances.status', 'No Show')
                    ->where('allowance_releases.release_type', 'pension')
                    ->where('members.barangay_id', $barangayId)
                    ->select('allowances.id', 'allowances.senior_id', 'allowances.amount', 'allowance_releases.title')
                    ->lockForUpdate()
                    ->first();
                abort_if(!$allowance, 404);
                $priorClaim = DB::table('pension_no_show_follow_up_claims')
                    ->where('allowance_id', $allowanceId)
                    ->lockForUpdate()
                    ->first();
                abort_if($priorClaim, 409, 'A follow-up settlement was already recorded for this beneficiary.');

                $representativeName = $claimedByRepresentative
                    ? trim($validated['representative_name'])
                    : null;

                DB::table('pension_no_show_follow_up_claims')->insert([
                    'schedule_id' => $scheduleId,
                    'allowance_id' => $allowance->id,
                    'senior_id' => $allowance->senior_id,
                    'barangay_id' => $barangayId,
                    'amount' => $allowance->amount,
                    'representative_name' => $representativeName,
                    'claimed_at' => now(),
                    'recorded_by' => session('admin_id'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ] + ($hasDetails ? [
                    'representative_relation' => $claimedByRepresentative ? trim((string) $validated['representative_relation']) : null,
                    'proof_document_path' => $proofPath,
                ] : []));

                app(AuditLogService::class)->log(
                    'pension_follow_up_claim_recorded',
                    'allowance',
                    $allowance->id,
                    $allowance->title,
                    'A late settlement was recorded for the original pension entitlement ('
                        . ($claimedByRepresentative
                            ? 'claimed by representative ' . $representativeName . (filled($validated['representative_relation'] ?? null) ? ' (' . trim($validated['representative_relation']) . ')' : '') . ' with authorization proof'
                            : 'claimed by the senior in person')
                        . '); the original No Show record was preserved.'
                );

                return true;
            });
        } catch (\Throwable $e) {
            if ($proofPath && ($disk = SeniorFiles::diskFor($proofPath))) {
                \Illuminate\Support\Facades\Storage::disk($disk)->delete($proofPath);
            }
            throw $e;
        }

        return back()->with('success', 'The follow-up claim was recorded without changing the original No Show record.');
    }

    public function submitBarangayReport(Request $request, int $scheduleId)
    {
        $barangayId = $this->barangayId();
        $validated = $request->validate([
            'outcomes' => 'required|array|min:1',
            'outcomes.*' => 'required|in:claimed,not_claimed',
        ]);

        DB::transaction(function () use ($scheduleId, $barangayId, $validated) {
            $schedule = DB::table('pension_no_show_schedules')
                ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
                ->where('pension_no_show_schedules.id', $scheduleId)
                ->where('allowance_releases.release_type', 'pension')
                ->whereNotNull('federation_forwarded_at')
                ->select('pension_no_show_schedules.*')
                ->lockForUpdate()
                ->first();
            abort_if(!$schedule, 404);
            abort_if($schedule->scheduled_date > today()->toDateString(), 409, 'The follow-up collection date has not arrived.');
            abort_if(DB::table('pension_no_show_barangay_reports')
                ->where('schedule_id', $scheduleId)
                ->where('barangay_id', $barangayId)
                ->exists(), 409, 'The Barangay report has already been submitted.');
            abort_if(DB::table('pension_no_show_consolidations')->where('schedule_id', $scheduleId)->exists(), 409, 'The report has already been consolidated.');

            $allowanceIds = DB::table('pension_no_show_schedule_beneficiaries as members')
                ->join('allowances', 'allowances.id', '=', 'members.allowance_id')
                ->where('members.schedule_id', $scheduleId)
                ->where('members.barangay_id', $barangayId)
                ->where('allowances.status', 'No Show')
                ->whereNotExists(function ($query) {
                    $query->selectRaw('1')
                        ->from('pension_no_show_follow_up_claims as prior_claims')
                        ->whereColumn('prior_claims.allowance_id', 'members.allowance_id')
                        ->whereColumn('prior_claims.schedule_id', '<>', 'members.schedule_id');
                })
                ->orderBy('members.allowance_id')
                ->lockForUpdate()
                ->pluck('members.allowance_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            abort_if(!$allowanceIds, 404, 'No original No Show records are assigned to this Barangay.');
            $outcomeIds = array_map('intval', array_keys($validated['outcomes']));
            sort($outcomeIds);
            $expectedIds = $allowanceIds;
            sort($expectedIds);
            abort_if($outcomeIds !== $expectedIds, 422, 'Submit an outcome for every original No Show record in this Barangay.');

            $claims = DB::table('pension_no_show_follow_up_claims')
                ->where('schedule_id', $scheduleId)
                ->where('barangay_id', $barangayId)
                ->whereIn('allowance_id', $allowanceIds)
                ->pluck('allowance_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            foreach ($validated['outcomes'] as $allowanceId => $outcome) {
                abort_if(
                    ($outcome === 'claimed') !== in_array((int) $allowanceId, $claims, true),
                    422,
                    'Reported outcomes must match the recorded follow-up claims.'
                );
            }

            $reportId = DB::table('pension_no_show_barangay_reports')->insertGetId([
                'schedule_id' => $scheduleId,
                'barangay_id' => $barangayId,
                'submitted_by' => session('admin_id'),
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $items = [];
            foreach ($validated['outcomes'] as $allowanceId => $outcome) {
                $items[] = [
                    'report_id' => $reportId,
                    'allowance_id' => (int) $allowanceId,
                    'outcome' => $outcome,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('pension_no_show_report_items')->insert($items);

            app(AuditLogService::class)->log(
                'pension_no_show_report_submitted',
                'pension_no_show_schedule',
                $scheduleId,
                "Barangay {$barangayId}",
                'Barangay no-show outcomes submitted for Federation consolidation.'
            );

            Notification::notifyAdminsForRole(
                'federation_president',
                'pension_no_show_report',
                'Barangay no-show outcome report submitted',
                "A Barangay submitted its no-show outcome report for schedule {$scheduleId}.",
                route('admin.federation.pension_no_show_schedules')
            );

        });

        return back()->with('success', 'The Barangay no-show outcome report was submitted to Federation.');
    }

    public function consolidateReports(int $scheduleId)
    {
        DB::transaction(function () use ($scheduleId) {
            $schedule = DB::table('pension_no_show_schedules')
                ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
                ->where('pension_no_show_schedules.id', $scheduleId)
                ->where('allowance_releases.release_type', 'pension')
                ->whereNotNull('federation_forwarded_at')
                ->select('pension_no_show_schedules.*')
                ->lockForUpdate()
                ->first();
            abort_if(!$schedule, 404);
            abort_if(DB::table('pension_no_show_consolidations')->where('schedule_id', $scheduleId)->exists(), 409, 'The reports have already been consolidated.');

            $affectedBarangayIds = DB::table('pension_no_show_schedule_beneficiaries')
                ->where('schedule_id', $scheduleId)
                ->distinct()
                ->orderBy('barangay_id')
                ->pluck('barangay_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            abort_if(!$affectedBarangayIds, 409, 'There are no Barangays with original No Show records to consolidate.');

            $reports = DB::table('pension_no_show_barangay_reports')
                ->where('schedule_id', $scheduleId)
                ->whereIn('barangay_id', $affectedBarangayIds)
                ->orderBy('barangay_id')
                ->get(['id', 'barangay_id']);
            abort_if($reports->count() !== count($affectedBarangayIds), 409, 'Every affected Barangay must submit its outcome report before consolidation.');

            $release = DB::table('allowance_releases')
                ->where('id', $schedule->allowance_release_id)
                ->first(['title', 'date_released']);

            $reportRows = DB::table('pension_no_show_report_items as report_items')
                ->join('pension_no_show_barangay_reports as reports', 'report_items.report_id', '=', 'reports.id')
                ->join('pension_no_show_schedule_beneficiaries as members', function ($join) use ($scheduleId) {
                    $join->on('members.schedule_id', '=', 'reports.schedule_id')
                        ->on('members.allowance_id', '=', 'report_items.allowance_id')
                        ->on('members.barangay_id', '=', 'reports.barangay_id')
                        ->where('members.schedule_id', '=', $scheduleId);
                })
                ->join('allowances', 'report_items.allowance_id', '=', 'allowances.id')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->join('barangays', 'reports.barangay_id', '=', 'barangays.id')
                ->leftJoin('pension_no_show_follow_up_claims as follow_up_claims', function ($join) use ($scheduleId) {
                    $join->on('follow_up_claims.allowance_id', '=', 'report_items.allowance_id')
                        ->where('follow_up_claims.schedule_id', '=', $scheduleId);
                })
                ->where('reports.schedule_id', $scheduleId)
                ->orderBy('barangays.name')
                ->orderBy('seniors.last_name')
                ->orderBy('seniors.first_name')
                ->get([
                    'reports.id as report_id',
                    'reports.barangay_id',
                    'reports.submitted_at',
                    'barangays.name as barangay_name',
                    'report_items.allowance_id',
                    'report_items.outcome',
                    'allowances.amount',
                    'seniors.osca_id_no',
                    'seniors.first_name',
                    'seniors.middle_name',
                    'seniors.last_name',
                    'follow_up_claims.claimed_at as follow_up_claimed_at',
                    'follow_up_claims.representative_name',
                    ...$this->followUpDetailColumns(),
                ]);

            $reportSnapshot = [
                'release_title' => $release->title,
                'release_date' => $release->date_released,
                'scheduled_date' => $schedule->scheduled_date,
                'venue' => $schedule->venue,
                'barangays' => $reportRows->groupBy('barangay_id')->map(function ($rows) {
                    $first = $rows->first();
                    return [
                        'name' => $first->barangay_name,
                        'submitted_at' => $first->submitted_at,
                        'items' => $rows->map(fn ($row) => [
                            'allowance_id' => (int) $row->allowance_id,
                            'osca_id_no' => $row->osca_id_no,
                            'senior_name' => trim(implode(' ', array_filter([
                                $row->first_name,
                                $row->middle_name,
                                $row->last_name,
                            ]))),
                            'amount' => (float) $row->amount,
                            'outcome' => $row->outcome,
                            'follow_up_claimed_at' => $row->follow_up_claimed_at,
                            'representative_name' => $row->representative_name,
                            'representative_relation' => $row->representative_relation ?? null,
                        ])->all(),
                    ];
                })->values()->all(),
            ];

            DB::table('pension_no_show_consolidations')->insert([
                'schedule_id' => $scheduleId,
                'included_report_ids' => json_encode($reports->pluck('id')->all(), JSON_THROW_ON_ERROR),
                'report_snapshot' => json_encode($reportSnapshot, JSON_THROW_ON_ERROR),
                'consolidated_by' => session('admin_id'),
                'consolidated_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(AuditLogService::class)->log(
                'pension_no_show_reports_consolidated',
                'pension_no_show_schedule',
                $scheduleId,
                null,
                'Federation consolidated all affected Barangay outcome reports.'
            );

            Notification::notifyAdminsForRole(
                'head_admin',
                'pension_no_show_consolidated',
                'Pension no-show reports ready for review',
                "All affected Barangays submitted outcome reports for schedule {$scheduleId}.",
                route('admin.head.pension_no_show_schedules')
            );
        });

        return back()->with('success', 'All affected Barangay reports were consolidated and sent to OSCA Head for review.');
    }

    public function reviewConsolidation(int $scheduleId)
    {
        DB::transaction(function () use ($scheduleId) {
            $consolidation = DB::table('pension_no_show_consolidations')
                ->where('schedule_id', $scheduleId)
                ->lockForUpdate()
                ->first();
            abort_if(!$consolidation, 404, 'No consolidated report is ready for review.');
            abort_if($consolidation->reviewed_at, 409, 'This consolidated report was already reviewed.');

            DB::table('pension_no_show_consolidations')
                ->where('id', $consolidation->id)
                ->whereNull('reviewed_at')
                ->update([
                    'reviewed_by' => session('admin_id'),
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);

            app(AuditLogService::class)->log(
                'pension_no_show_report_reviewed',
                'pension_no_show_schedule',
                $scheduleId,
                null,
                'OSCA Head reviewed the consolidated pension no-show report.'
            );
        });
        $held = $this->notifyHeldAtOffice($scheduleId);

        return back()->with('success', 'The consolidated report was marked reviewed.'
            . ($held > 0 ? " {$held} unclaimed pension(s) are now held at the OSCA Office until claimed." : ''));
    }

    /**
     * After the review, whoever still did not claim keeps the pension held at the OSCA Office
     * (decided by OSCA). Tells those seniors and the Encoder, who records the claim.
     */
    private function notifyHeldAtOffice(int $scheduleId): int
    {
        if (!\App\Services\PensionHeldAtOffice::ready()) {
            return 0;
        }
        $held = \App\Services\PensionHeldAtOffice::query()
            ->where('schedules.id', $scheduleId)
            ->get(['allowances.senior_id', 'releases.title']);
        if ($held->isEmpty()) {
            return 0;
        }
        $title = (string) $held->first()->title;
        Notification::notifySeniors(
            $held->pluck('senior_id')->map(fn ($id) => (int) $id)->unique()->all(),
            'pension_held_at_office',
            'Naka-hold sa OSCA Office ang iyong pension',
            "Hindi mo pa nakukuha ang iyong pension ({$title}). Naka-hold ito sa OSCA Office hanggang makuha mo. Puwede mo itong kunin doon sa anumang araw na bukas ang opisina. Dalhin ang iyong OSCA ID. Kung representative ang kukuha, dalhin ang authorization letter at ID ng representative."
        );
        Notification::notifyAdminsForRole(
            'encoder',
            'pension_held_at_office',
            'Pensions held at the office',
            "{$held->count()} unclaimed pension(s) from \"{$title}\" are now held at the OSCA Office. Record the claim when the senior comes.",
            route('admin.encoder.pension_held')
        );

        return $held->count();
    }

    public function reviewReleaseReport(int $releaseId)
    {
        DB::transaction(function () use ($releaseId) {
            $release = $this->lockNoShowFreePensionRelease($releaseId);
            abort_if(
                DB::table('pension_release_report_submissions')
                    ->where('allowance_release_id', $releaseId)
                    ->lockForUpdate()
                    ->exists(),
                409,
                'This pension release report was already reviewed.'
            );

            DB::table('pension_release_report_submissions')->insert([
                'allowance_release_id' => $releaseId,
                'reviewed_by' => session('admin_id'),
                'reviewed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            app(AuditLogService::class)->log(
                'pension_release_report_reviewed',
                'allowance_release',
                $releaseId,
                $release->title,
                'OSCA Head reviewed the pension release report with no original no-show beneficiaries.'
            );
        });

        return redirect()
            ->route('admin.head.pension_no_show_schedules')
            ->with('success', 'The pension release report was marked reviewed.');
    }

    public function printConsolidatedReport(int $scheduleId)
    {
        $consolidation = DB::table('pension_no_show_consolidations')
            ->where('schedule_id', $scheduleId)
            ->first();
        abort_if(!$consolidation, 404, 'No consolidated report is available to print.');

        $snapshot = json_decode($consolidation->report_snapshot, true, 512, JSON_THROW_ON_ERROR);

        return Pdf::loadView('admin.head.reports.pension_no_show_consolidated_pdf', compact('snapshot'))
            ->setPaper('a4', 'landscape')
            ->download("pension-no-show-outcomes-{$scheduleId}.pdf");
    }

    /** Relation and proof of a late settlement, once the columns exist. */
    private function followUpDetailColumns(): array
    {
        return \Illuminate\Support\Facades\Schema::hasColumn('pension_no_show_follow_up_claims', 'proof_document_path')
            ? ['follow_up_claims.representative_relation', 'follow_up_claims.proof_document_path']
            : [];
    }

    private function barangayId(): int
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not assigned to a Barangay.');

        return (int) $account->barangay_id;
    }

    private function lockNoShowFreePensionRelease(int $releaseId): object
    {
        $release = DB::table('allowance_releases')
            ->where('id', $releaseId)
            ->where('release_type', 'pension')
            ->where('archived', 1)
            ->lockForUpdate()
            ->first();
        abort_if(!$release, 404);

        $counts = DB::table('allowances')
            ->where('allowance_release_id', $releaseId)
            ->selectRaw('COUNT(*) as beneficiary_count')
            ->selectRaw("SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count")
            ->selectRaw("SUM(CASE WHEN status = 'No Show' THEN 1 ELSE 0 END) as no_show_count")
            ->first();
        $beneficiaryCount = (int) $counts->beneficiary_count;
        abort_if(
            $beneficiaryCount === 0
                || (int) $counts->claimed_count !== $beneficiaryCount
                || (int) $counts->no_show_count !== 0,
            409,
            'This release is not eligible for the no-show-free report workflow.'
        );

        return $release;
    }
}
