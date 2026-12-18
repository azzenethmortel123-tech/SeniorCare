<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * The reports each office can open in the Reports viewer, grouped by category for the drop-downs.
 * Only reports whose page exists are listed.
 */
class ReportCatalog
{
    /** Reports of the OSCA Head. */
    public static function head(): array
    {
        return self::only([
            ['seniors', 'Senior Citizens', 'Senior Citizen Report (Masterlist)', 'admin.reports.seniors'],
            ['barangay', 'Senior Citizens', 'Barangay Report', 'admin.reports.barangay'],
            ['health', 'Senior Citizens', 'Health Report', 'admin.reports.health'],
            ['allowances', 'Pension and Allowances', 'Allowance Release Report', 'admin.reports.allowances'],
            ['claimed', 'Pension and Allowances', 'Claimed vs Unclaimed Report', 'admin.reports.claimed'],
            ['incentives', 'Pension and Allowances', 'Senior Incentive Report', 'admin.reports.incentives'],
            ['release_print', 'Pension Release Papers', 'Release List (with amounts)', 'admin.head.allowances.print_release', ['id' => '__ID__'], true],
            ['payout_posting', 'Pension Release Papers', 'List to Post (names only)', 'admin.head.allowances.payout_list', ['releaseId' => '__ID__', 'type' => 'posting'], true],
            ['payout_checklist', 'Pension Release Papers', 'Payout Checklist (with Remarks)', 'admin.head.allowances.payout_list', ['releaseId' => '__ID__', 'type' => 'checklist'], true],
            ['no_show', 'Pension Release Papers', 'No-Show Report', 'admin.head.allowances.no_show_report', ['releaseId' => '__ID__'], true],
            ['attendance', 'Events and Services', 'Attendance Report per Event', 'admin.reports.attendance'],
            ['services', 'Events and Services', 'Service Request Report', 'admin.reports.services'],
            ['monthly', 'Summary', 'Monthly Report', 'admin.reports.monthly'],
            ['performance', 'Summary', 'Performance Report', 'admin.reports.performance'],
        ]);
    }

    /** Reports of the Encoder: the same papers its "Print Report" buttons give. */
    public static function encoder(): array
    {
        return self::only([
            ['registration', 'Registration', 'Registration Report', 'admin.encoder.reports.print', ['reportType' => 'registration']],
            ['senior_list', 'Registration', 'Senior List', 'admin.encoder.reports.print', ['reportType' => 'senior-list']],
            ['daily', 'Registration', 'Daily Registration (today)', 'admin.encoder.reports.print', ['reportType' => 'daily-registration']],
        ]);
    }

    /** Filters of the Encoder's reports: status, barangay and dates. */
    public static function encoderFilters(): array
    {
        $barangays = Schema::hasTable('barangays') ? DB::table('barangays')->orderBy('name')->pluck('name', 'id')->all() : [];

        return [
            ['name' => 'status', 'label' => 'Status', 'options' => ['Pending' => 'Pending', 'Interview' => 'Interview', 'Approved' => 'Approved', 'Rejected' => 'Rejected'], 'value' => 'Approved'],
            ['name' => 'barangay_id', 'label' => 'Barangay', 'options' => ['' => 'All barangays'] + $barangays],
            ['name' => 'from_date', 'label' => 'From', 'type' => 'date', 'for' => ['registration', 'senior_list']],
            ['name' => 'to_date', 'label' => 'To', 'type' => 'date', 'for' => ['registration', 'senior_list']],
        ];
    }

    /** Reports of a Barangay: its senior records, and the payout papers of approved pension releases. */
    public static function barangay(): array
    {
        return self::only([
            ['records', 'Senior Citizens', 'Senior Records and Archive Report', 'barangay.reports'],
            ['payout_posting', 'Pension Release Papers', 'List to Post (names only)', 'barangay.allowances.payout_list', ['releaseId' => '__ID__', 'type' => 'posting'], true],
            ['payout_checklist', 'Pension Release Papers', 'Payout Checklist (with Remarks)', 'barangay.allowances.payout_list', ['releaseId' => '__ID__', 'type' => 'checklist'], true],
            ['no_show', 'Pension Release Papers', 'No-Show Report', 'barangay.allowances.no_show_report', ['releaseId' => '__ID__'], true],
        ]);
    }

    /** Approved pension releases a signed-in Barangay can print papers for. */
    public static function barangayReleases(): array
    {
        $barangayId = Schema::hasTable('barangay_admin_accounts')
            ? (int) DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id')
            : 0;

        return $barangayId ? self::releases($barangayId, true) : [];
    }

    /** Reports of the Federation President. */
    public static function federation(): array
    {
        return self::only([
            ['summary', 'Federation Work', 'Federation Summary Report', 'admin.federation.reports'],
        ]);
    }

    /** Pension releases for the "Pension release" drop-down, newest first. */
    public static function releases(?int $barangayId = null, bool $approvedOnly = false): array
    {
        if (! Schema::hasTable('allowance_releases')) {
            return [];
        }

        return DB::table('allowance_releases')
            ->leftJoin('barangays', 'allowance_releases.barangay_id', '=', 'barangays.id')
            ->where(fn ($query) => $query->whereNull('allowance_releases.archived')->orWhere('allowance_releases.archived', 0))
            ->when($approvedOnly && Schema::hasColumn('allowance_releases', 'approval_status'), fn ($query) => $query->where(fn ($inner) => $inner->whereNull('allowance_releases.approval_status')->orWhereIn('allowance_releases.approval_status', ['', 'approved'])))
            ->when($barangayId, fn ($query) => $query->where(fn ($inner) => $inner->whereNull('allowance_releases.barangay_id')->orWhere('allowance_releases.barangay_id', $barangayId)))
            ->orderByDesc('allowance_releases.date_released')
            ->orderByDesc('allowance_releases.id')
            ->limit(60)
            ->get(['allowance_releases.id', 'allowance_releases.title', 'allowance_releases.date_released', 'barangays.name as barangay_name'])
            ->map(function ($release) {
                $date = $release->date_released ? rescue(fn () => Carbon::parse($release->date_released)->format('M j, Y'), '', false) : '';
                $label = trim(($release->title ?: 'Release #'.$release->id).($date !== '' ? ' · '.$date : ''));

                return ['id' => $release->id, 'label' => $label];
            })
            ->all();
    }

    /** Keeps the reports whose route exists and turns each into the viewer's shape. */
    private static function only(array $rows): array
    {
        $reports = [];
        foreach ($rows as $row) {
            [$key, $group, $label, $route] = $row;
            $parameters = $row[4] ?? [];
            $needsRelease = $row[5] ?? false;
            if (! Route::has($route)) {
                continue;
            }
            $url = route($route, $parameters);
            $reports[] = [
                'key' => $key,
                'group' => $group,
                'label' => $label,
                // A release report has "__ID__" in place of the release; the viewer puts the chosen one there.
                'url' => $url,
                'release' => $needsRelease,
            ];
        }

        return $reports;
    }
}
