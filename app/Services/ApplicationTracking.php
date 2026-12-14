<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Tracking number of a service application, e.g. OSCA-2026-00123 (year applied + application number).
 * Made from the record itself, so every application has one, old ones included.
 */
class ApplicationTracking
{
    public static function number(object $application): string
    {
        $year = Carbon::parse($application->applied_at ?? $application->created_at ?? now())->year;

        return sprintf('OSCA-%d-%05d', $year, (int) $application->id);
    }

    /**
     * Reads what was typed: "OSCA-2026-00123", "osca 2026 123", "2026-00123" or "123".
     * Returns [application id, year or null], or null when it is not a tracking number.
     */
    public static function parse(string $input): ?array
    {
        $clean = trim(strtoupper(preg_replace('/[\s\-_.#]+/', '-', trim($input))), '-');
        if (!preg_match('/^(?:OSCA-?)?(?:(\d{4})-)?0*(\d{1,9})$/', $clean, $match)) {
            return null;
        }

        return [(int) $match[2], $match[1] !== '' ? (int) $match[1] : null];
    }

    /** The application for a typed tracking number (null when none or the year does not match). */
    public static function find(string $input, ?int $barangayId = null): ?object
    {
        $parsed = self::parse($input);
        if (!$parsed || $parsed[0] < 1) {
            return null;
        }
        $application = self::query($barangayId)->where('service_applications.id', $parsed[0])->first();
        if ($application && $parsed[1] && Carbon::parse($application->applied_at ?? $application->created_at)->year !== $parsed[1]) {
            return null;
        }

        return $application;
    }

    /** Applications whose senior or service matches the words typed. */
    public static function search(string $input, ?int $barangayId = null, int $limit = 30)
    {
        $term = '%' . trim($input) . '%';

        return self::query($barangayId)
            ->where(fn ($q) => $q->where('seniors.first_name', 'like', $term)
                ->orWhere('seniors.last_name', 'like', $term)
                ->orWhere('seniors.osca_id_no', 'like', $term)
                ->orWhere('service_applications.service_name', 'like', $term))
            ->orderByDesc('service_applications.id')
            ->limit($limit)
            ->get();
    }

    public static function query(?int $barangayId = null)
    {
        return DB::table('service_applications')
            ->join('seniors', 'seniors.id', '=', 'service_applications.senior_id')
            ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->select('service_applications.*', 'seniors.first_name', 'seniors.middle_name', 'seniors.last_name',
                'seniors.osca_id_no', 'seniors.barangay_id', 'barangays.name as barangay_name');
    }

    /** Each step, oldest first, with how long the application waited at the step before it. */
    public static function history(int $applicationId): array
    {
        $logs = DB::table('service_application_status_logs')
            ->where('application_id', $applicationId)
            ->orderBy('created_at')->orderBy('id')
            ->get();

        $rows = [];
        $previous = null;
        foreach ($logs as $log) {
            $at = Carbon::parse($log->created_at);
            $rows[] = [
                'from' => $log->from_step_status,
                'to' => $log->to_step_status,
                'note' => $log->note,
                'at' => $at,
                'waited' => $previous ? self::duration($previous, $at) : null,
            ];
            $previous = $at;
        }

        return $rows;
    }

    /** "3 days 2 hours", "45 minutes", "less than a minute". */
    public static function duration(Carbon $from, Carbon $to): string
    {
        $minutes = max(0, (int) floor($from->diffInMinutes($to)));
        if ($minutes < 1) {
            return 'less than a minute';
        }
        $days = intdiv($minutes, 1440);
        $hours = intdiv($minutes % 1440, 60);
        $mins = $minutes % 60;
        $parts = [];
        if ($days) {
            $parts[] = $days . ' ' . ($days === 1 ? 'day' : 'days');
        }
        if ($hours) {
            $parts[] = $hours . ' ' . ($hours === 1 ? 'hour' : 'hours');
        }
        if (!$days && $mins) {
            $parts[] = $mins . ' ' . ($mins === 1 ? 'minute' : 'minutes');
        }

        return implode(' ', $parts);
    }
}
