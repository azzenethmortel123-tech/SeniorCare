<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "My Pension" of one senior: every Social Pension and allowance entry with its payout date,
 * amount (as set by the OSCA Head in the release / pension roster) and what happened:
 * upcoming, claimed, no show (with the follow-up schedule), held at the OSCA Office.
 * Read only; nothing here changes a record.
 */
class SeniorPensionHistory
{
    public const UPCOMING = 'upcoming';
    public const CLAIMED = 'claimed';
    public const FOLLOW_UP = 'follow_up';
    public const HELD = 'held';
    public const NO_SHOW = 'no_show';
    public const NOT_CLAIMED = 'not_claimed';

    /** Not claimed yet but still claimable: shown on top, with what to do. */
    public const WAITING = [self::UPCOMING, self::FOLLOW_UP, self::HELD, self::NO_SHOW];

    /** @return \Illuminate\Support\Collection<int, array> newest first */
    public static function for(int $seniorId)
    {
        if (!Schema::hasTable('allowances') || !Schema::hasTable('allowance_releases')) {
            return collect();
        }

        $hasRoster = Schema::hasColumn('allowance_releases', 'social_pension_roster_import_id')
            && Schema::hasColumn('social_pension_roster_imports', 'payout_date');
        $rows = DB::table('allowances')
            ->join('allowance_releases as releases', 'releases.id', '=', 'allowances.allowance_release_id')
            ->when($hasRoster, fn ($q) => $q->leftJoin('social_pension_roster_imports as rosters', 'rosters.id', '=', 'releases.social_pension_roster_import_id')
                ->addSelect('rosters.payout_date', 'rosters.payout_time', 'rosters.payout_venue', 'rosters.payout_status'))
            ->where('allowances.senior_id', $seniorId)
            // Releases still waiting for the Head's approval are not shown yet.
            ->where(fn ($q) => $q->whereNull('releases.approval_status')->orWhere('releases.approval_status', 'approved'))
            ->addSelect(
                'allowances.id', 'allowances.amount', 'allowances.status', 'allowances.claimed_at', 'allowances.representative_name',
                'releases.title', 'releases.release_type', 'releases.date_released', 'releases.archived'
            )
            ->orderByDesc('releases.date_released')
            ->orderByDesc('allowances.id')
            ->get();
        if ($rows->isEmpty()) {
            return collect();
        }

        $ids = $rows->pluck('id')->all();
        $lateClaims = Schema::hasTable('pension_no_show_follow_up_claims')
            ? DB::table('pension_no_show_follow_up_claims')->whereIn('allowance_id', $ids)->get(['allowance_id', 'claimed_at', 'representative_name', 'amount'])->keyBy('allowance_id')
            : collect();
        $followUps = Schema::hasTable('pension_no_show_schedule_beneficiaries')
            ? DB::table('pension_no_show_schedule_beneficiaries as members')
                ->join('pension_no_show_schedules as schedules', 'schedules.id', '=', 'members.schedule_id')
                ->whereIn('members.allowance_id', $ids)
                ->whereNotNull('schedules.federation_forwarded_at')
                ->orderBy('schedules.id')
                ->get(['members.allowance_id', 'schedules.scheduled_date', 'schedules.scheduled_time', 'schedules.venue'])
                ->keyBy('allowance_id') // the latest cycle wins
            : collect();
        $held = PensionHeldAtOffice::ready()
            ? PensionHeldAtOffice::query()->where('allowances.senior_id', $seniorId)->pluck('consolidations.reviewed_at', 'allowances.id')
            : collect();

        return $rows->map(function ($row) use ($lateClaims, $followUps, $held) {
            $payoutDate = !empty($row->payout_date) ? $row->payout_date : $row->date_released;
            $entry = [
                'id' => (int) $row->id,
                'title' => $row->title,
                'type' => in_array($row->release_type, ['pension', IncentivePayouts::TYPE], true) ? $row->release_type : 'aid',
                'amount' => (float) $row->amount,
                'payout_date' => $payoutDate,
                'payout_time' => $row->payout_time ?? null,
                'venue' => $row->payout_venue ?? null,
                'claimed_at' => null,
                'representative' => null,
                'follow_up' => null,
                'held_since' => null,
            ];
            $late = $lateClaims->get($row->id);

            if ($row->status === 'Claimed') {
                $entry['state'] = self::CLAIMED;
                $entry['claimed_at'] = $row->claimed_at ?: $payoutDate;
                $entry['representative'] = $row->representative_name;
            } elseif ($late) {
                // Claimed in the follow-up or at the office; the original "No Show" record is kept.
                $entry['state'] = self::CLAIMED;
                $entry['late'] = true;
                $entry['claimed_at'] = $late->claimed_at;
                $entry['representative'] = $late->representative_name;
            } elseif ($row->status === 'No Show') {
                $schedule = $followUps->get($row->id);
                if ($held->has($row->id)) {
                    $entry['state'] = self::HELD;
                    $entry['held_since'] = $held->get($row->id);
                } elseif ($schedule && Carbon::parse($schedule->scheduled_date)->gte(today())) {
                    $entry['state'] = self::FOLLOW_UP;
                    $entry['follow_up'] = ['date' => $schedule->scheduled_date, 'time' => $schedule->scheduled_time, 'venue' => $schedule->venue];
                } else {
                    $entry['state'] = self::NO_SHOW;
                }
            } elseif (!(int) $row->archived) {
                $entry['state'] = self::UPCOMING;
            } else {
                $entry['state'] = self::NOT_CLAIMED;
            }

            return $entry + ['late' => false];
        })->values();
    }

    /** Totals for the summary cards. */
    public static function summary($entries): array
    {
        $claimed = $entries->where('state', self::CLAIMED);

        return [
            'claimed_total' => (float) $claimed->sum('amount'),
            'claimed_count' => $claimed->count(),
            'waiting' => $entries->whereIn('state', self::WAITING)->count(),
            'last_claimed' => $claimed->sortByDesc('claimed_at')->first(),
        ];
    }
}
