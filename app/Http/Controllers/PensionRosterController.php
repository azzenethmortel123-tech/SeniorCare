<?php

namespace App\Http\Controllers;

use App\Services\AllowanceBudgetAllocator;
use App\Services\AuditLogService;
use App\Services\PensionReleaseScheduler;
use App\Services\SocialPensionRosterService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The OSCA Head uploads the social pension roster (the official list of beneficiaries). The system counts the
 * seniors right away and matches each row to an OSCA record; the Head fixes the rows that do not match, sets
 * the amounts (the total must balance) and the payout date. The list then goes straight to the Federation,
 * sorted per Barangay, and to each Barangay Admin.
 */
class PensionRosterController extends Controller
{
    /** The roster lives on the Head's "Roster & Release Setup" page. */
    public function index(Request $request)
    {
        return redirect()->route('admin.head.allowances.create', array_filter(['roster_import_id' => $request->input('import_id')]));
    }

    public function upload(Request $request, SocialPensionRosterService $roster)
    {
        $validated = $request->validate([
            // Excel (.xlsx) or CSV; a CSV is often sent as plain text.
            'roster_file' => 'required|file|extensions:xlsx,csv|mimes:xlsx,csv,txt|max:10240',
        ], [
            'roster_file.extensions' => 'Upload an Excel (.xlsx) or CSV file.',
            'roster_file.mimes' => 'Upload an Excel (.xlsx) or CSV file.',
        ]);

        try {
            $batchId = $roster->preview($validated['roster_file'], (int) session('admin_id'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['roster_file' => $exception->getMessage()]);
        }
        $this->logBatch('pension_masterlist_imported', $roster, $batchId, 'Imported the official LGU Social Pension masterlist');

        return $this->counted($roster, $batchId, 'Roster uploaded');
    }

    /** The seniors the Head can tick for a list (approved, active, living), in the roster columns. */
    public function pickList(SocialPensionRosterService $roster)
    {
        $newOnes = array_flip(\App\Services\SocialPension::notOnRoster());

        return response()->json(['seniors' => $roster->pickableSeniors()->map(fn ($senior) => [
            'id' => (int) $senior->id,
            'osca' => (string) ($senior->osca_id_no ?? ''),
            'first' => (string) $senior->first_name,
            'middle' => (string) ($senior->middle_name ?? ''),
            'last' => (string) $senior->last_name,
            'birthdate' => $senior->birthdate ? \Illuminate\Support\Carbon::parse($senior->birthdate)->toDateString() : '',
            'barangay' => (string) ($senior->barangay_name ?? ''),
            // Approved by the DSWD; "new" ones are not on the active roster yet.
            'pensioner' => ($senior->social_pensioner ?? null) === 'Yes',
            'new' => isset($newOnes[(int) $senior->id]),
        ])->values()]);
    }

    /** The ticked seniors become a roster, counted and matched exactly like an uploaded file. */
    public function pick(Request $request, SocialPensionRosterService $roster)
    {
        // One comma-separated field: a long list of ids[] would pass PHP's max_input_vars.
        $request->validate(['senior_ids' => 'required|string|max:400000'], ['senior_ids.required' => 'Tick at least one senior.']);
        $ids = array_filter(array_map('intval', explode(',', (string) $request->input('senior_ids'))));

        try {
            $batchId = $roster->previewFromSeniors($ids, (int) session('admin_id'));
        } catch (RuntimeException $exception) {
            return back()->withErrors(['senior_ids' => $exception->getMessage()]);
        }
        $this->logBatch('pension_masterlist_encoded', $roster, $batchId, 'Encoded the official LGU Social Pension masterlist by ticking OSCA records');

        return $this->counted($roster, $batchId, 'List ready');
    }

    private function counted(SocialPensionRosterService $roster, int $batchId, string $what)
    {
        $batch = $roster->previewBatch($batchId);
        $toFix = (int) $batch->to_fix_count;
        $held = (int) $batch->held_count;

        return redirect()->route('admin.head.allowances.create', ['roster_import_id' => $batchId])
            ->with('success', sprintf('%s: %d senior(s) on the list, %d matched to OSCA records%s%s.',
                $what, $batch->row_count, $batch->matched_count, $toFix > 0 ? ", {$toFix} to fix" : '',
                $held > 0 ? ", {$held} deceased or archived in OSCA (no payout; report to the LGU)" : ''));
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
        app(AuditLogService::class)->log(
            'pension_masterlist_row_corrected', 'pension_roster', $batchId, null,
            sprintf('Row #%d corrected to %s, %s %s (born %s) to match an OSCA record. The imported values are kept.',
                $entryId, $validated['last_name'], $validated['first_name'], $validated['middle_name'] ?? '', $validated['birthdate'])
        );

        return redirect()->route('admin.head.allowances.create', ['roster_import_id' => $batchId])
            ->with('success', 'The row was updated and matched again against OSCA records.');
    }

    /** Amounts and payout date in one step: the release is created and sent to the Federation and the Barangays. */
    public function release(Request $request, int $batchId, SocialPensionRosterService $roster, AllowanceBudgetAllocator $allocator)
    {
        $validated = $request->validate([
            'release_title' => 'required|string|max:255',
            'funding_level' => 'required|in:' . implode(',', array_keys(config('portal_content.allowance_funding_levels'))),
            'funding_agency' => 'required_if:funding_level,government_agency|nullable|string|max:150',
            'social_pension_coverage_months' => 'required|integer|in:1,3,6,12',
            'social_pension_monthly_amount' => ['required', 'numeric', 'min:' . config('social_pension.minimum_monthly_stipend'), 'max:999999.99'],
            'total_budget' => 'required|numeric|min:0.01|max:9999999999.99',
            'date_released' => 'required|date|after:today',
        ], ['date_released.after' => 'The payout date must be tomorrow or later.']);

        $batch = $roster->previewBatch($batchId);
        abort_unless($batch && (int) $batch->created_by === (int) session('admin_id') && in_array($batch->status, ['preview', 'returned'], true), 404);
        if ((int) $batch->matched_count === 0 || (int) $batch->to_fix_count > 0) {
            return back()->withErrors(['roster' => 'Fix every row that does not match an OSCA record first.'])->withInput();
        }

        try {
            $allocator->fixedMonthlyStipend(
                $validated['total_budget'],
                $validated['social_pension_monthly_amount'],
                (int) $validated['social_pension_coverage_months'],
                (int) $batch->matched_count
            );
            $releaseId = DB::transaction(function () use ($roster, $batchId, $validated) {
                abort_unless($roster->submitBatch($batchId, (int) session('admin_id'), $validated), 409);

                return app(PensionReleaseScheduler::class)->schedule($batchId, $validated['date_released'], (int) session('admin_id'));
            });
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['total_budget' => $exception->getMessage()])->withInput();
        }

        app(AuditLogService::class)->log(
            'pension_release_scheduled', 'allowance_release', $releaseId, $validated['release_title'],
            sprintf('Payout on %s for %d senior(s) from masterlist #%d: P%s a month for %d month(s), total P%s. Sent to the Federation and the Barangay Admins.',
                $validated['date_released'], (int) $batch->matched_count, $batchId,
                number_format((float) $validated['social_pension_monthly_amount'], 2), (int) $validated['social_pension_coverage_months'],
                number_format((float) $validated['total_budget'], 2))
        );

        return app(AdminPortalController::class)->afterPensionScheduled($releaseId);
    }

    /** The official masterlist as the LGU sent it (the file's own values), with the OSCA record each row matched. */
    public function downloadImported(int $batchId, SocialPensionRosterService $roster)
    {
        $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->first();
        abort_unless($batch, 404);
        $rows = $roster->officialRows($batchId);
        app(AuditLogService::class)->log('pension_masterlist_downloaded', 'pension_roster', $batchId, $batch->release_title ?: $batch->file_name,
            'Downloaded the masterlist as imported (' . $rows->count() . ' row(s)).');

        $name = 'pension-masterlist-' . $batchId . '-' . \Illuminate\Support\Carbon::parse($batch->created_at)->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($batch, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Official Social Pension masterlist', $batch->file_name]);
            fputcsv($out, ['Imported', \Illuminate\Support\Carbon::parse($batch->created_at)->format('Y-m-d H:i'), 'Status', $batch->status]);
            fputcsv($out, []);
            fputcsv($out, ['Row', 'OSCA ID (as imported)', 'Last name', 'First name', 'Middle name', 'Birthdate', 'Match', 'Matched OSCA ID', 'Note']);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'csvSafe'], [
                    $row->row_number, $row->original_provided_osca_id, $row->original_last_name, $row->original_first_name,
                    $row->original_middle_name, $row->original_birthdate, $row->status, $row->matched_osca_id,
                    $row->status === 'matched' ? '' : $row->reason,
                ]));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * The seniors on an LGU masterlist who are deceased or archived in OSCA records, to send back to the LGU.
     * OSCA only reports them; the LGU decides and updates its own list. Printable page, or ?format=csv.
     */
    public function reportToLgu(Request $request, int $batchId, SocialPensionRosterService $roster)
    {
        $batch = DB::table('social_pension_roster_imports')->where('id', $batchId)->first();
        abort_unless($batch, 404);
        $rows = $roster->heldRows($batchId);
        $csv = $request->query('format') === 'csv';
        app(AuditLogService::class)->log($csv ? 'pension_lgu_report_downloaded' : 'pension_lgu_report_printed', 'pension_roster', $batchId,
            $batch->release_title ?: $batch->file_name, sprintf('Report to LGU: %d senior(s) on the masterlist are deceased or archived in OSCA records.', $rows->count()));

        if (!$csv) {
            $preparedBy = DB::table('admins')->where('id', session('admin_id'))->value('full_name') ?: session('full_name');

            return view('admin.head.reports.pension_report_to_lgu', compact('batch', 'rows', 'preparedBy'));
        }

        $name = 'report-to-lgu-masterlist-' . $batchId . '-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () use ($batch, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Seniors on the Social Pension masterlist who are deceased or archived in OSCA records']);
            fputcsv($out, ['Masterlist', $batch->release_title ?: $batch->file_name, 'Imported', \Illuminate\Support\Carbon::parse($batch->created_at)->format('Y-m-d')]);
            fputcsv($out, ['OSCA did not change the list; these seniors got no payout. Please check and update the masterlist.']);
            fputcsv($out, []);
            fputcsv($out, ['Row on the list', 'OSCA ID (as on the list)', 'Last name', 'First name', 'Middle name', 'Birthdate', 'Barangay', 'OSCA record', 'Since', 'OSCA note']);
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'csvSafe'], [
                    $row->row_number, $row->original_provided_osca_id ?: $row->osca_id_on_record, $row->original_last_name, $row->original_first_name,
                    $row->original_middle_name, $row->original_birthdate, $row->barangay_name, $row->osca_record,
                    $row->since ? \Illuminate\Support\Carbon::parse($row->since)->format('Y-m-d') : '', $row->osca_note,
                ]));
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Keeps spreadsheet apps from running a cell as a formula. */
    private static function csvSafe($value): string
    {
        $value = (string) ($value ?? '');

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    private function logBatch(string $action, SocialPensionRosterService $roster, int $batchId, string $what): void
    {
        $batch = $roster->previewBatch($batchId);
        app(AuditLogService::class)->log($action, 'pension_roster', $batchId, $batch->file_name ?? null,
            sprintf('%s: %d row(s), %d matched to OSCA records%s.', $what, (int) ($batch->row_count ?? 0), (int) ($batch->matched_count ?? 0),
                ($batch->held_count ?? 0) > 0 ? sprintf(', %d deceased or archived in OSCA records (held, no payout; the list is kept as sent)', $batch->held_count) : ''));
    }

    public function downloadTemplate(?Request $request = null)
    {
        if (($request ?? request())->query('format') === 'csv') {
            // UTF-8 with BOM so Excel opens ñ correctly.
            $csv = "\u{FEFF}" . implode(',', SocialPensionRosterService::COLUMNS) . "\r\n";

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="social-pension-roster-template.csv"',
            ]);
        }
        abort_unless(class_exists(\ZipArchive::class), 500, 'The XLSX template requires the PHP ZipArchive extension.');

        $path = tempnam(sys_get_temp_dir(), 'pension-roster-template-');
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
            'social-pension-roster-template.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        );
    }
}
