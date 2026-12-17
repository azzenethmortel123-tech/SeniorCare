<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Pension still unclaimed after the follow-up (no-show) cycle: it stays held at the OSCA Office
 * until the senior (or a representative) claims it, on any day. Decided by OSCA, 2026-12-17.
 *
 * A pension is "held at office" when the latest follow-up cycle of its release was reviewed by the
 * Head, the senior was in that cycle, the original record is still "No Show" and no late claim was
 * recorded. If the Head schedules another follow-up cycle, the senior goes to that cycle instead.
 *
 * The claim at the office is a late settlement in pension_no_show_follow_up_claims (same table as
 * the Barangay's follow-up claims), recorded after the cycle was consolidated. The original
 * No Show record is never changed or deleted.
 */
class PensionHeldAtOffice
{
    public static function ready(): bool
    {
        foreach (['allowances', 'allowance_releases', 'seniors', 'pension_no_show_schedules', 'pension_no_show_schedule_beneficiaries', 'pension_no_show_consolidations', 'pension_no_show_follow_up_claims'] as $table) {
            if (!Schema::hasTable($table)) {
                return false;
            }
        }

        return true;
    }

    /** Pension entitlements held at the office (not yet claimed). */
    public static function query()
    {
        return DB::table('pension_no_show_schedule_beneficiaries as members')
            ->join('pension_no_show_schedules as schedules', 'schedules.id', '=', 'members.schedule_id')
            ->join('pension_no_show_consolidations as consolidations', 'consolidations.schedule_id', '=', 'schedules.id')
            ->join('allowances', 'allowances.id', '=', 'members.allowance_id')
            ->join('allowance_releases as releases', 'releases.id', '=', 'allowances.allowance_release_id')
            ->join('seniors', 'seniors.id', '=', 'allowances.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->whereNotNull('consolidations.reviewed_at')
            ->where('releases.release_type', 'pension')
            ->where('allowances.status', 'No Show')
            // Only the latest cycle of the release counts: a newer cycle takes the senior back.
            ->whereRaw('schedules.id = (SELECT MAX(s2.id) FROM pension_no_show_schedules s2 WHERE s2.allowance_release_id = schedules.allowance_release_id)')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')
                ->from('pension_no_show_follow_up_claims as claims')
                ->whereColumn('claims.allowance_id', 'allowances.id'));
    }

    public static function count(): int
    {
        try {
            return self::ready() ? self::query()->count() : 0;
        } catch (Throwable $e) {
            report($e);

            return 0;
        }
    }

    /** Held pensions with the senior and release, oldest hold first. */
    public static function rows(?string $search = null, ?int $barangayId = null, ?int $perPage = 25)
    {
        $query = self::query()
            ->when(filled($search), function ($q) use ($search) {
                $term = '%' . trim((string) $search) . '%';
                $q->where(fn ($w) => $w->where('seniors.first_name', 'like', $term)
                    ->orWhere('seniors.last_name', 'like', $term)
                    ->orWhere('seniors.osca_id_no', 'like', $term));
            })
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->orderBy('consolidations.reviewed_at')
            ->orderBy('barangays.name')
            ->orderBy('seniors.last_name')
            ->orderBy('seniors.first_name')
            ->select([
                'allowances.id as allowance_id',
                'allowances.amount',
                'allowances.senior_id',
                'releases.id as release_id',
                'releases.title as release_title',
                'releases.date_released',
                'schedules.id as schedule_id',
                'consolidations.reviewed_at as held_since',
                'seniors.first_name',
                'seniors.middle_name',
                'seniors.last_name',
                'seniors.osca_id_no',
                'seniors.barangay_id',
                'barangays.name as barangay_name',
            ])
            ->when(Schema::hasColumn('seniors', 'active'), fn ($q) => $q->addSelect('seniors.active as senior_active'));

        return $perPage ? $query->paginate($perPage)->withQueryString() : $query->get();
    }

    /** Claims recorded at the office (after the cycle was consolidated), newest first. */
    public static function recentClaims(int $limit = 10)
    {
        return DB::table('pension_no_show_follow_up_claims as claims')
            ->join('pension_no_show_consolidations as consolidations', 'consolidations.schedule_id', '=', 'claims.schedule_id')
            ->join('allowances', 'allowances.id', '=', 'claims.allowance_id')
            ->join('allowance_releases as releases', 'releases.id', '=', 'allowances.allowance_release_id')
            ->join('seniors', 'seniors.id', '=', 'claims.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->whereColumn('claims.claimed_at', '>', 'consolidations.consolidated_at')
            ->orderByDesc('claims.claimed_at')
            ->limit($limit)
            ->get([
                'claims.amount', 'claims.claimed_at', 'claims.representative_name',
                'releases.title as release_title',
                'seniors.first_name', 'seniors.last_name', 'seniors.osca_id_no',
                'barangays.name as barangay_name',
            ]);
    }
}
