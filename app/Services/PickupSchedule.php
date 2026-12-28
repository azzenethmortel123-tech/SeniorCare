<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pickup schedule: when a service application becomes Ready for Pickup it gets a day and a half-day
 * (morning or afternoon), so the seniors do not all come at once. Each office takes at most
 * perSlot() seniors per half-day (set on the Pickup Schedule page); the first free half-day from
 * the next working day (Monday to Friday) is given. The office can move it; the senior is told.
 * The senior may still come on another office day: the schedule is to spread the crowd, not a cut-off.
 * Incentives are left out: their payout day has its own schedule.
 */
class PickupSchedule
{
    public const SLOTS = [
        'AM' => ['Morning, 8:00 AM to 12:00 NN', 'umaga, 8:00 hanggang 12:00 ng tanghali'],
        'PM' => ['Afternoon, 1:00 to 5:00 PM', 'hapon, 1:00 hanggang 5:00'],
    ];

    public const DEFAULT_PER_SLOT = 20;

    /** How far ahead a free half-day is looked for. */
    private const LOOK_AHEAD_DAYS = 90;

    public static function ready(): bool
    {
        return Schema::hasTable('service_applications') && Schema::hasColumn('service_applications', 'pickup_date');
    }

    /** Seniors one office takes per half-day. */
    public static function perSlot(string $office): int
    {
        $map = json_decode((string) SystemSettingsService::get('pickup.per_slot', '{}'), true) ?: [];
        $value = (int) ($map[self::officeKey($office)] ?? 0);

        return $value > 0 ? $value : self::DEFAULT_PER_SLOT;
    }

    public static function setPerSlot(string $office, int $count): void
    {
        $map = json_decode((string) SystemSettingsService::get('pickup.per_slot', '{}'), true) ?: [];
        $map[self::officeKey($office)] = max(1, min(500, $count));
        SystemSettingsService::set('pickup.per_slot', json_encode($map));
    }

    /** Gives the application the first free half-day of its office and returns it, or null when not scheduled. */
    public static function assign(int $applicationId): ?array
    {
        if (!self::ready()) {
            return null;
        }
        $application = DB::table('service_applications')->where('id', $applicationId)->first();
        if (!$application || $application->step_status !== 'Ready for Pickup' || SeniorIncentives::isIncentive($application->service_slug)) {
            return null;
        }
        if ($application->pickup_date) {
            return ['date' => Carbon::parse($application->pickup_date), 'slot' => $application->pickup_slot ?: 'AM'];
        }

        $office = ApplicationRouting::office($application->service_slug);
        $limit = self::perSlot($office);
        $day = self::nextWorkingDay(today());
        $taken = self::taken($office, $day);
        for ($i = 0; $i < self::LOOK_AHEAD_DAYS; $i++, $day = self::nextWorkingDay($day)) {
            foreach (array_keys(self::SLOTS) as $slot) {
                if (($taken[$day->toDateString() . '|' . $slot] ?? 0) < $limit) {
                    return self::set($applicationId, $day, $slot);
                }
            }
        }

        return self::set($applicationId, $day, 'AM'); // every half-day is full: the next day after all of them
    }

    /** Sets (or moves) the schedule. */
    public static function set(int $applicationId, Carbon $date, string $slot): array
    {
        $slot = array_key_exists($slot, self::SLOTS) ? $slot : 'AM';
        DB::table('service_applications')->where('id', $applicationId)
            ->update(['pickup_date' => $date->toDateString(), 'pickup_slot' => $slot]);

        return ['date' => $date->copy()->startOfDay(), 'slot' => $slot];
    }

    public static function isWorkingDay(Carbon $date): bool
    {
        return !$date->isWeekend();
    }

    /** "Lunes, Enero 4, 2027, umaga (8:00 hanggang 12:00 ng tanghali)" */
    public static function tagalog(object $application): ?string
    {
        if (empty($application->pickup_date)) {
            return null;
        }
        $date = Carbon::parse($application->pickup_date)->locale('tl')->translatedFormat('l, F j, Y');

        return ucfirst($date) . ', ' . (self::SLOTS[$application->pickup_slot ?? 'AM'][1] ?? self::SLOTS['AM'][1]);
    }

    /** "Mon, Jan 4, 2027 · Morning, 8:00 AM to 12:00 NN" */
    public static function english(object $application): ?string
    {
        if (empty($application->pickup_date)) {
            return null;
        }

        return Carbon::parse($application->pickup_date)->format('D, M j, Y') . ' · ' . (self::SLOTS[$application->pickup_slot ?? 'AM'][0] ?? self::SLOTS['AM'][0]);
    }

    /** For senior pages: Tagalog or English, following the portal language. */
    public static function forSenior(object $application): ?string
    {
        if (empty($application->pickup_date)) {
            return null;
        }
        if (app()->getLocale() === 'tl') {
            return self::tagalog($application);
        }

        return Carbon::parse($application->pickup_date)->format('l, F j, Y') . ', ' . lcfirst(self::SLOTS[$application->pickup_slot ?? 'AM'][0] ?? self::SLOTS['AM'][0]);
    }

    /** The sentence added to the senior's "ready for pickup" notice and SMS. */
    public static function sentence(object $application): ?string
    {
        $when = self::tagalog($application);

        return $when ? "Iskedyul ng pagkuha: {$when}. Kung hindi makakapunta, pwede sa ibang araw na bukas ang opisina." : null;
    }

    /**
     * Ready applications with a schedule from $from on (and those whose day already passed), per day and half-day.
     * $scope limits the query (e.g. OSCA-office services only).
     *
     * @return array{days: Collection, missed: Collection}
     */
    public static function board(?callable $scope = null, ?Carbon $from = null): array
    {
        if (!self::ready()) {
            return ['days' => collect(), 'missed' => collect()];
        }
        $from = ($from ?? today())->copy()->startOfDay();
        $query = SeniorIncentives::excludeFrom(DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->where('service_applications.step_status', 'Ready for Pickup')
            ->whereNotNull('service_applications.pickup_date'), 'service_applications.service_slug');
        if ($scope) {
            $scope($query);
        }
        $rows = $query->orderBy('service_applications.pickup_date')->orderBy('service_applications.pickup_slot')
            ->orderBy('seniors.last_name')
            ->get(['service_applications.id', 'service_applications.service_slug', 'service_applications.service_name',
                'service_applications.applied_at', 'service_applications.created_at', 'service_applications.pickup_date',
                'service_applications.pickup_slot', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay_name'])
            ->each(fn ($row) => $row->office = ApplicationRouting::office($row->service_slug));

        $missed = $rows->filter(fn ($row) => Carbon::parse($row->pickup_date)->lt($from))->values();
        $days = $rows->filter(fn ($row) => Carbon::parse($row->pickup_date)->gte($from))
            ->groupBy(fn ($row) => Carbon::parse($row->pickup_date)->toDateString())
            ->map(fn ($items) => collect(array_keys(self::SLOTS))->mapWithKeys(
                fn ($slot) => [$slot => $items->where('pickup_slot', $slot)->values()]
            ));

        return ['days' => $days, 'missed' => $missed];
    }

    /** Offices of the services that can be ready for pickup (from Services Offered), for the per-half-day settings. */
    public static function offices(?callable $filter = null): array
    {
        return collect(ServiceCatalog::all(true))
            ->filter(fn ($service, $slug) => !$filter || $filter((string) $slug))
            ->map(fn ($service) => trim((string) ($service['office'] ?? '')) ?: 'OSCA Office')
            ->unique()->sort()->values()->all();
    }

    private static function taken(string $office, Carbon $from): array
    {
        $key = self::officeKey($office);

        return SeniorIncentives::excludeFrom(DB::table('service_applications')
            ->where('step_status', 'Ready for Pickup')
            ->where('pickup_date', '>=', $from->toDateString()))
            ->get(['service_slug', 'pickup_date', 'pickup_slot'])
            ->filter(fn ($row) => self::officeKey(ApplicationRouting::office($row->service_slug)) === $key)
            ->countBy(fn ($row) => Carbon::parse($row->pickup_date)->toDateString() . '|' . ($row->pickup_slot ?: 'AM'))
            ->all();
    }

    private static function nextWorkingDay(Carbon $after): Carbon
    {
        $day = $after->copy()->startOfDay()->addDay();
        while (!self::isWorkingDay($day)) {
            $day->addDay();
        }

        return $day;
    }

    private static function officeKey(string $office): string
    {
        return strtolower(preg_replace('/\s+/', ' ', trim($office)));
    }
}
