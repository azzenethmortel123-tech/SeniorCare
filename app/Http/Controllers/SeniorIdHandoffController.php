<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeniorIdHandoffController extends Controller
{
    public function pendingIssuance()
    {
        abort_unless(session('role') === 'head_admin', 403);

        $issuedIds = DB::table('senior_id_handoffs')
            ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereNull('senior_id_handoffs.id_ready_at')
            ->select(
                'senior_id_handoffs.id as osca_id_no',
                'senior_id_handoffs.senior_id',
                'senior_id_handoffs.created_at as issued_at',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name'
            )
            ->orderBy('senior_id_handoffs.created_at')
            ->paginate(20, ['*'], 'issued_page');

        $seniors = DB::table('seniors')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->where('seniors.status', 'Approved')
            ->where('seniors.is_validated', 1)
            ->where(function ($query) {
                $query->whereNull('seniors.has_osca_id')
                    ->orWhere('seniors.has_osca_id', 0);
            })
            ->where(function ($query) {
                $query->whereNull('seniors.osca_id_no')
                    ->orWhere('seniors.osca_id_no', '');
            })
            ->select(
                'seniors.id',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.barangay_id',
                'barangays.name as barangay_name',
                'seniors.interview_at'
            )
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->paginate(20);

        return view('admin.head.senior_id_issuance', compact('seniors', 'issuedIds'));
    }

    public function issueId(int $seniorId)
    {
        abort_unless(session('role') === 'head_admin', 403);

        $idNumber = DB::transaction(function () use ($seniorId) {
            $senior = DB::table('seniors')->where('id', $seniorId)->lockForUpdate()->first();
            abort_if(!$senior, 404);
            abort_unless($senior->status === 'Approved', 422, 'Only Barangay-approved seniors can receive an OSCA ID.');
            abort_unless((bool) $senior->is_validated, 422, 'The Barangay must validate this senior before an OSCA ID can be issued.');
            abort_if((bool) $senior->has_osca_id || !empty($senior->osca_id_no), 409, 'This senior already has an OSCA ID.');

            $handoffId = DB::table('senior_id_handoffs')->insertGetId([
                'senior_id' => $seniorId,
                'federation_notified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $idNumber = (string) $handoffId;
            $normalizedId = strtoupper(preg_replace('/[^a-z0-9]/i', '', $idNumber));
            abort_if(
                DB::table('seniors')->where('osca_id_no', $idNumber)
                    ->orWhere('osca_id_normalized', $normalizedId)
                    ->exists(),
                409,
                'The next numeric OSCA ID is already in use. Contact the system administrator.'
            );

            $seniorUpdate = [
                'has_osca_id' => 1,
                'osca_id_no' => $idNumber,
                'updated_at' => now(),
            ];
            if (Schema::hasColumn('seniors', 'osca_id_normalized')) {
                $seniorUpdate['osca_id_normalized'] = $idNumber;
            }

            DB::table('seniors')->where('id', $seniorId)->update($seniorUpdate);

            Notification::notifyAdminsForRole(
                'federation_president',
                'senior_id_issued',
                'OSCA ID Generated',
                "{$senior->last_name}, {$senior->first_name} has been assigned OSCA ID {$idNumber}. It is awaiting Head Admin confirmation that the physical ID is ready.",
                route('admin.federation.id_handoffs')
            );

            return $idNumber;
        });

        return redirect()
            ->route('admin.head.senior_id_issuance')
            ->with('success', "OSCA ID {$idNumber} generated. Federation has been notified; mark the ID ready when the physical card is prepared.");
    }

    public function markReadyForPickup(int $seniorId)
    {
        abort_unless(session('role') === 'head_admin', 403);

        DB::transaction(function () use ($seniorId) {
            $handoff = DB::table('senior_id_handoffs')
                ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
                ->where('senior_id_handoffs.senior_id', $seniorId)
                ->lockForUpdate()
                ->select(
                    'senior_id_handoffs.id',
                    'senior_id_handoffs.id_ready_at',
                    'senior_id_handoffs.collected_at',
                    'seniors.barangay_id',
                    'seniors.first_name',
                    'seniors.last_name'
                )
                ->first();

            abort_if(!$handoff, 404);
            abort_if($handoff->id_ready_at, 409, 'This OSCA ID is already marked ready for pickup.');
            abort_if($handoff->collected_at, 409, 'This OSCA ID has already been collected.');
            abort_if(!$handoff->barangay_id, 422, 'This senior has no assigned Barangay.');

            DB::table('senior_id_handoffs')->where('id', $handoff->id)->update([
                'id_ready_at' => now(),
                'barangay_notified_at' => now(),
                'senior_notified_at' => now(),
                'updated_at' => now(),
            ]);

            $message = "OSCA ID {$handoff->id} for {$handoff->last_name}, {$handoff->first_name} is ready for pickup.";
            Notification::notifyAdminsForRole(
                'federation_president',
                'senior_id_ready_for_pickup',
                'OSCA ID Ready for Pickup',
                $message,
                route('admin.federation.id_handoffs')
            );
            Notification::notifyBarangayAdmins(
                (int) $handoff->barangay_id,
                'senior_id_ready',
                'OSCA ID Ready for Pickup',
                $message,
                route('barangay.id_notifications')
            );
            Notification::notifySenior(
                $seniorId,
                'osca_id_ready',
                'Your OSCA ID Is Ready for Pickup',
                "Your OSCA ID number {$handoff->id} is ready. Please coordinate with your Barangay Admin to collect it."
            );
        });

        return redirect()
            ->route('admin.head.senior_id_issuance')
            ->with('success', 'The Barangay Admin and senior have been notified that the OSCA ID is ready for pickup.');
    }

    public function federationHandoffs()
    {
        $handoffs = DB::table('senior_id_handoffs')
            ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereNotNull('senior_id_handoffs.federation_notified_at')
            ->select(
                'senior_id_handoffs.id as osca_id_no',
                'senior_id_handoffs.senior_id',
                'senior_id_handoffs.federation_notified_at',
                'senior_id_handoffs.id_ready_at',
                'senior_id_handoffs.collected_at',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.barangay_id',
                'barangays.name as barangay_name'
            )
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->paginate(20);

        return view('admin.federation.id_handoffs', compact('handoffs'));
    }

    public function barangayNotifications()
    {
        $barangayId = $this->currentBarangayId();
        abort_if(!$barangayId, 403, 'No barangay is linked to this account.');

        $handoffs = DB::table('senior_id_handoffs')
            ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
            ->where('seniors.barangay_id', $barangayId)
            ->whereNotNull('senior_id_handoffs.id_ready_at')
            ->whereNull('senior_id_handoffs.collected_at')
            ->select(
                'senior_id_handoffs.id as osca_id_no',
                'senior_id_handoffs.senior_id',
                'senior_id_handoffs.barangay_notified_at',
                'senior_id_handoffs.id_ready_at',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name'
            )
            ->orderBy('senior_id_handoffs.barangay_notified_at')
            ->paginate(20);

        return view('barangay.id_notifications', compact('handoffs'));
    }

    public function markCollected(int $seniorId)
    {
        $barangayId = $this->currentBarangayId();
        abort_if(!$barangayId, 403, 'No barangay is linked to this account.');

        DB::transaction(function () use ($seniorId, $barangayId) {
            $handoff = DB::table('senior_id_handoffs')
                ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
                ->where('senior_id_handoffs.senior_id', $seniorId)
                ->where('seniors.barangay_id', $barangayId)
                ->lockForUpdate()
                ->select(
                    'senior_id_handoffs.id',
                    'senior_id_handoffs.id_ready_at',
                    'senior_id_handoffs.collected_at',
                    'seniors.first_name',
                    'seniors.last_name'
                )
                ->first();

            abort_if(!$handoff, 404);
            abort_if(!$handoff->id_ready_at, 422, 'This OSCA ID is not ready for pickup.');
            abort_if($handoff->collected_at, 409, 'This OSCA ID has already been marked collected.');

            DB::table('senior_id_handoffs')->where('id', $handoff->id)->update([
                'collected_at' => now(),
                'collected_by' => session('admin_id'),
                'updated_at' => now(),
            ]);

            Notification::notifySenior(
                $seniorId,
                'osca_id_collected',
                'OSCA ID Collected',
                "Your OSCA ID number {$handoff->id} has been recorded as collected."
            );
            $message = "OSCA ID {$handoff->id} for {$handoff->last_name}, {$handoff->first_name} has been collected at the Barangay.";
            Notification::notifyAdminsForRole(
                'federation_president',
                'senior_id_collected',
                'OSCA ID Collected',
                $message,
                route('admin.federation.id_handoffs')
            );
            Notification::notifyAdminsForRole(
                'head_admin',
                'senior_id_collected',
                'OSCA ID Collected',
                $message,
                route('admin.head.senior_id_issuance')
            );
        });

        return redirect()
            ->route('barangay.id_notifications')
            ->with('success', 'The OSCA ID has been marked as collected.');
    }

    private function currentBarangayId(): ?int
    {
        $barangayId = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))
            ->where('role', 'barangay_admin')
            ->where('status', 'Active')
            ->whereNull('archived_at')
            ->value('barangay_id');

        return $barangayId ? (int) $barangayId : null;
    }
}
