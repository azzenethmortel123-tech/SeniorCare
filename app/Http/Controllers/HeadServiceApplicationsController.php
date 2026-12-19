<?php

namespace App\Http\Controllers;

use App\Services\SeniorIncentives;
use App\Services\ServiceApplicationBoard as Board;
use App\Services\ServiceCatalog;
use App\Services\ServiceSetupView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * OSCA Head > Service Applications: every service except the age incentives (HeadIncentiveBatchController).
 * The first page lists each service under its category with how many applications are processing,
 * claimed or rejected; "View" opens the applicants of that service, where the filters are.
 * Age incentives open their own applicants page (verify, endorse, schedule, record claim).
 * The same layout is used by the Federation President and the Barangay (ServiceApplicationBoard).
 */
class HeadServiceApplicationsController extends Controller
{
    /** The stages the Head sees: everything not yet claimed or rejected is "Processing". */
    public const STAGES = Board::STAGES;

    public function index(Request $request)
    {
        // Older links searched a senior on this page: their applications are on the "all" list now.
        if ($request->filled('search')) {
            return redirect()->route('admin.head.services.applicants', ['service' => 'all', 'search' => $request->input('search')]);
        }

        // Age incentives are in their own module (Financial Incentives).
        $rows = Board::serviceRows(fn ($key) => route('admin.head.services.applicants', $key), null, false);

        return view('admin.head.services.index', [
            'mode' => 'list',
            'rows' => $rows,
            'categories' => Board::categories($rows),
            'totals' => Board::stageCounts(Board::base(null, false)),
            'setup' => ServiceSetupView::build(),
        ]);
    }

    /** Applicants of one service ("all" = every service), with the filters. */
    public function applicants(Request $request, string $service)
    {
        $all = $service === 'all';
        // An age incentive has its own applicants page with the verify / endorse / payout steps.
        if (!$all && isset(SeniorIncentives::programs()[$service])) {
            return redirect()->route('admin.reports.incentives', ['program' => $service]);
        }
        $info = $all ? null : ServiceCatalog::find($service);
        abort_if(!$all && !$info, 404);

        [$applications, $stage] = Board::applicants($request, $service, null, false);

        return view('admin.head.services.index', [
            'mode' => 'applicants',
            'serviceKey' => $service,
            'service' => $info,
            'applications' => $applications,
            'totals' => Board::stageCounts(Board::forService(Board::base(null, false), $service)),
            'stage' => $stage,
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
            'setup' => null,
        ]);
    }

    public static function stageOf(?string $stepStatus): string
    {
        return Board::stageOf($stepStatus);
    }

    public static function applyStage($query, string $stage)
    {
        return Board::applyStage($query, $stage);
    }
}
