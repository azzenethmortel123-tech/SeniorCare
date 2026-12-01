<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\AllowanceBudgetAllocator;
use App\Services\SocialPensionRosterService;
use Illuminate\Http\Request;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LguRosterController extends Controller
{
    public function index(Request $request, SocialPensionRosterService $roster)
    {
        $imports = $roster->importsForOwner((int) session('admin_id'));
        $selectedBatch = null;

        if ($request->filled('import_id')) {
            $batchId = (int) $request->input('import_id');
            abort_unless($imports->contains('id', $batchId), 404);
            $selectedBatch = $roster->previewBatch($batchId);
        }

        return view('admin.lgu.roster-imports', compact('imports', 'selectedBatch'));
    }

    public function upload(Request $request, SocialPensionRosterService $roster)
    {
        $validated = $request->validate([
            'roster_file' => 'required|file|mimes:xlsx|max:10240',
        ]);

        try {
            $batchId = $roster->preview($validated['roster_file'], (int) session('admin_id'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['roster_file' => $exception->getMessage()]);
        }

        return redirect()->route('admin.lgu.rosters', ['import_id' => $batchId])
            ->with('success', 'The roster was processed. Review and correct the rows before submitting it to OSCA.');
    }

    public function updateEntry(Request $request, int $batchId, int $entryId, SocialPensionRosterService $roster)
    {
        $validated = $request->validate([
            'provided_osca_id' => 'nullable|string|max:80',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'last_name' => 'required|string|max:255',
            'birthdate' => 'required|date',
        ]);

        abort_unless($roster->editEntry($batchId, $entryId, $validated, (int) session('admin_id')), 404);

        return redirect()->route('admin.lgu.rosters', ['import_id' => $batchId])
            ->with('success', 'The row was updated and re-matched against OSCA records.');
    }

    public function submit(Request $request, int $batchId, SocialPensionRosterService $roster, AllowanceBudgetAllocator $allocator)
    {
        $validated = $request->validate([
            'release_title' => 'required|string|max:255',
            'funding_level' => 'required|in:' . implode(',', array_keys(config('portal_content.allowance_funding_levels'))),
            'funding_agency' => 'required_if:funding_level,government_agency|nullable|string|max:150',
            'total_budget' => 'required|numeric|min:0.01|max:9999999999.99',
            'social_pension_monthly_amount' => [
                'required',
                'numeric',
                'min:' . config('social_pension.minimum_monthly_stipend'),
                'max:999999.99',
            ],
            'social_pension_coverage_months' => 'required|integer|min:1|max:12',
        ]);

        $batch = $roster->previewBatch($batchId);
        abort_unless($batch && (int) $batch->created_by === (int) session('admin_id'), 404);

        try {
            $allocator->fixedMonthlyStipend(
                $validated['total_budget'],
                $validated['social_pension_monthly_amount'],
                (int) $validated['social_pension_coverage_months'],
                (int) $batch->matched_count
            );
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['total_budget' => $exception->getMessage()])->withInput();
        }

        abort_unless($roster->submitBatch($batchId, (int) session('admin_id'), $validated), 409);

        Notification::notifyAdminsForRole(
            'head_admin',
            'pension_roster_submitted',
            'LGU pension roster to review',
            "The LGU submitted the roster \"{$validated['release_title']}\" ({$batch->matched_count} matched seniors). Review it, then schedule the release or return it with a note.",
            route('admin.head.allowances.create', ['roster_import_id' => $batchId])
        );

        return redirect()->route('admin.lgu.rosters', ['import_id' => $batchId])
            ->with('success', 'The roster was submitted to OSCA Head for review.');
    }

    public function downloadTemplate()
    {
        abort_unless(class_exists(\ZipArchive::class), 500, 'The XLSX template requires the PHP ZipArchive extension.');

        $path = tempnam(sys_get_temp_dir(), 'lgu-pension-roster-template-');
        if ($path === false) {
            throw new RuntimeException('The XLSX template could not be created.');
        }

        $zip = new \ZipArchive();
        $opened = $zip->open($path, \ZipArchive::OVERWRITE) === true;
        if (!$opened) {
            unlink($path);
            throw new RuntimeException('The XLSX template archive could not be opened.');
        }

        try {
            $files = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    . '<Default Extension="xml" ContentType="application/xml"/>'
                    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                    . '</Types>',
                '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                    . '</Relationships>',
                'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                    . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    . '<sheets><sheet name="Pension Roster" sheetId="1" r:id="rId1"/></sheets>'
                    . '</workbook>',
                'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                    . '</Relationships>',
                'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                    . '<sheetData><row r="1">'
                    . '<c r="A1" t="inlineStr"><is><t>OSCA ID No</t></is></c>'
                    . '<c r="B1" t="inlineStr"><is><t>First Name</t></is></c>'
                    . '<c r="C1" t="inlineStr"><is><t>Middle Name</t></is></c>'
                    . '<c r="D1" t="inlineStr"><is><t>Last Name</t></is></c>'
                    . '<c r="E1" t="inlineStr"><is><t>Birthdate</t></is></c>'
                    . '</row></sheetData></worksheet>',
            ];

            foreach ($files as $name => $contents) {
                if (!$zip->addFromString($name, $contents)) {
                    throw new RuntimeException('The XLSX template could not be written.');
                }
            }

            if (!$zip->close()) {
                throw new RuntimeException('The XLSX template archive could not be finalized.');
            }

            $workbook = file_get_contents($path);
            if ($workbook === false) {
                throw new RuntimeException('The XLSX template could not be read.');
            }
        } finally {
            if ($zip->status !== \ZipArchive::ER_OK) {
                $zip->close();
            }
            if (file_exists($path)) {
                unlink($path);
            }
        }

        return response()->streamDownload(
            static fn () => print($workbook),
            'lgu-social-pension-roster-template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }

    public function pensionReports(Request $request)
    {
        $releases = DB::table('allowance_releases')
            ->where('release_type', 'pension')
            ->where('archived', 1)
            ->orderByDesc('date_released')
            ->orderByDesc('id')
            ->get();

        $summaryByRelease = DB::table('allowances')
            ->whereIn('allowance_release_id', $releases->pluck('id'))
            ->groupBy('allowance_release_id')
            ->select('allowance_release_id')
            ->selectRaw('COUNT(*) as beneficiary_count')
            ->selectRaw("SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count")
            ->selectRaw("SUM(CASE WHEN status = 'No Show' THEN 1 ELSE 0 END) as no_show_count")
            ->get()
            ->keyBy('allowance_release_id');

        $releases->each(function ($release) use ($summaryByRelease) {
            $summary = $summaryByRelease->get($release->id);
            $release->beneficiary_count = (int) ($summary->beneficiary_count ?? 0);
            $release->claimed_count = (int) ($summary->claimed_count ?? 0);
            $release->no_show_count = (int) ($summary->no_show_count ?? 0);
            $release->final_report_submission = $this->finalPensionReportSubmission(
                (int) $release->id,
                $release->beneficiary_count,
                $release->claimed_count,
                $release->no_show_count
            );
        });

        $allSchedulesByRelease = DB::table('pension_no_show_schedules')
            ->whereIn('allowance_release_id', $releases->pluck('id'))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->groupBy('allowance_release_id');
        $allSchedulesByRelease->each(function ($schedules) {
            $schedules->each(function ($schedule, $index) {
                $schedule->cycle_number = $index + 1;
            });
        });

        $submittedFollowUpsByRelease = DB::table('pension_no_show_schedules')
            ->join('allowance_releases', 'pension_no_show_schedules.allowance_release_id', '=', 'allowance_releases.id')
            ->join('pension_no_show_consolidations', 'pension_no_show_consolidations.schedule_id', '=', 'pension_no_show_schedules.id')
            ->whereIn('allowance_releases.id', $releases->pluck('id'))
            ->whereNotNull('pension_no_show_consolidations.reviewed_at')
            ->whereNotNull('pension_no_show_consolidations.submitted_to_lgu_at')
            ->select(
                'pension_no_show_schedules.*',
                'pension_no_show_consolidations.report_snapshot',
                'pension_no_show_consolidations.submitted_to_lgu_at',
                'pension_no_show_consolidations.submission_reference',
                'allowance_releases.id as release_id'
            )
            ->orderBy('pension_no_show_schedules.created_at')
            ->orderBy('pension_no_show_schedules.id')
            ->get()
            ->each(function ($followUp) {
                $followUp->report_snapshot = json_decode($followUp->report_snapshot, true, 512, JSON_THROW_ON_ERROR);
            })
            ->groupBy('release_id');
        $submittedFollowUpsByRelease->each(function ($followUps, $releaseId) use ($allSchedulesByRelease) {
            $cycleNumbers = $allSchedulesByRelease->get($releaseId, collect())->keyBy('id');
            $followUps->each(function ($followUp) use ($cycleNumbers) {
                $followUp->cycle_number = $cycleNumbers->get($followUp->id)?->cycle_number;
            });
        });
        $schedulesByRelease = $allSchedulesByRelease->map(fn ($schedules) => $schedules->last());
        $followUpsByRelease = $submittedFollowUpsByRelease->map(fn ($followUps) => $followUps->last());

        $selectedRelease = null;
        $reportRows = collect();
        $followUp = null;
        $schedule = null;
        $finalReportSubmission = null;
        $canScheduleFollowUp = false;
        if ($request->filled('release_id')) {
            $selectedRelease = $releases->firstWhere('id', (int) $request->input('release_id'));
            abort_if(!$selectedRelease, 404);
            $followUp = $followUpsByRelease->get($selectedRelease->id);
            $schedule = $schedulesByRelease->get($selectedRelease->id);
            $finalReportSubmission = $selectedRelease->final_report_submission;
            $canScheduleFollowUp = !$schedule
                || ($followUp && (int) $followUp->id === (int) $schedule->id);

            if ($finalReportSubmission) {
                $reportRows = $this->itemizedPensionReport(
                    (int) $selectedRelease->id,
                    $submittedFollowUpsByRelease->get($selectedRelease->id, collect())
                );
            }
        }

        return view('admin.lgu.pension-reports', compact(
            'releases',
            'selectedRelease',
            'reportRows',
            'followUp',
            'schedule',
            'canScheduleFollowUp',
            'finalReportSubmission',
            'followUpsByRelease',
            'schedulesByRelease',
            'allSchedulesByRelease',
            'submittedFollowUpsByRelease'
        ));
    }

    public function printPensionReport(int $releaseId)
    {
        $release = DB::table('allowance_releases')
        ->where('id', $releaseId)
        ->where('release_type', 'pension')
        ->where('archived', 1)
        ->first();
        abort_if(!$release, 404);

        $summaryRows = DB::table('allowances')
            ->where('allowance_release_id', $release->id)
            ->selectRaw('COUNT(*) as beneficiary_count')
            ->selectRaw("SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count")
            ->selectRaw("SUM(CASE WHEN status = 'No Show' THEN 1 ELSE 0 END) as no_show_count")
            ->first();
        $summary = [
            'beneficiary_count' => (int) $summaryRows->beneficiary_count,
            'claimed_count' => (int) $summaryRows->claimed_count,
            'no_show_count' => (int) $summaryRows->no_show_count,
        ];
        $finalReportSubmission = $this->finalPensionReportSubmission(
            (int) $release->id,
            $summary['beneficiary_count'],
            $summary['claimed_count'],
            $summary['no_show_count']
        );
        abort_if(!$finalReportSubmission, 404, 'The final pension report is not available until OSCA Head review and LGU submission are recorded.');

        $followUpCycles = $this->submittedPensionFollowUpCycles((int) $release->id);
        $followUp = $followUpCycles->last();
        $reportRows = $this->itemizedPensionReport(
            (int) $release->id,
            $followUpCycles
        );

        return Pdf::loadView('admin.lgu.pension-report-pdf', compact(
            'release',
            'summary',
            'reportRows',
            'followUp',
            'followUpCycles',
            'finalReportSubmission'
        ))
        ->setPaper('a4', 'portrait')
        ->download("pension-release-{$release->id}-no-show-report.pdf");
    }

    private function finalPensionReportSubmission(
        int $releaseId,
        int $beneficiaryCount,
        int $claimedCount,
        int $noShowCount
    ): ?object {
        if ($noShowCount > 0) {
            $latestSchedule = DB::table('pension_no_show_schedules')
                ->where('allowance_release_id', $releaseId)
                ->orderByDesc('created_at')
                ->orderByDesc('id')
                ->first(['id']);
            if (!$latestSchedule) {
                return null;
            }

            return DB::table('pension_no_show_schedules')
                ->join('pension_no_show_consolidations', 'pension_no_show_consolidations.schedule_id', '=', 'pension_no_show_schedules.id')
                ->where('pension_no_show_schedules.id', $latestSchedule->id)
                ->whereNotNull('pension_no_show_consolidations.reviewed_at')
                ->whereNotNull('pension_no_show_consolidations.submitted_to_lgu_at')
                ->select(
                    'pension_no_show_consolidations.reviewed_at',
                    'pension_no_show_consolidations.submitted_to_lgu_at',
                    'pension_no_show_consolidations.submission_reference'
                )
                ->first();
        }

        if ($beneficiaryCount === 0 || $claimedCount !== $beneficiaryCount) {
            return null;
        }

        return DB::table('pension_release_report_submissions')
            ->where('allowance_release_id', $releaseId)
            ->whereNotNull('reviewed_at')
            ->whereNotNull('submitted_to_lgu_at')
            ->first([
                'reviewed_at',
                'submitted_to_lgu_at',
                'submission_reference',
            ]);
    }

    private function submittedPensionFollowUpCycles(int $releaseId)
    {
        $schedules = DB::table('pension_no_show_schedules')
            ->where('allowance_release_id', $releaseId)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->values();
        return DB::table('pension_no_show_schedules')
            ->join('pension_no_show_consolidations', 'pension_no_show_consolidations.schedule_id', '=', 'pension_no_show_schedules.id')
            ->where('pension_no_show_schedules.allowance_release_id', $releaseId)
            ->whereNotNull('pension_no_show_consolidations.reviewed_at')
            ->whereNotNull('pension_no_show_consolidations.submitted_to_lgu_at')
            ->orderBy('pension_no_show_schedules.created_at')
            ->orderBy('pension_no_show_schedules.id')
            ->get([
                'pension_no_show_schedules.id',
                'pension_no_show_consolidations.report_snapshot',
                'pension_no_show_consolidations.submitted_to_lgu_at',
                'pension_no_show_consolidations.submission_reference',
            ])
            ->each(function ($cycle) use ($schedules) {
                $cycle->report_snapshot = json_decode($cycle->report_snapshot, true, 512, JSON_THROW_ON_ERROR);
                $cycle->cycle_number = $schedules->search(fn ($schedule) => (int) $schedule->id === (int) $cycle->id) + 1;
            });
    }

    private function itemizedPensionReport(int $releaseId, $followUpCycles)
    {
        $followUpItems = $followUpCycles
            ->flatMap(function ($cycle) {
                return collect($cycle->report_snapshot['barangays'] ?? [])
                    ->flatMap(function ($barangay) use ($cycle) {
                        return collect($barangay['items'] ?? [])->map(function ($item) use ($cycle, $barangay) {
                            $item['cycle_number'] = $cycle->cycle_number;
                            $item['barangay_name'] = $barangay['name'] ?? null;
                            return $item;
                        });
                    });
            })
            ->groupBy(fn ($item) => (int) $item['allowance_id']);

        return DB::table('allowances')
            ->leftJoin('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('allowances.allowance_release_id', $releaseId)
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get([
                'allowances.id as allowance_id',
                'allowances.amount',
                'allowances.status as original_status',
                'allowances.claimed_at as original_claimed_at',
                'allowances.representative_name as original_representative_name',
                'seniors.osca_id_no',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name',
            ])
            ->map(function ($beneficiary) use ($followUpItems) {
                $beneficiary->follow_up_outcomes = $followUpItems->get((int) $beneficiary->allowance_id, collect())->values();
                $latestOutcome = $beneficiary->follow_up_outcomes->last();
                $beneficiary->follow_up_outcome = $latestOutcome['outcome'] ?? null;
                $beneficiary->follow_up_claimed_at = $latestOutcome['follow_up_claimed_at'] ?? null;
                $beneficiary->follow_up_representative_name = $latestOutcome['representative_name'] ?? null;
                $beneficiary->settlement_status = $beneficiary->follow_up_outcomes->contains(fn ($item) => $item['outcome'] === 'claimed')
                    ? 'Settled in follow-up'
                    : match ([$beneficiary->original_status, $beneficiary->follow_up_outcome]) {
                    ['Claimed', null] => 'Claimed in original release',
                    ['No Show', 'not_claimed'] => 'Unsettled after follow-up',
                    ['No Show', null] => 'No follow-up claim recorded',
                    default => $beneficiary->original_status,
                };

                return $beneficiary;
            });
    }
}
