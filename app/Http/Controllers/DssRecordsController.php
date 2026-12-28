<?php

namespace App\Http\Controllers;

use App\Services\ApplicationBottlenecks;
use App\Services\BarangayScorecard;
use App\Services\DataCompleteness;
use App\Services\HomeVisits;
use App\Services\NotYetReached;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** OSCA Head > Decision Support (DSS): Data Completeness, Home Visits, Not Yet Reached, Bottlenecks and Barangay Scorecard. */
class DssRecordsController extends Controller
{
    public function completeness(Request $request)
    {
        $summary = DataCompleteness::summary();
        $barangayId = (int) $request->query('barangay');
        $barangay = $barangayId ? DB::table('barangays')->where('id', $barangayId)->value('name') : null;

        return view('admin.head.data_completeness', [
            'summary' => $summary,
            'barangayId' => $barangay ? $barangayId : null,
            'barangay' => $barangay,
            'incomplete' => $barangay ? DataCompleteness::incomplete($barangayId) : collect(),
        ]);
    }

    public function homeVisits(Request $request)
    {
        $barangays = DB::table('barangays')->orderBy('name')->pluck('name', 'id');
        $barangayId = $barangays->has((int) $request->query('barangay')) ? (int) $request->query('barangay') : null;
        $list = HomeVisits::list($barangayId);

        return view('admin.head.home_visits', [
            'ready' => HomeVisits::ready(),
            'barangays' => $barangays,
            'barangayId' => $barangayId,
            'list' => $list,
        ]);
    }

    /** Seniors not served in the last 12 months, per barangay and in one list (most points first). */
    public function notReached(Request $request)
    {
        $barangays = DB::table('barangays')->orderBy('name')->pluck('name', 'id');
        $barangayId = $barangays->has((int) $request->query('barangay')) ? (int) $request->query('barangay') : null;

        return view('admin.head.not_reached', [
            'barangays' => $barangays,
            'barangayId' => $barangayId,
            'summary' => NotYetReached::summary(),
            'list' => NotYetReached::list($barangayId),
        ]);
    }

    /** Where applications are stuck now (per holder and per step) and, over 12 months, the slowest step of each service. */
    public function bottlenecks(Request $request)
    {
        $kind = array_key_exists((string) $request->query('kind'), ApplicationBottlenecks::KINDS) ? (string) $request->query('kind') : 'services';

        return view('admin.head.bottlenecks', [
            'kind' => $kind,
            'now' => ApplicationBottlenecks::now($kind),
            'past' => ApplicationBottlenecks::past($kind),
        ]);
    }

    /** One ranking of the barangays from five measures, with what each should improve first. */
    public function scorecard()
    {
        return view('admin.head.scorecard', ['rows' => BarangayScorecard::rows()]);
    }

    public function markHomeVisit(Request $request, int $id)
    {
        abort_unless(HomeVisits::ready(), 503, 'Run the latest migration first.');
        $on = $request->boolean('on');
        $name = HomeVisits::mark($id, $on);
        abort_if($name === null, 404);

        return back()->with('success', $on
            ? "{$name} is marked for a home visit. The Barangay will see it on Payout Day."
            : "The home visit of {$name} was removed.");
    }
}
