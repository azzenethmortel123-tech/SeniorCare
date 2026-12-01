<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Senior;
use App\Models\Barangay;
use Illuminate\Support\Facades\Hash;

use App\Models\SeniorStatusLog;
use App\Models\SeniorListReport;
use App\Models\Notification;
use App\Http\Controllers\Concerns\RegistersSeniors;
use App\Http\Controllers\Concerns\HasIllnessStats;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Services\AuditLogService;
use App\Services\SeniorEmailNotificationService;

class EncoderController extends Controller
{
    use RegistersSeniors;
    use HasIllnessStats;

    public function dashboard()
    {
        $dashboardSummary = app(\App\Services\SeniorDashboardSummary::class)->build(
            includeHealthAlerts: true
        );

        return view('admin.encoder.dashboard', compact('dashboardSummary'));
    }
    public function seniorCitizenManagement()
    {
        return view('admin.encoder.senior_management.senior_citizen_management');
    }

    public function registerSenior()
    {
        $barangays = Barangay::orderBy('name')->get();
        // New member, transfer, or an existing OSCA record (with its ID); none chosen shows the choices.
        $registrationType = request()->query('type', old('registration_type'));
        $registrationType = in_array($registrationType, ['new', 'transfer', 'existing'], true) ? $registrationType : null;

        return view('admin.encoder.senior_management.register_senior', compact('barangays', 'registrationType'));
    }

    public function bulkImportForm()
    {
        $logs = DB::table('senior_import_logs')->orderByDesc('created_at')->paginate(10);
        return view('admin.encoder.senior_management.bulk_import', compact('logs'));
    }

    /** After checking both records, the Encoder confirms they are different people so approval can continue. */
    public function clearOscaDuplicate(Request $request, int $id)
    {
        $data = $request->validate(['note' => 'required|string|max:500'], ['note.required' => 'Say how the records were checked.']);
        $senior = Senior::query()->whereNotNull('osca_id_duplicate_of')->findOrFail($id);

        $senior->osca_id_duplicate_of = null;
        $senior->save();
        app(\App\Services\AuditLogService::class)->log(
            'osca_id_duplicate_cleared', 'senior', $senior->id, "{$senior->last_name}, {$senior->first_name}",
            'Encoder checked the duplicate OSCA ID: ' . $data['note']
        );

        return back()->with('success', 'Duplicate flag cleared. The Barangay can continue with this registration.');
    }

    public function downloadBulkImportTemplate()
    {
        $headers = [
            'has_osca_id', 'osca_id_no', 'first_name', 'middle_name', 'last_name',
            'birthdate', 'address_line', 'barangay', 'barangay_id', 'sitio_zone_id',
            'birthplace', 'gender', 'civil_status', 'spouse_name', 'weight_kg',
            'height_in', 'annual_income', 'education_level', 'course_taken',
            'vocational', 'language_used', 'skills', 'receives_pension',
            'pension_source', 'email', 'phone', 'transfer', 'transferred_from',
        ];

        return response()->streamDownload(function () use ($headers) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers);
            fclose($handle);
        }, 'senior-reference-import-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function bulkImport(Request $request)
    {
        $request->validate(['import_file' => ['required', 'file', 'max:10240']]);

        try {
            $summary = app(\App\Services\SeniorReferenceImportService::class)->import(
                $request->file('import_file'),
                (int) session('admin_id'),
                (string) session('role')
            );
        } catch (\RuntimeException $exception) {
            return back()->withErrors(['import_file' => $exception->getMessage()]);
        }

        return redirect()->route('admin.encoder.senior_management.bulk.import')
            ->with('import_summary', $summary);
    }

    public function storeSenior(Request $request)
    {
        $senior = $this->validateAndRegisterSenior(
            $request,
            'encoder',
            session('admin_id')
        );

        return redirect()
            ->route('admin.encoder.senior_management.show', $senior->id)
            ->with('status', 'Registered ' . $senior->first_name . ' ' . $senior->last_name . ' successfully.');
    }

    public function encodeSeniorInfo()
    {
        $seniors = Senior::with('barangay')->orderBy('last_name')->get();
        return view('admin.encoder.senior_management.encode_info', compact('seniors'));
    }

    public function uploadDocuments()
    {
        $seniors = Senior::with('documents')->orderBy('last_name')->get();
        return view('admin.encoder.senior_management.upload_documents', compact('seniors'));
    }

    public function uploadDocumentsSubmit(Request $request, $id)
    {
        $request->validate([
            'doc_type' => 'required|string|max:100',
            'document_category' => ['required', Rule::in(['registration', 'photocopy', 'service_requirement', 'other'])],
            'service_slug' => ['nullable', 'required_if:document_category,service_requirement', Rule::in(array_keys(\App\Services\ServiceCatalog::all(true)))],
            'document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ]);

        $senior = Senior::findOrFail($id);
        $service = $request->filled('service_slug')
            ? \App\Services\ServiceCatalog::find($request->service_slug)
            : null;
        $path = \App\Services\SeniorFiles::store(
            $request->file('document'),
            $service ? 'documents/services/' . $request->service_slug : 'documents/misc'
        );

        $senior->documents()->create([
            'doc_type'           => $request->doc_type,
            'document_category' => $request->document_category,
            'service_slug'      => $request->service_slug,
            'service_name'      => $service['title'] ?? null,
            'file_path'         => $path,
            'uploaded_at'       => now(),
        ]);

        return redirect()
            ->route('admin.encoder.senior_management.show', $senior->id)
            ->with('status', $request->doc_type . ' (' . ($service['title'] ?? $request->document_category) . ') uploaded for ' . $senior->first_name . '.');
    }

    public function updateSocialPensionAssessment(Request $request, $id)
    {
        $validated = $request->validate([
            'social_pension_frail_sickly_or_disabled' => 'required|boolean',
            'social_pension_no_permanent_income' => 'required|boolean',
            'social_pension_no_regular_family_support' => 'required|boolean',
            'social_pension_no_other_pension' => 'required|boolean',
            'social_pension_roster_verified' => 'required|boolean',
        ]);

        $senior = Senior::where('status', 'Approved')->findOrFail($id);
        foreach ($validated as $field => $value) {
            $senior->{$field} = (bool) $value;
        }
        $senior->social_pension_verified_by = session('admin_id');
        $senior->social_pension_verified_at = now();
        $senior->save();

        app(AuditLogService::class)->log(
            'updated_social_pension_assessment',
            'senior',
            $senior->id,
            trim($senior->first_name . ' ' . $senior->last_name),
            'Updated the verified Social Pension eligibility assessment.'
        );

        return redirect()
            ->route('admin.encoder.senior_management.application.show', $senior->id)
            ->with('status', 'Updated the verified Social Pension assessment of ' . $senior->first_name . '.');
    }

    public function notifyApproval()
    {
        $seniors = Senior::where('status', 'Approved')->orderBy('last_name')->get();
        return view('admin.encoder.senior_management.notify_approval', compact('seniors'));
    }

    public function notifyApprovalSubmit($id)
    {
        $senior = Senior::findOrFail($id);

        // TODO: actual notification logic (email/SMS) here

        return redirect()
            ->route('admin.encoder.senior_management.notify.approval')
            ->with('status', 'Notification sent to ' . $senior->first_name);
    }

    public function editPendingForm($id)
    {
        $senior    = Senior::with('barangay')->findOrFail($id);
        $barangays = Barangay::orderBy('name')->get();

        return view('admin.encoder.senior_management.edit_pending_form', compact('senior', 'barangays'));
    }

    public function editPendingSubmit(Request $request, $id)
    {
        $senior = Senior::findOrFail($id);
        $data = $request->validate([
            'last_name' => 'required|string|max:255',
            'first_name' => 'required|string|max:255',
            'middle_name' => 'nullable|string|max:255',
            'birthdate' => 'required|date_format:Y-m-d|before_or_equal:today',
            'birthplace' => 'required|string|max:255',
            'gender' => ['required', Rule::in(['Male', 'Female'])],
            'civil_status' => 'nullable|string|max:100',
            'spouse_name' => 'nullable|string|max:255',
            'barangay_id' => 'required|exists:barangays,id',
            'education_level' => 'nullable|string|max:100',
            'annual_income' => 'nullable|string|max:255',
            'email' => ['nullable', 'email', 'max:255', Rule::unique('seniors', 'email')->ignore($senior->id)],
            'phone' => 'nullable|string|max:255',
            'ip_status' => ['nullable', Rule::in(['Yes', 'No'])],
            'social_pensioner' => ['nullable', Rule::in(['Yes', 'No'])],
            'sss_gsis_pvao' => ['nullable', Rule::in(['Yes', 'No'])],
            'is_pwd' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:255',
        ]);

        $data['age'] = \Carbon\Carbon::parse($data['birthdate'])->age;
        $data['is_pwd'] = $request->boolean('is_pwd');
        $senior->update($data);

        return redirect()
            ->route('admin.encoder.senior_management.show', $senior->id)
            ->with('status', 'Updated the information of ' . $senior->first_name . '.');
    }

    public function searchRecords(Request $request)
    {
        $query        = $request->input('query');
        $barangayTab  = $request->input('barangay', 'all'); // 'all' or a barangay id
        $statusFilter  = $request->input('status', 'all');

        $barangays = Barangay::orderBy('name')->get();

        $seniors = Senior::with(['illnesses', 'assistances', 'barangay'])
            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('last_name', 'like', "%{$query}%")
                        ->orWhere('first_name', 'like', "%{$query}%")
                        ->orWhere('middle_name', 'like', "%{$query}%")
                        ->orWhere('osca_id_no', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                });
            })
            ->when($barangayTab !== 'all', function ($q) use ($barangayTab) {
                $q->where('barangay_id', $barangayTab);
            })
            ->when(in_array($statusFilter, ['Pending', 'Interview', 'Rejected', 'Approved'], true), function ($q) use ($statusFilter) {
                $q->where('status', $statusFilter);
            })
            ->when($statusFilter === 'Other', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('status')
                        ->orWhereNotIn('status', ['Pending', 'Interview', 'Rejected', 'Approved']);
                });
            })
            ->when(in_array($request->input('gender'), ['Male', 'Female'], true), function ($q) use ($request) {
                $q->where('gender', $request->input('gender'));
            })
            ->when($request->filled('age_group'), function ($q) use ($request) {
                $ageSql = 'COALESCE(TIMESTAMPDIFF(YEAR, birthdate, CURDATE()), age)';
                match ($request->input('age_group')) {
                    '60-69' => $q->whereRaw("{$ageSql} BETWEEN 60 AND 69"),
                    '70-79' => $q->whereRaw("{$ageSql} BETWEEN 70 AND 79"),
                    '80-89' => $q->whereRaw("{$ageSql} BETWEEN 80 AND 89"),
                    '90+' => $q->whereRaw("{$ageSql} >= 90"),
                    default => null,
                };
            })
            ->when(in_array($request->input('is_pwd'), ['0', '1'], true), function ($q) use ($request) {
                $q->where('is_pwd', (int) $request->input('is_pwd'));
            })
            ->when(in_array($request->input('social_pensioner'), ['Yes', 'No'], true), function ($q) use ($request) {
                $q->where('social_pensioner', $request->input('social_pensioner'));
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        // Per-barangay counts, respecting the current search query, for the tab badges.
        $barangayCounts = Senior::when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('last_name', 'like', "%{$query}%")
                        ->orWhere('first_name', 'like', "%{$query}%")
                        ->orWhere('middle_name', 'like', "%{$query}%")
                        ->orWhere('osca_id_no', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                });
            })
            ->selectRaw('barangay_id, count(*) as total')
            ->groupBy('barangay_id')
            ->pluck('total', 'barangay_id');

        $allSeniorsCount = $barangayCounts->sum();

        $statusCounts = Senior::when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('last_name', 'like', "%{$query}%")
                        ->orWhere('first_name', 'like', "%{$query}%")
                        ->orWhere('middle_name', 'like', "%{$query}%")
                        ->orWhere('osca_id_no', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                });
            })
            ->when($barangayTab !== 'all', function ($q) use ($barangayTab) {
                $q->where('barangay_id', $barangayTab);
            })
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return view('admin.encoder.senior_management.search_records', compact(
            'seniors',
            'query',
            'barangays',
            'barangayTab',
            'statusFilter',
            'barangayCounts',
            'allSeniorsCount',
            'statusCounts'
        ));
    }

    /**
     * Printable OSCA Masterlist — mirrors the Excel "LIST OF REGISTERED SENIOR CITIZENS"
     * format, filtered by the same search/tab the encoder had open on Search Records.
     */
    public function printRecords(Request $request)
    {
        $query       = $request->input('query');
        $barangayTab = $request->input('barangay', 'all');

        $seniors = Senior::with('barangay')
            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('last_name', 'like', "%{$query}%")
                        ->orWhere('first_name', 'like', "%{$query}%")
                        ->orWhere('middle_name', 'like', "%{$query}%")
                        ->orWhere('osca_id_no', 'like', "%{$query}%")
                        ->orWhere('email', 'like', "%{$query}%")
                        ->orWhere('phone', 'like', "%{$query}%");
                });
            })
            ->when($barangayTab !== 'all', function ($q) use ($barangayTab) {
                $q->where('barangay_id', $barangayTab);
            })
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $barangayName = 'All Barangays';
        if ($barangayTab !== 'all') {
            $barangayName = optional(Barangay::find($barangayTab))->name ?? 'All Barangays';
        }

        return view('admin.encoder.senior_management.print_records', compact('seniors', 'barangayName'));
    }

    public function showSenior($id)
    {
        $senior = Senior::with([
            'illnesses',
            'assistances',
            'barangay',
            'sitioZone',
            'healthProfile',
            'documents',
            'statusLogs.admin',
        ])
            ->findOrFail($id);
        return view('admin.encoder.senior_management.show', compact('senior'));
    }

public function applicationShow($id)
{
    $senior = \App\Models\Senior::with([
        'barangay',
        'illnesses',
        'assistances',
        'healthProfile',
        'documents',
        'statusLogs.admin',
    ])->findOrFail($id);

    $status      = $senior->status ?? 'Pending';
    $stage1Done  = in_array($status, ['Interview', 'Approved', 'Rejected']);
    $stage2Done  = in_array($status, ['Approved', 'Rejected']);
    $isRejected  = $status === 'Rejected';

    return view('admin.encoder.senior_management.application_show', compact(
        'senior',
        'status',
        'stage1Done',
        'stage2Done',
        'isRejected'
    ));
}

    // ==================== REPORTS ====================

    private function reportSummary(): array
    {
        return [
            'total'    => Senior::where('active', 1)->count(),
            'pending'  => Senior::where('active', 1)->where('status', 'Pending')->count(),
            'approved' => Senior::where('active', 1)->where('status', 'Approved')->count(),
            'rejected' => Senior::where('active', 1)->where('status', 'Rejected')->count(),
        ];
    }

    private function groupReportSeniors($seniors): array
    {
        return collect(['Pending', 'Interview', 'Approved', 'Rejected'])
            ->mapWithKeys(fn (string $status) => [$status => $seniors->where('status', $status)->values()])
            ->all();
    }

    public function registrationReport(Request $request)
    {
        $selectedStatus = $request->input('status', 'Pending');
        $selectedStatus = in_array($selectedStatus, ['Pending', 'Interview', 'Approved', 'Rejected'], true) ? $selectedStatus : 'Pending';
        $barangayId = $request->input('barangay_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = Senior::with('barangay')->where('active', 1)->where('status', $selectedStatus);

        if ($barangayId) {
            $query->where('barangay_id', $barangayId);
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $seniors = $query->latest()->get();
        $barangays = \App\Models\Barangay::orderBy('name')->get();

        return view('admin.encoder.reports', [
            'reportType' => 'registration',
            'seniors' => $seniors,
            'grouped' => $this->groupReportSeniors($seniors),
            'selectedStatus' => $selectedStatus,
            'reportSummary' => $this->reportSummary(),
            'barangays' => $barangays,
            'barangayId' => $barangayId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function seniorListReport(Request $request)
    {
        $selectedStatus = $request->input('status', 'Pending');
        $selectedStatus = in_array($selectedStatus, ['Pending', 'Interview', 'Approved', 'Rejected'], true) ? $selectedStatus : 'Pending';
        $barangayId = $request->input('barangay_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = Senior::with('barangay')->where('active', 1)->where('status', $selectedStatus);

        if ($barangayId) {
            $query->where('barangay_id', $barangayId);
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $seniors = $query->orderBy('last_name')->get();
        $barangays = \App\Models\Barangay::orderBy('name')->get();
        $topIllnesses = $this->topIllnesses(5);
        $illnessTrend = $this->quarterlyIllnessTrend(8);

        return view('admin.encoder.reports', [
            'reportType' => 'senior_list',
            'seniors' => $seniors,
            'grouped' => $this->groupReportSeniors($seniors),
            'selectedStatus' => $selectedStatus,
            'topIllnesses' => $topIllnesses,
            'illnessTrend' => $illnessTrend,
            'reportSummary' => $this->reportSummary(),
            'barangays' => $barangays,
            'barangayId' => $barangayId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function sendSeniorListReport(Request $request)
    {
        $validated = $request->validate([
            'status' => 'required|in:Pending,Interview,Approved,Rejected',
            'barangay_id' => 'nullable|integer|exists:barangays,id',
            'from_date' => 'nullable|date',
            'to_date' => 'nullable|date|after_or_equal:from_date',
        ]);

        $query = Senior::with('barangay')
            ->where('active', 1)
            ->where('status', $validated['status'])
            ->when($validated['barangay_id'] ?? null, fn ($query, $barangayId) => $query->where('barangay_id', $barangayId))
            ->when($validated['from_date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($validated['to_date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->orderBy('last_name')
            ->get();

        if ($query->isEmpty()) {
            return back()->withErrors(['report' => 'No senior records match the current filter.']);
        }

        $filters = [
            'status' => $validated['status'],
            'barangay_id' => $validated['barangay_id'] ?? null,
            'from_date' => $validated['from_date'] ?? null,
            'to_date' => $validated['to_date'] ?? null,
        ];

        $reportTitle = 'Senior List Report — ' . $validated['status'];
        SeniorListReport::create([
            'submitted_by' => session('admin_id'),
            'submitted_by_name' => session('full_name') ?? session('admin'),
            'title' => $reportTitle,
            'senior_count' => $query->count(),
            'filters' => $filters,
            'senior_snapshot' => $query->map(fn (Senior $senior) => [
                'osca_id' => $senior->osca_id_no ?? $senior->osca_no,
                'name' => trim($senior->last_name . ', ' . $senior->first_name),
                'barangay' => $senior->barangay?->name,
                'status' => $senior->status,
                'registered_at' => $senior->created_at?->toDateString(),
            ])->values()->all(),
        ]);

        Notification::notifyAdminsForRole(
            'mswdo_president',
            'senior_list_report',
            'Bagong Senior List Report',
            session('full_name') . ' ay nagpadala ng Senior List Report (' . $query->count() . ' senior record(s)).',
            route('admin.mswdo.reports')
        );

        return back()->with('success', 'Senior List Report sent to the MSWDO President.');
    }

    public function dailyRegistrationReport(Request $request)
    {
        $today = now()->toDateString();
        $selectedStatus = $request->input('status', 'Pending');
        $selectedStatus = in_array($selectedStatus, ['Pending', 'Interview', 'Approved', 'Rejected'], true) ? $selectedStatus : 'Pending';
        $barangayId = $request->input('barangay_id');
        $fromDate = $request->input('from_date', $today);
        $toDate = $request->input('to_date', $today);

        $query = Senior::with('barangay')
            ->where('active', 1)
            ->where('status', $selectedStatus);

        if ($barangayId) {
            $query->where('barangay_id', $barangayId);
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        $seniors = $query->latest()->get();
        $barangays = \App\Models\Barangay::orderBy('name')->get();

        return view('admin.encoder.reports', [
            'reportType' => 'daily',
            'seniors' => $seniors,
            'grouped' => $this->groupReportSeniors($seniors),
            'selectedStatus' => $selectedStatus,
            'today' => $today,
            'reportSummary' => $this->reportSummary(),
            'barangays' => $barangays,
            'barangayId' => $barangayId,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    public function printReport(Request $request, string $reportType)
    {
        abort_unless(in_array($reportType, ['registration', 'senior-list', 'daily-registration'], true), 404);

        $today = now()->toDateString();
        $selectedStatus = $request->input('status', 'Pending');
        $selectedStatus = in_array($selectedStatus, ['Pending', 'Interview', 'Approved', 'Rejected'], true) ? $selectedStatus : 'Pending';
        $barangayId = $request->input('barangay_id');
        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');

        $query = Senior::with('barangay')->where('active', 1)->where('status', $selectedStatus);

        if ($barangayId) {
            $query->where('barangay_id', $barangayId);
        }

        if ($fromDate) {
            $query->whereDate('created_at', '>=', $fromDate);
        }

        if ($toDate) {
            $query->whereDate('created_at', '<=', $toDate);
        }

        if ($reportType === 'daily-registration') {
            $query->whereDate('created_at', $today);
        }

        $seniors = $query->orderBy('last_name')->orderBy('first_name')->get();
        $topIllnesses = $reportType === 'senior-list' ? $this->topIllnesses(5) : collect();
        $illnessTrend = $reportType === 'senior-list' ? $this->quarterlyIllnessTrend(8) : collect();

        return view('admin.encoder.reports_print', compact(
            'reportType', 'today', 'seniors', 'topIllnesses', 'illnessTrend', 'selectedStatus', 'barangayId', 'fromDate', 'toDate'
        ));
    }

    // =========================================================
    // ANNOUNCEMENTS (Encoder)
    // =========================================================
    public function announcements(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,approved,rejected',
            'period' => 'nullable|in:upcoming,today,past',
            'audience' => 'nullable|in:Seniors,Officers,General',
            'category' => 'nullable|in:' . implode(',', array_keys(config('portal_content.announcement_categories', []))),
        ]);
        $query = $filters['q'] ?? null;
        $today = now()->toDateString();

        $announcements = DB::table('announcements')
            ->where('archived', 0)
            ->when($query, function ($q) use ($query) {
                $q->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('purpose', 'like', "%{$query}%")
                        ->orWhere('place', 'like', "%{$query}%");
                });
            })
            ->when(!empty($filters['status']), fn ($q) => $q->where('approval_status', $filters['status']))
            ->when(!empty($filters['category']), fn ($q) => $q->where('category', $filters['category']))
            ->when(!empty($filters['audience']), function ($q) use ($filters) {
                if ($filters['audience'] === 'General') {
                    $q->where(fn ($sub) => $sub->whereNull('audience')->orWhereNotIn('audience', ['Seniors', 'Officers']));
                } else {
                    $q->where('audience', $filters['audience']);
                }
            })
            ->when(!empty($filters['period']), fn ($q) => match ($filters['period']) {
                'today' => $q->whereDate('date', $today),
                'upcoming' => $q->whereDate('date', '>', $today),
                default => $q->whereDate('date', '<', $today),
            })
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);

        $active = fn () => DB::table('announcements')->where('archived', 0);
        $statusCounts = $active()
            ->select('approval_status', DB::raw('COUNT(*) as total'))
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');
        $stats = [
            'total' => (int) $statusCounts->sum(),
            'upcoming' => $active()->whereDate('date', '>', $today)->count(),
            'today' => $active()->whereDate('date', $today)->count(),
            'archived' => DB::table('announcements')->where('archived', 1)->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
        ];

        return view('admin.encoder.announcements.index', compact('announcements', 'stats', 'query', 'barangays', 'filters'));
    }

    public function archivedRecords()
    {
        $announcements = DB::table('announcements')->where('archived', 1)->orderByDesc('date')->get();
        $events = DB::table('events')->where('archived', 1)->orderByDesc('date')->get();
        $allowances = DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->select('allowance_releases.*', 'barangays.name as barangay_name')
            ->where('allowance_releases.archived', 1)
            ->orderByDesc('date_released')
            ->get();

        $archivedSeniors = Senior::with('barangay')
            ->where('active', 0)
            ->where(function ($query) {
                $query->where('is_deceased', 1)
                    ->orWhere('deactivation_reason', 'like', '%Deceased%')
                    ->orWhere('deactivation_reason', 'like', '%Transferred%')
                    ->orWhere('deactivation_reason', 'like', '%Transfer%')
                    ->orWhere('deactivation_reason', 'like', '%Lumipat%');
            })
            ->get();

        $archivedRecords = collect()
            ->merge($announcements->map(fn ($item) => (object) [
                'type' => 'Announcement',
                'title' => $item->title,
                'details' => $item->purpose,
                'location' => $item->place,
                'date' => $item->date,
                'status' => $item->audience,
                'extra' => [
                    'Purpose' => $item->purpose,
                    'Place' => $item->place,
                    'Time' => $item->time ?? null,
                    'Audience' => $item->audience,
                ],
            ]))
            ->merge($events->map(fn ($item) => (object) [
                'type' => 'Event',
                'title' => $item->title,
                'details' => $item->description,
                'location' => $item->target_audience,
                'date' => $item->date,
                'status' => 'Archived',
                'extra' => [
                    'Description' => $item->description,
                    'Target Audience' => $item->target_audience,
                    'Date' => $item->date,
                ],
            ]))
            ->merge($allowances->map(fn ($item) => (object) [
                'type' => 'Allowance Release',
                'title' => $item->title,
                'details' => $item->remarks,
                'location' => $item->barangay_name ?? 'All Barangays',
                'date' => $item->date_released,
                'status' => 'Archived',
                'extra' => [
                    'Barangay Scope' => $item->barangay_name ?? 'All Barangays',
                    'Date Released' => $item->date_released,
                    'Remarks' => $item->remarks,
                ],
            ]))
            ->merge($archivedSeniors->map(fn ($senior) => (object) [
                'type' => 'Senior',
                'title' => trim($senior->last_name . ', ' . $senior->first_name),
                'details' => $senior->deactivation_reason,
                'location' => optional($senior->barangay)->name,
                'date' => $senior->deactivated_at,
                'status' => $senior->is_deceased || str_contains(strtolower((string) $senior->deactivation_reason), 'deceased')
                    ? 'Deceased'
                    : 'Transferred',
                'extra' => [
                    'OSCA ID' => $senior->osca_id_no ?? $senior->osca_no,
                    'Age' => $senior->age,
                    'Gender' => $senior->gender,
                    'Barangay' => optional($senior->barangay)->name,
                    'Phone' => $senior->phone,
                    'Email' => $senior->email,
                    'Reason' => $senior->deactivation_reason,
                    'Archive Date' => $senior->deactivated_at,
                ],
            ]))
            ->sortByDesc(fn ($record) => $record->date ? strtotime((string) $record->date) : 0)
            ->values();

        return view('admin.encoder.archived.index', compact('archivedRecords'));
    }

    public function storeAnnouncement(Request $request)
    {
        // Posted at once to everyone it is for; the OSCA Head no longer approves it.
        $data = $request->validate(\App\Services\AnnouncementPublisher::rules());
        \App\Services\AnnouncementPublisher::publish($data, 'encoder');

        return redirect()->route('admin.encoder.announcements')->with('success', 'Announcement posted. Everyone it is for can see it now.');
    }

    public function archiveAnnouncement($id)
    {
        DB::table('announcements')->where('id', $id)->update(['archived' => 1]);
        return redirect()->route('admin.encoder.announcements')->with('success', 'Announcement archived.');
    }

    // =========================================================
    // EVENTS (Encoder)
    // =========================================================
    public function events(Request $request)
    {
        $filters = $request->validate([
            'q' => 'nullable|string|max:255',
            'status' => 'nullable|in:pending,approved,rejected',
            'period' => 'nullable|in:upcoming,today,past',
            'audience' => 'nullable|in:Seniors,Officers,Panglahatan',
            'category' => 'nullable|in:' . implode(',', array_keys(config('portal_content.event_categories', []))),
            'coverage' => 'nullable|in:assigned,unassigned',
        ]);
        $query = $filters['q'] ?? null;
        $today = now()->toDateString();
        $hasBarangay = fn ($q) => $q->select(DB::raw(1))->from('event_barangays')->whereColumn('event_barangays.event_id', 'events.id');

        $events = DB::table('events')
            ->where('archived', 0)
            ->when($query, function ($q) use ($query) {
                $q->where(function ($search) use ($query) {
                    $search->where('title', 'like', "%{$query}%")
                        ->orWhere('description', 'like', "%{$query}%");
                });
            })
            ->when(!empty($filters['status']), fn ($q) => $q->where('approval_status', $filters['status']))
            ->when(!empty($filters['audience']), fn ($q) => $q->where('target_audience', $filters['audience']))
            ->when(!empty($filters['category']), fn ($q) => $q->where('category', $filters['category']))
            ->when(!empty($filters['period']), fn ($q) => match ($filters['period']) {
                'today' => $q->whereDate('date', $today),
                'upcoming' => $q->whereDate('date', '>', $today),
                default => $q->whereDate('date', '<', $today),
            })
            ->when(($filters['coverage'] ?? null) === 'assigned', fn ($q) => $q->whereExists($hasBarangay))
            ->when(($filters['coverage'] ?? null) === 'unassigned', fn ($q) => $q->whereNotExists($hasBarangay))
            ->orderByRaw("CASE WHEN approval_status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date')
            ->paginate(20)
            ->withQueryString();
        $eventBarangays = DB::table('event_barangays')
            ->join('barangays', 'event_barangays.barangay_id', '=', 'barangays.id')
            ->whereIn('event_barangays.event_id', $events->getCollection()->pluck('id'))
            ->select('event_barangays.event_id', 'barangays.id', 'barangays.name')
            ->get()
            ->groupBy('event_id');
        $events->getCollection()->each(function ($event) use ($eventBarangays) {
            $event->barangays = $eventBarangays->get($event->id, collect());
        });

        $active = fn () => DB::table('events')->where('archived', 0);
        $statusCounts = $active()
            ->select('approval_status', DB::raw('COUNT(*) as total'))
            ->groupBy('approval_status')
            ->pluck('total', 'approval_status');
        $stats = [
            'total' => (int) $statusCounts->sum(),
            'upcoming' => $active()->whereDate('date', '>', $today)->count(),
            'today' => $active()->whereDate('date', $today)->count(),
            // Previously shown on the page but never calculated.
            'unassigned' => $active()->whereNotExists($hasBarangay)->count(),
            'pending' => (int) ($statusCounts['pending'] ?? 0),
            'approved' => (int) ($statusCounts['approved'] ?? 0),
            'rejected' => (int) ($statusCounts['rejected'] ?? 0),
            'archived' => DB::table('events')->where('archived', 1)->count(),
        ];

        $barangays = DB::table('barangays')->orderBy('name')->get();

        return view('admin.encoder.events.index', compact('events', 'stats', 'query', 'barangays', 'filters'));
    }

    public function storeEvent(Request $request)
    {
        $eventCategories = array_keys(config('portal_content.event_categories'));
        $request->validate([
            'title'           => 'required|string|max:255',
            'category'        => 'required|in:' . implode(',', $eventCategories),
            'date'            => 'required|date|after_or_equal:tomorrow',
            'description'     => 'nullable|string',
            'target_audience' => 'required|in:Officers,Seniors,Panglahatan',
            'barangay_ids'    => 'nullable|array',
            'barangay_ids.*'  => 'integer|distinct|exists:barangays,id',
        ]);

        $eventId = DB::table('events')->insertGetId([
            'title'           => $request->title,
            'category'        => $request->category,
            'date'            => $request->date,
            'description'     => $request->description,
            'target_audience' => $request->target_audience,
            'created_at'      => now(),
            'updated_at'      => now(),
            'approval_status' => 'pending',
            'submitted_by'    => session('admin_id'),
        ]);

        if ($request->barangay_ids) {
            foreach ($request->barangay_ids as $bid) {
                DB::table('event_barangays')->insert([
                    'event_id'    => $eventId,
                    'barangay_id' => $bid,
                    'created_at'  => now(),
                ]);
            }
        }

        DB::table('notifications')->insert([
            'recipient_type' => 'admin',
            'recipient_role' => 'head_admin',
            'recipient_id'   => null,
            'type'           => 'event_pending_review',
            'title'          => 'Event for review',
            'message'        => $request->title . ' on ' . $request->date,
            'link'           => route('admin.head.events'),
            'is_read'        => \App\Services\SystemSettingsService::get('notifications_in_app_enabled', '1') !== '1',
            'created_at'     => now(),
        ]);

        return redirect()->route('admin.encoder.events')
            ->with('success', 'Event submitted for OSCA Head review. Seniors will see it after approval.');
    }

    public function deleteEvent($id)
    {
        DB::table('event_participants')->where('event_id', $id)->delete();
        DB::table('event_barangays')->where('event_id', $id)->delete();
        DB::table('events')->where('id', $id)->delete();
        return redirect()->route('admin.encoder.events')->with('success', 'Event deleted.');
    }

    // =========================================================
    // ALLOWANCES (Encoder)
    // =========================================================
    public function allowances(Request $request)
    {
        $releases = DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->select('allowance_releases.*', 'barangays.name as barangay_name')
            ->where('allowance_releases.archived', 0)
            ->orderByDesc('allowance_releases.date_released')
            ->paginate(15);

        $stats = [
            'total_releases' => DB::table('allowance_releases')->where('archived', 0)->count(),
            'total_eligible' => DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->where('seniors.status', 'Approved')
                ->where('seniors.active', 1)
                ->where('seniors.is_deceased', 0)
                ->count(),
            'total_claimed'  => DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->where('seniors.status', 'Approved')
                ->where('seniors.active', 1)
                ->where('seniors.is_deceased', 0)
                ->where('allowances.status', 'Claimed')
                ->count(),
        ];

        $barangays = DB::table('barangays')->orderBy('name')->get();

        return view('admin.encoder.allowances.index', compact('releases', 'stats', 'barangays'));
    }

}
