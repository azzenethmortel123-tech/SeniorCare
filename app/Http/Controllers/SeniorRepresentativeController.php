<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use App\Services\SeniorRepresentatives;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Saved representatives (kinatawan): the senior manages them on My Profile; the Barangay and the
 * Encoder do it on the senior's profile page (for seniors without an online account).
 */
class SeniorRepresentativeController extends Controller
{
    private const SENIOR_MESSAGES = [
        'full_name.required' => 'Ilagay ang buong pangalan ng kinatawan.',
        'full_name.min' => 'Ilagay ang buong pangalan ng kinatawan.',
        'relation.required' => 'Piliin kung ano mo siya.',
        'relation.in' => 'Piliin kung ano mo siya.',
        'phone.regex' => 'Hindi tamang contact number.',
    ];

    // Senior (My Profile)

    public function storeOwn(Request $request): RedirectResponse
    {
        $seniorId = (int) session('senior_id');
        abort_unless($seniorId && SeniorRepresentatives::ready(), 404);
        $back = redirect()->to(route('senior.profile') . '#my-representatives');
        if (SeniorRepresentatives::isFull($seniorId)) {
            return $back->with('rep_error', __('You can save up to :count representatives. Remove one first.', ['count' => SeniorRepresentatives::MAX]));
        }
        $validator = validator($request->all(), SeniorRepresentatives::rules(), self::SENIOR_MESSAGES);
        if ($validator->fails()) {
            return $back->withErrors($validator, 'representative')->withInput();
        }
        $data = $validator->validated();
        $id = SeniorRepresentatives::add($seniorId, $data, 'senior', session('senior_name'));
        app(AuditLogService::class)->log('senior_representative_added', 'senior', $seniorId, null, "Saved representative {$data['full_name']} ({$data['relation']}) on My Profile.");

        return $back->with('rep_success', __('Representative saved.'));
    }

    public function removeOwn(int $id): RedirectResponse
    {
        $seniorId = (int) session('senior_id');
        abort_unless($seniorId && SeniorRepresentatives::ready(), 404);
        $row = SeniorRepresentatives::remove($seniorId, $id);
        abort_unless($row, 404);
        app(AuditLogService::class)->log('senior_representative_removed', 'senior', $seniorId, null, "Removed representative {$row->full_name} ({$row->relation}) on My Profile.");

        return redirect()->to(route('senior.profile') . '#my-representatives')->with('rep_success', __('Representative removed.'));
    }

    // Barangay / Encoder (senior profile page)

    public function store(Request $request, int $seniorId): RedirectResponse
    {
        $senior = $this->seniorForStaff($seniorId);
        $back = redirect()->to(url()->previous() . '#sp-representatives');
        if (SeniorRepresentatives::isFull($seniorId)) {
            return $back->with('rep_error', 'Up to ' . SeniorRepresentatives::MAX . ' representatives can be saved. Remove one first.');
        }
        $validator = validator($request->all(), SeniorRepresentatives::rules(), [
            'full_name.required' => 'Enter the representative\'s full name.',
            'relation.required' => 'Choose the relationship.',
            'phone.regex' => 'Enter a valid contact number.',
        ]);
        if ($validator->fails()) {
            return $back->withErrors($validator, 'representative')->withInput();
        }
        $data = $validator->validated();
        SeniorRepresentatives::add($seniorId, $data, 'staff', session('full_name') ?? session('username'));
        app(AuditLogService::class)->log('senior_representative_added', 'senior', $seniorId, null,
            "Saved representative {$data['full_name']} ({$data['relation']}) for {$senior->first_name} {$senior->last_name}.");
        // The senior sees who may claim for them.
        Notification::notifySenior($seniorId, 'representative', 'May bagong kinatawan sa iyong profile',
            "Idinagdag ng opisina si {$data['full_name']} bilang iyong kinatawan. Kung hindi mo ito kilala, tumawag sa OSCA o sa iyong Barangay.",
            route('senior.profile') . '#my-representatives', false);

        return $back->with('rep_success', 'Representative saved.');
    }

    public function remove(int $seniorId, int $id): RedirectResponse
    {
        $senior = $this->seniorForStaff($seniorId);
        $row = SeniorRepresentatives::remove($seniorId, $id);
        abort_unless($row, 404);
        app(AuditLogService::class)->log('senior_representative_removed', 'senior', $seniorId, null,
            "Removed representative {$row->full_name} ({$row->relation}) of {$senior->first_name} {$senior->last_name}.");

        return redirect()->to(url()->previous() . '#sp-representatives')->with('rep_success', 'Representative removed.');
    }

    /** The Encoder sees every senior; a Barangay admin only those of its barangay. */
    private function seniorForStaff(int $seniorId): object
    {
        abort_unless(SeniorRepresentatives::ready(), 404);
        $query = DB::table('seniors')->where('id', $seniorId);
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

        return $senior;
    }
}
