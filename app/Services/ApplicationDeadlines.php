<?php

namespace App\Services;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Processing time of a service (set by the Head in Add / Edit service, in hours or days).
 * Each application is due that long after it was filed; the clock stops once it is ready for
 * pickup, scheduled, claimed or rejected. Overdue applications are told once to whoever handles
 * them, and lists show the most urgent first.
 */
class ApplicationDeadlines
{
    /** The office's part is done at these steps. */
    public const DONE = ['Ready for Pickup', 'Scheduled', 'Claimed', 'Rejected'];

    /** "Due soon" when less than this many hours are left. */
    public const SOON_HOURS = 24;

    public static function ready(): bool
    {
        try {
            return Schema::hasColumn('service_applications', 'due_at') && Schema::hasColumn('osca_services', 'processing_hours');
        } catch (Throwable) {
            return false;
        }
    }

    /** Processing time of a service in hours, or null when none is set. */
    public static function hoursFor(?string $slug): ?int
    {
        if (!$slug || !self::ready()) {
            return null;
        }
        $hours = ServiceCatalog::find($slug)['processing_hours'] ?? null;
        if ($hours === null && ($program = SeniorIncentives::programOf($slug))) {
            $hours = DB::table('osca_services')->where('program_key', $program)->value('processing_hours');
        }

        return $hours ? (int) $hours : null;
    }

    public static function dueFor($filedAt, ?string $slug): ?Carbon
    {
        $hours = self::hoursFor($slug);

        return $hours ? Carbon::parse($filedAt ?? now())->addHours($hours) : null;
    }

    /** Called right after an application is filed. */
    public static function stamp(int $applicationId): void
    {
        if (!self::ready()) {
            return;
        }
        $application = DB::table('service_applications')->find($applicationId);
        if ($application) {
            DB::table('service_applications')->where('id', $applicationId)
                ->update(['due_at' => self::dueFor($application->applied_at ?? $application->created_at, $application->service_slug)]);
        }
    }

    /** After the Head changes a processing time: every open application follows the new time. */
    public static function refreshOpen(): int
    {
        if (!self::ready()) {
            return 0;
        }
        $changed = 0;
        $open = DB::table('service_applications')
            ->where(fn ($q) => $q->whereNull('step_status')->orWhereNotIn('step_status', self::DONE))
            ->get(['id', 'service_slug', 'applied_at', 'created_at', 'due_at']);
        foreach ($open as $application) {
            $due = self::dueFor($application->applied_at ?? $application->created_at, $application->service_slug);
            $old = $application->due_at ? Carbon::parse($application->due_at) : null;
            if ($old?->equalTo($due) || ($old === null && $due === null)) {
                continue;
            }
            $update = ['due_at' => $due];
            // A new later deadline may be missed again: tell the office again then.
            if (!$due || $due->isFuture()) {
                $update['overdue_notified_at'] = null;
            }
            DB::table('service_applications')->where('id', $application->id)->update($update);
            $changed++;
        }

        return $changed;
    }

    public static function isOpen(object $application): bool
    {
        return !in_array($application->step_status ?? null, self::DONE, true);
    }

    /**
     * What the lists show: null when there is no deadline or the office is done.
     * ['due' => Carbon, 'tone' => overdue|soon|ok, 'text' => "Overdue by 2 days" / "Due in 5 hours"]
     */
    public static function state(object $application): ?array
    {
        if (empty($application->due_at) || !self::isOpen($application)) {
            return null;
        }
        $due = Carbon::parse($application->due_at);
        $now = now();
        if ($due->lessThanOrEqualTo($now)) {
            return ['due' => $due, 'tone' => 'overdue', 'text' => 'Overdue by ' . ApplicationTracking::duration($due, $now)];
        }

        return [
            'due' => $due,
            'tone' => $now->diffInHours($due) < self::SOON_HOURS ? 'soon' : 'ok',
            'text' => 'Due in ' . ApplicationTracking::duration($now, $due),
        ];
    }

    /** Open applications with a deadline first, the nearest (or most overdue) on top. */
    public static function prioritize($query)
    {
        if (!self::ready()) {
            return $query;
        }
        $done = "'" . implode("','", array_map(fn ($s) => str_replace("'", "''", $s), self::DONE)) . "'";

        return $query
            ->orderByRaw("CASE WHEN service_applications.due_at IS NOT NULL AND (service_applications.step_status IS NULL OR service_applications.step_status NOT IN ({$done})) THEN 0 ELSE 1 END")
            ->orderBy('service_applications.due_at');
    }

    /** Hourly: each application that just went past its deadline is told once to whoever handles it. */
    public static function notifyOverdue(): int
    {
        if (!self::ready()) {
            return 0;
        }
        $overdue = DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->whereNotNull('service_applications.due_at')
            ->where('service_applications.due_at', '<=', now())
            ->whereNull('service_applications.overdue_notified_at')
            ->where(fn ($q) => $q->whereNull('service_applications.step_status')->orWhereNotIn('service_applications.step_status', self::DONE))
            ->get(['service_applications.*', 'seniors.first_name', 'seniors.last_name']);

        foreach ($overdue as $application) {
            $number = ApplicationTracking::number($application);
            $isIncentive = SeniorIncentives::isIncentive($application->service_slug);
            Notification::notifyAdminsForRole(
                $isIncentive ? 'head_admin' : 'federation_president',
                'application_overdue',
                'Past the processing time: ' . $number,
                "{$application->last_name}, {$application->first_name} · {$application->service_name} is still \"{$application->step_status}\". It was due "
                    . Carbon::parse($application->due_at)->format('M j, Y g:i A') . '.',
                route('admin.applications.track.show', $application->id)
            );
            DB::table('service_applications')->where('id', $application->id)->update(['overdue_notified_at' => now()]);
        }

        return $overdue->count();
    }

    /** "3 days" / "5 hours" for the processing time of a service. */
    public static function label(?int $hours): ?string
    {
        if (!$hours) {
            return null;
        }

        return $hours % 24 === 0
            ? ($hours / 24) . ' ' . ($hours === 24 ? 'day' : 'days')
            : $hours . ' ' . ($hours === 1 ? 'hour' : 'hours');
    }
}
