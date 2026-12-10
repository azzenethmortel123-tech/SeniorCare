<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * The Barangay (for its own seniors) or the Encoder confirms whether a senior is an Indigenous Person.
 * Only a confirmed IP status gets IP priority in the DSS and in ayuda releases.
 * Taking back a verified IP status needs a reason; it is logged and the OSCA Head is told.
 */
class SeniorIpStatusController extends Controller
{
    public function update(Request $request, int $id, AuditLogService $audit)
    {
        $data = $request->validate([
            'decision' => 'required|in:verified,not_ip',
            'reason' => 'nullable|string|max:300',
        ]);

        $senior = Senior::query()->findOrFail($id);
        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');
            abort_unless($barangayId && (int) $senior->barangay_id === (int) $barangayId, 403);
        }

        $verified = $data['decision'] === 'verified';
        $wasVerified = $senior->ip_status === 'Yes' && !empty($senior->ip_verified_at);
        $reason = trim((string) ($data['reason'] ?? ''));
        // A verified IP gives priority; taking it back must say why.
        if (!$verified && $wasVerified && mb_strlen($reason) < 5) {
            return back()->withErrors(['ip_reason' => 'Write why the verified IP status is taken back.'])->withInput();
        }
        $senior->ip_status = $verified ? 'Yes' : 'No';
        $senior->ip_verified_at = $verified ? now() : null;
        $senior->ip_verified_by = $verified ? session('admin_id') : null;
        $senior->save();

        $audit->log(
            $verified ? 'senior_ip_verified' : 'senior_ip_marked_not_ip',
            'senior',
            $senior->id,
            "{$senior->last_name}, {$senior->first_name}",
            ($verified ? 'Confirmed as IP by ' : ($wasVerified ? 'Verified IP status taken back by ' : 'Marked as not IP by ')) . session('role') . '.'
                . ($reason !== '' ? ' Reason: ' . $reason : '')
        );
        if (!$verified && $wasVerified) {
            \App\Models\Notification::notifyAdminsForRole(
                'head_admin',
                'senior_ip_revoked',
                'IP status taken back',
                "{$senior->last_name}, {$senior->first_name} is no longer a verified Indigenous Person (no more IP priority). "
                    . 'By ' . (session('full_name') ?: session('role')) . '. Reason: ' . $reason,
                route('admin.head.seniors')
            );
        }

        return back()->with('success', $verified ? 'IP status verified. This senior now gets IP priority.'
            : ($wasVerified ? 'IP status taken back. The OSCA Head was told.' : 'Saved: not an Indigenous Person.'));
    }
}
