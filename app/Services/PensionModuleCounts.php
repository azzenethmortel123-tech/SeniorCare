<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Counts for the OSCA Head "Pensions & Allowances" tabs:
 * masterlists still being checked, active releases, and finished pension
 * releases whose no-shows still have no follow-up schedule.
 */
class PensionModuleCounts
{
    /** @return array{checking:int, active:int, follow_up:int, held:int} */
    public static function forHead(): array
    {
        $counts = ['checking' => 0, 'active' => 0, 'follow_up' => 0, 'held' => PensionHeldAtOffice::count()];

        try {
            if (Schema::hasTable('social_pension_roster_imports')) {
                $counts['checking'] = DB::table('social_pension_roster_imports')
                    ->whereIn('status', ['preview', 'returned', 'submitted'])->count();
            }
            if (Schema::hasTable('allowance_releases')) {
                $counts['active'] = DB::table('allowance_releases')->where('archived', 0)->count();

                if (Schema::hasTable('allowances') && Schema::hasTable('pension_no_show_schedules')) {
                    $counts['follow_up'] = DB::table('allowance_releases')
                        ->where('release_type', 'pension')->where('archived', 1)
                        ->whereExists(fn ($q) => $q->from('allowances')
                            ->whereColumn('allowances.allowance_release_id', 'allowance_releases.id')
                            ->where('allowances.status', 'No Show'))
                        ->whereNotExists(fn ($q) => $q->from('pension_no_show_schedules')
                            ->whereColumn('pension_no_show_schedules.allowance_release_id', 'allowance_releases.id'))
                        ->count();
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        return $counts;
    }
}
