<?php

namespace App\Http\Controllers;

use App\Models\SeniorArchiveRequest;
use App\Services\SeniorValidation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Yearly validation. The OSCA Head opens a round; each Barangay confirms that its seniors are
 * living and still live there. Deceased and moved seniors go on as archive requests.
 */
class SeniorValidationController extends Controller
{
    /* ---------------------------------------------------------------- OSCA Head */

    public function headIndex()
    {
        abort_unless(SeniorValidation::ready(), 404);
        $round = SeniorValidation::openRound();
        $progress = $round ? SeniorValidation::progress($round) : [];

        $notFound = $round ? DB::table('senior_validations')
            ->join('seniors', 'seniors.id', '=', 'senior_validations.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'senior_validations.barangay_id')
            ->where('senior_validations.round_id', $round->id)
            ->where('senior_validations.result', 'not_found')
            ->orderBy('barangays.name')->orderBy('seniors.last_name')
            ->get(['seniors.id', 'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no', 'barangays.name as barangay', 'senior_validations.note', 'senior_validations.checked_by_name', 'senior_validations.checked_at']) : collect();

        $pastRounds = DB::table('senior_validation_rounds')
            ->where('status', 'closed')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function ($past) {
                $past->counts = DB::table('senior_validations')->where('round_id', $past->id)
                    ->select('result', DB::raw('count(*) as total'))->groupBy('result')->pluck('total', 'result');

                return $past;
            });

        return view('admin.head.validation', compact('round', 'progress', 'notFound', 'pastRounds'));
    }

    public function start(Request $request)
    {
        abort_unless(SeniorValidation::ready(), 404);
        if (SeniorValidation::openRound()) {
            return back()->with('error', 'A validation round is already open. Close it first.');
        }

        $data = $request->validate([
            'title' => 'required|string|max:150',
            'deadline' => 'required|date|after:today',
        ], [
            'deadline.after' => 'The deadline must be tomorrow or later.',
        ]);

        $id = DB::table('senior_validation_rounds')->insertGetId([
            'year' => (int) \Carbon\Carbon::parse($data['deadline'])->year,
            'title' => trim($data['title']),
            'deadline' => $data['deadline'],
            'status' => 'open',
            'started_by' => session('admin_id'),
            'started_by_name' => \App\Services\DocumentAccessLog::viewerName((string) session('role'), (int) session('admin_id')),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $sent = SeniorValidation::announce(DB::table('senior_validation_rounds')->find($id));

        return redirect()->route('admin.head.validation')
            ->with('success', "Validation round started. {$sent} barangay(s) were notified.");
    }

    public function close(int $roundId)
    {
        abort_unless(SeniorValidation::ready(), 404);
        $updated = DB::table('senior_validation_rounds')->where('id', $roundId)->where('status', 'open')
            ->update(['status' => 'closed', 'closed_at' => now(), 'updated_at' => now()]);

        return redirect()->route('admin.head.validation')
            ->with($updated ? 'success' : 'error', $updated ? 'Validation round closed.' : 'This round is already closed.');
    }

    /* ---------------------------------------------------------------- Barangay */

    public function barangayIndex(Request $request)
    {
        abort_unless(SeniorValidation::ready(), 404);
        [$barangayId, $barangayName] = $this->barangay();
        $round = SeniorValidation::openRound();
        $tab = $request->input('tab') === 'checked' ? 'checked' : 'todo';
        $search = trim((string) $request->input('q', ''));

        $seniors = collect();
        $counts = ['left' => 0, 'checked' => 0, 'total' => 0];
        if ($round) {
            $counts['left'] = SeniorValidation::remaining($round, $barangayId)->count();
            $counts['checked'] = DB::table('senior_validations')->where('round_id', $round->id)->where('barangay_id', $barangayId)->count();
            $counts['total'] = $counts['left'] + $counts['checked'];

            $query = $tab === 'todo'
                ? SeniorValidation::remaining($round, $barangayId)->select('seniors.*')
                : DB::table('senior_validations')
                    ->join('seniors', 'seniors.id', '=', 'senior_validations.senior_id')
                    ->where('senior_validations.round_id', $round->id)
                    ->where('senior_validations.barangay_id', $barangayId)
                    ->select('seniors.*', 'senior_validations.result', 'senior_validations.note', 'senior_validations.event_date',
                        'senior_validations.archive_request_id', 'senior_validations.checked_by_name', 'senior_validations.checked_at');

            $seniors = $query
                ->when($search !== '', function ($q) use ($search) {
                    $term = '%' . $search . '%';
                    $q->where(fn ($w) => $w->where('seniors.first_name', 'like', $term)
                        ->orWhere('seniors.last_name', 'like', $term)
                        ->orWhere('seniors.middle_name', 'like', $term)
                        ->orWhere('seniors.osca_id_no', 'like', $term));
                })
                ->orderBy('seniors.last_name')->orderBy('seniors.first_name')
                ->paginate(50)
                ->withQueryString();
        }

        $results = SeniorValidation::RESULTS;

        return view('barangay.validation', compact('round', 'barangayName', 'seniors', 'counts', 'tab', 'search', 'results'));
    }

    /** "Living, still here" for one or many seniors (comma-separated ids). */
    public function markLiving(Request $request)
    {
        [$barangayId] = $this->barangay();
        $round = $this->round();
        $ids = collect(explode(',', (string) $request->input('senior_ids')))
            ->map(fn ($id) => (int) trim($id))->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return back()->with('error', 'Tick at least one senior.');
        }

        $seniors = SeniorValidation::remaining($round, $barangayId)->whereIn('seniors.id', $ids)->get(['seniors.id', 'seniors.barangay_id']);
        foreach ($seniors as $senior) {
            SeniorValidation::record($round, $senior, 'living');
        }

        return back()->with('success', $seniors->count() . ' senior(s) marked as living and still in the barangay.');
    }

    /** Deceased / moved out (becomes an archive request) or not found (note only). */
    public function report(Request $request)
    {
        [$barangayId] = $this->barangay();
        $round = $this->round();
        $data = $request->validate([
            'senior_id' => 'required|integer',
            'result' => 'required|in:deceased,transferred,not_found',
            'note' => 'nullable|string|max:255|required_if:result,not_found',
            'event_date' => 'nullable|date|before_or_equal:today',
        ], [
            'note.required_if' => 'Write what you found out, e.g. "No one at the house since March."',
            'event_date.before_or_equal' => 'The date cannot be in the future.',
        ]);

        $senior = SeniorValidation::remaining($round, $barangayId)->where('seniors.id', $data['senior_id'])->first(['seniors.id', 'seniors.barangay_id', 'seniors.first_name', 'seniors.last_name']);
        abort_unless($senior, 404, 'This senior was already checked or is not in your barangay.');

        $archiveRequestId = null;
        if ($data['result'] !== 'not_found') {
            // Same report the Seniors page sends: the Encoder implements it, the Federation is told.
            $request->merge([
                'request_type' => 'archive',
                'senior_ids' => [$senior->id],
                'reason' => $data['result'] === 'deceased' ? 'Deceased' : 'Transferred',
                'notes' => $data['note'] ?? null,
            ]);
            app(BarangayController::class)->submitArchiveRequests($request);
            $archiveRequestId = SeniorArchiveRequest::where('senior_id', $senior->id)->where('status', 'Pending')->orderByDesc('id')->value('id');
        }

        SeniorValidation::record($round, $senior, $data['result'], $data['note'] ?? null, $data['event_date'] ?? null, $archiveRequestId);

        return back()->with('success', $senior->last_name . ', ' . $senior->first_name . ': ' . SeniorValidation::RESULTS[$data['result']]
            . ($archiveRequestId ? '. An archive report was sent to the Encoder.' : '.'));
    }

    /** Takes back a check made by mistake. A sent archive report is not taken back here. */
    public function undo(Request $request)
    {
        [$barangayId] = $this->barangay();
        $round = $this->round();
        $deleted = DB::table('senior_validations')
            ->where('round_id', $round->id)
            ->where('barangay_id', $barangayId)
            ->where('senior_id', (int) $request->input('senior_id'))
            ->whereIn('result', ['living', 'not_found'])
            ->delete();

        return back()->with($deleted ? 'success' : 'error', $deleted ? 'Check taken back. The senior is on the to-check list again.' : 'This check cannot be taken back here.');
    }

    private function round(): object
    {
        abort_unless(SeniorValidation::ready(), 404);
        $round = SeniorValidation::openRound();
        abort_unless($round, 409, 'No validation round is open.');

        return $round;
    }

    private function barangay(): array
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))->where('role', 'barangay_admin')->where('status', 'Active')->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not linked to a Barangay.');

        return [(int) $account->barangay_id, DB::table('barangays')->where('id', $account->barangay_id)->value('name') ?: 'Barangay'];
    }
}
