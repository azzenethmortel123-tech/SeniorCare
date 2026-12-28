<?php

namespace App\Services;

use App\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * A service application that is Ready for Pickup but still not claimed: the senior is reminded by SMS
 * and in the portal, 3 days and then 10 days after it became ready (twice at most). Seniors without an
 * online account get the SMS too. Incentives are left out: their payout has its own schedule and notices.
 * Runs once a day (DailyAutomation).
 */
class PickupReminders
{
    /** Days after "Ready for Pickup" for the 1st and the 2nd reminder. */
    public const DAYS = [3, 10];

    public static function ready(): bool
    {
        return Schema::hasTable('service_applications') && Schema::hasColumn('service_applications', 'pickup_reminders');
    }

    /** Applications waiting to be claimed, with ready_at and days_waiting, oldest first. Optional barangay filter. */
    public static function waiting(?int $barangayId = null): Collection
    {
        if (!self::ready()) {
            return collect();
        }

        $rows = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->where('service_applications.step_status', 'Ready for Pickup')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->get(array_values(array_filter([
                'service_applications.id', 'service_applications.senior_id', 'service_applications.service_slug',
                'service_applications.service_name', 'service_applications.applied_at', 'service_applications.created_at',
                'service_applications.updated_at', 'service_applications.pickup_reminders', 'service_applications.pickup_reminded_at',
                'seniors.first_name', 'seniors.last_name',
                Schema::hasColumn('seniors', 'phone') ? 'seniors.phone' : null,
            ])))
            ->reject(fn ($row) => SeniorIncentives::isIncentive($row->service_slug));
        if ($rows->isEmpty()) {
            return collect();
        }

        // When each one became ready: its latest "Ready for Pickup" step.
        $readyAt = DB::table('service_application_status_logs')
            ->whereIn('application_id', $rows->pluck('id'))
            ->where('to_step_status', 'Ready for Pickup')
            ->groupBy('application_id')
            ->selectRaw('application_id, max(created_at) as ready_at')
            ->pluck('ready_at', 'application_id');

        return $rows->map(function ($row) use ($readyAt) {
            $row->ready_at = Carbon::parse($readyAt[$row->id] ?? $row->updated_at ?? $row->created_at);
            $row->days_waiting = (int) $row->ready_at->copy()->startOfDay()->diffInDays(today());

            return $row;
        })->sortBy('ready_at')->values();
    }

    /** Sends the reminders that are due today. Returns how many seniors were reminded. */
    public static function sendDue(): int
    {
        $due = self::waiting()->filter(function ($row) {
            $count = (int) $row->pickup_reminders;

            return $count < count(self::DAYS) && $row->days_waiting >= self::DAYS[$count]
                // Never two reminders on the same day, even after a long pause of the daily run.
                && (empty($row->pickup_reminded_at) || !Carbon::parse($row->pickup_reminded_at)->isToday());
        });

        foreach ($due as $row) {
            $service = SeniorIncentives::service($row->service_slug) ?? ServiceCatalog::find($row->service_slug) ?? [];
            $office = $service['office'] ?? 'OSCA Office';
            $tracking = ApplicationTracking::number($row);

            Notification::notifySenior((int) $row->senior_id, 'status_update', 'Handa nang kunin',
                "Handa nang kunin ang \"{$row->service_name}\" ({$tracking}) mula {$row->ready_at->locale('tl')->translatedFormat('F j')}. Pumunta sa {$office} dala ang iyong OSCA ID.",
                route('senior.services'), email: false);
            // keep() reads the senior id, so pass the senior, not the application.
            $senior = (object) ['id' => (int) $row->senior_id, 'first_name' => $row->first_name, 'phone' => $row->phone ?? null];
            SmsService::toSeniors(SeniorNoticeSettings::keep(collect([$senior]), 'sms'), 'pickup_reminder', [
                'service' => $row->service_name, 'tracking' => $tracking, 'office' => $office,
            ]);

            DB::table('service_applications')->where('id', $row->id)->update([
                'pickup_reminders' => (int) $row->pickup_reminders + 1,
                'pickup_reminded_at' => now(),
            ]);
        }

        return $due->count();
    }
}
