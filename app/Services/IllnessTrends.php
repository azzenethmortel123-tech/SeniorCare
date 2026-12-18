<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Illness trends for the dashboards: which illnesses the seniors have most, for a quarter, a year
 * or all records, with how many are being treated and the change from the period before.
 * Counted from the illnesses recorded at registration and in health updates (one per senior per illness).
 */
class IllnessTrends
{
    public const TOP = 8;

    public static function build(Request $request, ?int $barangayId = null): array
    {
        $period = in_array($request->query('trend'), ['quarter', 'year', 'all'], true) ? $request->query('trend') : 'year';
        $now = now();
        $year = (int) $request->query('trend_year', $now->year);
        $year = $year >= 2000 && $year <= $now->year + 1 ? $year : $now->year;
        $quarter = (int) $request->query('trend_q', $now->quarter);
        $quarter = $quarter >= 1 && $quarter <= 4 ? $quarter : $now->quarter;

        [$from, $to, $prevFrom, $prevTo, $label, $prevLabel] = match ($period) {
            'quarter' => self::quarterRange($year, $quarter),
            'year' => [
                Carbon::create($year, 1, 1)->startOfDay(), Carbon::create($year, 12, 31)->endOfDay(),
                Carbon::create($year - 1, 1, 1)->startOfDay(), Carbon::create($year - 1, 12, 31)->endOfDay(),
                'Year ' . $year, 'year ' . ($year - 1),
            ],
            default => [null, null, null, null, 'All records', null],
        };

        $current = self::counts($from, $to, $barangayId);
        $previous = $prevFrom ? self::counts($prevFrom, $prevTo, $barangayId) : [];

        $rows = collect($current)
            ->map(fn ($row, $name) => $row + [
                'name' => $name,
                'change' => $prevFrom ? $row['count'] - ($previous[$name]['count'] ?? 0) : null,
            ])
            ->sortByDesc('count')
            ->values();

        return [
            'period' => $period,
            'year' => $year,
            'quarter' => $quarter,
            'label' => $label,
            'previousLabel' => $prevLabel,
            'rows' => $rows->take(self::TOP)->all(),
            'others' => max(0, $rows->count() - self::TOP),
            'seniors' => collect($current)->flatMap(fn ($row) => $row['seniors'])->unique()->count(),
            'years' => range($now->year, max(2020, $now->year - 6)),
        ];
    }

    private static function quarterRange(int $year, int $quarter): array
    {
        $from = Carbon::create($year, ($quarter - 1) * 3 + 1, 1)->startOfDay();
        $prevFrom = $from->copy()->subMonthsNoOverflow(3);
        $ordinal = ['1st', '2nd', '3rd', '4th'];

        return [
            $from, $from->copy()->addMonthsNoOverflow(2)->endOfMonth(),
            $prevFrom, $prevFrom->copy()->addMonthsNoOverflow(2)->endOfMonth(),
            $ordinal[$quarter - 1] . ' Quarter ' . $year,
            $ordinal[$prevFrom->quarter - 1] . ' Quarter ' . $prevFrom->year,
        ];
    }

    /** name => ['count' => seniors, 'treated' => seniors being treated, 'seniors' => ids] */
    private static function counts(?Carbon $from, ?Carbon $to, ?int $barangayId): array
    {
        if (! Schema::hasTable('senior_illnesses') || ! Schema::hasTable('seniors')) {
            return [];
        }

        // Without a created_at column (older copies of the table) every record counts.
        if (! Schema::hasColumn('senior_illnesses', 'created_at')) {
            $from = null;
        }

        $rows = DB::table('senior_illnesses')
            ->join('seniors', 'seniors.id', '=', 'senior_illnesses.senior_id')
            ->when($from, fn ($query) => $query->whereBetween('senior_illnesses.created_at', [$from, $to]))
            ->when($barangayId, fn ($query) => $query->where('seniors.barangay_id', $barangayId))
            ->when(Schema::hasColumn('seniors', 'is_deceased'), fn ($query) => $query->where(fn ($inner) => $inner->whereNull('seniors.is_deceased')->orWhere('seniors.is_deceased', 0)))
            ->get(['senior_illnesses.senior_id', 'senior_illnesses.illness_name', 'senior_illnesses.treatment_status']);

        $result = [];
        $display = [];
        foreach ($rows as $row) {
            $shown = trim(preg_replace('/\s+/', ' ', (string) $row->illness_name));
            $key = mb_strtolower($shown);
            if ($key === '') {
                continue;
            }
            $name = $display[$key] ??= self::name($shown);
            $result[$name] ??= ['count' => 0, 'treated' => 0, 'seniors' => []];
            if (in_array($row->senior_id, $result[$name]['seniors'], true)) {
                continue;
            }
            $result[$name]['seniors'][] = $row->senior_id;
            $result[$name]['count']++;
            if (self::treated($row->treatment_status)) {
                $result[$name]['treated']++;
            }
        }

        return $result;
    }

    /** "  high blood " and "High Blood" count as one illness; "HIV" stays "HIV". */
    private static function name(string $name): string
    {
        return $name === mb_strtolower($name) ? ucwords($name) : $name;
    }

    public static function treated(?string $status): bool
    {
        return in_array(mb_strtolower(trim((string) $status)), ['oo', 'yes', 'ginagamot', 'treated', '1', 'true'], true);
    }
}
