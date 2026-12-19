<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A scheduled incentive payout is also a release on the Barangay's Pensions & Allowances page, so the
 * Barangay gives and records every payout the same way: payout day, authorization form, No Show when the
 * Head closes it, follow-up schedule, then held at the OSCA Office.
 *
 * The release points to its payout batch through program_key. The claim is recorded on the release;
 * sync() copies the result to the incentive application.
 */
class IncentivePayouts
{
    public const TYPE = 'incentive';

    public static function key(int $payoutBatchId): string
    {
        return 'incentive_payout:' . $payoutBatchId;
    }

    private static function batchOf(?string $key): ?int
    {
        return str_starts_with((string) $key, 'incentive_payout:') ? (int) substr($key, strlen('incentive_payout:')) : null;
    }

    /** Name of a release type on the staff pages. */
    public static function typeLabel(?string $type, string $other = 'Allowance / Ayuda'): string
    {
        return match ((string) $type) {
            'pension' => 'Social Pension',
            self::TYPE => 'Financial Incentive',
            default => $other,
        };
    }

    /** Makes the release with one entry per senior. $applications: rows with senior_id and service_slug. */
    public static function createRelease(int $payoutBatchId, array $data, Collection $applications): ?int
    {
        if (!Schema::hasTable('allowance_releases') || !Schema::hasTable('allowances') || $applications->isEmpty()) {
            return null;
        }
        $program = $data['program'];
        $rules = SeniorIncentives::program($program);
        $amounts = $applications->mapWithKeys(fn ($row) => [(int) $row->senior_id => SeniorIncentives::amount($program, SeniorIncentives::milestoneOf($row->service_slug))]);

        return DB::transaction(function () use ($payoutBatchId, $data, $program, $rules, $amounts) {
            $releaseId = DB::table('allowance_releases')->insertGetId([
                'title' => $data['title'],
                'remarks' => trim('Venue: ' . $data['venue'] . (!empty($data['payout_time']) ? ', ' . $data['payout_time'] : '') . '. ' . ($data['notes'] ?? '')),
                'date_released' => $data['payout_date'],
                'barangay_id' => $data['barangay_id'] ?? null,
                'created_by' => session('admin_id'),
                'archived' => 0,
                'release_type' => self::TYPE,
                'program_key' => self::key($payoutBatchId),
                'funding_level' => array_key_exists($program, config('portal_content.allowance_funding_levels')) ? $program : 'government_agency',
                'funding_agency' => $rules['agency'],
                'total_budget' => $amounts->sum(),
                'beneficiary_slots' => $amounts->count(),
                // 0 = the amount differs per age bracket.
                'equal_amount' => $amounts->unique()->count() === 1 ? $amounts->first() : 0,
                'approval_status' => 'approved',
                'approved_by' => session('admin_id'),
                'approved_at' => now(),
                'federation_distributed_by' => session('admin_id'),
                'federation_distributed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            foreach ($amounts->chunk(500) as $chunk) {
                DB::table('allowances')->insert($chunk->map(fn ($amount, $seniorId) => [
                    'allowance_release_id' => $releaseId,
                    'senior_id' => $seniorId,
                    'date_released' => $data['payout_date'],
                    'assistance_type' => $rules['label'],
                    'amount' => $amount,
                    'status' => 'Not Yet Claimed',
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->values()->all());
            }

            return $releaseId;
        });
    }

    /** The release of a payout batch, or null for one scheduled before releases were made. */
    public static function releaseId(?int $payoutBatchId): ?int
    {
        if (!$payoutBatchId || !Schema::hasTable('allowance_releases')) {
            return null;
        }
        $id = DB::table('allowance_releases')->where('release_type', self::TYPE)->where('program_key', self::key($payoutBatchId))->value('id');

        return $id ? (int) $id : null;
    }

    /** After a claim is recorded or taken back: gives the incentive applications the same result. Other releases are skipped. */
    public static function sync(int|iterable $allowanceIds): void
    {
        if (!Schema::hasColumn('allowance_releases', 'program_key') || !SeniorIncentives::ready()) {
            return;
        }
        $rows = DB::table('allowances')
            ->join('allowance_releases as releases', 'releases.id', '=', 'allowances.allowance_release_id')
            ->whereIn('allowances.id', is_int($allowanceIds) ? [$allowanceIds] : collect($allowanceIds)->all())
            ->where('releases.release_type', self::TYPE)
            ->get(['allowances.id', 'allowances.senior_id', 'allowances.status', 'allowances.representative_name', 'releases.program_key',
                ...(Schema::hasColumn('allowances', 'representative_relation') ? ['allowances.representative_relation'] : [])]);

        foreach ($rows as $row) {
            $applicationId = DB::table('service_applications')->where('payout_batch_id', self::batchOf($row->program_key))
                ->where('senior_id', $row->senior_id)->value('id');
            if (!$applicationId) {
                continue;
            }
            // Claimed at the follow-up or at the office: the original No Show record stays.
            $late = $row->status === 'No Show' && Schema::hasTable('pension_no_show_follow_up_claims')
                ? DB::table('pension_no_show_follow_up_claims')->where('allowance_id', $row->id)->first()
                : null;
            $claim = $row->status === 'Claimed' ? $row : $late;
            if ($claim) {
                $office = session('role') === 'encoder' ? 'OSCA Office' : 'the Barangay';
                SeniorIncentives::recordClaim((int) $applicationId, $office, $claim->representative_name ? 'representative' : 'senior',
                    $claim->representative_name, $claim->representative_relation ?? null);
            } elseif ($row->status === 'Not Yet Claimed') {
                SeniorIncentives::undoClaim((int) $applicationId);
            }
        }
    }

    /** The Head moved the payout date of the release: the payout batch follows. */
    public static function moved(object $release): void
    {
        $batchId = ($release->release_type ?? null) === self::TYPE ? self::batchOf($release->program_key) : null;
        if ($batchId) {
            DB::table('incentive_payout_batches')->where('id', $batchId)->update(['payout_date' => $release->date_released, 'updated_at' => now()]);
        }
    }
}
