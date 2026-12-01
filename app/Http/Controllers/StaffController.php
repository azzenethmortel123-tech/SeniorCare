<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\OfficeVisit;
use App\Models\ActivitySummary;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;

class StaffController extends Controller
{
    // ---------------------------------------------------------------
    // Dashboard
    // ---------------------------------------------------------------
    public function dashboard()
    {
        $dashboardSummary = app(\App\Services\SeniorDashboardSummary::class)->build();

        return view('staff.dashboard', compact('dashboardSummary'));
    }
    // Event Management (view only — no create/edit/delete)
    // ---------------------------------------------------------------
    public function events(Request $request)
    {
        $showArchived = $request->boolean('archived');
        $query = DB::table('events');

        $query->where('archived', $showArchived ? 1 : 0)
            ->where('approval_status', 'approved');

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }

        $events = $query->orderBy('date', 'desc')->paginate(20);
        $activitySummaries = ActivitySummary::where('activity_type', 'event')
            ->whereIn('activity_id', $events->getCollection()->pluck('id'))
            ->get()
            ->keyBy('activity_id');

        $stats = [
            'total' => DB::table('events')->where('archived', 0)->where('approval_status', 'approved')->count(),
            'upcoming' => DB::table('events')->where('archived', 0)->where('approval_status', 'approved')->where('date', '>=', now()->toDateString())->count(),
            'today' => DB::table('events')->where('archived', 0)->where('approval_status', 'approved')->whereDate('date', now()->toDateString())->count(),
            'archived' => DB::table('events')->where('archived', 1)->count(),
        ];

        return view('staff.events.index', compact('events', 'showArchived', 'stats', 'activitySummaries'));
    }

    public function viewParticipants($id)
    {
        $event = DB::table('events')->where('id', $id)
            ->where('approval_status', 'approved')
            ->first();
        abort_if(!$event, 404);

        $participants = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('event_participants.event_id', $id)
            ->select('event_participants.*', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no', 'barangays.name as barangay')
            ->get();

        $eventStart = \Carbon\Carbon::parse($event->date . ' ' . ($event->time ?? '00:00:00'));
        $attendanceOpen = now()->greaterThanOrEqualTo($eventStart) && !($event->archived ?? false);
        $attendanceSummary = [
            'total' => $participants->count(),
            'present' => $participants->where('status', 'Present')->count(),
            'absent' => $participants->where('status', 'Absent')->count(),
            'unmarked' => $participants->where('status', 'Registered')->count(),
        ];

        return view('staff.events.participants', compact('event', 'participants', 'attendanceOpen', 'eventStart', 'attendanceSummary'));
    }

    public function endEvent($id)
    {
        $event = DB::table('events')->where('id', $id)->where('archived', 0)
            ->where('approval_status', 'approved')->first();
        abort_if(!$event, 404, 'Event not found or already ended.');

        $participants = DB::table('event_participants')->where('event_id', $id)->get();
        $summary = [
            'total_registered' => $participants->count(),
            'present' => $participants->where('status', 'Present')->count(),
            'absent' => $participants->where('status', 'Absent')->count(),
            'unmarked' => $participants->where('status', 'Registered')->count(),
        ];

        DB::transaction(function () use ($event, $id, $summary) {
            DB::table('events')->where('id', $id)->update([
                'archived' => 1,
                'updated_at' => now(),
            ]);

            ActivitySummary::updateOrCreate(
                ['activity_type' => 'event', 'activity_id' => $id],
                [
                    'title' => $event->title,
                    'activity_date' => $event->date,
                    'summary' => $summary,
                    'ended_at' => now(),
                    'ended_by' => session('admin_id'),
                ]
            );
        });

        return redirect()->route('staff.events')->with('success', 'Event completed and its summary report was generated.');
    }

    public function uploadEventPhoto(Request $request, $id)
    {
        $validated = $request->validate([
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $event = DB::table('events')
            ->where('id', $id)
            ->where('archived', 1)
            ->where('approval_status', 'approved')
            ->first();
        abort_if(!$event, 404, 'This event is finished or not approved.');

        $photoPath = $validated['photo']->store('events', 'public');
        DB::table('events')->where('id', $id)->update([
            'photo_path' => $photoPath,
            'updated_at' => now(),
        ]);

        if ($event->photo_path) {
            Storage::disk('public')->delete($event->photo_path);
        }

        return redirect()->route('staff.events', ['archived' => 1])
            ->with('success', 'Event photo uploaded.');
    }

    // ---------------------------------------------------------------
    // Attendance Management
    // ---------------------------------------------------------------
    public function selectEvent(Request $request)
    {
        $query = DB::table('events')->where('approval_status', 'approved');

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        $events = $query->orderBy('date', 'desc')->paginate(20);

        return view('staff.attendance.select_event', compact('events'));
    }

    public function markAttendance($event)
    {
        $eventRow = DB::table('events')->where('id', $event)
            ->where('approval_status', 'approved')->first();
        abort_if(!$eventRow, 404);

        $participants = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('event_participants.event_id', $event)
            ->select('event_participants.*', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no', 'barangays.name as barangay')
            ->orderBy('seniors.last_name')
            ->get();

        return view('staff.attendance.mark', ['event' => $eventRow, 'participants' => $participants]);
    }

    public function attendanceReport($event)
    {
        $eventRow = DB::table('events')->where('id', $event)
            ->where('approval_status', 'approved')->first();
        abort_if(!$eventRow, 404);

        $participants = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('event_participants.event_id', $event)
            ->select('event_participants.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->orderBy('seniors.last_name')
            ->get();

        $summary = [
            'total'     => $participants->count(),
            'present'   => $participants->where('status', 'Present')->count(),
            'absent'    => $participants->where('status', 'Absent')->count(),
            'unmarked'  => $participants->where('status', 'Registered')->count(),
        ];

        return view('staff.attendance.report', compact('eventRow', 'participants', 'summary'));
    }

    // ---------------------------------------------------------------
    // Allowance Release Management
    // ---------------------------------------------------------------
    public function allowances(Request $request)
    {
        $releaseId = $request->input('release_id');
        $showArchived = $request->boolean('archived');
        $releases = DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->leftJoin('allowances', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
            ->select(
                'allowance_releases.id',
                'allowance_releases.title',
                'allowance_releases.date_released',
                'allowance_releases.remarks',
                'allowance_releases.funding_level',
                'allowance_releases.funding_agency',
                'barangays.name as barangay',
                DB::raw('COUNT(allowances.id) as eligible_count'),
                DB::raw("SUM(CASE WHEN allowances.status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count")
            )
            ->where('allowance_releases.archived', $showArchived ? 1 : 0)
            ->where('allowance_releases.approval_status', 'approved')
            ->when($request->filled('search') && !$releaseId, function ($query) use ($request) {
                $query->where('allowance_releases.title', 'like', '%' . $request->search . '%');
            })
            ->groupBy(
                'allowance_releases.id',
                'allowance_releases.title',
                'allowance_releases.date_released',
                'allowance_releases.remarks',
                'allowance_releases.funding_level',
                'allowance_releases.funding_agency',
                'barangays.name'
            )
            ->orderByDesc('allowance_releases.date_released')
            ->paginate(15, ['*'], 'releases_page')
            ->withQueryString();

        $releaseSummaries = ActivitySummary::where('activity_type', 'allowance')
            ->whereIn('activity_id', $releases->getCollection()->pluck('id'))
            ->get()
            ->keyBy('activity_id');

        if ($releases->total() === 0) {
            $legacyReleases = DB::table('allowances')
                ->whereNull('allowance_release_id')
                ->select(
                    'date_released',
                    DB::raw('COUNT(*) as eligible_count'),
                    DB::raw("SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed_count")
                )
                ->groupBy('date_released')
                ->orderByDesc('date_released')
                ->get()
                ->map(function ($release) {
                    $dateKey = \Carbon\Carbon::parse($release->date_released)->format('Y-m-d');
                    return (object) [
                        'id' => 'legacy_' . $dateKey,
                        'title' => 'Allowance Release - ' . \Carbon\Carbon::parse($release->date_released)->format('M d, Y'),
                        'date_released' => $release->date_released,
                        'remarks' => null,
                        'barangay' => null,
                        'eligible_count' => $release->eligible_count,
                        'claimed_count' => $release->claimed_count,
                        'legacy_date' => $dateKey,
                    ];
                });

            $releases = new \Illuminate\Pagination\LengthAwarePaginator(
                $legacyReleases,
                $legacyReleases->count(),
                15,
                (int) request('releases_page', 1),
                ['path' => request()->url(), 'query' => request()->query()]
            );
        }

        $selectedRelease = null;
        if ($releaseId && str_starts_with((string) $releaseId, 'legacy_')) {
            $legacyDate = str_replace('legacy_', '', (string) $releaseId);
            $selectedRelease = (object) [
                'id' => $releaseId,
                'title' => 'Allowance Release - ' . \Carbon\Carbon::parse($legacyDate)->format('M d, Y'),
                'date_released' => $legacyDate,
                'remarks' => null,
                'legacy_date' => $legacyDate,
            ];
        } elseif ($releaseId) {
            $selectedRelease = DB::table('allowance_releases')
                ->where('id', $releaseId)
                ->where('archived', $showArchived ? 1 : 0)
                ->where('approval_status', 'approved')
                ->first();
        }

        $allowances = collect();
        if ($selectedRelease) {
            $query = DB::table('allowances')
                ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
                ->select('allowances.*', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no', 'barangays.name as barangay')
                ->when(isset($selectedRelease->legacy_date), function ($query) use ($selectedRelease) {
                    $query->whereNull('allowances.allowance_release_id')
                        ->whereDate('allowances.date_released', $selectedRelease->legacy_date);
                }, function ($query) use ($selectedRelease) {
                    $query->where('allowances.allowance_release_id', $selectedRelease->id);
                });

            if ($request->filled('search')) {
                $query->where(function ($q) use ($request) {
                    $q->where('seniors.first_name', 'like', '%' . $request->search . '%')
                      ->orWhere('seniors.last_name', 'like', '%' . $request->search . '%')
                      ->orWhere('seniors.osca_id_no', 'like', '%' . $request->search . '%');
                });
            }
            if ($request->filled('barangay')) {
                $query->where('barangays.name', $request->barangay);
            }
            if ($request->filled('status')) {
                $query->where('allowances.status', $request->status);
            }

            $allowances = $query->orderBy('seniors.last_name')->paginate(20)->withQueryString();
        }

        $barangays  = DB::table('barangays')->orderBy('name')->get();
        $allowanceStats = [
            'total' => DB::table('allowances')->count(),
            'claimed' => DB::table('allowances')->where('status', 'Claimed')->count(),
            'unclaimed' => DB::table('allowances')->whereIn('status', ['Not Yet Claimed', 'No Show'])->count(),
        ];

        return view('staff.allowances.index', compact('releases', 'selectedRelease', 'allowances', 'barangays', 'allowanceStats', 'showArchived', 'releaseSummaries'));
    }

    public function recordRelease(Request $request, $id)
    {
        $request->validate([
            'date_released'       => 'required|date',
            'representative_name' => 'nullable|string|max:255',
            'remarks'             => 'nullable|string|max:500',
            'proof_notes'          => 'nullable|string|max:500',
            'proof_document'      => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ]);

        if ($request->date_released !== now()->toDateString()) {
            return back()->withErrors(['release' => 'Claims can only be recorded on the release date.']);
        }

        $proofPath = $request->hasFile('proof_document')
            ? \App\Services\SeniorFiles::store($request->file('proof_document'), 'documents/allowance_proofs')
            : null;
        $claim = DB::transaction(function () use ($request, $id, $proofPath) {
            $allowance = DB::table('allowances')
                ->leftJoin('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
                ->where('allowances.id', $id)
                ->select(
                    'allowances.*',
                    'allowance_releases.approval_status as release_approval_status',
                    'allowance_releases.archived as release_archived',
                    'allowance_releases.date_released as release_date'
                )
                ->lockForUpdate()
                ->first();

            abort_if(!$allowance, 404);

            if ($allowance->status !== 'Not Yet Claimed'
                || $allowance->date_released !== now()->toDateString()
                || (float) $allowance->amount < 0.01
                || ($allowance->allowance_release_id !== null
                    && ($allowance->release_approval_status !== 'approved'
                        || $allowance->release_archived
                        || $allowance->release_date !== now()->toDateString()))) {
                return null;
            }

            $updated = DB::table('allowances')
                ->where('id', $id)
                ->where('status', 'Not Yet Claimed')
                ->update([
                    'status' => 'Claimed',
                    'remarks' => $request->filled('remarks') ? $request->remarks : $allowance->remarks,
                    'representative_name' => $request->representative_name,
                    'proof_notes' => $request->proof_notes,
                    'proof_document_path' => $proofPath,
                    'marked_by' => session('admin_id'),
                    'claimed_at' => now(),
                    'updated_at' => now(),
                ]);

            if (!$updated) {
                return null;
            }

            return (object) [
                'senior_id' => $allowance->senior_id,
                'amount' => (float) $allowance->amount,
                'assistance_type' => $allowance->assistance_type ?: 'Allowance',
                'date_released' => $allowance->date_released,
            ];
        });

        if (!$claim) {
            return back()->withErrors([
                'release' => 'This record cannot be claimed. Check that the release is approved, today is the release date, and it is not yet claimed.',
            ]);
        }

        if ($claim->senior_id) {
            $senior = DB::table('seniors')->where('id', $claim->senior_id)->first();
            $title = 'Allowance Received';
            $message = ($senior ? "{$senior->first_name} {$senior->last_name}" : 'Isang senior')
                . " ay nakatanggap ng {$claim->assistance_type} na may halaga na ₱" . number_format($claim->amount, 2) . ' noong ' . $claim->date_released . '.';

            Notification::notifySenior($claim->senior_id, 'allowance_update', $title, $message, route('senior.dashboard'));
        }

        return back()->with('success', 'Allowance marked as claimed.');
    }

    public function markNotClaimed($id)
    {
        $updated = DB::table('allowances')
            ->where('id', $id)
            ->where('status', 'Claimed')
            ->update([
                'status' => 'Not Yet Claimed',
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return back()->withErrors(['release' => 'Allowance claim not found or already reversed.']);
        }

        return back()->with('success', 'Allowance marked as not yet claimed.');
    }

    public function printAllowance($id)
    {
        $allowance = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->leftJoin('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
            ->select('allowances.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->where('allowances.id', $id)
            ->where(function ($query) {
                $query->whereNull('allowances.allowance_release_id')
                    ->orWhere('allowance_releases.approval_status', 'approved');
            })
            ->first();
        abort_if(!$allowance, 404);

        return view('admin.head.allowances.print', compact('allowance'));
    }

    // ---------------------------------------------------------------
    // Office Logbook
    // ---------------------------------------------------------------
    public function officeLogbook(Request $request)
    {
        $query = OfficeVisit::query();

        if ($request->filled('date')) {
            $query->whereDate('time_in', $request->date);
        }

        if ($request->filled('search')) {
            $term = $request->search;
            $query->where(function ($q) use ($term) {
                $q->where('full_name', 'like', "%{$term}%")
                                    ->orWhere('barangay', 'like', "%{$term}%")
                                    ->orWhere('contact_number', 'like', "%{$term}%")
                  ->orWhere('purpose', 'like', "%{$term}%")
                  ->orWhere('office_service', 'like', "%{$term}%");
            });
        }

        $entries = $query->orderBy('time_in', 'desc')->paginate(20)->withQueryString();

        return view('staff.logbook.index', compact('entries'));
    }

    public function storeOfficeLogbook(Request $request)
    {
        $request->validate([
            'full_name' => 'required|string|max:255',
            'barangay' => 'required|string|max:255',
            'contact_number' => 'required|string|max:50',
            'purpose' => 'required|string|max:255',
        ]);

        OfficeVisit::create([
            'visitor_type' => 'Visitor',
            'full_name' => $request->full_name,
            'contact_number' => $request->contact_number,
            'barangay' => $request->barangay,
            'purpose' => $request->purpose,
            'time_in' => now(),
            'status' => 'Logged In',
            'created_by' => session('admin_id'),
        ]);

        return back()->with('success', 'Office log entry saved successfully.');
    }

    public function officeLogbookReport(Request $request)
    {
        $date = $request->input('date', now()->toDateString());

        $entries = OfficeVisit::whereDate('time_in', $date)
            ->orderBy('time_in', 'asc')
            ->get();

        $summary = [
            'total' => $entries->count(),
            'officer' => $entries->where('visitor_type', 'Officer')->count(),
            'senior' => $entries->where('visitor_type', 'Senior')->count(),
            'visitor' => $entries->where('visitor_type', 'Visitor')->count(),
        ];

        return view('staff.logbook.report', compact('entries', 'summary', 'date'));
    }

    // ---------------------------------------------------------------
    // Announcements (view only)
    // ---------------------------------------------------------------
    public function announcements()
    {
        $announcements = DB::table('events')
            ->where('approval_status', 'approved')
            ->where('archived', 0)
            ->orderByDesc('date')
            ->get()
            ->map(function ($e) {
                $e->purpose = $e->description ?? null;
                $e->venue = $e->location ?? ($e->venue ?? null);
                $e->target_audience = $e->target_audience ?? null;
                $e->status = (isset($e->date) && $e->date >= now()->toDateString()) ? 'Active' : 'Past';
                return $e;
            });

        return view('staff.announcements', compact('announcements'));
    }

    // ---------------------------------------------------------------
    // Reports
    // ---------------------------------------------------------------
    public function reports()
    {
        $events = DB::table('events')
            ->where('archived', 0)
            ->where('approval_status', 'approved')
            ->orderBy('date', 'desc')
            ->limit(20)
            ->get();

        $activitySummaries = ActivitySummary::orderByDesc('ended_at')->get();

        return view('staff.reports.index', compact('events', 'activitySummaries'));
    }

    public function seniorReport()
    {
        $summary = [
            'active' => DB::table('seniors')->where('status', 'Approved')->where('active', 1)->where('is_deceased', 0)->count(),
            'approved' => DB::table('seniors')->where('status', 'Approved')->count(),
            'pending' => DB::table('seniors')->where('status', 'Pending')->count(),
            'interview' => DB::table('seniors')->where('status', 'Interview')->count(),
            'rejected' => DB::table('seniors')->where('status', 'Rejected')->count(),
            'inactive' => DB::table('seniors')->where('active', 0)->where('is_deceased', 0)->count(),
            'deceased' => DB::table('seniors')->where('is_deceased', 1)->count(),
            'pensioners' => DB::table('seniors')->where('social_pensioner', 'Yes')->count(),
        ];

        $byBarangay = DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('barangays.name as barangay', DB::raw('COUNT(seniors.id) as total'))
            ->where('seniors.status', 'Approved')
            ->where('seniors.active', 1)
            ->where('seniors.is_deceased', 0)
            ->groupBy('barangays.name')
            ->orderByDesc('total')
            ->orderBy('barangays.name')
            ->get();

        return view('staff.reports.seniors', compact('summary', 'byBarangay'));
    }

    public function allowanceReport(Request $request)
    {
        $releaseId = $request->input('release_id');
        $release = $releaseId ? DB::table('allowance_releases')->where('id', $releaseId)->first() : null;
        $allowances = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('allowances.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->when($releaseId, function ($query) use ($releaseId) {
                $query->where('allowances.allowance_release_id', $releaseId);
            })
            ->orderBy('barangays.name')
            ->get();

        $summary = [
            'total'    => $allowances->count(),
            'claimed'  => $allowances->where('status', 'Claimed')->count(),
            'unclaimed'=> $allowances->where('status', 'Not Yet Claimed')->count(),
            'no_show'  => $allowances->where('status', 'No Show')->count(),
        ];

        return view('staff.reports.allowance', compact('allowances', 'summary', 'release'));
    }

    public function pensionNoShowReport()
    {
        $allowances = DB::table('allowances')
            ->join('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select(
                'allowances.id',
                'allowances.amount',
                'allowances.date_released',
                'allowance_releases.title as release_title',
                'allowance_releases.funding_agency',
                'seniors.osca_id_no',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.barangay_id',
                'barangays.name as barangay'
            )
            ->where('allowance_releases.release_type', 'pension')
            ->where('allowances.status', 'No Show')
            ->orderBy('allowance_releases.funding_agency')
            ->orderBy('allowances.date_released')
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get();

        $summary = [
            'count' => $allowances->count(),
            'amount' => (float) $allowances->sum(fn ($allowance) => (float) ($allowance->amount ?? 0)),
        ];

        return view('staff.reports.pension-no-shows', compact('allowances', 'summary'));
    }

    // ---------------------------------------------------------------
    // Messages / Chat (staff uses same conversations as admin)
    // ---------------------------------------------------------------
    public function chatInbox()
    {
        // Staff only sees conversations addressed to staff role
        $conversations = \App\Models\Conversation::with(['senior', 'latestMessage'])
            ->where('recipient_role', 'staff')
            ->orderByDesc('last_message_at')
            ->orderByDesc('updated_at')
            ->paginate(20);

        return view('staff.messages.inbox', compact('conversations'));
    }

    public function chatCompose()
    {
        $seniors = DB::table('seniors')
            ->where('status', 'Approved')
            ->where('active', 1)
            ->where('is_deceased', 0)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'first_name', 'last_name']);

        return view('staff.messages.compose', compact('seniors'));
    }

    public function chatComposeStore(\Illuminate\Http\Request $request)
    {
        $request->validate([
            'senior_id' => 'required|exists:seniors,id',
            'body' => 'required|string|max:2000',
        ]);

        $conversation = \App\Models\Conversation::firstOrCreate(
            [
                'senior_id' => $request->senior_id,
                'recipient_role' => 'staff',
            ],
            ['last_message_at' => now()]
        );

        $conversation->messages()->create([
            'sender_type' => 'admin',
            'sender_id' => session('admin_id'),
            'body' => $request->body,
            'is_read' => true,
            'created_at' => now(),
        ]);

        $conversation->update(['last_message_at' => now()]);

        return redirect()->route('staff.messages.show', $conversation->id)
            ->with('status', 'Message sent.');
    }

    public function chatShow($id)
    {
        $conversation = \App\Models\Conversation::with(['senior', 'messages'])
            ->where('recipient_role', 'staff')
            ->findOrFail($id);

        return view('staff.messages.show', compact('conversation'));
    }

    public function markChatMessagesRead($id)
    {
        $conversation = \App\Models\Conversation::where('recipient_role', 'staff')
            ->findOrFail($id);

        $conversation->messages()
            ->where('sender_type', 'senior')
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return redirect()->route('staff.messages.show', [
            'id' => $conversation->id,
            'read_receipt' => 1,
        ]);
    }

    public function chatReply(\Illuminate\Http\Request $request, $id)
    {
        $request->validate(['body' => 'required|string|max:2000']);

        $conversation = \App\Models\Conversation::where('recipient_role', 'staff')
            ->findOrFail($id);

        $conversation->messages()->create([
            'sender_type' => 'admin',
            'sender_id'   => session('admin_id'),
            'body'        => $request->body,
            'is_read'     => true,
            'created_at'  => now(),
        ]);

        $conversation->update([
            'last_message_at' => now(),
        ]);

        return back()->with('status', 'Reply sent.');
    }

}
