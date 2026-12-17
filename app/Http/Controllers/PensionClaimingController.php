<?php

namespace App\Http\Controllers;

use App\Services\AuditLogService;
use App\Services\RepresentativeAuthorizationForm;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Representative authorization forms and the printable no-show reports.
 * Nothing here changes a claim: forms are only downloaded, reports are only read.
 */
class PensionClaimingController extends Controller
{
    /** The senior's own form, for a release they have not claimed yet. */
    public function seniorForm(int $allowanceId)
    {
        $row = RepresentativeAuthorizationForm::allowance($allowanceId);
        abort_if(!$row || (int) $row->senior_id !== (int) session('senior_id'), 404);

        return $this->download($row, 'senior portal');
    }

    /** A Barangay prints the form for a senior of its own barangay. */
    public function barangayForm(int $allowanceId)
    {
        $barangayId = $this->barangayId();
        $row = RepresentativeAuthorizationForm::allowance($allowanceId);
        abort_if(!$row || (int) $row->barangay_id !== $barangayId, 404);

        return $this->download($row, 'Barangay');
    }

    public function headForm(int $allowanceId)
    {
        $row = RepresentativeAuthorizationForm::allowance($allowanceId);
        abort_if(!$row, 404);

        return $this->download($row, 'OSCA office');
    }

    /** Municipal no-show report of one release, grouped by barangay. */
    public function headNoShowReport(int $releaseId)
    {
        return $this->noShowReport($releaseId, null);
    }

    /** The same report, only for the Barangay's own seniors. */
    public function barangayNoShowReport(int $releaseId)
    {
        return $this->noShowReport($releaseId, $this->barangayId());
    }

    /** Printable payout list of one release: the list posted in the barangay, or the payout-day checklist. */
    public function headPayoutList(\Illuminate\Http\Request $request, int $releaseId)
    {
        return $this->payoutList($request, $releaseId, $request->integer('barangay_id') ?: null, false);
    }

    /** The same lists, only for the Barangay's own seniors, once the release is approved. */
    public function barangayPayoutList(\Illuminate\Http\Request $request, int $releaseId)
    {
        return $this->payoutList($request, $releaseId, $this->barangayId(), true);
    }

    private function payoutList(\Illuminate\Http\Request $request, int $releaseId, ?int $barangayId, bool $forBarangay)
    {
        $release = DB::table('allowance_releases')->where('id', $releaseId)->first();
        abort_if(!$release, 404);
        $approved = in_array($release->approval_status ?? null, [null, '', 'approved'], true);
        abort_if($forBarangay && !$approved, 404);
        $type = $request->query('type') === 'checklist' ? 'checklist' : 'posting';

        // Names only: no amount, OSCA ID or birthday, since the posting list is put up in public.
        $rows = DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('allowances.allowance_release_id', $releaseId)
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->orderBy('barangays.name')->orderBy('seniors.last_name')->orderBy('seniors.first_name')->orderBy('seniors.middle_name')
            ->get(['seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'barangays.name as barangay_name']);
        $groups = $rows->groupBy(fn ($row) => $row->barangay_name ?: 'No barangay');

        $payoutDate = $release->date_released;
        if (!empty($release->social_pension_roster_import_id) && Schema::hasColumn('social_pension_roster_imports', 'payout_date')) {
            $payoutDate = DB::table('social_pension_roster_imports')->where('id', $release->social_pension_roster_import_id)->value('payout_date') ?: $payoutDate;
        }
        $title = self::payoutListTitle($release, $payoutDate);
        $barangays = $forBarangay ? collect() : DB::table('barangays')->orderBy('name')->get(['id', 'name']);

        return view('admin.head.allowances.payout_list', compact('release', 'groups', 'type', 'title', 'approved', 'forBarangay', 'barangayId', 'barangays'));
    }

    /** "1st Quarter of Social Pension Payout 2026", as on the lists OSCA posts; other releases keep their title. */
    public static function payoutListTitle(object $release, $payoutDate): string
    {
        if (($release->release_type ?? null) !== 'pension' || !$payoutDate) {
            return (string) $release->title;
        }
        $date = \Carbon\Carbon::parse($payoutDate);

        return ['1st', '2nd', '3rd', '4th'][$date->quarter - 1] . ' Quarter of Social Pension Payout ' . $date->year;
    }

    private function download(object $row, string $where)
    {
        abort_if($row->status === 'Claimed', 409, 'This release is already claimed; no authorization form is needed.');

        // Logged as "issued" only. The claim itself is recorded by the Barangay at payout.
        app(AuditLogService::class)->log(
            'pension_authorization_form_downloaded',
            'senior',
            (int) $row->senior_id,
            null,
            'Representative authorization form for allowance #' . $row->id . ' (release #' . $row->allowance_release_id
                . ') downloaded from the ' . $where . '. Claim status unchanged: ' . $row->status . '.'
        );

        return response()->streamDownload(
            fn () => print(RepresentativeAuthorizationForm::build($row)),
            RepresentativeAuthorizationForm::fileName($row),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document']
        );
    }

    private function noShowReport(int $releaseId, ?int $barangayId)
    {
        $release = DB::table('allowance_releases')->where('id', $releaseId)->first();
        abort_if(!$release, 404);

        $hasFollowUps = Schema::hasTable('pension_no_show_follow_up_claims');
        $rows = DB::table('allowances')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('allowances.allowance_release_id', $releaseId)
            ->where('allowances.status', 'No Show')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->orderBy('barangays.name')->orderBy('seniors.last_name')->orderBy('seniors.first_name')
            ->get([
                'allowances.id', 'allowances.amount', 'allowances.remarks',
                'seniors.osca_id_no', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name', 'seniors.birthdate',
                'barangays.name as barangay_name',
            ]);

        // A later settlement keeps the original No Show; it is shown beside it.
        $followUps = $hasFollowUps
            ? DB::table('pension_no_show_follow_up_claims')->whereIn('allowance_id', $rows->pluck('id'))
                ->orderBy('claimed_at')->get()->keyBy('allowance_id')
            : collect();

        $groups = $rows->groupBy(fn ($row) => $row->barangay_name ?: 'No barangay');
        $totals = [
            'count' => $rows->count(),
            'amount' => (float) $rows->sum('amount'),
            'settled' => $followUps->count(),
            'settled_amount' => (float) $followUps->sum('amount'),
        ];
        $scope = $barangayId ? (DB::table('barangays')->where('id', $barangayId)->value('name') ?: 'Barangay') : null;

        $quarterTitle = ($release->release_type ?? null) === 'pension' && $release->date_released
            ? ['1st', '2nd', '3rd', '4th'][\Carbon\Carbon::parse($release->date_released)->quarter - 1] . ' Quarter No Show ' . \Carbon\Carbon::parse($release->date_released)->year
            : null;

        return view('admin.head.allowances.no_show_report', compact('release', 'groups', 'followUps', 'totals', 'scope', 'quarterTitle'));
    }

    private function barangayId(): int
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))->where('role', 'barangay_admin')->where('status', 'Active')->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not assigned to a Barangay.');

        return (int) $account->barangay_id;
    }
}
