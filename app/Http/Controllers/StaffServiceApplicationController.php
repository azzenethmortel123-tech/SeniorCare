<?php

namespace App\Http\Controllers;

use App\Services\ApplicationTracking;
use App\Services\AuditLogService;
use App\Services\RequirementDocuments;
use App\Services\SeniorIncentives;
use App\Services\SeniorServiceCatalog;
use App\Services\ServiceApplicationSubmission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Barangay (its own seniors) or the Encoder (any senior) applies for a senior, for a service or
 * an open incentive. Meant for seniors without an online account, so every request is still in the system:
 * same rules, requirements, tracking number, steps and SMS updates as when the senior applies.
 */
class StaffServiceApplicationController extends Controller
{
    /** The services this senior can be applied for, and the senior's latest applications. */
    public function choose(int $senior)
    {
        $record = $this->seniorFor($senior);
        $catalog = SeniorServiceCatalog::for($record);
        $active = DB::table('service_applications')->where('senior_id', $record->id)
            ->whereNotIn('step_status', ['Rejected', 'Claimed'])
            ->orderByDesc('applied_at')->get()
            ->groupBy('service_slug')->map->first();
        $recent = DB::table('service_applications')->where('senior_id', $record->id)
            ->orderByDesc('applied_at')->orderByDesc('id')->limit(8)->get()
            ->map(function ($row) {
                $row->tracking_no = ApplicationTracking::number($row);

                return $row;
            });

        return view('admin.seniors.apply.choose', $this->shared($record) + [
            'catalog' => $catalog,
            'active' => $active,
            'recent' => $recent,
        ]);
    }

    /** The requirements of one service, to upload for the senior. */
    public function form(int $senior, string $slug)
    {
        $record = $this->seniorFor($senior);
        $service = $this->openService($record, $slug);
        if (is_string($service)) {
            return redirect()->route($this->routes()['choose'], $record->id)->with('error', $service);
        }

        return view('admin.seniors.apply.form', $this->shared($record) + [
            'slug' => $slug,
            'service' => $service,
            'isIncentive' => SeniorIncentives::isIncentive($slug),
            'slots' => RequirementDocuments::plan($service['requirements'] ?? [], (int) $record->id, null, $service['requirement_rows'] ?? null)['slots'],
        ]);
    }

    public function store(Request $request, int $senior, string $slug)
    {
        $record = $this->seniorFor($senior);
        $request->validate([
            'consent' => 'accepted',
            'requirement_files' => 'nullable|array',
            'requirement_files.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'requirement_backs.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'requirement_second.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
            'requirement_second_backs.*' => 'file|mimes:pdf,jpg,jpeg,png|max:10240',
        ], [
            'consent.accepted' => 'Confirm that the senior agreed.',
            '*.*.mimes' => 'Only PDF, JPG or PNG files are accepted.',
            '*.*.max' => 'Each file must be 10 MB or smaller.',
        ]);

        $routes = $this->routes();
        $service = $this->openService($record, $slug);
        if (is_string($service)) {
            return redirect()->route($routes['choose'], $record->id)->with('error', $service);
        }

        $office = $this->officeLabel();
        $sent = ServiceApplicationSubmission::submit($request, (int) $record->id, $slug, $service, $office);
        if (!$sent) {
            return redirect()->route($routes['choose'], $record->id)
                ->with('error', 'Not sent. This senior already has an active application for this service.');
        }

        app(AuditLogService::class)->log('application_submitted_for_senior', 'service_application', $sent->id,
            "{$record->last_name}, {$record->first_name}",
            "{$office} applied for the senior: \"{$service['title']}\" ({$sent->tracking_no}).");

        return redirect()->route($routes['choose'], $record->id)
            ->with('success', "Sent for {$record->first_name} {$record->last_name}. Tracking number: {$sent->tracking_no}.{$sent->bring_originals}")
            ->with('slip_url', route('admin.applications.slip', $sent->id));
    }

    /** The catalog entry when it can be applied for now, or the reason it cannot. */
    private function openService(object $senior, string $slug): array|string
    {
        $catalog = SeniorServiceCatalog::for($senior);
        if (!isset($catalog[$slug])) {
            return SeniorIncentives::isIncentive($slug)
                ? 'This incentive is not open for this senior now.'
                : 'That service was not found.';
        }
        if (!($catalog[$slug]['eligible'] ?? false)) {
            return 'This senior cannot apply for it: ' . ($catalog[$slug]['ineligible_reason'] ?: 'not eligible.');
        }

        return $catalog[$slug];
    }

    /** An active, living, approved senior that this admin may apply for (the Barangay: its own seniors only). */
    private function seniorFor(int $seniorId): object
    {
        $query = DB::table('seniors')->where('id', $seniorId)
            ->where('status', 'Approved')
            ->where(fn ($q) => $q->whereNull('active')->orWhere('active', 1))
            ->when(Schema::hasColumn('seniors', 'is_deceased'), fn ($q) => $q->where(fn ($w) => $w->whereNull('is_deceased')->orWhere('is_deceased', 0)));
        if ($this->isBarangay()) {
            $query->where('barangay_id', $this->barangay()->id);
        }
        $senior = $query->first();
        abort_unless($senior, 404);

        return $senior;
    }

    /** What every page needs: the senior, the layout, the routes and whether the senior can sign in. */
    private function shared(object $senior): array
    {
        $hasAccount = filled($senior->username ?? null) && filled($senior->password ?? null);

        return [
            'senior' => $senior,
            'barangayName' => DB::table('barangays')->where('id', $senior->barangay_id)->value('name'),
            'hasAccount' => $hasAccount,
            'phone' => $senior->phone ?? null,
            'layout' => $this->isBarangay() ? 'layouts.barangay' : 'admin.encoder.layout',
            'routes' => $this->routes(),
            'officeLabel' => $this->officeLabel(),
            'backUrl' => $this->isBarangay() ? route('barangay.seniors') : route('admin.encoder.senior_management.search.records'),
        ];
    }

    /** @return array{choose: string, form: string, store: string} */
    private function routes(): array
    {
        $prefix = $this->isBarangay() ? 'barangay.seniors.apply' : 'admin.encoder.seniors.apply';

        return ['choose' => $prefix, 'form' => $prefix . '.form', 'store' => $prefix . '.store'];
    }

    private function officeLabel(): string
    {
        return $this->isBarangay() ? 'Barangay ' . $this->barangay()->name : 'OSCA Office';
    }

    private function isBarangay(): bool
    {
        return session('role') === 'barangay_admin';
    }

    private ?object $barangayRow = null;

    private function barangay(): object
    {
        if ($this->barangayRow) {
            return $this->barangayRow;
        }
        $barangay = DB::table('barangay_admin_accounts')
            ->join('barangays', 'barangays.id', '=', 'barangay_admin_accounts.barangay_id')
            ->where('barangay_admin_accounts.id', session('admin_id'))
            ->where('barangay_admin_accounts.status', 'Active')
            ->whereNull('barangay_admin_accounts.archived_at')
            ->first(['barangays.id', 'barangays.name']);
        abort_unless($barangay, 403, 'This account is not linked to a Barangay.');

        return $this->barangayRow = $barangay;
    }
}
