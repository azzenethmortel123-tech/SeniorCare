<?php

namespace App\Http\Controllers;

use App\Models\Senior;
use App\Services\SeniorFiles;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Payout day: the Barangay records claims at the venue from a phone.
 * Search by name or OSCA ID, check the photo, then record who received it:
 * the senior, or a representative (name, relation, and a photo of the
 * authorization letter with their ID). A mistake can be undone for a short while.
 */
class PayoutDayController extends Controller
{
    /** Minutes a claim can still be undone by the officer who recorded it. */
    public const UNDO_MINUTES = 10;

    public function show(int $releaseId)
    {
        [$barangayId, $barangayName] = $this->barangay();
        $release = $this->release($releaseId);

        $rows = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->where('allowances.allowance_release_id', $release->id)
            ->where('seniors.barangay_id', $barangayId)
            ->orderBy('seniors.last_name')->orderBy('seniors.first_name')
            ->get(array_merge([
                'allowances.id', 'allowances.senior_id', 'allowances.amount', 'allowances.status', 'allowances.claimed_at',
                'allowances.representative_name', 'allowances.marked_by', 'allowances.proof_document_path',
                'seniors.osca_id_no', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name',
            ], $this->has('representative_relation') ? ['allowances.representative_relation'] : [],
               $this->has('marked_by_name') ? ['allowances.marked_by_name'] : [],
               \App\Services\HomeVisits::ready() ? ['seniors.home_visit_at'] : []));

        // One query for every photo: the latest Profile Photo, else the ID Photo.
        $photos = DB::table('senior_documents')
            ->whereIn('senior_id', $rows->pluck('senior_id')->unique())
            ->whereIn('doc_type', ['Profile Photo', 'ID Photo'])
            ->orderByRaw("CASE WHEN doc_type = 'Profile Photo' THEN 1 ELSE 0 END")
            ->orderBy('id')
            ->get(['senior_id', 'file_path'])
            ->mapWithKeys(fn ($doc) => [(int) $doc->senior_id => $doc->file_path]);

        // Saved representatives: picked in the claim pop-up instead of typed in.
        $reps = \App\Services\SeniorRepresentatives::forMany($rows->pluck('senior_id'));
        // "Dadalo ako" answers from the senior portal.
        $rsvps = \App\Services\SeniorRsvp::forAllowances($rows->pluck('id'));
        $people = $rows->map(fn ($row) => $this->person($row, $photos[(int) $row->senior_id] ?? null, $reps->get((int) $row->senior_id), $rsvps->get((int) $row->id)))->values();

        return view('barangay.payout_day', [
            'release' => $release,
            'barangayName' => $barangayName,
            'people' => $people,
            'open' => $this->isOpen($release),
            'relations' => self::relations(),
            'undoMinutes' => self::UNDO_MINUTES,
        ]);
    }

    public function claim(Request $request, int $id): JsonResponse
    {
        [$barangayId] = $this->barangay();
        $data = $request->validate([
            'by' => 'required|in:senior,representative',
            'representative_name' => 'required_if:by,representative|nullable|string|max:150',
            'representative_relation' => 'required_if:by,representative|nullable|string|max:80',
            // The authorization letter with the representative's ID; optional when the senior came.
            'proof' => 'required_if:by,representative|nullable|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
            'note' => 'nullable|string|max:255',
        ], [
            'representative_name.required_if' => 'Type the name of the representative.',
            'representative_relation.required_if' => 'Choose who the representative is to the senior.',
            'proof.required_if' => 'Take a photo of the authorization letter, the senior\'s OSCA ID and the representative\'s ID.',
            'proof.mimes' => 'The proof must be a photo or a PDF scan.',
            'proof.max' => 'The file must be 8 MB or smaller.',
        ]);

        $representative = $data['by'] === 'representative';
        $proofPath = $request->hasFile('proof') ? SeniorFiles::store($request->file('proof'), 'documents/payouts') : null;

        $result = DB::transaction(function () use ($id, $barangayId, $data, $representative, $proofPath) {
            $allowance = $this->allowance($id, $barangayId);
            if ($allowance->status !== 'Not Yet Claimed') {
                return 'This senior is already recorded as ' . $allowance->status . '.';
            }
            if (!$this->isOpen($allowance)) {
                return 'Claims can be recorded from the payout date.';
            }

            DB::table('allowances')->where('id', $id)->update(array_merge([
                'status' => 'Claimed',
                'claimed_at' => now(),
                'representative_name' => $representative ? trim($data['representative_name']) : null,
                'proof_document_path' => $proofPath,
                'proof_notes' => filled($data['note'] ?? null) ? trim($data['note']) : null,
                'marked_by' => (int) session('admin_id'),
                'updated_at' => now(),
            ], $this->has('representative_relation') ? ['representative_relation' => $representative ? trim($data['representative_relation']) : null] : [],
               $this->has('marked_by_name') ? ['marked_by_name' => $this->officerName()] : []));

            return null;
        });

        if ($result !== null) {
            $this->forget($proofPath);
            throw ValidationException::withMessages(['claim' => $result]);
        }
        \App\Services\IncentivePayouts::sync($id);
        $this->audit('pension_claim_recorded', $id, $representative
            ? 'Claimed by representative ' . trim($data['representative_name']) . ' (' . trim($data['representative_relation']) . ') with authorization proof.'
            : 'Claimed by the senior in person.');

        return response()->json(['person' => $this->personById($id, $barangayId), 'counts' => $this->counts($id, $barangayId)]);
    }

    /** Takes back a claim recorded by mistake: only by the same officer, within a few minutes. */
    public function undo(int $id): JsonResponse
    {
        [$barangayId] = $this->barangay();
        $proof = DB::transaction(function () use ($id, $barangayId) {
            $allowance = $this->allowance($id, $barangayId);
            if (!$this->canUndo($allowance)) {
                throw ValidationException::withMessages(['claim' => 'This claim can no longer be undone here. Ask the OSCA office to correct it.']);
            }
            DB::table('allowances')->where('id', $id)->update(array_merge([
                'status' => 'Not Yet Claimed', 'claimed_at' => null, 'representative_name' => null,
                'proof_document_path' => null, 'proof_notes' => null, 'marked_by' => null, 'updated_at' => now(),
            ], $this->has('representative_relation') ? ['representative_relation' => null] : [],
               $this->has('marked_by_name') ? ['marked_by_name' => null] : []));

            return $allowance->proof_document_path;
        });
        $this->forget($proof);
        \App\Services\IncentivePayouts::sync($id);
        $this->audit('pension_claim_undone', $id, 'Claim taken back within the undo window by the officer who recorded it.');

        return response()->json(['person' => $this->personById($id, $barangayId), 'counts' => $this->counts($id, $barangayId)]);
    }

    private function audit(string $action, int $allowanceId, string $what): void
    {
        $row = DB::table('allowances')->where('id', $allowanceId)->first(['senior_id', 'allowance_release_id']);
        if ($row) {
            app(\App\Services\AuditLogService::class)->log($action, 'senior', (int) $row->senior_id, null,
                'Payout day, release #' . $row->allowance_release_id . ': ' . $what);
        }
    }

    public static function relations(): array
    {
        return ['Spouse', 'Son', 'Daughter', 'Grandchild', 'Sibling', 'Relative', 'Caregiver', 'Other'];
    }

    private function person(object $row, ?string $photo, $reps = null, ?string $rsvp = null): array
    {
        $claimed = $row->status === 'Claimed';

        return [
            'id' => (int) $row->id,
            'name' => trim($row->last_name . ', ' . $row->first_name . ' ' . ($row->middle_name ?? '')),
            'osca' => (string) ($row->osca_id_no ?? ''),
            // What the QR on the senior's digital ID must hold, so "Scan ID" finds them.
            'qr' => filled($row->osca_id_no ?? null) ? (int) $row->senior_id . '/' . \App\Services\SeniorIdQr::signature((int) $row->senior_id, (string) $row->osca_id_no) : null,
            'amount' => number_format((float) $row->amount, 2),
            // Marked by the OSCA Head (DSS Home Visits): bring the payout to the senior's home.
            'home' => !empty($row->home_visit_at ?? null),
            'status' => $row->status,
            'photo' => $photo ? SeniorFiles::url($photo) : null,
            'claimed_at' => $claimed && $row->claimed_at ? \Carbon\Carbon::parse($row->claimed_at)->format('g:i A, M j') : null,
            'representative' => $row->representative_name ?: null,
            'relation' => $row->representative_relation ?? null,
            'by' => $row->marked_by_name ?? null,
            'proof' => !empty($row->proof_document_path) ? SeniorFiles::url($row->proof_document_path) : null,
            'undo' => $claimed && $this->canUndo($row),
            // A blank form to print for a representative; it does not record a claim.
            'form' => $claimed ? null : route('barangay.allowances.authorization_form', (int) $row->id),
            'reps' => collect($reps)->map(fn ($rep) => ['name' => $rep->full_name, 'relation' => $rep->relation])->values()->all(),
            'rsvp' => $rsvp,
        ];
    }

    private function personById(int $id, int $barangayId): array
    {
        $row = $this->allowance($id, $barangayId, false);

        return $this->person($row, Senior::profilePhotoPath((int) $row->senior_id), \App\Services\SeniorRepresentatives::for((int) $row->senior_id), \App\Services\SeniorRsvp::forAllowances([(int) $row->id])->get((int) $row->id));
    }

    private function counts(int $allowanceId, int $barangayId): array
    {
        $releaseId = DB::table('allowances')->where('id', $allowanceId)->value('allowance_release_id');
        $rows = DB::table('allowances')->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->where('allowances.allowance_release_id', $releaseId)->where('seniors.barangay_id', $barangayId)
            ->get(['allowances.status', 'allowances.amount']);

        return ['claimed' => $rows->where('status', 'Claimed')->count(), 'total' => $rows->count()];
    }

    private function canUndo(object $row): bool
    {
        return $row->status === 'Claimed'
            && (int) ($row->marked_by ?? 0) === (int) session('admin_id')
            && $row->claimed_at
            && \Carbon\Carbon::parse($row->claimed_at)->gt(now()->subMinutes(self::UNDO_MINUTES));
    }

    /** The allowance of a senior in this barangay, on an approved list the Barangay may record claims for. */
    private function allowance(int $id, int $barangayId, bool $lock = true): object
    {
        $query = DB::table('allowances')
            ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
            ->join('allowance_releases', 'allowance_releases.id', '=', 'allowances.allowance_release_id')
            ->where('allowances.id', $id)
            ->where('seniors.barangay_id', $barangayId)
            ->select('allowances.*', 'seniors.osca_id_no', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name',
                'allowance_releases.approval_status', 'allowance_releases.archived', 'allowance_releases.date_released as release_date',
                'allowance_releases.social_pension_roster_import_id', 'allowance_releases.federation_distributed_at');
        if (\App\Services\HomeVisits::ready()) {
            $query->addSelect('seniors.home_visit_at');
        }
        $row = ($lock ? $query->lockForUpdate() : $query)->first();
        abort_if(!$row, 404);
        abort_if($row->approval_status !== 'approved' || (int) $row->archived === 1, 403);

        return $row;
    }

    private function release(int $id): object
    {
        $release = DB::table('allowance_releases')->where('id', $id)->where('archived', 0)->where('approval_status', 'approved')->first();
        abort_if(!$release, 404);

        return $release;
    }

    /** Claims open on the payout date, once the Federation has sent out a roster list. */
    private function isOpen(object $row): bool
    {
        $date = $row->release_date ?? $row->date_released ?? null;

        return $date && $date <= today()->toDateString()
            && (empty($row->social_pension_roster_import_id) || !empty($row->federation_distributed_at));
    }

    private function barangay(): array
    {
        $account = DB::table('barangay_admin_accounts')
            ->where('id', session('admin_id'))->where('role', 'barangay_admin')->where('status', 'Active')->whereNull('archived_at')
            ->first(['barangay_id']);
        abort_if(!$account || !$account->barangay_id, 403, 'This account is not assigned to a Barangay.');

        return [(int) $account->barangay_id, DB::table('barangays')->where('id', $account->barangay_id)->value('name') ?: 'Barangay'];
    }

    private function officerName(): string
    {
        $name = trim((string) (session('full_name') ?: DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('brgy_staff_name')));

        return \Illuminate\Support\Str::limit($name !== '' ? $name : 'Barangay Admin', 150, '');
    }

    private function has(string $column): bool
    {
        static $columns = [];

        return $columns[$column] ??= Schema::hasColumn('allowances', $column);
    }

    private function forget(?string $path): void
    {
        if ($path && ($disk = SeniorFiles::diskFor($path))) {
            \Illuminate\Support\Facades\Storage::disk($disk)->delete($path);
        }
    }
}
