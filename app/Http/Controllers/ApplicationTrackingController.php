<?php

namespace App\Http\Controllers;

use App\Services\ApplicationTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * "Track application" for the Head, Encoder, Federation and Barangay: type a tracking number
 * (OSCA-2026-00123) or a senior's name and see where the application is and how long each step took.
 * A Barangay only finds applications of its own seniors.
 */
class ApplicationTrackingController extends Controller
{
    public function index(Request $request)
    {
        $barangayId = $this->barangayId();
        $search = trim((string) $request->input('q', ''));
        $results = collect();

        if ($search !== '') {
            $found = ApplicationTracking::find($search, $barangayId);
            if ($found) {
                return redirect()->route('admin.applications.track.show', $found->id);
            }
            $results = mb_strlen($search) >= 2 ? ApplicationTracking::search($search, $barangayId) : collect();
        }

        return view('admin.applications.track', [
            'layout' => $this->layout(),
            'search' => $search,
            'results' => $results,
            'application' => null,
            'servicesLink' => $this->servicesLink(),
        ]);
    }

    public function show(int $id)
    {
        $application = ApplicationTracking::query($this->barangayId())->where('service_applications.id', $id)->first();
        abort_unless($application, 404, 'No application with this tracking number was found.');

        $service = \App\Services\SeniorIncentives::service($application->service_slug)
            ?? \App\Services\ServiceCatalog::find($application->service_slug) ?? [];
        $history = ApplicationTracking::history((int) $application->id);
        $start = \Carbon\Carbon::parse($application->applied_at ?? $application->created_at);
        $finished = in_array($application->step_status, ['Claimed', 'Rejected'], true) && $history
            ? end($history)['at'] : null;

        return view('admin.applications.track', [
            'layout' => $this->layout(),
            'search' => '',
            'results' => collect(),
            'application' => $application,
            'office' => $service['office'] ?? null,
            'routing' => \App\Services\ApplicationRouting::for($application),
            'servicesLink' => $this->servicesLink(),
            'history' => $history,
            'totalTime' => ApplicationTracking::duration($start, $finished ?? now()),
            'finished' => (bool) $finished,
            'openInList' => $this->listLink($application),
        ]);
    }

    /** The Service Applications page of this role; tracking is part of that module. */
    private function servicesLink(): ?string
    {
        return match (session('role')) {
            'barangay_admin' => route('barangay.applications'),
            'federation_president' => route('admin.federation.service_applications.index'),
            'encoder' => route('admin.encoder.service_applications.index'),
            'head_admin' => route('admin.head.services'),
            default => null,
        };
    }

    /**
     * A printed slip for the senior: the tracking number, where to go and the originals to bring.
     * Mainly for seniors without an online account, after the Barangay or the Encoder applied for them.
     */
    public function slip(int $id)
    {
        $application = ApplicationTracking::query($this->barangayId())
            ->addSelect(\Illuminate\Support\Facades\Schema::hasColumn('seniors', 'phone') ? 'seniors.phone' : DB::raw('null as phone'))
            ->where('service_applications.id', $id)->first();
        abort_unless($application, 404, 'No application with this tracking number was found.');

        $service = \App\Services\SeniorIncentives::service($application->service_slug)
            ?? \App\Services\ServiceCatalog::find($application->service_slug) ?? [];
        $originals = collect(json_decode((string) ($application->original_documents ?? ''), true) ?: [])
            ->filter(fn ($row) => empty($row['received_at']))->pluck('label')->filter()->values();
        $phone = (string) ($application->phone ?? '');

        return view('admin.applications.slip', [
            'application' => $application,
            'trackingNo' => ApplicationTracking::number($application),
            'office' => $service['office'] ?? 'OSCA Office',
            'location' => $service['location'] ?? null,
            'originals' => $originals,
            'maskedPhone' => strlen($phone) >= 7 ? substr($phone, 0, 4) . str_repeat('•', strlen($phone) - 7) . substr($phone, -3) : null,
            'printedBy' => session('full_name'),
        ]);
    }

    private function layout(): string
    {
        return match (session('role')) {
            'barangay_admin' => 'layouts.barangay',
            'encoder' => 'admin.encoder.layout',
            'federation_president' => 'admin.federation.layout',
            default => 'admin.head.layout',
        };
    }

    private function barangayId(): ?int
    {
        if (session('role') !== 'barangay_admin') {
            return null;
        }
        $barangayId = DB::table('barangay_admin_accounts')->where('id', session('admin_id'))->value('barangay_id');
        abort_unless($barangayId, 403, 'This account is not linked to a Barangay.');

        return (int) $barangayId;
    }

    /** Where this role normally works on the application. */
    private function listLink(object $application): ?array
    {
        $isIncentive = \App\Services\SeniorIncentives::isIncentive($application->service_slug);

        return match (session('role')) {
            'barangay_admin' => ['Open in Applications', route('barangay.applications.service', ['service' => 'all', 'stage' => \App\Services\ServiceApplicationBoard::stageOf($application->step_status), 'search' => $application->last_name])],
            'federation_president' => $isIncentive ? null : ['Open application', route('admin.federation.service_applications.show', $application->id)],
            'encoder' => match (true) {
                $isIncentive => ['Open in Financial Incentives', route('admin.encoder.incentives', ['status' => 'all', 'search' => $application->last_name])],
                \App\Services\ApplicationRouting::isOscaOffice($application->service_slug) => ['Open application', route('admin.encoder.service_applications.show', $application->id)],
                default => null,
            },
            'head_admin' => $isIncentive
                ? ['Open in Service Applications', route('admin.reports.incentives', ['program' => \App\Services\SeniorIncentives::programOf($application->service_slug), 'search' => $application->last_name])]
                : ['Open in Service Applications', \App\Services\ServiceCatalog::find($application->service_slug)
                    ? route('admin.head.services.applicants', ['service' => $application->service_slug, 'search' => $application->last_name])
                    : route('admin.head.services.applicants', ['service' => 'all', 'search' => $application->last_name])],
            default => null,
        };
    }
}
