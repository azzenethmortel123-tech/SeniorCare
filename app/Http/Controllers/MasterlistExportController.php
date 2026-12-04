<?php

namespace App\Http\Controllers;

use App\Models\Barangay;
use App\Models\Senior;
use App\Services\AuditLogService;
use App\Services\MasterlistDataCheck;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The Encoder checks the senior citizen masterlist for missing or wrong data, then downloads it as a CSV
 * to print or keep. Nothing is sent anywhere.
 */
class MasterlistExportController extends Controller
{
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

    public function index()
    {
        return view('admin.encoder.masterlist_export', [
            'barangays' => Barangay::orderBy('name')->get(['id', 'name']),
            'previewCounts' => $this->previewCounts(),
            'dataCheck' => $this->dataCheck('approved', null),
        ]);
    }

    /** Re-runs the data check when the Encoder changes the scope or Barangay (returns the panel HTML). */
    public function check(Request $request)
    {
        $data = $this->filters($request);

        return view('partials.masterlist.data_check', ['dataCheck' => $this->dataCheck($data['scope'], $data['barangay_id'] ?? null)]);
    }

    public function download(Request $request)
    {
        $data = $this->filters($request);
        $seniors = $this->masterlistQuery($data['scope'], $data['barangay_id'] ?? null)->get();
        $rows = $seniors->values()->map(fn (Senior $senior, int $index) => $this->snapshotRow($senior, $index + 1))->all();
        $barangay = !empty($data['barangay_id']) ? Barangay::find($data['barangay_id'])?->name : null;
        $filename = 'senior-masterlist-' . ($barangay ? \Illuminate\Support\Str::slug($barangay) . '-' : '') . now()->format('Y-m-d') . '.csv';

        app(AuditLogService::class)->log('masterlist_downloaded', 'masterlist', null, $barangay ?? 'All barangays',
            'Downloaded the masterlist (' . count($rows) . ' seniors, ' . $data['scope'] . ').');

        return response($this->toCsv($rows), 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    private function filters(Request $request): array
    {
        return $request->validate([
            'scope' => ['required', Rule::in(['approved', 'all'])],
            'barangay_id' => 'nullable|integer|exists:barangays,id',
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
}
