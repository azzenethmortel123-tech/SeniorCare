<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\SeniorIncentives;
use App\Services\StaffPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Staff: view-only senior records and application monitoring. Nothing here changes a record.
 * Health information, documents and printing the masterlist need the Head Admin's permission.
 */
class StaffSeniorController extends Controller
{
    private const STATUSES = ['Approved', 'Pending', 'Interview', 'Rejected', 'Returned'];

    public function index(Request $request)
    {
        $seniors = $this->filtered($request)->paginate(20)->withQueryString();
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);
        $statuses = self::STATUSES;
        $canPrint = StaffPermissions::allows('print_masterlist');

        return view('staff.seniors.index', compact('seniors', 'barangays', 'statuses', 'canPrint'));
    }

    public function show(int $id)
    {
        $senior = DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->leftJoin('sitio_zones', 'sitio_zones.id', '=', 'seniors.sitio_zone_id')
            ->where('seniors.id', $id)
            ->first(['seniors.*', 'barangays.name as barangay_name', 'sitio_zones.name as sitio_name']);
        abort_unless($senior, 404);

        $canHealth = StaffPermissions::allows('view_health');
        $canDocuments = StaffPermissions::allows('view_documents');
        $illnesses = $canHealth ? DB::table('senior_illnesses')->where('senior_id', $id)->orderBy('illness_name')->get() : collect();
        $documents = $canDocuments && Schema::hasTable('senior_documents')
            ? DB::table('senior_documents')->where('senior_id', $id)->orderByDesc('id')->get()
            : collect();
        $applications = DB::table('service_applications')->where('senior_id', $id)->orderByDesc('applied_at')->get(['service_name', 'step_status', 'applied_at']);

        return view('staff.seniors.show', compact('senior', 'canHealth', 'canDocuments', 'illnesses', 'documents', 'applications'));
    }

    /** Printable masterlist with the same filters as the list. */
    public function print(Request $request)
    {
        abort_unless(StaffPermissions::allows('print_masterlist'), 403, 'The Head Admin has not allowed printing the masterlist for this account.');

        $seniors = $this->filtered($request)->get();
        $barangay = $request->filled('barangay') ? DB::table('barangays')->where('id', $request->integer('barangay'))->value('name') : null;
        app(AuditLogService::class)->log('masterlist_printed', 'senior', null, null, 'Staff printed the masterlist (' . $seniors->count() . ' senior(s)).');

        return view('staff.seniors.print', compact('seniors', 'barangay'));
    }

    /** Service and incentive applications with their current step, for monitoring only. */
    public function applications(Request $request)
    {
        $kind = $request->input('kind');
        $search = trim((string) $request->input('q', ''));
        $applications = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->when($kind === 'incentives', fn ($q) => $q->where(fn ($w) => collect(SeniorIncentives::PROGRAMS)->each(fn ($program) => $w->orWhere('service_applications.service_slug', 'like', $program['prefix'] . '%'))))
            ->when($kind === 'services', fn ($q) => SeniorIncentives::excludeFrom($q, 'service_applications.service_slug'))
            ->when($request->filled('status'), fn ($q) => $q->where('service_applications.step_status', $request->input('status')))
            ->when($request->filled('barangay'), fn ($q) => $q->where('seniors.barangay_id', $request->integer('barangay')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('seniors.first_name', 'like', "%{$search}%")
                ->orWhere('seniors.last_name', 'like', "%{$search}%")
                ->orWhere('service_applications.service_name', 'like', "%{$search}%")))
            ->orderByDesc('service_applications.updated_at')
            ->select('service_applications.id', 'service_applications.senior_id', 'service_applications.service_name', 'service_applications.step_status',
                'service_applications.applied_at', 'service_applications.updated_at', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay_name')
            ->paginate(20)
            ->withQueryString();
        $statuses = DB::table('service_applications')->distinct()->orderBy('step_status')->pluck('step_status')->filter()->values();
        $barangays = DB::table('barangays')->orderBy('name')->get(['id', 'name']);

        return view('staff.applications.index', compact('applications', 'statuses', 'barangays'));
    }

    private function filtered(Request $request)
    {
        $search = trim((string) $request->input('q', ''));

        return DB::table('seniors')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('seniors.active', 1)
            ->where(fn ($q) => $q->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0))
            ->when($request->filled('barangay'), fn ($q) => $q->where('seniors.barangay_id', $request->integer('barangay')))
            ->when(in_array($request->input('status'), self::STATUSES, true), fn ($q) => $q->where('seniors.status', $request->input('status')))
            ->when($request->filled('gender'), fn ($q) => $q->where('seniors.gender', $request->input('gender')))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('seniors.first_name', 'like', "%{$search}%")
                ->orWhere('seniors.last_name', 'like', "%{$search}%")
                ->orWhere('seniors.osca_id_no', 'like', "%{$search}%")))
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->select('seniors.id', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no', 'seniors.birthdate',
                'seniors.age', 'seniors.gender', 'seniors.status', 'barangays.name as barangay_name');
    }
}
