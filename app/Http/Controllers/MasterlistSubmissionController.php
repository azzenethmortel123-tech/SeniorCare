<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\MasterlistSubmission;
use App\Models\Notification;
use App\Models\Senior;
use App\Services\AuditLogService;
use App\Services\MasterlistDataCheck;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Encoder submits the senior citizen masterlist to the LGU. Each submission is
 * stored as its own snapshot + CSV, so the history is never overwritten.
 * The LGU acknowledges or returns it; the Head Admin monitors the history.
 */
class MasterlistSubmissionController extends Controller
{
    private const STORAGE_DIRECTORY = 'masterlist-submissions';

    /** Columns of the generated masterlist file, in order. */
    private const COLUMNS = [
        'no' => 'No.',
        'osca_id' => 'OSCA ID',
        'last_name' => 'Surname',
        'first_name' => 'First Name',
        'middle_name' => 'Middle Name',
        'birthdate' => 'Birthdate',
        'age' => 'Age',
        'sex' => 'Sex',
        'barangay' => 'Barangay',
        'sitio' => 'Sitio / Zone',
        'pwd' => 'PWD',
        'ip' => 'IP',
        'social_pension' => 'Social Pension',
        'pension_os' => 'Pension (SSS/GSIS/PVAO)',
        'status' => 'Registration Status',
    ];

    // ── Encoder ────────────────────────────────────────────────────

    public function encoderIndex(Request $request)
    {
        $filters = $this->historyFilters($request);
        $submissions = $this->historyQuery($filters)->paginate(15)->withQueryString();

        return view('admin.encoder.masterlist_submissions.index', [
            'submissions' => $submissions,
            'filters' => $filters,
            'stats' => $this->stats(),
            'barangays' => Barangay::orderBy('name')->get(['id', 'name']),
            'previewCounts' => $this->previewCounts(),
            'dataCheck' => $this->dataCheck(old('scope', 'approved'), old('barangay_id') ? (int) old('barangay_id') : null),
        ]);
    }

    /** Re-runs the data check when the Encoder changes the scope or Barangay (returns the panel HTML). */
    public function encoderCheck(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', Rule::in(['approved', 'all'])],
            'barangay_id' => 'nullable|integer|exists:barangays,id',
        ]);

        return view('partials.masterlist.data_check', [
            'dataCheck' => $this->dataCheck($data['scope'], $data['barangay_id'] ?? null),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'barangay_id' => 'nullable|integer|exists:barangays,id',
            'scope' => ['required', Rule::in(['approved', 'all'])],
            'encoder_remarks' => 'nullable|string|max:1000',
            'acknowledge_issues' => 'nullable|boolean',
        ]);

        $seniors = $this->masterlistQuery($data['scope'], $data['barangay_id'] ?? null)->get();
        if ($seniors->isEmpty()) {
            return back()->withErrors(['masterlist' => 'No senior records match the selected scope. Nothing was submitted.'])->withInput();
        }

        // Records the LGU would likely return: fix them first, or knowingly submit anyway.
        $check = app(MasterlistDataCheck::class)->check($seniors);
        if ($check['errors'] > 0 && !$request->boolean('acknowledge_issues')) {
            return back()->withErrors([
                'masterlist' => "{$check['errors']} data error(s) the LGU would likely return. Fix them first, or tick \"Submit anyway\" if you are sure.",
            ])->withInput();
        }

        $rows = $seniors->values()->map(fn (Senior $senior, int $index) => $this->snapshotRow($senior, $index + 1))->all();
        $referenceNo = MasterlistSubmission::nextReferenceNo();
        $path = self::STORAGE_DIRECTORY . '/' . $referenceNo . '.csv';
        Storage::disk('local')->put($path, $this->toCsv($rows));

        $submission = MasterlistSubmission::create([
            'reference_no' => $referenceNo,
            'title' => $data['title'],
            'submitted_by' => session('admin_id'),
            'submitted_by_name' => session('full_name') ?? session('admin') ?? 'Encoder',
            'submitted_at' => now(),
            'filters' => [
                'scope' => $data['scope'],
                'barangay_id' => $data['barangay_id'] ?? null,
                'barangay' => isset($data['barangay_id']) ? Barangay::find($data['barangay_id'])?->name : null,
                'data_check' => ['errors' => $check['errors'], 'warnings' => $check['warnings'], 'affected' => $check['affected']],
            ],
            'senior_count' => count($rows),
            'senior_snapshot' => $rows,
            'file_path' => $path,
            'status' => 'submitted',
            'encoder_remarks' => $data['encoder_remarks'] ?? null,
        ]);

        $message = "{$submission->submitted_by_name} submitted masterlist {$referenceNo} ({$submission->senior_count} senior records).";
        Notification::notifyAdminsForRole('lgu_admin', 'masterlist_submitted', 'Bagong Senior Citizen Masterlist', $message, route('admin.lgu.masterlists.show', $submission->id));
        Notification::notifyAdminsForRole('head_admin', 'masterlist_submitted', 'Masterlist submitted to the LGU', $message, route('admin.head.masterlists.show', $submission->id));
        app(AuditLogService::class)->log('submitted_masterlist', 'masterlist', $submission->id, $referenceNo, "Submitted to the LGU: {$submission->senior_count} senior records.");

        return redirect()->route('admin.encoder.masterlists.show', $submission->id)
            ->with('success', "Masterlist {$referenceNo} submitted to the LGU.");
    }

    public function encoderShow(int $id)
    {
        return view('admin.encoder.masterlist_submissions.show', ['submission' => MasterlistSubmission::findOrFail($id)]);
    }

    // ── LGU ────────────────────────────────────────────────────────

    public function lguIndex(Request $request)
    {
        $filters = $this->historyFilters($request);

        return view('admin.lgu.masterlists', [
            'submissions' => $this->historyQuery($filters)->paginate(15)->withQueryString(),
            'filters' => $filters,
            'stats' => $this->stats(),
        ]);
    }

    public function lguShow(int $id)
    {
        return view('admin.lgu.masterlist-show', ['submission' => MasterlistSubmission::findOrFail($id)]);
    }

    public function review(Request $request, int $id)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['acknowledged', 'returned'])],
            'lgu_remarks' => ['nullable', 'string', 'max:1000', Rule::requiredIf($request->input('status') === 'returned')],
        ], [
            'lgu_remarks.required' => 'Enter why the masterlist is being returned.',
        ]);

        $submission = MasterlistSubmission::findOrFail($id);
        $submission->update([
            'status' => $data['status'],
            'lgu_remarks' => $data['lgu_remarks'] ?? null,
            'reviewed_by' => session('admin_id'),
            'reviewed_by_name' => session('full_name') ?? session('admin') ?? 'LGU',
            'reviewed_at' => now(),
        ]);

        $label = $data['status'] === 'acknowledged' ? 'tinanggap (acknowledged)' : 'ibinalik para sa pagwawasto';
        $message = "Ang masterlist {$submission->reference_no} ay {$label} ng LGU." . (!empty($data['lgu_remarks']) ? " Remarks: {$data['lgu_remarks']}" : '');
        Notification::notifyAdminsForRole('encoder', 'masterlist_reviewed', 'Update sa masterlist submission', $message, route('admin.encoder.masterlists.show', $submission->id));
        Notification::notifyAdminsForRole('head_admin', 'masterlist_reviewed', 'Update sa masterlist submission', $message, route('admin.head.masterlists.show', $submission->id));

        return back()->with('success', 'Masterlist status updated.');
    }

    // ── Head Admin (monitoring) ────────────────────────────────────

    public function headIndex(Request $request)
    {
        $filters = $this->historyFilters($request);

        return view('admin.head.masterlist_submissions.index', [
            'submissions' => $this->historyQuery($filters)->paginate(15)->withQueryString(),
            'filters' => $filters,
            'stats' => $this->stats(),
        ]);
    }

    public function headShow(int $id)
    {
        return view('admin.head.masterlist_submissions.show', ['submission' => MasterlistSubmission::findOrFail($id)]);
    }

    // ── Shared ─────────────────────────────────────────────────────

    public function download(int $id)
    {
        $submission = MasterlistSubmission::findOrFail($id);
        $filename = $submission->reference_no . '-senior-masterlist.csv';

        if ($submission->file_path && Storage::disk('local')->exists($submission->file_path)) {
            return Storage::disk('local')->download($submission->file_path, $filename, ['Content-Type' => 'text/csv']);
        }

        // Rebuild from the stored snapshot if the file was removed.
        return response($this->toCsv($submission->senior_snapshot ?? []), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function masterlistQuery(string $scope, ?int $barangayId)
    {
        return Senior::with(['barangay', 'sitioZone'])
            ->where('active', 1)
            ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0))
            ->when($scope === 'approved', fn ($q) => $q->where('status', 'Approved'))
            ->when($barangayId, fn ($q) => $q->where('barangay_id', $barangayId))
            ->orderBy('barangay_id')
            ->orderBy('last_name')
            ->orderBy('first_name');
    }

    private function dataCheck(string $scope, ?int $barangayId): array
    {
        return app(MasterlistDataCheck::class)->check($this->masterlistQuery($scope, $barangayId)->get());
    }

    private function previewCounts(): array
    {
        return [
            'approved' => $this->masterlistQuery('approved', null)->count(),
            'all' => $this->masterlistQuery('all', null)->count(),
        ];
    }

    private function snapshotRow(Senior $senior, int $number): array
    {
        $yesNo = fn ($value) => match (true) {
            in_array($value, ['Yes', 'Oo', 1, '1', true], true) => 'Yes',
            in_array($value, ['No', 'Hindi', 0, '0', false], true) => 'No',
            default => '',
        };

        return [
            'no' => $number,
            'osca_id' => $senior->osca_id_no ?? '',
            'last_name' => $senior->last_name,
            'first_name' => $senior->first_name,
            'middle_name' => $senior->middle_name ?? '',
            'birthdate' => $senior->birthdate?->toDateString() ?? '',
            'age' => $senior->birthdate?->age ?? $senior->age,
            'sex' => $senior->gender ?? '',
            'barangay' => $senior->barangay?->name ?? '',
            'sitio' => $senior->sitioZone?->name ?? '',
            'pwd' => $yesNo($senior->is_pwd),
            'ip' => $yesNo($senior->ip_status),
            'social_pension' => $yesNo($senior->social_pensioner),
            'pension_os' => $yesNo($senior->sss_gsis_pvao),
            'status' => $senior->status,
        ];
    }

    private function toCsv(array $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ñ correctly
        fputcsv($handle, array_values(self::COLUMNS));
        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($key) => $row[$key] ?? '', array_keys(self::COLUMNS)));
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    private function historyFilters(Request $request): array
    {
        return $request->validate([
            'status' => ['nullable', Rule::in(array_keys(MasterlistSubmission::STATUSES))],
            'year' => 'nullable|integer|min:2000|max:2100',
            'q' => 'nullable|string|max:100',
        ]);
    }

    /** Always newest first, regardless of filters. */
    private function historyQuery(array $filters)
    {
        return MasterlistSubmission::query()
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['year'] ?? null, fn ($q, $year) => $q->whereYear('submitted_at', $year))
            ->when($filters['q'] ?? null, fn ($q, $term) => $q->where(fn ($sub) => $sub
                ->where('reference_no', 'like', "%{$term}%")
                ->orWhere('title', 'like', "%{$term}%")
                ->orWhere('submitted_by_name', 'like', "%{$term}%")))
            ->newestFirst();
    }

    private function stats(): array
    {
        $counts = MasterlistSubmission::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'total' => (int) $counts->sum(),
            'submitted' => (int) ($counts['submitted'] ?? 0),
            'acknowledged' => (int) ($counts['acknowledged'] ?? 0),
            'returned' => (int) ($counts['returned'] ?? 0),
            'latest' => MasterlistSubmission::query()->newestFirst()->first(),
            'years' => MasterlistSubmission::query()
                ->selectRaw('DISTINCT ' . (config('database.default') === 'sqlite' ? "strftime('%Y', submitted_at)" : 'YEAR(submitted_at)') . ' as year')
                ->orderByDesc('year')
                ->pluck('year')
                ->filter()
                ->values(),
        ];
    }
}
