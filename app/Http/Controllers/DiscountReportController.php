<?php

namespace App\Http\Controllers;

use App\Services\DiscountReports;
use App\Services\SeniorFamilyAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Discount reports (RA 9994): the senior's page and the OSCA's follow-up list. */
class DiscountReportController extends Controller
{
    // ---- Senior ----

    public function mine()
    {
        abort_unless(DiscountReports::ready(), 404);
        $seniorId = (int) session('senior_id');

        return view('senior.discount_reports', [
            'reports' => DiscountReports::forSenior($seniorId),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless(DiscountReports::ready(), 404);
        $senior = DB::table('seniors')->where('id', (int) session('senior_id'))->first();
        abort_unless($senior, 404);

        $data = $request->validateWithBag('report', [
            'business_name' => 'required|string|max:150',
            'business_type' => ['required', Rule::in(array_keys(DiscountReports::BUSINESS_TYPES))],
            'business_address' => 'nullable|string|max:255',
            'incident_date' => 'required|date|before_or_equal:today|after:' . now()->subYear()->toDateString(),
            'issue' => ['required', Rule::in(array_keys(DiscountReports::ISSUES))],
            'amount' => 'nullable|numeric|min:0|max:9999999',
            'details' => 'nullable|string|max:2000|required_if:issue,other',
            'receipt' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:10240',
        ], [
            'incident_date.after' => __('Report within one year of what happened.'),
            'details.required_if' => __('Write what happened.'),
        ]);

        $tracking = DiscountReports::submit($senior, $data, $request->file('receipt'), SeniorFamilyAccess::submittedBy());

        return redirect()->route('senior.discount_reports.index')
            ->with('success', __('Your report was sent. Tracking number: :no. The OSCA will follow it up and tell you here.', ['no' => $tracking]));
    }

    // ---- OSCA (Encoder and Head) ----

    public function index(Request $request)
    {
        abort_unless(DiscountReports::ready(), 404);
        $status = $request->query('status', 'open');
        if (!in_array($status, ['open', 'resolved', 'closed', 'all'], true)) {
            $status = 'open';
        }
        $search = trim((string) $request->query('q', ''));

        $query = DB::table('discount_reports as r')
            ->join('seniors as s', 's.id', '=', 'r.senior_id')
            ->leftJoin('barangays as b', 'b.id', '=', 's.barangay_id')
            ->select('r.*', 's.first_name', 's.last_name', 's.osca_id_no', 's.phone as senior_phone', 'b.name as barangay_name');
        match ($status) {
            'open' => $query->whereIn('r.status', ['submitted', 'in_review']),
            'all' => null,
            default => $query->where('r.status', $status),
        };
        if ($search !== '') {
            $query->where(fn ($q) => $q->where('r.business_name', 'like', "%{$search}%")
                ->orWhere('r.tracking_no', 'like', "%{$search}%")
                ->orWhere('s.last_name', 'like', "%{$search}%")
                ->orWhere('s.first_name', 'like', "%{$search}%"));
        }
        $reports = $query->orderByRaw("CASE r.status WHEN 'submitted' THEN 0 WHEN 'in_review' THEN 1 ELSE 2 END")
            ->orderByDesc('r.created_at')
            ->paginate(20)
            ->withQueryString();

        $counts = DB::table('discount_reports')->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        // Businesses reported more than once: the OSCA may write to them or tell the Mayor's office.
        $repeat = DB::table('discount_reports')
            ->selectRaw('LOWER(TRIM(business_name)) as name_key, MAX(business_name) as business_name, COUNT(*) as total')
            ->groupByRaw('LOWER(TRIM(business_name))')
            ->havingRaw('COUNT(*) > 1')
            ->orderByDesc('total')
            ->limit(8)
            ->get();

        return view('admin.discount_reports.index', [
            'layout' => session('role') === 'encoder' ? 'admin.encoder.layout' : 'admin.head.layout',
            'reports' => $reports,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
            'repeat' => $repeat,
            'focus' => (int) $request->query('focus', 0),
        ]);
    }

    public function update(Request $request, int $id)
    {
        abort_unless(DiscountReports::ready(), 404);
        $report = DB::table('discount_reports')->where('id', $id)->first();
        abort_unless($report, 404);

        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(DiscountReports::STATUSES))],
            'office_note' => 'nullable|string|max:1000|required_if:status,resolved,closed',
        ], ['office_note.required_if' => 'Write what was done, so the senior knows.']);

        DiscountReports::update($report, $data['status'], $data['office_note'] ?? null, (string) (session('full_name') ?? session('username') ?? 'OSCA'));

        return back()->with('success', "Report {$report->tracking_no} updated. The senior was told.");
    }
}
