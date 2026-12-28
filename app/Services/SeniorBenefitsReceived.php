<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Mga natanggap ko": everything a senior has actually received, newest first, in one list:
 * claimed pension, allowance / ayuda and incentive payouts (from the release lists), services
 * that reached Claimed, and the OSCA ID once collected. Read only.
 *
 * A financial incentive paid through a payout list is counted once (from the release entry);
 * its service application is not listed again.
 */
class SeniorBenefitsReceived
{
    public const PENSION = 'pension';
    public const INCENTIVE = 'incentive';
    public const AID = 'aid';
    public const SERVICE = 'service';
    public const ID = 'id';

    /** @return Collection<int, array{kind:string,title:string,amount:?float,date:string,representative:?string,late:bool}> */
    public static function for(int $seniorId): Collection
    {
        $items = collect();

        // Pension, ayuda and incentive payouts that were claimed.
        $releaseAllowances = collect();
        foreach (SeniorPensionHistory::for($seniorId) as $entry) {
            if ($entry['state'] !== SeniorPensionHistory::CLAIMED) {
                continue;
            }
            $releaseAllowances->push($entry['id']);
            $items->push([
                'kind' => $entry['type'] === 'pension' ? self::PENSION : ($entry['type'] === IncentivePayouts::TYPE ? self::INCENTIVE : self::AID),
                'title' => (string) $entry['title'],
                'amount' => (float) $entry['amount'],
                'date' => (string) ($entry['claimed_at'] ?: $entry['payout_date']),
                'representative' => $entry['representative'] ?: null,
                'late' => (bool) ($entry['late'] ?? false),
            ]);
        }

        $items = $items->concat(self::claimedApplications($seniorId, $releaseAllowances));

        if (Schema::hasTable('senior_id_handoffs') && Schema::hasColumn('senior_id_handoffs', 'collected_at')) {
            $collected = DB::table('senior_id_handoffs')->where('senior_id', $seniorId)->value('collected_at');
            if ($collected) {
                $items->push(['kind' => self::ID, 'title' => 'OSCA ID', 'amount' => null, 'date' => (string) $collected, 'representative' => null, 'late' => false]);
            }
        }

        return $items->filter(fn ($item) => filled($item['date']))
            ->sortByDesc(fn ($item) => Carbon::parse($item['date'])->timestamp)
            ->values();
    }

    /** Services and incentives (not paid through a release list) that reached Claimed. */
    private static function claimedApplications(int $seniorId, Collection $releaseAllowances): Collection
    {
        if (!Schema::hasTable('service_applications')) {
            return collect();
        }
        $has = fn ($column) => Schema::hasColumn('service_applications', $column);
        $columns = array_values(array_filter(['id', 'service_slug', 'service_name', 'updated_at',
            $has('claimed_at') ? 'claimed_at' : null,
            $has('payout_batch_id') ? 'payout_batch_id' : null,
            $has('representative_name') ? 'representative_name' : null]));
        $rows = DB::table('service_applications')->where('senior_id', $seniorId)->where('step_status', 'Claimed')->get($columns);
        if ($rows->isEmpty()) {
            return collect();
        }

        // When it became Claimed, from the status history when there is one.
        $claimedOn = Schema::hasTable('service_application_status_logs')
            ? DB::table('service_application_status_logs')->whereIn('application_id', $rows->pluck('id'))->where('to_step_status', 'Claimed')
                ->groupBy('application_id')->selectRaw('application_id, max(created_at) as at')->pluck('at', 'application_id')
            : collect();

        // Payout batches already counted through a release entry of this senior.
        $paidBatches = collect();
        if ($releaseAllowances->isNotEmpty() && Schema::hasColumn('allowance_releases', 'program_key')) {
            $paidBatches = DB::table('allowances')
                ->join('allowance_releases as releases', 'releases.id', '=', 'allowances.allowance_release_id')
                ->whereIn('allowances.id', $releaseAllowances)
                ->where('releases.release_type', IncentivePayouts::TYPE)
                ->pluck('releases.program_key')
                ->map(fn ($key) => IncentivePayouts::batchOf($key))
                ->filter();
        }

        return $rows->reject(fn ($row) => SocialPension::isSlug($row->service_slug)
                || (!empty($row->payout_batch_id) && $paidBatches->contains((int) $row->payout_batch_id)))
            ->map(function ($row) use ($claimedOn) {
                $program = SeniorIncentives::programOf($row->service_slug);
                $milestone = $program ? SeniorIncentives::milestoneOf($row->service_slug) : null;

                return [
                    'kind' => $program ? self::INCENTIVE : self::SERVICE,
                    'title' => (string) $row->service_name,
                    'amount' => $program && $milestone ? (float) SeniorIncentives::amount($program, $milestone) : null,
                    'date' => (string) ($row->claimed_at ?? $claimedOn->get($row->id) ?? $row->updated_at),
                    'representative' => $row->representative_name ?? null,
                    'late' => false,
                ];
            })->values();
    }

    public static function years(Collection $items): array
    {
        return $items->map(fn ($item) => (int) substr($item['date'], 0, 4))->unique()->sortDesc()->values()->all();
    }

    public static function summary(Collection $items): array
    {
        $cash = $items->whereNotNull('amount');
        $thisYear = $cash->filter(fn ($item) => (int) substr($item['date'], 0, 4) === (int) now()->year);

        return [
            'count' => $items->count(),
            'cash_total' => (float) $cash->sum('amount'),
            'cash_this_year' => (float) $thisYear->sum('amount'),
            'services' => $items->whereIn('kind', [self::SERVICE, self::ID])->count(),
        ];
    }

    /** Admin (English) label of a kind; the senior page translates it. */
    public static function kindLabel(string $kind): string
    {
        return match ($kind) {
            self::PENSION => 'Social Pension',
            self::INCENTIVE => 'Financial Incentive',
            self::AID => 'Allowance / Ayuda',
            self::ID => 'OSCA ID',
            default => 'Service',
        };
    }

    public static function kindIcon(string $kind): string
    {
        return match ($kind) {
            self::PENSION => 'bi-wallet2',
            self::INCENTIVE => 'bi-award',
            self::AID => 'bi-cash-coin',
            self::ID => 'bi-person-vcard',
            default => 'bi-gift',
        };
    }
}
