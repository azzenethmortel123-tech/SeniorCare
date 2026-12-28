<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Dadalo ako / Hindi makakadalo" for events and payouts. The senior answers on Home or Announcements;
 * the Barangay sees the count on the attendance page and on Payout Day. A day before, those who said
 * they are going get a reminder in the portal (no SMS, so it costs nothing).
 *
 * An answer is for one date (for_date): when the event or payout moves, the senior is asked again.
 */
class SeniorRsvp
{
    public const EVENT = 'event';
    public const PAYOUT = 'payout';
    public const GOING = 'going';
    public const NOT_GOING = 'not_going';
    public const ANSWERS = [self::GOING, self::NOT_GOING];
    /** How far ahead events are listed for an answer. */
    public const EVENT_DAYS_AHEAD = 60;

    public static function ready(): bool
    {
        return Schema::hasTable('senior_rsvps');
    }

    // ---------------------------------------------------------------- what the senior may answer

    /** Upcoming events this senior can see, oldest first. */
    public static function upcomingEvents(object $senior): Collection
    {
        return CalendarFeed::seniorEvents($senior, today(), today()->addDays(self::EVENT_DAYS_AHEAD));
    }

    /** allowance id => payout date (Y-m-d) for this senior's payouts still to come (today counts). */
    public static function payoutDates(int $seniorId): array
    {
        $dates = [];
        foreach (SeniorPensionHistory::for($seniorId) as $entry) {
            $date = match ($entry['state']) {
                SeniorPensionHistory::UPCOMING => $entry['payout_date'],
                SeniorPensionHistory::FOLLOW_UP => $entry['follow_up']['date'] ?? null,
                default => null,
            };
            if ($date && Carbon::parse($date)->gte(today())) {
                $dates[$entry['id']] = Carbon::parse($date)->toDateString();
            }
        }

        return $dates;
    }

    /** The date an answer is for, or null when this senior cannot answer it (not theirs, past, claimed). */
    public static function answerableDate(object $senior, string $kind, int $refId): ?string
    {
        if ($kind === self::PAYOUT) {
            return self::payoutDates((int) $senior->id)[$refId] ?? null;
        }
        $event = self::upcomingEvents($senior)->firstWhere('id', $refId);

        return $event ? Carbon::parse($event->date)->toDateString() : null;
    }

    // ---------------------------------------------------------------- answers

    public static function answer(int $seniorId, string $kind, int $refId, string $answer, string $forDate): void
    {
        $existing = DB::table('senior_rsvps')->where(['senior_id' => $seniorId, 'kind' => $kind, 'ref_id' => $refId])->first();
        $values = ['answer' => $answer, 'for_date' => $forDate, 'updated_at' => now()];
        // A new date (or a change to "going") may get its reminder again.
        if (!$existing || $existing->for_date !== $forDate || $answer !== $existing->answer) {
            $values['reminded_at'] = null;
        }
        if ($existing) {
            DB::table('senior_rsvps')->where('id', $existing->id)->update($values);
        } else {
            DB::table('senior_rsvps')->insert($values + ['senior_id' => $seniorId, 'kind' => $kind, 'ref_id' => $refId, 'created_at' => now()]);
        }
    }

    /** "kind:ref" => answer for this senior, only answers for the date given in $dates ("kind:ref" => Y-m-d). */
    public static function answersFor(int $seniorId, array $dates): array
    {
        if (!self::ready() || $dates === []) {
            return [];
        }
        $out = [];
        foreach (DB::table('senior_rsvps')->where('senior_id', $seniorId)->get() as $row) {
            $key = $row->kind . ':' . $row->ref_id;
            if (isset($dates[$key]) && substr((string) $row->for_date, 0, 10) === $dates[$key]) {
                $out[$key] = $row->answer;
            }
        }

        return $out;
    }

    /** senior id => answer for one event on its date. */
    public static function forEvent(int $eventId, ?string $date): Collection
    {
        if (!self::ready()) {
            return collect();
        }

        return DB::table('senior_rsvps')->where('kind', self::EVENT)->where('ref_id', $eventId)
            ->when($date, fn ($q) => $q->whereDate('for_date', substr($date, 0, 10)))
            ->pluck('answer', 'senior_id');
    }

    /** allowance id => latest answer. */
    public static function forAllowances(iterable $allowanceIds): Collection
    {
        $ids = collect($allowanceIds)->map(fn ($id) => (int) $id)->filter()->values();
        if (!self::ready() || $ids->isEmpty()) {
            return collect();
        }

        return DB::table('senior_rsvps')->where('kind', self::PAYOUT)->whereIn('ref_id', $ids)->pluck('answer', 'ref_id');
    }

    public static function counts(Collection $answers): array
    {
        return ['going' => $answers->filter(fn ($a) => $a === self::GOING)->count(), 'not_going' => $answers->filter(fn ($a) => $a === self::NOT_GOING)->count()];
    }

    // ---------------------------------------------------------------- reminders

    /** What this senior said they will go to today (for the Home banner). */
    public static function today(object $senior): Collection
    {
        if (!self::ready()) {
            return collect();
        }
        $rows = DB::table('senior_rsvps')->where('senior_id', $senior->id)->where('answer', self::GOING)->whereDate('for_date', today()->toDateString())->get();

        return $rows->map(fn ($row) => self::describe($row))->filter()->values();
    }

    /** A day before: "Bukas na ..." in the portal for those who said they are going. */
    public static function remindDue(): int
    {
        if (!self::ready()) {
            return 0;
        }
        $rows = DB::table('senior_rsvps')->where('answer', self::GOING)->whereNull('reminded_at')
            ->whereDate('for_date', today()->addDay()->toDateString())->get();
        $sent = 0;
        foreach ($rows as $row) {
            // Marked first so a second run on the same day cannot send it twice.
            if (!DB::table('senior_rsvps')->where('id', $row->id)->whereNull('reminded_at')->update(['reminded_at' => now()])) {
                continue;
            }
            $item = self::describe($row);
            if (!$item) {
                continue; // cancelled, claimed or moved
            }
            $message = $row->kind === self::PAYOUT
                ? "Bukas na ang pagkuha ng {$item['title']}" . ($item['where'] ? " sa {$item['where']}" : '') . '. Dalhin ang iyong OSCA ID. Kung hindi ka makakapunta, magpadala ng kinatawan na may authorization letter.'
                : "Bukas na ang {$item['title']}" . ($item['where'] ? " sa {$item['where']}" : '') . '. Salamat sa pagsabing dadalo ka.';
            Notification::notifySenior((int) $row->senior_id, 'reminder', 'Paalala: bukas na', $message, $item['link'], false);
            $sent++;
        }

        return $sent;
    }

    /** Title, place and link of an answer that still stands, or null when it no longer applies. */
    private static function describe(object $row): ?array
    {
        if ($row->kind === self::EVENT) {
            $event = Schema::hasTable('events') ? DB::table('events')->where('id', $row->ref_id)->first() : null;
            if (!$event || !empty($event->archived) || substr((string) $event->date, 0, 10) !== substr((string) $row->for_date, 0, 10)) {
                return null;
            }

            return ['kind' => self::EVENT, 'title' => $event->title, 'where' => null, 'link' => route('senior.announcements') . '#events'];
        }
        $senior = (object) ['id' => $row->senior_id];
        $entry = SeniorPensionHistory::for((int) $row->senior_id)->firstWhere('id', (int) $row->ref_id);
        if (!$entry || !in_array($entry['state'], [SeniorPensionHistory::UPCOMING, SeniorPensionHistory::FOLLOW_UP], true)) {
            return null;
        }
        $date = $entry['state'] === SeniorPensionHistory::FOLLOW_UP ? ($entry['follow_up']['date'] ?? null) : $entry['payout_date'];
        if (!$date || Carbon::parse($date)->toDateString() !== substr((string) $row->for_date, 0, 10)) {
            return null;
        }
        $where = $entry['state'] === SeniorPensionHistory::FOLLOW_UP ? ($entry['follow_up']['venue'] ?? null) : ($entry['venue'] ?? null);

        return ['kind' => self::PAYOUT, 'title' => $entry['title'], 'where' => $where ?: null, 'link' => route('senior.dashboard') . '#payouts'];
    }
}
