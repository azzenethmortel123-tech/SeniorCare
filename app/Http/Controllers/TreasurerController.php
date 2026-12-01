<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use App\Services\PensionPayoutSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Treasurer's Office: holds the payroll and the funds of the pension payouts.
 * Sees the agreed payout dates, prints the payroll of each release and records when the funds were released.
 */
class TreasurerController extends Controller
{
    public function index()
    {
        $upcoming = PensionPayoutSchedule::open()->where('payout_status', 'agreed')->values();
        $canRecord = Schema::hasColumn('allowance_releases', 'funds_released_at');

        $releases = DB::table('allowance_releases')
            ->where('release_type', 'pension')
            ->where(fn ($query) => $query->whereNull('archived')->orWhere('archived', 0))
            ->orderByDesc('date_released')
            ->orderByDesc('id')
            ->limit(60)
            ->get();
        $totals = DB::table('allowances')
            ->whereIn('allowance_release_id', $releases->pluck('id'))
            ->groupBy('allowance_release_id')
            ->selectRaw("allowance_release_id, COUNT(*) as beneficiaries, SUM(amount) as total, SUM(CASE WHEN status = 'Claimed' THEN 1 ELSE 0 END) as claimed")
            ->get()
            ->keyBy('allowance_release_id');

        return view('admin.treasurer.index', compact('upcoming', 'releases', 'totals', 'canRecord'));
    }

    public function payroll(int $releaseId)
    {
        $release = DB::table('allowance_releases')->where('id', $releaseId)->where('release_type', 'pension')->first();
        abort_if(!$release, 404);

        $rows = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('allowances.allowance_release_id', $releaseId)
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->get([
                'allowances.amount', 'allowances.status',
                'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.osca_id_no',
                'barangays.name as barangay_name',
            ]);

        return view('admin.treasurer.payroll', compact('release', 'rows'));
    }

    public function releaseFunds(Request $request, int $releaseId)
    {
        abort_unless(Schema::hasColumn('allowance_releases', 'funds_released_at'), 409, 'Run the payout schedule SQL first.');
        $data = $request->validate(['treasurer_note' => 'nullable|string|max:1000']);

        $release = DB::table('allowance_releases')->where('id', $releaseId)->where('release_type', 'pension')->first();
        abort_if(!$release, 404);
        if ($release->funds_released_at) {
            return back()->with('error', 'The funds of this release were already recorded.');
        }

        DB::table('allowance_releases')->where('id', $releaseId)->update([
            'funds_released_at' => now(),
            'funds_released_by' => session('admin_id'),
            'treasurer_note' => $data['treasurer_note'] ?? null,
            'updated_at' => now(),
        ]);
        app(AuditLogService::class)->log('pension_funds_released', 'allowance_release', $releaseId, $release->title,
            'Treasurer\'s Office released the funds for the payout.');
        Notification::notifyAdminsForRole('head_admin', 'pension_funds_released', 'Pension funds released',
            "The Treasurer's Office released the funds for \"{$release->title}\".", route('admin.head.allowances.view', $releaseId));
        Notification::notifyAdminsForRole('mswdo_president', 'pension_funds_released', 'Pension funds released',
            "The Treasurer's Office released the funds for \"{$release->title}\".", null);

        return back()->with('success', 'Funds recorded as released. The OSCA Head and the MSWDO were told.');
    }
}
