<?php

namespace App\Http\Controllers;

use App\Services\AllowanceBudgetAllocator;
use App\Services\SocialPensionRosterService;
use Illuminate\Http\Request;
use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The Encoder uploads the social pension roster (the official list of beneficiaries), corrects the rows
 * that do not match an OSCA record, and submits it to the OSCA Head, who sets the payout date.
 */
class PensionRosterController extends Controller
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

        return view('admin.encoder.pension_roster', compact('imports', 'selectedBatch'));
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

        return redirect()->route('admin.encoder.pension_roster', ['import_id' => $batchId])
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

        return redirect()->route('admin.encoder.pension_roster', ['import_id' => $batchId])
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
            'Pension roster to review',
            "The Encoder submitted the roster \"{$validated['release_title']}\" ({$batch->matched_count} matched seniors). Review it, set the payout date, or return it with a note.",
            route('admin.head.allowances.create', ['roster_import_id' => $batchId])
        );

        return redirect()->route('admin.encoder.pension_roster', ['import_id' => $batchId])
            ->with('success', 'The roster was submitted to the OSCA Head for review.');
    }

    public function downloadTemplate()
    {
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
