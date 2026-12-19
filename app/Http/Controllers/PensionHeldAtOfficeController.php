<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\AuditLogService;
use App\Services\PensionHeldAtOffice;
use App\Services\SeniorFiles;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Pension held at the OSCA Office after the follow-up cycle (see PensionHeldAtOffice).
 * The Encoder records the claim on whatever day the senior comes; the Head views the list.
 */
class PensionHeldAtOfficeController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(PensionHeldAtOffice::ready(), 404);
        $barangayId = $request->filled('barangay') ? (int) $request->input('barangay') : null;

        return view('admin.encoder.pension_held', [
            'held' => PensionHeldAtOffice::rows($request->input('search'), $barangayId),
            'heldCount' => PensionHeldAtOffice::count(),
            'recentClaims' => PensionHeldAtOffice::recentClaims(),
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
            'hasDetails' => Schema::hasColumn('pension_no_show_follow_up_claims', 'proof_document_path'),
        ]);
    }

    public function record(Request $request, int $allowanceId)
    {
        abort_unless(PensionHeldAtOffice::ready(), 404);
        $hasDetails = Schema::hasColumn('pension_no_show_follow_up_claims', 'proof_document_path');
        $needs = $hasDetails ? 'required_if:claimed_by_representative,1|nullable' : 'nullable';
        $validated = $request->validate([
            'claimed_by_representative' => 'nullable|boolean',
            'representative_name' => [Rule::requiredIf(fn () => $request->boolean('claimed_by_representative')), 'nullable', 'string', 'max:255'],
            'representative_relation' => $needs . '|string|max:80',
            'proof' => $needs . '|file|mimes:jpg,jpeg,png,webp,pdf|max:8192',
        ], [
            'representative_name.required' => 'Type the name of the representative.',
            'representative_relation.required_if' => 'Choose who the representative is to the senior.',
            'proof.required_if' => 'Attach a photo or scan of the signed authorization form and the representative\'s ID.',
            'proof.mimes' => 'The proof must be a photo or a PDF scan.',
        ]);
        $byRepresentative = $request->boolean('claimed_by_representative');
        $proofPath = $hasDetails && $byRepresentative && $request->hasFile('proof')
            ? SeniorFiles::store($request->file('proof'), 'documents/payouts')
            : null;

        try {
            $held = DB::transaction(function () use ($allowanceId, $validated, $byRepresentative, $hasDetails, $proofPath) {
                abort_if(DB::table('pension_no_show_follow_up_claims')->where('allowance_id', $allowanceId)->lockForUpdate()->exists(),
                    409, 'This payout was already claimed.');
                $held = PensionHeldAtOffice::query()
                    ->where('allowances.id', $allowanceId)
                    ->lockForUpdate()
                    ->first(['allowances.id', 'allowances.senior_id', 'allowances.amount', 'releases.title', 'schedules.id as schedule_id',
                        'seniors.barangay_id', 'seniors.first_name', 'seniors.last_name']);
                abort_if(!$held, 404, 'This payout is not held at the office.');

                $representative = $byRepresentative ? trim((string) $validated['representative_name']) : null;
                $relation = $byRepresentative ? trim((string) ($validated['representative_relation'] ?? '')) : '';
                DB::table('pension_no_show_follow_up_claims')->insert([
                    'schedule_id' => $held->schedule_id,
                    'allowance_id' => $held->id,
                    'senior_id' => $held->senior_id,
                    'barangay_id' => (int) $held->barangay_id,
                    'amount' => $held->amount,
                    'representative_name' => $representative,
                    'claimed_at' => now(),
                    'recorded_by' => session('admin_id'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ] + ($hasDetails ? [
                    'representative_relation' => $relation !== '' ? $relation : null,
                    'proof_document_path' => $proofPath,
                ] : []));

                app(AuditLogService::class)->log(
                    'pension_office_claim_recorded',
                    'allowance',
                    $held->id,
                    $held->title,
                    'Payout held at the OSCA Office was claimed by ' . "{$held->last_name}, {$held->first_name}"
                        . ($byRepresentative ? ' through representative ' . $representative . ($relation !== '' ? " ({$relation})" : '') : ' in person')
                        . '; the original No Show record was kept.'
                );

                return $held;
            });
        } catch (\Throwable $e) {
            if ($proofPath && ($disk = SeniorFiles::diskFor($proofPath))) {
                Storage::disk($disk)->delete($proofPath);
            }
            throw $e;
        }

        \App\Services\IncentivePayouts::sync($allowanceId);

        Notification::notifySenior(
            (int) $held->senior_id,
            'pension_office_claimed',
            'Na-claim mo na ang payout mo',
            "Na-record na na-claim mo ang {$held->title} sa OSCA Office. Salamat!",
            email: false
        );

        return back()->with('success', "Claim recorded for {$held->last_name}, {$held->first_name}.");
    }
}
