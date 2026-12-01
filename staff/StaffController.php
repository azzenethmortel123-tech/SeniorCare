<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class StaffController extends Controller
{
    // ---------------------------------------------------------------
    // Dashboard
    // ---------------------------------------------------------------
    public function dashboard()
    {
        DB::table('events')->where('archived', 0)->whereDate('date', '<', today())->update(['archived' => 1]);

        $upcomingEvents = DB::table('events')->where('archived', 0)->where('date', '>=', now()->toDateString())->count();
        $allowanceReleases = DB::table('allowances')->count();
        $pendingAttendance = DB::table('event_participants')->where('status', 'Registered')->count();

        $nextEvents = DB::table('events')
            ->where('archived', 0)
            ->where('date', '>=', now()->toDateString())
            ->orderBy('date')
            ->limit(5)
            ->get();

        return view('staff.dashboard', compact(
            'upcomingEvents', 'allowanceReleases', 'pendingAttendance', 'nextEvents'
        ));
    }

    // ---------------------------------------------------------------
    // Event Management (view only — no create/edit/delete)
    // ---------------------------------------------------------------
    public function events(Request $request)
    {
        $showArchived = $request->boolean('archived');
        DB::table('events')->where('archived', 0)->whereDate('date', '<', today())->update(['archived' => 1]);
        $query = DB::table('events')->where('archived', $showArchived ? 1 : 0);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }
        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }

        $events = $query->orderBy('date', 'desc')->paginate(20);

        return view('staff.events.index', compact('events', 'showArchived'));
    }

    public function viewParticipants($id)
    {
        $event = DB::table('events')->find($id);

        $participants = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('event_participants.event_id', $id)
            ->select('event_participants.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->get();

        return view('staff.events.participants', compact('event', 'participants'));
    }

    // ---------------------------------------------------------------
    // Attendance Management
    // ---------------------------------------------------------------
    public function selectEvent(Request $request)
    {
        $showArchived = $request->boolean('archived');
        DB::table('events')->where('archived', 0)->whereDate('date', '<', today())->update(['archived' => 1]);
        $query = DB::table('events')->where('archived', $showArchived ? 1 : 0);

        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        $events = $query->orderBy('date', 'desc')->paginate(20);

        return view('staff.attendance.select_event', compact('events', 'showArchived'));
    }

    public function markAttendance($event)
    {
        $eventRow = DB::table('events')->find($event);

        $participants = DB::table('event_participants')
            ->join('seniors', 'event_participants.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('event_participants.event_id', $event)
            ->select('event_participants.*', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no', 'barangays.name as barangay')
            ->orderBy('seniors.last_name')
            ->get();

        return view('staff.attendance.mark', ['event' => $eventRow, 'participants' => $participants]);
    }

    public function markPresent($event, $participant)
    {
        DB::table('event_participants')->where('id', $participant)->where('event_id', $event)->update([
            'status'     => 'Present',
            'marked_at'  => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Marked present.');
    }

    public function markAbsent($event, $participant)
    {
        DB::table('event_participants')->where('id', $participant)->where('event_id', $event)->update([
            'status'     => 'Absent',
            'marked_at'  => now(),
            'updated_at' => now(),
        ]);

        return back()->with('status', 'Marked absent.');
    }

    public function attendanceReport($event)
    {
        $eventRow = DB::table('events')->find($event);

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

        return view('staff.attendance.report', ['event' => $eventRow, 'participants' => $participants, 'summary' => $summary]);
    }

    // ---------------------------------------------------------------
    // Allowance Release Management
    // ---------------------------------------------------------------
    public function allowances(Request $request)
    {
        $query = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('allowances.*', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no', 'barangays.name as barangay');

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
        $barangays  = DB::table('barangays')->orderBy('name')->get();

        return view('staff.allowances.index', compact('allowances', 'barangays'));
    }

    public function recordRelease(Request $request, $id)
    {
        $request->validate([
            'date_released'       => 'required|date',
            'representative_name' => 'nullable|string|max:255',
            'proof_notes'         => 'nullable|string|max:500',
            'proof_document'      => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:3072',
        ]);

        $proofPath = null;
        if ($request->hasFile('proof_document')) {
            $proofPath = $request->file('proof_document')->store('documents/allowance_proofs', 'public');
        }

        DB::table('allowances')->where('id', $id)->update([
            'date_released'        => $request->date_released,
            'status'               => 'Claimed',
            'remarks'              => $request->remarks,
            'representative_name'  => $request->representative_name,
            'proof_notes'          => $request->proof_notes,
            'proof_document_path'  => $proofPath,
            'marked_by'            => session('admin_id'),
            'claimed_at'           => now(),
            'updated_at'           => now(),
        ]);

        return back()->with('success', 'Allowance marked as claimed.');
    }

    public function markNotClaimed($id)
    {
        DB::table('allowances')->where('id', $id)->update([
            'status'     => 'Not Yet Claimed',
            'updated_at' => now(),
        ]);

        return back()->with('success', 'Allowance marked as not yet claimed.');
    }

    public function printAllowance($id)
    {
        $allowance = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('allowances.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->find($id);

        return view('admin.allowances.print', compact('allowance'));
    }

    // ---------------------------------------------------------------
    // Reports
    // ---------------------------------------------------------------
    public function reports()
    {
        $showArchived = request()->boolean('archived');
        DB::table('events')->where('archived', 0)->whereDate('date', '<', today())->update(['archived' => 1]);
        $events = DB::table('events')
            ->where('archived', $showArchived ? 1 : 0)
            ->orderBy('date', 'desc')
            ->limit(20)
            ->get();

        return view('staff.reports.index', compact('events', 'showArchived'));
    }

    public function allowanceReport()
    {
        $allowances = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->join('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('allowances.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->orderBy('barangays.name')
            ->get();

        $summary = [
            'total'    => $allowances->count(),
            'claimed'  => $allowances->where('status', 'Claimed')->count(),
            'unclaimed'=> $allowances->where('status', 'Not Yet Claimed')->count(),
        ];

        return view('staff.reports.allowance', compact('allowances', 'summary'));
    }
}
