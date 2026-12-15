<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Services\SeniorProfileData;
use Illuminate\Support\Facades\DB;

/** The senior profile shown in the centered pop-up from every admin's masterlist. */
class SeniorProfileController extends Controller
{
    public function frame(int $id)
    {
        $query = Senior::with(['barangay', 'sitioZone']);

        // A Barangay admin may only open seniors of its own barangay.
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

        return view('admin.seniors.profile_frame', SeniorProfileData::for($query->findOrFail($id)));
    }
}
