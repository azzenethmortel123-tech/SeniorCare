<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One calendar for everything with a date: events, announcements, allowance and pension releases,
 * payouts, interviews, Federation meetings and birthdays.
 * Each viewer only gets what is meant for them:
 *  - "Officers" items are for admins only; seniors never see them;
 *  - items for one barangay are shown to that barangay (its admin and its seniors) only;
 *  - a senior sees only "Seniors" / "Panglahatan" items, plus their own interview, payouts and birthday.
 * Items: date (Y-m-d), time, type, title, detail, audience, url.
 */
class CalendarFeed
{
    /** type => [label, color, icon] */
    public const TYPES = [
        'event' => ['Events', '#225026', 'bi-calendar-event'],
        'announcement' => ['Announcements', '#0f766e', 'bi-megaphone'],
        'release' => ['Releases & payouts', '#b45309', 'bi-cash-coin'],
        'interview' => ['Interviews', '#7c3aed', 'bi-chat-square-text'],
        'meeting' => ['Meetings & notices', '#1d4ed8', 'bi-people'],
        'birthday' => ['Birthdays', '#c026d3', 'bi-cake2'],
    ];

    /** Roles that see everything for every barangay (the barangay admin sees their barangay). */
    private const OFFICE_ROLES = ['head_admin', 'encoder', 'system_admin', 'federation_president'];

    // ------------------------------------------------------------ admins

    public static function forAdmin(string $role, ?int $barangayId, Carbon $start, Carbon $end): Collection
    {
        $items = collect();
        $scoped = $role === 'barangay_admin';
        $add = function (string $source, callable $build) use (&$items) {
            $items = $items->concat(rescue($build, collect(), false));
        };

        $add('events', fn () => self::events($start, $end, $scoped ? $barangayId : null, null));
        $add('announcements', fn () => self::announcements($start, $end, $scoped ? $barangayId : null, null));
        $add('releases', fn () => self::allowanceReleases($start, $end, $scoped ? $barangayId : null));
        $add('pension', fn () => self::pensionPayouts($start, $end));
        $add('incentives', fn () => self::incentivePayouts($start, $end, $scoped ? $barangayId : null, null));
        if (in_array($role, ['barangay_admin', 'head_admin', 'encoder'], true)) {
            $add('interviews', fn () => self::interviews($start, $end, $scoped ? $barangayId : null, null));
        }
        if (in_array($role, ['barangay_admin', 'federation_president', 'head_admin'], true)) {
            $add('broadcasts', fn () => self::broadcasts($start, $end, $scoped ? $barangayId : null));
        }
        if ($role !== 'system_admin') {
            $add('birthdays', fn () => self::birthdays($start, $end, $scoped ? $barangayId : null));
        }

        return self::sorted($items);
    }

    // ------------------------------------------------------------ seniors

    public static function forSenior(object $senior, Carbon $start, Carbon $end): Collection
    {
        $items = collect();
        $barangayId = !empty($senior->barangay_id) ? (int) $senior->barangay_id : -1;
        $add = function (callable $build) use (&$items) {
            $items = $items->concat(rescue($build, collect(), false));
        };

        $add(fn () => self::events($start, $end, $barangayId, (int) $senior->id));
        $add(fn () => self::announcements($start, $end, $barangayId, (int) $senior->id));
        $add(fn () => self::ownAllowances($start, $end, (int) $senior->id));
        $add(fn () => self::incentivePayouts($start, $end, null, (int) $senior->id));
        $add(fn () => self::interviews($start, $end, null, (int) $senior->id));
        if (!empty($senior->birthdate)) {
            $birthday = Carbon::parse($senior->birthdate);
            foreach (range($start->year, $end->year) as $year) {
                $day = Carbon::create($year, $birthday->month, min($birthday->day, Carbon::create($year, $birthday->month, 1)->daysInMonth));
                if ($day->between($start, $end)) {
                    $items->push(self::item($day, null, 'birthday', 'Iyong kaarawan', 'Maligayang kaarawan!', null, null));
                }
            }
        }

        return self::sorted($items);
    }

    // ------------------------------------------------------------ sources

    /** Seniors see "Seniors" / "Panglahatan" events of their barangay (or for all), and those they are registered to. */
    private static function events(Carbon $start, Carbon $end, ?int $barangayId, ?int $seniorId): Collection
    {
        return self::eventRows($start, $end, $barangayId, $seniorId)->map(fn ($row) => self::item($row->date, null, 'event', $row->title,
            \Illuminate\Support\Str::limit(strip_tags((string) $row->description), 120), self::audienceLabel($row->target_audience), null));
    }

    /** The events one senior can see (with their id), e.g. to answer "Dadalo ako". */
    public static function seniorEvents(object $senior, Carbon $start, Carbon $end): Collection
    {
        return rescue(fn () => self::eventRows($start, $end, !empty($senior->barangay_id) ? (int) $senior->barangay_id : -1, (int) $senior->id)
            ->reject(fn ($row) => !empty($row->archived))->sortBy('date')->values(), collect(), false);
    }

    private static function eventRows(Carbon $start, Carbon $end, ?int $barangayId, ?int $seniorId): Collection
    {
        if (!Schema::hasTable('events')) {
            return collect();
        }
        $hasLinks = Schema::hasTable('event_barangays');

        return DB::table('events')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->when(Schema::hasColumn('events', 'approval_status'), fn ($q) => $q->where(fn ($w) => $w->whereNull('approval_status')->orWhere('approval_status', 'approved')))
            ->when($seniorId, function ($q) use ($seniorId) {
                $q->where(function ($w) use ($seniorId) {
                    $w->whereIn('target_audience', ['Seniors', 'Panglahatan'])
                        ->orWhereExists(fn ($e) => $e->from('event_participants')->whereColumn('event_participants.event_id', 'events.id')->where('event_participants.senior_id', $seniorId));
                });
            })
            ->when($barangayId !== null && $hasLinks, function ($q) use ($barangayId) {
                $q->where(function ($w) use ($barangayId) {
                    $w->whereNotExists(fn ($e) => $e->from('event_barangays')->whereColumn('event_barangays.event_id', 'events.id'))
                        ->orWhereExists(fn ($e) => $e->from('event_barangays')->whereColumn('event_barangays.event_id', 'events.id')->where('event_barangays.barangay_id', $barangayId));
                });
            })
            ->get(array_merge(['id', 'title', 'date', 'description', 'target_audience'], Schema::hasColumn('events', 'archived') ? ['archived'] : []));
    }

    private static function announcements(Carbon $start, Carbon $end, ?int $barangayId, ?int $seniorId): Collection
    {
        if (!Schema::hasTable('announcements')) {
            return collect();
        }
        $rows = DB::table('announcements')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->where(fn ($q) => $q->whereNull('archived')->orWhere('archived', 0))
            ->when(Schema::hasColumn('announcements', 'approval_status'), fn ($q) => $q->where(fn ($w) => $w->whereNull('approval_status')->orWhere('approval_status', 'approved')))
            ->get();

        return $rows->filter(function ($row) use ($barangayId, $seniorId) {
            $audience = (string) $row->audience;
            $forSeniors = in_array($audience, ['Seniors', 'Panglahatan', 'Lahat ng Senior Citizens', 'All'], true) || str_starts_with($audience, 'Mga Senior ng Brgy.');
            if ($seniorId && !$forSeniors) {
                return false; // "Officers": admins only
            }
            if ($barangayId === null) {
                return true;
            }
            $ids = collect(json_decode((string) ($row->barangay_ids ?? ''), true) ?: [])->map(fn ($id) => (int) $id);
            if (!empty($row->barangay_id)) {
                $ids->push((int) $row->barangay_id);
            }

            return $ids->isEmpty() || $ids->contains($barangayId);
        })->map(fn ($row) => self::item($row->date, $row->time ?? null, 'announcement', $row->title,
            trim(($row->place ? $row->place . ' · ' : '') . \Illuminate\Support\Str::limit(strip_tags((string) $row->purpose), 100)), self::audienceLabel($row->audience), null))->values();
    }

    private static function allowanceReleases(Carbon $start, Carbon $end, ?int $barangayId): Collection
    {
        if (!Schema::hasTable('allowance_releases')) {
            return collect();
        }

        return DB::table('allowance_releases')
            ->whereBetween('date_released', [$start->toDateString(), $end->toDateString()])
            ->when(Schema::hasColumn('allowance_releases', 'approval_status'), fn ($q) => $q->where(fn ($w) => $w->whereNull('approval_status')->orWhere('approval_status', '!=', 'rejected')))
            // Incentive payouts have their own entry with the time and place.
            ->when(Schema::hasColumn('allowance_releases', 'release_type'), fn ($q) => $q->where(fn ($w) => $w->whereNull('release_type')->orWhere('release_type', '!=', IncentivePayouts::TYPE)))
            ->when($barangayId !== null, fn ($q) => $q->where(fn ($w) => $w->whereNull('barangay_id')->orWhere('barangay_id', $barangayId))
                // Only payouts with seniors of this Barangay on the list.
                ->when(Schema::hasTable('allowances'), fn ($q) => $q->whereExists(fn ($exists) => $exists->from('allowances')
                    ->join('seniors', 'allowances.senior_id', '=', 'seniors.id')
                    ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id')
                    ->where('seniors.barangay_id', $barangayId))))
            ->get(['title', 'date_released', 'release_type'])
            ->map(fn ($row) => self::item($row->date_released, null, 'release', $row->title, 'Allowance / pension release', 'Officers', null));
    }

    private static function ownAllowances(Carbon $start, Carbon $end, int $seniorId): Collection
    {
        if (!Schema::hasTable('allowances')) {
            return collect();
        }

        // The release name (e.g. "Christmas Financial Aid 2026") reads better than the general type ("Allowance").
        $hasReleaseTitle = Schema::hasColumn('allowance_releases', 'title');

        return DB::table('allowances')->where('allowances.senior_id', $seniorId)
            ->when(Schema::hasColumn('allowance_releases', 'release_type'), fn ($q) => $q->whereNotExists(fn ($exists) => $exists->selectRaw('1')->from('allowance_releases')
                ->whereColumn('allowance_releases.id', 'allowances.allowance_release_id')->where('allowance_releases.release_type', IncentivePayouts::TYPE)))
            ->whereBetween('allowances.date_released', [$start->toDateString(), $end->toDateString()])
            ->when($hasReleaseTitle, fn ($q) => $q->leftJoin('allowance_releases as release_row', 'release_row.id', '=', 'allowances.allowance_release_id'))
            ->get(array_merge(['allowances.date_released', 'allowances.assistance_type', 'allowances.amount', 'allowances.status'], $hasReleaseTitle ? ['release_row.title as release_title'] : []))
            ->map(fn ($row) => self::item($row->date_released, null, 'release',
                'Release: ' . (trim((string) ($row->release_title ?? '')) ?: (trim((string) $row->assistance_type) ?: 'Ayuda')),
                '₱' . number_format((float) $row->amount, 2) . ' · ' . ($row->status === 'Claimed' ? 'Natanggap na' : 'Hindi pa nakukuha'), null, null));
    }

    private static function pensionPayouts(Carbon $start, Carbon $end): Collection
    {
        if (!Schema::hasColumn('social_pension_roster_imports', 'payout_date')) {
            return collect();
        }

        return DB::table('social_pension_roster_imports')
            ->whereNotNull('payout_date')
            ->whereBetween('payout_date', [$start->toDateString(), $end->toDateString()])
            ->get(['release_title', 'payout_date', 'payout_time', 'payout_venue', 'payout_status'])
            ->map(fn ($row) => self::item($row->payout_date, $row->payout_time, 'release', 'Pension payout: ' . ($row->release_title ?: 'DSWD Social Pension'),
                trim(($row->payout_venue ?? '') . ($row->payout_status && $row->payout_status !== 'agreed' ? ' · ' . ucfirst($row->payout_status) : '')), 'Officers', null));
    }

    /** Admins: every payout batch (a barangay its own); a senior: the batch their incentive is in. */
    private static function incentivePayouts(Carbon $start, Carbon $end, ?int $barangayId, ?int $seniorId): Collection
    {
        if (!Schema::hasTable('incentive_payout_batches')) {
            return collect();
        }
        $query = DB::table('incentive_payout_batches')->whereBetween('payout_date', [$start->toDateString(), $end->toDateString()]);
        if ($seniorId) {
            $query->whereIn('id', DB::table('service_applications')->where('senior_id', $seniorId)->whereNotNull('payout_batch_id')->pluck('payout_batch_id'));
        } elseif ($barangayId !== null) {
            $query->where(fn ($w) => $w->whereNull('barangay_id')->orWhere('barangay_id', $barangayId));
        }

        return $query->get(['title', 'payout_date', 'payout_time', 'venue'])
            ->map(fn ($row) => self::item($row->payout_date, $row->payout_time, 'release', 'Payout: ' . $row->title, (string) $row->venue, $seniorId ? null : 'Officers', null));
    }

    private static function interviews(Carbon $start, Carbon $end, ?int $barangayId, ?int $seniorId): Collection
    {
        if (!Schema::hasColumn('seniors', 'interview_at')) {
            return collect();
        }

        return DB::table('seniors')
            ->whereNotNull('interview_at')
            ->whereBetween('interview_at', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->when($seniorId, fn ($q) => $q->where('id', $seniorId))
            ->when(!$seniorId, fn ($q) => $q->whereIn('status', ['For Interview', 'Pending', 'Interview']))
            ->when($barangayId !== null, fn ($q) => $q->where('barangay_id', $barangayId))
            ->get(['first_name', 'last_name', 'interview_at'])
            ->map(function ($row) use ($seniorId) {
                $at = Carbon::parse($row->interview_at);

                return self::item($at, $at->format('g:i A'), 'interview', $seniorId ? 'Iyong interview sa Barangay' : "Interview: {$row->last_name}, {$row->first_name}",
                    $seniorId ? 'Dalhin ang valid ID at mga dokumento.' : 'Registration interview', $seniorId ? null : 'Officers', null);
            });
    }

    private static function broadcasts(Carbon $start, Carbon $end, ?int $barangayId): Collection
    {
        if (!Schema::hasTable('federation_broadcasts')) {
            return collect();
        }

        return DB::table('federation_broadcasts')
            ->whereNotNull('event_date')
            ->whereBetween('event_date', [$start->toDateString(), $end->toDateString()])
            ->when($barangayId !== null && Schema::hasTable('federation_broadcast_recipients'), fn ($q) => $q->where(function ($w) use ($barangayId) {
                $w->where('recipient_scope', 'all')
                    ->orWhereExists(fn ($e) => $e->from('federation_broadcast_recipients')->whereColumn('federation_broadcast_recipients.broadcast_id', 'federation_broadcasts.id')->where('federation_broadcast_recipients.barangay_id', $barangayId));
            }))
            ->get(['title', 'event_date', 'event_time', 'venue', 'purpose'])
            ->map(fn ($row) => self::item($row->event_date, $row->event_time ? Carbon::parse($row->event_time)->format('g:i A') : null, 'meeting', $row->title,
                trim(ucfirst((string) $row->purpose) . ($row->venue ? ' · ' . $row->venue : '')), 'Officers', null));
    }

    /** Birthdays of active seniors in the range, one entry per day with the names. */
    private static function birthdays(Carbon $start, Carbon $end, ?int $barangayId): Collection
    {
        if (!Schema::hasTable('seniors')) {
            return collect();
        }
        $months = collect(\Carbon\CarbonPeriod::create($start->copy()->startOfMonth(), '1 month', $end))->map->month->unique()->values()->all();
        $seniors = DB::table('seniors')
            ->where('active', 1)
            ->where(fn ($q) => $q->whereNull('is_deceased')->orWhere('is_deceased', 0))
            ->whereNotNull('birthdate')
            ->when($barangayId !== null, fn ($q) => $q->where('barangay_id', $barangayId))
            ->get(['first_name', 'last_name', 'birthdate'])
            ->filter(fn ($row) => in_array(Carbon::parse($row->birthdate)->month, $months, true));

        $byDay = [];
        foreach ($seniors as $row) {
            $birth = Carbon::parse($row->birthdate);
            foreach (range($start->year, $end->year) as $year) {
                $day = Carbon::create($year, $birth->month, min($birth->day, Carbon::create($year, $birth->month, 1)->daysInMonth));
                if ($day->between($start, $end)) {
                    $byDay[$day->toDateString()][] = trim("{$row->first_name} {$row->last_name}") . ' (' . ($year - $birth->year) . ')';
                }
            }
        }

        return collect($byDay)->map(fn ($names, $date) => self::item($date, null, 'birthday',
            count($names) === 1 ? 'Birthday: ' . $names[0] : count($names) . ' birthdays', implode(', ', array_slice($names, 0, 8)) . (count($names) > 8 ? '…' : ''), 'Officers', null))->values();
    }

    // ------------------------------------------------------------ helpers

    private static function item($date, ?string $time, string $type, string $title, ?string $detail, ?string $audience, ?string $url): array
    {
        return [
            'date' => Carbon::parse($date)->toDateString(),
            'time' => $time ? (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $time) ? Carbon::parse($time)->format('g:i A') : $time) : null,
            'type' => $type,
            'title' => $title,
            'detail' => $detail ?: null,
            'audience' => $audience,
            'url' => $url,
        ];
    }

    private static function audienceLabel(?string $audience): string
    {
        return match (true) {
            $audience === 'Officers' => 'Officers only',
            $audience === 'Seniors' => 'Seniors',
            $audience === null, $audience === '', $audience === 'Panglahatan', $audience === 'All' => 'Everyone',
            default => (string) $audience,
        };
    }

    private static function sorted(Collection $items): Collection
    {
        return $items->sortBy(fn ($item) => $item['date'] . ' ' . ($item['time'] ? Carbon::parse($item['time'])->format('H:i') : '00:00'))->values();
    }

    /** The month shown: ?cal=YYYY-MM, else this month. */
    public static function month(?string $value): Carbon
    {
        return preg_match('/^\d{4}-\d{2}$/', (string) $value)
            ? Carbon::createFromFormat('Y-m-d', $value . '-01')->startOfDay()
            : today()->startOfMonth();
    }
}
