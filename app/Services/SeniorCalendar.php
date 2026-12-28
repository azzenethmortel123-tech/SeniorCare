<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Aking Kalendaryo": every date that matters to one senior in one list: payouts (pension, aid,
 * incentives, follow-up days), events, pickup days of services, the last day to apply for an
 * open incentive, and their birthday. Also written as an .ics file for the phone's calendar.
 */
class SeniorCalendar
{
    public const KINDS = [
        'payout' => ['bi-cash-coin', 'Payout'],
        'event' => ['bi-calendar-event', 'Event'],
        'pickup' => ['bi-box-seam', 'Pickup'],
        'deadline' => ['bi-hourglass-split', 'Deadline'],
        'birthday' => ['bi-cake2', 'Birthday'],
    ];

    /**
     * Entries between two dates, by date: [{date, kind, title, time, where, link, answer}].
     * Payouts and pickups already done are left out (they are on "Mga Natanggap Ko").
     */
    public static function entries(object $senior, Carbon $from, Carbon $to): Collection
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $inRange = fn ($date) => $date && Carbon::parse($date)->between($from, $to);
        $items = collect();

        foreach (rescue(fn () => SeniorPensionHistory::for((int) $senior->id), collect(), false) as $entry) {
            if ($entry['state'] === SeniorPensionHistory::UPCOMING && $inRange($entry['payout_date'])) {
                $items->push(self::item($entry['payout_date'], 'payout', $entry['title'], $entry['payout_time'] ?? null, $entry['venue'] ?? null,
                    route('senior.dashboard') . '#payout-' . $entry['id'], 'payout:' . $entry['id']));
            } elseif ($entry['state'] === SeniorPensionHistory::FOLLOW_UP && $inRange($entry['follow_up']['date'] ?? null)) {
                $items->push(self::item($entry['follow_up']['date'], 'payout', $entry['title'] . ' · ' . __('follow-up day'),
                    $entry['follow_up']['time'] ?? null, $entry['follow_up']['venue'] ?? null, route('senior.dashboard') . '#payout-' . $entry['id'], 'payout:' . $entry['id']));
            }
        }

        foreach (CalendarFeed::seniorEvents($senior, $from, $to) as $event) {
            $items->push(self::item($event->date, 'event', $event->title, null, null, route('senior.announcements') . '#event-' . $event->id, 'event:' . $event->id));
        }

        if (Schema::hasTable('service_applications') && Schema::hasColumn('service_applications', 'pickup_date')) {
            $pickups = DB::table('service_applications')
                ->where('senior_id', $senior->id)
                ->whereNotNull('pickup_date')
                ->whereBetween('pickup_date', [$from->toDateString(), $to->toDateString()])
                ->whereNotIn('step_status', ['Claimed', 'Rejected'])
                ->get(['id', 'service_name', 'pickup_date', 'pickup_slot']);
            foreach ($pickups as $pickup) {
                $slot = PickupSchedule::SLOTS[$pickup->pickup_slot ?? 'AM'] ?? PickupSchedule::SLOTS['AM'];
                $items->push(self::item($pickup->pickup_date, 'pickup', __('Pick up: :service', ['service' => $pickup->service_name]),
                    app()->getLocale() === 'tl' ? $slot[1] : $slot[0], __('OSCA Office'), route('senior.services') . '#application-' . $pickup->id));
            }
        }

        if (($senior->status ?? 'Approved') === 'Approved') {
            foreach (rescue(fn () => SeniorIncentives::cardsFor($senior), [], false) as $card) {
                if (($card['state'] ?? null) === 'open' && $inRange($card['deadline'] ?? null)) {
                    $items->push(self::item($card['deadline'], 'deadline', __('Last day to apply: :program', ['program' => __($card['rules']['label'])]),
                        null, null, route('senior.incentives')));
                }
            }
        }

        if (!empty($senior->birthdate)) {
            $born = Carbon::parse($senior->birthdate);
            for ($year = $from->year; $year <= $to->year; $year++) {
                $day = Carbon::create($year, $born->month, min($born->day, Carbon::create($year, $born->month, 1)->daysInMonth));
                if ($day->between($from, $to)) {
                    $items->push(self::item($day, 'birthday', __('Your birthday (:age years old)', ['age' => $year - $born->year]), null, null, null));
                }
            }
        }

        // "Dadalo ako" answers next to payouts and events.
        $refs = $items->filter(fn ($item) => $item['ref'])->mapWithKeys(fn ($item) => [$item['ref'] => $item['date']])->all();
        $answers = $refs && SeniorRsvp::ready() ? SeniorRsvp::answersFor((int) $senior->id, $refs) : [];

        return $items
            ->map(fn ($item) => $item + ['answer' => $item['ref'] ? ($answers[$item['ref']] ?? null) : null])
            ->sortBy([['date', 'asc'], ['kind', 'asc']])
            ->values();
    }

    /** Month grid: weeks of 7 days (Sunday first), each day with its entries. */
    public static function month(Carbon $month, Collection $entries): array
    {
        $byDate = $entries->groupBy('date');
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY);
        $weeks = [];
        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $weeks[intdiv($start->diffInDays($day), 7)][] = [
                'date' => $day->copy(),
                'in_month' => $day->month === $month->month,
                'entries' => $byDate->get($day->toDateString(), collect()),
            ];
        }

        return $weeks;
    }

    /** iCalendar text of the entries (all-day items; time and place in the description). */
    public static function ics(Collection $entries, string $name): string
    {
        $escape = fn (?string $text) => str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\\;', '\\,', '\\n', '\\n'], (string) $text);
        $host = parse_url(config('app.url'), PHP_URL_HOST) ?: 'seniorcare';
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//OSCA SeniorCare//Kalendaryo//TL', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH', 'X-WR-CALNAME:' . $escape($name)];
        foreach ($entries as $index => $item) {
            $day = Carbon::parse($item['date']);
            $details = collect([$item['time'], $item['where']])->filter()->implode(' · ');
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:' . sha1($item['kind'] . '|' . $item['date'] . '|' . $item['title'] . '|' . $index) . '@' . $host;
            $lines[] = 'DTSTAMP:' . now()->utc()->format('Ymd\THis\Z');
            $lines[] = 'DTSTART;VALUE=DATE:' . $day->format('Ymd');
            $lines[] = 'DTEND;VALUE=DATE:' . $day->copy()->addDay()->format('Ymd');
            $lines[] = 'SUMMARY:' . $escape($item['title']);
            if ($details !== '') {
                $lines[] = 'DESCRIPTION:' . $escape($details);
            }
            if ($item['where']) {
                $lines[] = 'LOCATION:' . $escape($item['where']);
            }
            // A reminder the day before at 6 PM (18 hours before the all-day item starts).
            if ($item['kind'] !== 'birthday') {
                $lines = array_merge($lines, ['BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:' . $escape($item['title']), 'TRIGGER:-PT6H', 'END:VALARM']);
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        // Lines longer than 75 octets are folded, as the format asks.
        return implode("\r\n", array_map(function ($line) {
            $out = '';
            while (strlen($line) > 75) {
                $cut = 75;
                while ($cut > 0 && (ord($line[$cut]) & 0xC0) === 0x80) {
                    $cut--;
                }
                $out .= substr($line, 0, $cut) . "\r\n ";
                $line = substr($line, $cut);
            }

            return $out . $line;
        }, $lines)) . "\r\n";
    }

    private static function item($date, string $kind, string $title, ?string $time, ?string $where, ?string $link, ?string $ref = null): array
    {
        return [
            'date' => Carbon::parse($date)->toDateString(),
            'kind' => $kind,
            'title' => $title,
            'time' => $time ? (preg_match('/^\d{1,2}:\d{2}(:\d{2})?$/', $time) ? Carbon::parse($time)->format('g:i A') : $time) : null,
            'where' => $where,
            'link' => $link,
            'ref' => $ref,
        ];
    }
}
