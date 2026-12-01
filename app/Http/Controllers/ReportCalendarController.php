<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use App\Services\ReportCalendar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** The Encoder's scheduled reports: what is due, and a record of each one submitted. */
class ReportCalendarController extends Controller
{
    private const DISK = 'local';

    public function index()
    {
        $rows = ReportCalendar::rows();
        $history = ReportCalendar::history();
        $ready = ReportCalendar::ready();

        return view('admin.encoder.report_calendar', compact('rows', 'history', 'ready'));
    }

    public function store(Request $request)
    {
        abort_unless(ReportCalendar::ready(), 409, 'Run the report submissions SQL first.');
        $data = $request->validate([
            'report_key' => ['required', Rule::in(array_keys(ReportCalendar::REPORTS))],
            'period' => ['required', 'string', 'max:10', 'regex:/^\d{4}(-\d{2}|-Q[1-4])?$/'],
            'submitted_on' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'received_copy' => [ReportCalendar::goesToLgu((string) $request->input('report_key')) ? 'required' : 'nullable', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx,xls,xlsx', 'max:10240'],
        ], [
            'received_copy.required' => 'Attach the report file to send it to the LGU.',
        ]);

        if (DB::table('report_submissions')->where('report_key', $data['report_key'])->where('period', $data['period'])->exists()) {
            return back()->with('error', 'This report is already recorded for ' . $data['period'] . '.');
        }

        $path = null;
        $name = null;
        if ($request->hasFile('received_copy')) {
            $path = $request->file('received_copy')->store('report-submissions', self::DISK);
            $name = $request->file('received_copy')->getClientOriginalName();
        }

        DB::table('report_submissions')->insert([
            'report_key' => $data['report_key'],
            'period' => $data['period'],
            'submitted_on' => $data['submitted_on'],
            'submitted_by' => session('admin_id'),
            'submitted_by_name' => session('full_name'),
            'notes' => $data['notes'] ?? null,
            'file_path' => $path,
            'file_name' => $name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $label = ReportCalendar::REPORTS[$data['report_key']]['label'];
        app(AuditLogService::class)->log('report_submitted', 'report_submission', null, $label, "{$label} ({$data['period']}) recorded as submitted.");

        if (ReportCalendar::goesToLgu($data['report_key'])) {
            Notification::notifyAdminsForRole('lgu_admin', 'osca_report', "Report from OSCA: {$label}", "{$data['period']}. Open the file, then mark it received.", route('admin.lgu.osca_reports'));

            return back()->with('success', 'Sent to the LGU. You will see here when they receive it.');
        }

        return back()->with('success', 'Recorded as submitted.');
    }

    public function destroy(int $id)
    {
        $row = DB::table('report_submissions')->where('id', $id)->first();
        abort_unless($row, 404);
        if (!empty($row->received_at)) {
            return back()->with('error', 'The LGU already received this report, so it can no longer be removed.');
        }
        if ($row->file_path) {
            Storage::disk(self::DISK)->delete($row->file_path);
        }
        DB::table('report_submissions')->where('id', $id)->delete();
        app(AuditLogService::class)->log('report_submission_removed', 'report_submission', $id, ReportCalendar::REPORTS[$row->report_key]['label'] ?? $row->report_key, "Record for {$row->period} removed.");

        return back()->with('success', 'Record removed.');
    }

    /** The LGU account's inbox of reports from OSCA. */
    public function lguIndex()
    {
        $reports = ReportCalendar::forLgu();

        return view('admin.lgu.osca-reports', compact('reports'));
    }

    public function lguReceive(int $id)
    {
        abort_unless(ReportCalendar::lguReady(), 409, 'Run the report submissions SQL first.');
        $row = DB::table('report_submissions')->where('id', $id)->first();
        abort_unless($row && ReportCalendar::goesToLgu($row->report_key), 404);
        if ($row->received_at) {
            return back()->with('error', 'This report was already marked received.');
        }

        DB::table('report_submissions')->where('id', $id)->update([
            'received_at' => now(),
            'received_by_name' => session('full_name'),
            'updated_at' => now(),
        ]);
        $label = ReportCalendar::REPORTS[$row->report_key]['label'];
        Notification::notifyAdminsForRole('encoder', 'osca_report', "Received by the LGU: {$label}", "{$row->period} was marked received.", route('admin.encoder.report_calendar'));
        app(AuditLogService::class)->log('report_received_by_lgu', 'report_submission', $id, $label, "{$label} ({$row->period}) received by the LGU.");

        return back()->with('success', 'Marked as received. OSCA was told.');
    }

    public function lguDownload(int $id)
    {
        $row = DB::table('report_submissions')->where('id', $id)->first();
        abort_unless($row && ReportCalendar::goesToLgu($row->report_key), 404);

        return $this->download($id);
    }

    public function download(int $id)
    {
        $row = DB::table('report_submissions')->where('id', $id)->first();
        abort_unless($row && $row->file_path && Storage::disk(self::DISK)->exists($row->file_path), 404);

        return Storage::disk(self::DISK)->download($row->file_path, $row->file_name ?: basename($row->file_path));
    }
}
