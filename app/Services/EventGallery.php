<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Photos of past OSCA events for the carousels on the landing and About pages. */
class EventGallery
{
    /** Approved events that have a photo, newest first. */
    public static function recent(int $limit = 10): Collection
    {
        if (!Schema::hasTable('events') || !Schema::hasColumn('events', 'photo_path')) {
            return collect();
        }

        return rescue(fn () => DB::table('events')
            ->where('approval_status', 'approved')
            ->whereNotNull('photo_path')
            ->where('photo_path', '!=', '')
            ->when(Schema::hasColumn('events', 'archived'), fn ($q) => $q->where('archived', 1))
            ->orderByDesc('date')
            ->limit($limit)
            ->get(['id', 'title', 'date', 'description', 'photo_path']), collect(), false);
    }
}
