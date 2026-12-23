<?php

namespace App\Http\Controllers;

use App\Services\SeniorDigitalId;
use App\Services\SeniorFiles;
use App\Services\SeniorIdQr;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Opened by scanning the QR code on a senior's digital OSCA ID. Anyone (a store giving the discount)
 * sees only whether the ID is valid, a shortened name and the barangay. OSCA staff who are signed in
 * see the record, and the Barangay of the senior also sees pensions not yet claimed.
 */
class IdVerifyController extends Controller
{
    private const STAFF_ROLES = ['head_admin', 'encoder', 'barangay_admin', 'federation_president', 'system_admin'];

    public function show(int $senior, string $sig)
    {
        $row = DB::table('seniors')->where('id', $senior)->first();
        if (!$row || !SeniorIdQr::matches($row, $sig)) {
            return response()->view('id_verify', ['state' => 'invalid'], 404);
        }

        $barangay = DB::table('barangays')->where('id', $row->barangay_id)->value('name');
        $role = (string) session('role');
        $staffBarangay = $this->activeStaffBarangay($role);
        $isStaff = $staffBarangay !== false;
        $ownBarangay = $role === 'barangay_admin' && $staffBarangay === (int) $row->barangay_id;
        $seesRecord = $isStaff && ($role !== 'barangay_admin' || $ownBarangay);

        $data = [
            'state' => SeniorDigitalId::eligible($row) ? 'valid' : 'inactive',
            'oscaNo' => $row->osca_id_no,
            'barangay' => $barangay,
            'shortName' => trim(mb_strtoupper($row->first_name) . ' ' . mb_strtoupper(mb_substr((string) $row->last_name, 0, 1)) . '.'),
            'isStaff' => $isStaff,
            'seesRecord' => $seesRecord,
        ];

        if ($seesRecord) {
            $birthdate = $row->birthdate ? rescue(fn () => Carbon::parse($row->birthdate), null, false) : null;
            $photo = \App\Models\Senior::profilePhotoPath($row->id);
            $data += [
                'fullName' => trim($row->last_name . ', ' . $row->first_name . ' ' . ($row->middle_name ?? '')),
                'birth' => $birthdate ? $birthdate->format('M d, Y') . ' (' . $birthdate->age . ' yrs)' : null,
                'photo' => $photo ? SeniorFiles::url($photo) : null,
                'reason' => $data['state'] === 'inactive'
                    ? ($row->deactivation_reason ?: ($row->is_deceased ? 'Deceased' : 'Registration status: ' . $row->status))
                    : null,
                'profileUrl' => match ($role) {
                    'head_admin' => route('admin.seniors.show', $row->id),
                    'encoder' => route('admin.encoder.senior_management.show', $row->id),
                    'barangay_admin' => route('barangay.seniors.show', $row->id),
                    default => null,
                },
                'unclaimed' => $this->unclaimed((int) $row->id, $ownBarangay),
            ];
        }

        return view('id_verify', $data);
    }

    /**
     * False when nobody from OSCA is signed in (or the account was turned off); otherwise the barangay id
     * of a Barangay account, or null for the other roles. This page has no admin middleware, so it checks here.
     */
    private function activeStaffBarangay(string $role): int|null|false
    {
        $id = (int) session('admin_id');
        if (!$id || !in_array($role, self::STAFF_ROLES, true)) {
            return false;
        }
        if ($role === 'barangay_admin') {
            $account = DB::table('barangay_admin_accounts')->where('id', $id)->where('status', 'Active')
                ->whereNull('archived_at')->first(['barangay_id']);

            return $account ? (int) $account->barangay_id : false;
        }

        return DB::table('admins')->where('id', $id)->where('active', 1)->exists() ? null : false;
    }

    /** Pensions and aid on a current list that this senior has not claimed yet. */
    private function unclaimed(int $seniorId, bool $linkToPayoutDay): array
    {
        if (!Schema::hasTable('allowances') || !Schema::hasTable('allowance_releases')) {
            return [];
        }

        return DB::table('allowances')
            ->join('allowance_releases', 'allowances.allowance_release_id', '=', 'allowance_releases.id')
            ->where('allowances.senior_id', $seniorId)
            ->where('allowances.status', '!=', 'Claimed')
            ->where('allowance_releases.archived', 0)
            ->orderByDesc('allowance_releases.date_released')
            ->get(['allowance_releases.id as release_id', 'allowance_releases.title', 'allowance_releases.date_released', 'allowances.amount', 'allowances.status'])
            ->map(fn ($item) => [
                'title' => $item->title,
                'date' => $item->date_released ? Carbon::parse($item->date_released)->format('M d, Y') : null,
                'amount' => number_format((float) $item->amount, 2),
                'status' => $item->status,
                'url' => $linkToPayoutDay ? route('barangay.allowances.payout_day', $item->release_id) : null,
            ])
            ->all();
    }
}
