<?php

namespace App\Services;

use App\Http\Controllers\FederationPresidentController;
use App\Models\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * On the day of a scheduled Federation broadcast (meeting, event, payout, deadline), every
 * Barangay that received it gets a reminder notification. Runs from the daily scheduler and,
 * because the office PC may not run cron, also once a day on the first admin page load.
 */
class FederationBroadcastReminders
{
    /** Sends today's reminders at most once per day per server. */
    public function sendDueOncePerDay(): void
    {
        if (!Cache::add('federation-broadcast-reminders:' . today()->toDateString(), true, now()->endOfDay())) {
            return;
        }

        rescue(fn () => $this->sendDue());
    }

    /** @return int number of broadcasts reminded */
    public function sendDue(): int
    {
        if (!Schema::hasTable('federation_broadcasts') || !Schema::hasColumn('federation_broadcasts', 'reminder_sent_at')) {
            return 0;
        }

        $broadcasts = DB::table('federation_broadcasts')
            ->whereDate('event_date', today())
            ->whereNull('reminder_sent_at')
            ->get();

        foreach ($broadcasts as $broadcast) {
            DB::transaction(function () use ($broadcast) {
                $claimed = DB::table('federation_broadcasts')
                    ->where('id', $broadcast->id)
                    ->whereNull('reminder_sent_at')
                    ->update(['reminder_sent_at' => now()]);
                if (!$claimed) {
                    return; // another request already sent it
                }

                $details = collect([
                    'Today' . ($broadcast->event_time ? ', ' . Carbon::parse($broadcast->event_time)->format('g:i A') : ''),
                    $broadcast->venue ? 'Venue: ' . $broadcast->venue : null,
                ])->filter()->implode(' · ');
                $purpose = FederationPresidentController::BROADCAST_PURPOSES[$broadcast->purpose] ?? 'Broadcast';

                DB::table('federation_broadcast_recipients')
                    ->where('broadcast_id', $broadcast->id)
                    ->pluck('barangay_id')
                    ->each(fn ($barangayId) => Notification::notifyBarangayAdmins(
                        (int) $barangayId,
                        'federation_broadcast_reminder',
                        'Reminder: ' . $broadcast->title,
                        $purpose . ' · ' . $details,
                        route('barangay.broadcasts')
                    ));
            });
        }

        return $broadcasts->count();
    }
}
