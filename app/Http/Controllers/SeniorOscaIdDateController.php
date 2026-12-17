<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Encoder or the senior's Barangay records or corrects the Date Issued printed on the OSCA ID,
 * or confirms a date the senior typed in after comparing it with the uploaded copy of the ID.
 */
class SeniorOscaIdDateController extends Controller
{
    public function update(Request $request, int $id, AuditLogService $audit)
    {
        abort_unless(Schema::hasColumn('seniors', 'osca_id_issued_on'), 404);

        $query = DB::table('seniors')->where('id', $id);
        if (session('role') === 'barangay_admin') {
            $barangayId = DB::table('barangay_admin_accounts')
                ->where('id', session('admin_id'))
                ->where('role', 'barangay_admin')
                ->where('status', 'Active')
                ->whereNull('archived_at')
                ->value('barangay_id');
            abort_unless($barangayId, 403, 'This account is not linked to a Barangay.');
            $query->where('barangay_id', $barangayId);
        }
        $senior = $query->first();
        abort_unless($senior, 404);
        abort_if(blank($senior->osca_id_no ?? null), 422, 'This senior has no OSCA ID number yet.');
        $hasCheck = Schema::hasColumn('seniors', 'osca_id_issued_on_to_check');

        if ($request->boolean('confirm')) {
            abort_unless($hasCheck && $senior->osca_id_issued_on && $senior->osca_id_issued_on_to_check, 422, 'There is no Date Issued waiting to be checked.');
            DB::table('seniors')->where('id', $id)->update(['osca_id_issued_on_to_check' => false]);
            $audit->log('osca_id_issued_on_verified', 'senior', $id, null,
                "OSCA ID {$senior->osca_id_no} Date Issued " . date('M d, Y', strtotime($senior->osca_id_issued_on)) . ' (given by the senior) checked against the uploaded ID and confirmed.');

            return back()->with('status', 'Date Issued confirmed.');
        }

        $data = $request->validate([
            'osca_id_issued_on' => ['required', 'date', 'before_or_equal:today', 'after:1990-01-01'],
        ], [
            'osca_id_issued_on.required' => 'Enter the Date Issued printed on the OSCA ID.',
            'osca_id_issued_on.before_or_equal' => 'The Date Issued cannot be in the future.',
        ]);

        $old = $senior->osca_id_issued_on ? date('M d, Y', strtotime($senior->osca_id_issued_on)) : 'none';
        $new = date('M d, Y', strtotime($data['osca_id_issued_on']));
        // Entered by an office user, so nothing is left to check.
        DB::table('seniors')->where('id', $id)->update(['osca_id_issued_on' => $data['osca_id_issued_on']] + ($hasCheck ? ['osca_id_issued_on_to_check' => false] : []));
        $audit->log('osca_id_issued_on_updated', 'senior', $id, null, "OSCA ID {$senior->osca_id_no} Date Issued changed from {$old} to {$new}.");

        return back()->with('status', 'Date Issued saved. It now shows on the senior\'s digital ID.');
    }
}
