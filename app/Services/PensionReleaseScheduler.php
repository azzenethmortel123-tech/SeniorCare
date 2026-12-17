<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;

/**
 * Turns a checked Social Pension roster into a payout. The OSCA Head sets the payout date; the release goes
 * straight to the Federation (sorted per Barangay) and each Barangay Admin sees the list of its own seniors.
 * Every senior gets the same amount and the total must balance (see AllowanceBudgetAllocator).
 */
class PensionReleaseScheduler
{
    public function __construct(
        private readonly SocialPensionRosterService $roster,
        private readonly AllowanceBudgetAllocator $allocator,
    ) {
    }

    /**
     * @throws InvalidArgumentException when the amounts do not balance
     * @return int the new allowance release id
     */
    public function schedule(int $batchId, string $payoutDate, ?int $headId): int
    {
        return DB::transaction(function () use ($batchId, $payoutDate, $headId) {
            $batch = DB::table('social_pension_roster_imports')
                ->where('id', $batchId)
                ->where('status', 'submitted')
                ->lockForUpdate()
                ->first();
            abort_if(!$batch, 404, 'Only a checked roster can be scheduled.');
            abort_if(DB::table('allowance_releases')->where('social_pension_roster_import_id', $batchId)->exists(), 409, 'This roster already has a pension release.');

            $recipients = DB::table('social_pension_roster_entries')
                ->join('seniors', 'seniors.id', '=', 'social_pension_roster_entries.senior_id')
                ->where('social_pension_roster_entries.import_id', $batchId)
                ->where('social_pension_roster_entries.status', 'matched')
                ->where('seniors.status', 'Approved')
                ->where('seniors.active', 1)
                ->where('seniors.is_deceased', 0)
                ->orderBy('seniors.last_name')
                ->orderBy('seniors.first_name')
                ->select('seniors.id', 'seniors.barangay_id')
                ->lockForUpdate()
                ->get();
            $entryCount = DB::table('social_pension_roster_entries')->where('import_id', $batchId)->where('status', 'matched')->count();
            // Held rows (deceased or archived in OSCA) stay on the list but get no payout.
            $heldCount = DB::table('social_pension_roster_entries')->where('import_id', $batchId)->where('status', 'held')->count();
            abort_if(
                $entryCount === 0
                    || $entryCount + $heldCount !== (int) $batch->row_count
                    || $recipients->count() !== $entryCount
                    || !$batch->release_title
                    || !$batch->funding_level
                    || !$batch->total_budget
                    || !$batch->social_pension_monthly_amount
                    || !$batch->social_pension_coverage_months,
                409,
                'The roster or its release details are incomplete or no longer eligible.'
            );
            abort_if($recipients->contains(fn ($recipient) => empty($recipient->barangay_id)), 409, 'Every senior on the list must have a Barangay.');

            $allocation = $this->allocator->fixedMonthlyStipend(
                $batch->total_budget,
                $batch->social_pension_monthly_amount,
                (int) $batch->social_pension_coverage_months,
                $entryCount
            );
            abort_unless($this->roster->activate($batchId), 409, 'The roster could not be activated.');

            $hash = hash('sha256', json_encode($recipients->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all(), JSON_THROW_ON_ERROR));
            $release = [
                'social_pension_roster_import_id' => $batchId,
                'title' => $batch->release_title,
                'remarks' => null,
                'date_released' => $payoutDate,
                'barangay_id' => null,
                'created_by' => $headId,
                'archived' => 0,
                'release_type' => 'pension',
                'funding_level' => $batch->funding_level,
                'funding_agency' => $batch->funding_agency,
                'program_key' => null,
                'total_budget' => $batch->total_budget,
                'beneficiary_slots' => $entryCount,
                'equal_amount' => $allocation['amount'],
                'social_pension_monthly_amount' => $batch->social_pension_monthly_amount,
                'social_pension_coverage_months' => $batch->social_pension_coverage_months,
                'approval_status' => 'approved',
                'approved_by' => $headId,
                'approved_at' => now(),
                'selection_override_reason' => null,
                'ruleset_version' => 'official-lgu-roster-v1',
                'ruleset_hash' => $hash,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            // Sent to the Federation and the Barangays right away: no separate "distribute" step.
            if (Schema::hasColumn('allowance_releases', 'federation_distributed_at')) {
                $release['federation_distributed_at'] = now();
                $release['federation_distributed_by'] = $headId;
            }
            $releaseId = DB::table('allowance_releases')->insertGetId($release);

            foreach ($recipients->chunk(500) as $chunk) {
                DB::table('allowances')->insert($chunk->map(fn ($recipient) => [
                    'allowance_release_id' => $releaseId,
                    'senior_id' => $recipient->id,
                    'date_released' => $payoutDate,
                    'assistance_type' => 'Social Pension',
                    'amount' => $allocation['amount'],
                    'status' => 'Not Yet Claimed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->values()->all());
            }

            if (Schema::hasTable('beneficiary_selection_audits')) {
                DB::table('beneficiary_selection_audits')->insert([
                    'allowance_release_id' => $releaseId,
                    'actor_id' => $headId,
                    'action' => 'pension_release_approved',
                    'reason' => 'OSCA Head scheduled the payout from the checked roster.',
                    'selection_snapshot' => json_encode([
                        'roster_import_id' => $batchId,
                        'social_pension_monthly_amount' => (float) $batch->social_pension_monthly_amount,
                        'social_pension_coverage_months' => (int) $batch->social_pension_coverage_months,
                        'selected' => $recipients->map(fn ($recipient) => ['senior_id' => (int) $recipient->id])->values()->all(),
                    ], JSON_THROW_ON_ERROR),
                    'ruleset_version' => 'official-lgu-roster-v1',
                    'ruleset_hash' => $hash,
                    'created_at' => now(),
                ]);
            }

            $this->notifyOffices($releaseId, $batch->release_title, $payoutDate, $recipients->countBy('barangay_id'));

            return $releaseId;
        });
    }

    /** Federation gets the whole list (sorted per Barangay); each Barangay Admin gets its own count. */
    private function notifyOffices(int $releaseId, string $title, string $payoutDate, $perBarangay): void
    {
        $date = \Illuminate\Support\Carbon::parse($payoutDate)->format('M j, Y');
        Notification::notifyAdminsForRole(
            'federation_president',
            'pension_release_ready',
            'Social Pension list ready',
            "{$title}: payout on {$date}. The list of seniors is sorted per Barangay and already sent to the Barangay Admins.",
            route('admin.federation.pension_releases')
        );
        foreach ($perBarangay as $barangayId => $count) {
            Notification::notifyBarangayAdmins(
                (int) $barangayId,
                'pension_release',
                'Social Pension list ready',
                "{$title}: {$count} senior(s) of your Barangay are on the list for the payout on {$date}.",
                route('barangay.allowances', ['release_id' => $releaseId])
            );
        }
    }
}
