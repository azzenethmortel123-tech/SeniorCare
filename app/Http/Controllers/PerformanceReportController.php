<?php

namespace App\Http\Controllers;

use App\Services\PerformanceReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** OSCA Head: processing times, reach per barangay and pension claim rates (read only, printable). */
class PerformanceReportController extends Controller
{
    public const PRESETS = ['year' => 'This year', 'quarter' => 'This quarter', 'month' => 'This month', 'last_year' => 'Last year', 'custom' => 'Custom dates'];

    public function show(Request $request)
    {
        $preset = array_key_exists((string) $request->query('period'), self::PRESETS) ? (string) $request->query('period') : 'year';
        $period = PerformanceReport::period($preset, $request->query('from'), $request->query('to'));
        $barangays = DB::table('barangays')->orderBy('name')->pluck('name', 'id');
        $barangayId = $barangays->has((int) $request->query('brgy')) ? (int) $request->query('brgy') : null;

        $report = (new PerformanceReport($period['from'], $period['to'], $barangayId))->build();

        return view('admin.head.reports.performance', [
            'report' => $report,
            'period' => $period,
            'preset' => $preset,
            'presets' => self::PRESETS,
            'barangays' => $barangays,
            'barangayId' => $barangayId,
            'barangayName' => $barangayId ? $barangays[$barangayId] : null,
        ]);
    }
}
