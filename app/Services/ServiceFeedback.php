<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Senior feedback after a claimed application: one rating (1-5) and an optional comment each. */
class ServiceFeedback
{
    public const COMMENT_MAX = 500;

    public static function ready(): bool
    {
        return Schema::hasTable('service_feedback');
    }

    /** application id => feedback row, for the senior's own applications. */
    public static function forApplications(array $applicationIds): array
    {
        if (!$applicationIds || !self::ready()) {
            return [];
        }

        return DB::table('service_feedback')->whereIn('service_application_id', $applicationIds)->get()->keyBy('service_application_id')->all();
    }

    /** Saves the feedback once. Returns false when the application is not claimed or already rated. */
    public static function save(object $application, int $rating, ?string $comment): bool
    {
        if (!self::ready() || ($application->step_status ?? null) !== 'Claimed') {
            return false;
        }
        if (DB::table('service_feedback')->where('service_application_id', $application->id)->exists()) {
            return false;
        }

        DB::table('service_feedback')->insert([
            'service_application_id' => $application->id,
            'senior_id' => $application->senior_id,
            'service_name' => $application->service_name,
            'office' => ApplicationRouting::for($application)['office'] ?? null,
            'rating' => max(1, min(5, $rating)),
            'comment' => filled($comment) ? trim($comment) : null,
            'created_at' => now(),
        ]);

        return true;
    }

    /** Ratings given in the period (optionally one barangay), grouped per service and per office. */
    public static function report(Carbon $from, Carbon $to, ?int $barangayId = null): array
    {
        if (!self::ready()) {
            return ['ready' => false];
        }
        $rows = DB::table('service_feedback')
            ->join('seniors', 'seniors.id', '=', 'service_feedback.senior_id')
            ->when($barangayId, fn ($q) => $q->where('seniors.barangay_id', $barangayId))
            ->whereBetween('service_feedback.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderByDesc('service_feedback.created_at')
            ->get(['service_feedback.service_name', 'service_feedback.office', 'service_feedback.rating', 'service_feedback.comment', 'service_feedback.created_at']);

        $group = fn ($field) => $rows->groupBy(fn ($row) => $row->{$field} ?: 'Other')
            ->map(fn ($items, $name) => self::summary($name, $items))
            ->sortBy('label')->values()->all();

        return [
            'ready' => true,
            'overall' => self::summary('All feedback', $rows),
            'per_service' => $group('service_name'),
            'per_office' => $group('office'),
            'comments' => $rows->filter(fn ($row) => filled($row->comment))->take(10)->values()->all(),
        ];
    }

    private static function summary(string $label, $items): array
    {
        $count = $items->count();

        return [
            'label' => $label,
            'count' => $count,
            'average' => $count ? round($items->avg('rating'), 1) : null,
            // Share of 4 or 5 stars.
            'satisfied' => $count ? round($items->where('rating', '>=', 4)->count() / $count * 100) : null,
        ];
    }
}
