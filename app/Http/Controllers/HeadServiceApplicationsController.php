<?php

namespace App\Http\Controllers;

use App\Services\ApplicationDeadlines;
use App\Services\SeniorIncentives;
use App\Services\ServiceCatalog;
use App\Services\ServiceSetupView;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * OSCA Head > Service Applications: one module for every service, age incentives included.
 * The first page lists each service under its category with how many applications are processing,
 * claimed or rejected; "View" opens the applicants of that service, where the filters are.
 * Age incentives open their own applicants page (verify, endorse, schedule, record claim).
 */
class HeadServiceApplicationsController extends Controller
{
    /** The stages the Head sees: everything not yet claimed or rejected is "Processing". */
    public const STAGES = ['processing' => 'Processing', 'claimed' => 'Claimed', 'rejected' => 'Rejected'];

    public function index(Request $request)
    {
        // Older links searched a senior on this page: their applications are on the "all" list now.
        if ($request->filled('search')) {
            return redirect()->route('admin.head.services.applicants', ['service' => 'all', 'search' => $request->input('search')]);
        }

        $rows = $this->serviceRows();
        $categories = collect($rows)->pluck('category')->filter()->unique()->values()->all();
        $totals = $this->stageCounts(DB::table('service_applications'));

        return view('admin.head.services.index', [
            'mode' => 'list',
            'rows' => $rows,
            'categories' => $categories,
            'totals' => $totals,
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

        $base = DB::table('service_applications')->when(!$all, fn ($q) => $q->where('service_applications.service_slug', $service));
        $totals = $this->stageCounts(clone $base);

        $stage = array_key_exists($request->input('stage'), self::STAGES) ? $request->input('stage') : null;
        $applications = (clone $base)
            ->leftJoin('seniors', 'service_applications.senior_id', '=', 'seniors.id')
            ->leftJoin('barangays', 'seniors.barangay_id', '=', 'barangays.id')
            ->select('service_applications.*', 'seniors.first_name', 'seniors.last_name', 'barangays.name as barangay')
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'phone'), fn ($q) => $q->addSelect('seniors.phone as contact_number'))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . trim((string) $request->input('search')) . '%';
                $q->where(fn ($w) => $w->where('seniors.first_name', 'like', $term)->orWhere('seniors.last_name', 'like', $term));
            })
            ->when($request->filled('barangay'), fn ($q) => $q->where('seniors.barangay_id', (int) $request->input('barangay')))
            ->when($stage, fn ($q) => self::applyStage($q, $stage))
            ->tap(fn ($q) => ApplicationDeadlines::prioritize($q))
            ->orderByDesc('service_applications.created_at')
            ->paginate(20)
            ->withQueryString();

        $sections = ServiceCatalog::sections();
        $applications->getCollection()->transform(function ($app) use ($sections) {
            $app->section_name = ServiceCatalog::sectionOf($app->service_slug, $sections)['name'] ?? null;
            $app->stage = self::stageOf($app->step_status);

            return $app;
        });

        return view('admin.head.services.index', [
            'mode' => 'applicants',
            'serviceKey' => $service,
            'service' => $info,
            'applications' => $applications,
            'totals' => $totals,
            'stage' => $stage,
            'barangays' => DB::table('barangays')->orderBy('name')->get(['id', 'name']),
            'setup' => null,
        ]);
    }

    public static function stageOf(?string $stepStatus): string
    {
        return match ($stepStatus) {
            'Claimed' => 'claimed',
            'Rejected' => 'rejected',
            default => 'processing',
        };
    }

    public static function applyStage($query, string $stage)
    {
        $column = 'service_applications.step_status';

        return match ($stage) {
            'claimed' => $query->where($column, 'Claimed'),
            'rejected' => $query->where($column, 'Rejected'),
            default => $query->where(fn ($q) => $q->whereNull($column)->orWhereNotIn($column, ['Claimed', 'Rejected'])),
        };
    }

    /** processing / claimed / rejected / total of a service_applications query. */
    private function stageCounts($query): array
    {
        $byStatus = $query->select('service_applications.step_status', DB::raw('COUNT(*) as total'))
            ->groupBy('service_applications.step_status')->pluck('total', 'step_status');
        $total = (int) $byStatus->sum();
        $claimed = (int) ($byStatus['Claimed'] ?? 0);
        $rejected = (int) ($byStatus['Rejected'] ?? 0);

        return ['processing' => $total - $claimed - $rejected, 'claimed' => $claimed, 'rejected' => $rejected, 'total' => $total];
    }

    /**
     * Every service and age incentive, in category order: title, category, office, active, counts, url.
     */
    private function serviceRows(): array
    {
        $counts = [];
        foreach (DB::table('service_applications')->select('service_slug', 'step_status', DB::raw('COUNT(*) as total'))
            ->groupBy('service_slug', 'step_status')->get() as $row) {
            $counts[(string) $row->service_slug][self::stageOf($row->step_status)] =
                ($counts[(string) $row->service_slug][self::stageOf($row->step_status)] ?? 0) + (int) $row->total;
        }
        $sum = function (callable $matches) use ($counts) {
            $out = ['processing' => 0, 'claimed' => 0, 'rejected' => 0];
            foreach ($counts as $slug => $byStage) {
                if ($matches((string) $slug)) {
                    foreach ($byStage as $stage => $n) {
                        $out[$stage] += $n;
                    }
                }
            }

            return $out + ['total' => array_sum($out)];
        };

        $order = array_flip(array_keys(ServiceCatalog::classifications(true)));
        $rows = [];
        foreach (ServiceCatalog::all(true) as $slug => $service) {
            $rows[] = [
                'title' => $service['title'],
                'category' => $service['classification'] ?? 'Other Services',
                'subclass' => $service['subclass'],
                'office' => $service['office'],
                'active' => $service['status'] === 'Active',
                'incentive' => false,
                'counts' => $sum(fn ($s) => $s === $slug),
                'url' => route('admin.head.services.applicants', $slug),
                'sort' => $order[$service['classification_id'] ?? -1] ?? 999,
            ];
        }
        foreach (SeniorIncentives::programs() as $key => $program) {
            [$class, $sub] = ServiceCatalog::locate(isset($program['subclass_id']) ? (int) $program['subclass_id'] : null);
            $rows[] = [
                'title' => $program['label'],
                'category' => $class['name'] ?? 'Financial Incentives',
                'subclass' => $sub['name'] ?? null,
                'office' => $program['agency'],
                'active' => (bool) $program['active'],
                'incentive' => true,
                'counts' => $sum(fn ($s) => str_starts_with($s, $program['prefix'])),
                'url' => route('admin.reports.incentives', ['program' => $key]),
                'sort' => $order[$class['id'] ?? -1] ?? 999,
            ];
        }
        usort($rows, fn ($a, $b) => [$a['sort'], $a['title']] <=> [$b['sort'], $b['title']]);

        return $rows;
    }
}
