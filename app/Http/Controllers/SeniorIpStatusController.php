<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The Barangay (for its own seniors) or the Encoder confirms whether a senior is an Indigenous Person.
 * Only a confirmed IP status gets IP priority in the DSS and in ayuda releases.
 */
class SeniorIpStatusController extends Controller
{
    public function update(Request $request, int $id, AuditLogService $audit)
    {
        $data = $request->validate(['decision' => 'required|in:verified,not_ip']);

        $senior = Senior::query()->findOrFail($id);
        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');
            abort_unless($barangayId && (int) $senior->barangay_id === (int) $barangayId, 403);
        }

        $verified = $data['decision'] === 'verified';
        $senior->ip_status = $verified ? 'Yes' : 'No';
        $senior->ip_verified_at = $verified ? now() : null;
        $senior->ip_verified_by = $verified ? session('admin_id') : null;
        $senior->save();

        $audit->log(
            $verified ? 'senior_ip_verified' : 'senior_ip_marked_not_ip',
            'senior',
            $senior->id,
            "{$senior->last_name}, {$senior->first_name}",
            ($verified ? 'Confirmed as IP by ' : 'Marked as not IP by ') . session('role') . '.'
        );

        return back()->with('success', $verified ? 'IP status verified. This senior now gets IP priority.' : 'Saved: not an Indigenous Person.');
    }
}
