<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SeniorIdHandoffController extends Controller
{
    /**
     * Seniors waiting for a new OSCA ID: new and transfer registrations approved by the Barangay. Members
     * imported from the OSCA records (or listed by OSCA ID) already have their ID, so they never enter.
     */
    public static function issuanceQueue()
    {
        return DB::table('seniors')
            ->where('seniors.status', 'Approved')
            ->when(Schema::hasColumn('seniors', 'is_validated'), fn ($query) => $query->where('seniors.is_validated', 1))
            ->when(Schema::hasColumn('seniors', 'active'), fn ($query) => $query->where('seniors.active', 1))
            ->when(Schema::hasColumn('seniors', 'is_deceased'), fn ($query) => $query->where(
                fn ($alive) => $alive->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0)
            ))
            ->where(fn ($query) => $query->whereNull('seniors.osca_id_no')->orWhere('seniors.osca_id_no', ''))
            ->when(Schema::hasColumn('seniors', 'registration_type'), fn ($query) => $query->where(
                fn ($type) => $type->whereNull('seniors.registration_type')
                    ->orWhereNotIn('seniors.registration_type', ['import', 'not_in_list'])
            ));
    }

    public function pendingIssuance()
    {
        abort_unless(session('role') === 'head_admin', 403);

        $issuedIds = DB::table('senior_id_handoffs')
            ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereNull('senior_id_handoffs.id_ready_at')
            ->select(
                'seniors.osca_id_no',
                'senior_id_handoffs.senior_id',
                'senior_id_handoffs.created_at as issued_at',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'barangays.name as barangay_name'
            )
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->paginate(50, ['*'], 'issued_page');

        $seniors = self::issuanceQueue()
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select(
                'seniors.id',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.barangay_id',
                'barangays.name as barangay_name',
                'seniors.interview_at',
                Schema::hasColumn('seniors', 'registration_type') ? 'seniors.registration_type' : DB::raw('NULL as registration_type')
            )
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->paginate(50);

        return view('admin.head.senior_id_issuance', compact('seniors', 'issuedIds'));
    }

    public function issueId(int $seniorId)
    {
        abort_unless(session('role') === 'head_admin', 403);

        $idNumber = DB::transaction(fn () => $this->issueOne($seniorId, true));

        return redirect()
            ->route('admin.head.senior_id_issuance')
            ->with('success', "OSCA ID {$idNumber} generated. Federation has been notified; mark the ID ready when the physical card is prepared.");
    }

    /** Generates IDs for every selected senior at once (one Federation notice for the batch). */
    public function issueIds(\Illuminate\Http\Request $request)
    {
        abort_unless(session('role') === 'head_admin', 403);
        $ids = $this->selectedIds($request);

        $issued = DB::transaction(function () use ($ids) {
            $numbers = [];
            foreach ($ids as $seniorId) {
                $number = $this->issueOne($seniorId, false);
                if ($number !== null) {
                    $numbers[] = $number;
                }
            }
            if ($numbers) {
                Notification::notifyAdminsForRole(
                    'federation_president',
                    'senior_id_issued',
                    'OSCA IDs Generated',
                    count($numbers) . ' OSCA ID(s) were generated (' . implode(', ', $numbers) . '). They are awaiting OSCA Head confirmation that the physical IDs are ready.',
                    route('admin.federation.id_handoffs')
                );
            }

            return $numbers;
        });

        $skipped = count($ids) - count($issued);

        return redirect()
            ->route('admin.head.senior_id_issuance')
            ->with('success', count($issued) . ' OSCA ID(s) generated. Federation has been notified.'
                . ($skipped ? " {$skipped} senior(s) were skipped because they already have an ID or are no longer approved." : ''));
    }

    /**
     * The next OSCA ID number: the highest number-only OSCA ID on record plus one (5678 → 5679).
     * IDs with letters or dashes (older formats) are not counted; leading zeros keep their width (0099 → 0100).
     */
    public static function nextOscaIdNumber(): string
    {
        $highest = '0';
        DB::table('seniors')->whereNotNull('osca_id_no')->orderBy('id')->select('osca_id_no')
            ->chunk(2000, function ($rows) use (&$highest) {
                foreach ($rows as $row) {
                    $number = trim((string) $row->osca_id_no);
                    if ($number !== '' && ctype_digit($number) && self::numericCompare($number, $highest) > 0) {
                        $highest = $number;
                    }
                }
            });
        $next = (string) ((int) ltrim($highest, '0') + 1);

        return str_pad($next, strlen($highest) > 1 && $highest[0] === '0' ? strlen($highest) : 0, '0', STR_PAD_LEFT);
    }

    private static function numericCompare(string $a, string $b): int
    {
        $a = ltrim($a, '0') ?: '0';
        $b = ltrim($b, '0') ?: '0';

        return strlen($a) <=> strlen($b) ?: strcmp($a, $b);
    }

    /**
     * Gives one senior the next numeric OSCA ID. In a batch ($strict false) a senior who no longer
     * qualifies is skipped (null) instead of stopping the whole batch.
     */
    private function issueOne(int $seniorId, bool $strict): ?string
    {
        $senior = DB::table('seniors')->where('id', $seniorId)->lockForUpdate()->first();
        // Same rule as the list: only new and transfer seniors approved by the Barangay, without an ID.
        $problem = match (true) {
            !$senior => 404,
            !empty($senior->osca_id_no) => 409,
            !self::issuanceQueue()->where('seniors.id', $seniorId)->exists() => 422,
            default => null,
        };
        if ($problem !== null) {
            abort_if($strict, $problem, match ($problem) {
                404 => 'Senior not found.',
                422 => 'Only new and transfer seniors approved by the Barangay receive a new OSCA ID here.',
                default => 'This senior already has an OSCA ID.',
            });

            return null;
        }

        DB::table('senior_id_handoffs')->insert([
            'senior_id' => $seniorId,
            'federation_notified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $idNumber = self::nextOscaIdNumber();
        abort_if(
            DB::table('seniors')->where('osca_id_no', $idNumber)
                ->orWhere('osca_id_normalized', strtoupper($idNumber))
                ->exists(),
            409,
            'The next numeric OSCA ID is already in use. Contact the system administrator.'
        );

        $seniorUpdate = ['has_osca_id' => 1, 'osca_id_no' => $idNumber, 'updated_at' => now()];
        if (Schema::hasColumn('seniors', 'osca_id_normalized')) {
            $seniorUpdate['osca_id_normalized'] = $idNumber;
        }
        DB::table('seniors')->where('id', $seniorId)->update($seniorUpdate);

        if ($strict) {
            Notification::notifyAdminsForRole(
                'federation_president',
                'senior_id_issued',
                'OSCA ID Generated',
                "{$senior->last_name}, {$senior->first_name} has been assigned OSCA ID {$idNumber}. It is awaiting OSCA Head confirmation that the physical ID is ready.",
                route('admin.federation.id_handoffs')
            );
        }

        return $idNumber;
    }

    public function markReadyForPickup(int $seniorId)
    {
        abort_unless(session('role') === 'head_admin', 403);

        DB::transaction(fn () => $this->readyOne($seniorId, true));

        return redirect()
            ->route('admin.head.senior_id_issuance')
            ->with('success', 'The senior, the Barangay Admin and the Federation have been notified that the OSCA ID is ready for pickup.');
    }

    /** Marks every selected ID ready at once, for IDs released together; each senior is notified. */
    public function markManyReadyForPickup(\Illuminate\Http\Request $request)
    {
        abort_unless(session('role') === 'head_admin', 403);
        $ids = $this->selectedIds($request);

        $ready = DB::transaction(fn () => collect($ids)->filter(fn ($seniorId) => $this->readyOne($seniorId, false))->count());
        $skipped = count($ids) - $ready;

        return redirect()
            ->route('admin.head.senior_id_issuance')
            ->with('success', "{$ready} OSCA ID(s) marked ready for pickup. Each senior and their Barangay Admin were notified."
                . ($skipped ? " {$skipped} were skipped (already marked ready or collected, or no Barangay)." : ''));
    }

    private function readyOne(int $seniorId, bool $strict): bool
    {
        $handoff = DB::table('senior_id_handoffs')
            ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
            ->where('senior_id_handoffs.senior_id', $seniorId)
            ->lockForUpdate()
            ->select(
                'senior_id_handoffs.id',
                'seniors.osca_id_no',
                'senior_id_handoffs.id_ready_at',
                'senior_id_handoffs.collected_at',
                'seniors.barangay_id',
                'seniors.first_name',
                'seniors.last_name'
            )
            ->first();

        $problem = match (true) {
            !$handoff => [404, 'OSCA ID not found.'],
            (bool) $handoff->id_ready_at => [409, 'This OSCA ID is already marked ready for pickup.'],
            (bool) $handoff->collected_at => [409, 'This OSCA ID has already been collected.'],
            !$handoff->barangay_id => [422, 'This senior has no assigned Barangay.'],
            default => null,
        };
        if ($problem !== null) {
            abort_if($strict, $problem[0], $problem[1]);

            return false;
        }

        // The card is made today: that is its Date Issued, unless one was already recorded.
        if (Schema::hasColumn('seniors', 'osca_id_issued_on')) {
            DB::table('seniors')->where('id', $seniorId)->whereNull('osca_id_issued_on')->update(['osca_id_issued_on' => today()->toDateString()]);
        }
        DB::table('senior_id_handoffs')->where('id', $handoff->id)->update([
            'id_ready_at' => now(),
            'barangay_notified_at' => now(),
            'senior_notified_at' => now(),
            'updated_at' => now(),
        ]);

        $message = "OSCA ID {$handoff->osca_id_no} for {$handoff->last_name}, {$handoff->first_name} is ready for pickup.";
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
            "Your OSCA ID number {$handoff->osca_id_no} is ready. Please coordinate with your Barangay Admin to collect it."
        );

        return true;
    }

    /** @return int[] the ticked senior IDs */
    private function selectedIds(\Illuminate\Http\Request $request): array
    {
        $validated = $request->validate([
            'senior_ids' => 'required|array|min:1|max:500',
            'senior_ids.*' => 'integer',
        ], ['senior_ids.required' => 'Select at least one senior.']);

        return array_values(array_unique(array_map('intval', $validated['senior_ids'])));
    }

    public function federationHandoffs()
    {
        $handoffs = DB::table('senior_id_handoffs')
            ->join('seniors', 'senior_id_handoffs.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->whereNotNull('senior_id_handoffs.federation_notified_at')
            ->select(
                'seniors.osca_id_no',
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
                'seniors.osca_id_no',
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
                    'seniors.osca_id_no',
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
                "Your OSCA ID number {$handoff->osca_id_no} has been recorded as collected."
            );
            $message = "OSCA ID {$handoff->osca_id_no} for {$handoff->last_name}, {$handoff->first_name} has been collected at the Barangay.";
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
