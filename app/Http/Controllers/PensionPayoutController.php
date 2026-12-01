<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\PensionPayoutSchedule;
use Illuminate\Http\Request;

/**
 * Payout date of the quarterly pension rosters, for the MSWDO and the LGU.
 * LGU-funded: the MSWDO sets it. DSWD: one side proposes, the other accepts or proposes another date.
 */
class PensionPayoutController extends Controller
{
    public function index()
    {
        $role = (string) session('role');
        $batches = PensionPayoutSchedule::open();
        $layout = $role === 'lgu_admin' ? 'admin.lgu.layout' : 'admin.mswdo.layout';
        $routePrefix = $role === 'lgu_admin' ? 'admin.lgu.payouts' : 'admin.mswdo.payouts';

        return view('admin.pension_payouts.index', compact('batches', 'role', 'layout', 'routePrefix'));
    }

    public function propose(Request $request, int $batchId)
    {
        $data = $request->validate([
            'payout_date' => 'required|date|after:today',
            'payout_time' => 'nullable|string|max:20',
            'payout_venue' => 'nullable|string|max:255',
            'payout_note' => 'nullable|string|max:1000',
        ], [
            'payout_date.after' => 'The payout date must be tomorrow or later.',
        ]);
        abort_unless(PensionPayoutSchedule::ready(), 409, 'Run the payout schedule SQL first.');

        $status = PensionPayoutSchedule::propose($batchId, (string) session('role'), (int) session('admin_id'), $data);
        app(AuditLogService::class)->log('pension_payout_' . $status, 'social_pension_roster_import', $batchId, null,
            PensionPayoutSchedule::roleLabel(session('role')) . ' ' . ($status === 'agreed' ? 'set' : 'proposed') . ' the payout date ' . $data['payout_date'] . '.');

        return back()->with('success', $status === 'agreed'
            ? 'Payout date set. The OSCA Head and the Treasurer\'s Office were told.'
            : 'Payout date proposed. The other side will accept it or propose another date.');
    }

    public function accept(int $batchId)
    {
        abort_unless(PensionPayoutSchedule::ready(), 409);
        if (!PensionPayoutSchedule::accept($batchId, (string) session('role'))) {
            return back()->with('error', 'There is no proposed date to accept.');
        }
        app(AuditLogService::class)->log('pension_payout_agreed', 'social_pension_roster_import', $batchId, null,
            PensionPayoutSchedule::roleLabel(session('role')) . ' accepted the proposed payout date.');

        return back()->with('success', 'Payout date agreed. The OSCA Head and the Treasurer\'s Office were told.');
    }
}
