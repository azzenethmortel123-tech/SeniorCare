<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\SeniorListReport;

class MswdoPresidentController extends Controller
{
    public function programs()
    {
        $programs = \App\Services\ServiceCatalog::all();

        return view('admin.mswdo.programs.index', compact('programs'));
    }

    public function outcomes()
    {
        $releaseQuery = DB::table('allowance_releases')
            ->where('approval_status', 'approved');

        $releaseTotals = (clone $releaseQuery)
            ->selectRaw('COUNT(*) as release_count, COALESCE(SUM(total_budget), 0) as approved_budget')
            ->first();

        $payoutTotals = (clone $releaseQuery)
            ->leftJoin('allowances', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
            ->selectRaw('
                COUNT(allowances.id) as beneficiary_count,
                SUM(CASE WHEN allowances.status = ? THEN 1 ELSE 0 END) as claimed_count,
                COALESCE(SUM(CASE WHEN allowances.status = ? THEN allowances.amount ELSE 0 END), 0) as claimed_amount
            ', ['Claimed', 'Claimed'])
            ->first();
        $releaseTotals->beneficiary_count = $payoutTotals->beneficiary_count;
        $releaseTotals->claimed_count = $payoutTotals->claimed_count;
        $releaseTotals->claimed_amount = $payoutTotals->claimed_amount;

        $releaseOutcomes = (clone $releaseQuery)
            ->leftJoin('allowances', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
            ->select(
                'allowance_releases.release_type',
                'allowance_releases.program_key',
                'allowance_releases.title',
                'allowance_releases.funding_level',
                'allowance_releases.funding_agency'
            )
            ->selectRaw('
                COUNT(allowances.id) as beneficiary_count,
                SUM(CASE WHEN allowances.status = ? THEN 1 ELSE 0 END) as claimed_count,
                COALESCE(SUM(CASE WHEN allowances.status = ? THEN allowances.amount ELSE 0 END), 0) as claimed_amount
            ', ['Claimed', 'Claimed'])
            ->groupBy(
                'allowance_releases.id',
                'allowance_releases.release_type',
                'allowance_releases.program_key',
                'allowance_releases.title',
                'allowance_releases.funding_level',
                'allowance_releases.funding_agency'
            )
            ->orderByDesc('allowance_releases.date_released')
            ->limit(20)
            ->get();

        $incentiveOutcomes = \App\Services\SeniorIncentives::outcomes();

        return view('admin.mswdo.outcomes.index', compact(
            'releaseTotals',
            'releaseOutcomes',
            'incentiveOutcomes'
        ));
    }

    /** Announcements the MSWDO sends to OSCA, with how far each one has gone. */
    /** The MSWDO posts announcements straight to seniors and officers, like the OSCA Head and Encoder. */
    public function announcements()
    {
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $announcements = DB::table('announcements')
            ->when(Schema::hasColumn('announcements', 'submitted_by'), fn ($q) => $q->where('submitted_by', session('admin_id')))
            ->orderByDesc('created_at')
            ->limit(30)
            ->get();

        return view('admin.mswdo.announcements', compact('barangays', 'announcements'));
    }

    public function storeAnnouncement(Request $request)
    {
        $data = $request->validate(\App\Services\AnnouncementPublisher::rules());
        \App\Services\AnnouncementPublisher::publish($data, 'mswdo_president');

        return back()->with('success', 'Announcement posted. Everyone it is for can see it now.');
    }

    public function updates()
    {
        $events = DB::table('events')
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->whereDate('date', '>=', today())
            ->orderBy('date')
            ->limit(50)
            ->get();

        $announcements = DB::table('announcements')
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->orderByDesc('date')
            ->limit(50)
            ->get();

        return view('admin.mswdo.updates.index', compact('events', 'announcements'));
    }

    /**
     * Senior Records (view only): every senior in the system, by barangay and status, so the MSWDO
     * can monitor the records. No editing here.
     */
    public function seniors(Request $request)
    {
        $filters = [
            'q' => trim((string) $request->query('q', '')),
            'barangay_id' => $request->filled('barangay_id') ? (int) $request->query('barangay_id') : null,
            'status' => (string) $request->query('status', ''),
            'gender' => (string) $request->query('gender', ''),
            'pensioner' => (string) $request->query('pensioner', ''),
        ];
        $query = DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->when($filters['q'] !== '', function ($q) use ($filters) {
                $term = '%' . $filters['q'] . '%';
                $q->where(fn ($w) => $w->where('seniors.first_name', 'like', $term)->orWhere('seniors.last_name', 'like', $term)->orWhere('seniors.osca_id_no', 'like', $term));
            })
            ->when($filters['barangay_id'], fn ($q, $id) => $q->where('seniors.barangay_id', $id))
            ->when($filters['status'] !== '', fn ($q) => $q->where('seniors.status', $filters['status']))
            ->when($filters['gender'] !== '', fn ($q) => $q->whereIn('seniors.gender', $filters['gender'] === 'Male' ? ['Male', 'Lalaki'] : ['Female', 'Babae']))
            ->when($filters['pensioner'] !== '' && Schema::hasColumn('seniors', 'social_pensioner'), fn ($q) => $q->where('seniors.social_pensioner', $filters['pensioner']));

        $stats = [
            'total' => DB::table('seniors')->count(),
            'approved' => DB::table('seniors')->where('status', 'Approved')->where('active', 1)->count(),
            'pending' => DB::table('seniors')->whereIn('status', ['Pending', 'Interview'])->count(),
            'pensioners' => Schema::hasColumn('seniors', 'social_pensioner') ? DB::table('seniors')->where('social_pensioner', 'Yes')->count() : 0,
        ];
        $byBarangay = DB::table('barangays')->leftJoin('seniors', 'seniors.barangay_id', '=', 'barangays.id')
            ->groupBy('barangays.id', 'barangays.name')->orderBy('barangays.name')
            ->get(['barangays.id', 'barangays.name', DB::raw('COUNT(seniors.id) as total'),
                DB::raw("SUM(CASE WHEN seniors.status = 'Approved' THEN 1 ELSE 0 END) as approved")]);

        return view('admin.mswdo.seniors.index', [
            'seniors' => $query->orderBy('seniors.last_name')->orderBy('seniors.first_name')
                ->select('seniors.*', 'barangays.name as barangay_name')->paginate(25)->withQueryString(),
            'filters' => $filters,
            'stats' => $stats,
            'byBarangay' => $byBarangay,
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
            'statuses' => DB::table('seniors')->distinct()->orderBy('status')->pluck('status')->filter()->values(),
        ]);
    }

    public function showSenior(int $id)
    {
        $senior = \App\Models\Senior::with('barangay')->findOrFail($id);

        return view('admin.mswdo.seniors.show', compact('senior'));
    }

    /** Masterlists the Encoder sent to the LGU, with the LGU's answer (view and download only). */
    public function masterlists(Request $request)
    {
        $status = (string) $request->query('status', '');
        $submissions = \App\Models\MasterlistSubmission::query()
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('submitted_at')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('admin.mswdo.masterlists', compact('submissions', 'status'));
    }

    public function reports()
    {
        $reports = SeniorListReport::query()
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.mswdo.reports.index', compact('reports'));
    }

    public function showReport(int $id)
    {
        $report = SeniorListReport::findOrFail($id);

        return view('admin.mswdo.reports.show', compact('report'));
    }
}
