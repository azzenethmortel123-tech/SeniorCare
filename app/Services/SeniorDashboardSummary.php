<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class SeniorDashboardSummary
{
    public function build(
        ?int $barangayId = null,
        bool $includeSites = false,
        bool $includeHealthAlerts = false
    ): array {
        $statusCounts = DB::table('seniors')
            ->select('status', DB::raw('COUNT(*) as total'))
            ->when($barangayId, fn ($query) => $query->where('barangay_id', $barangayId))
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($row) => [(string) $row->status => (int) $row->total]);

        $barangayTotals = DB::table('seniors')
            ->select('barangay_id', DB::raw('COUNT(*) as total'))
            ->when($barangayId, fn ($query) => $query->where('barangay_id', $barangayId))
            ->groupBy('barangay_id')
            ->get()
            ->keyBy('barangay_id');

        $barangays = DB::table('barangays')
            ->when($barangayId, fn ($query) => $query->where('id', $barangayId))
            ->orderBy('name')
            ->get(['id', 'name']);

        $sitiosByBarangay = collect();
        $siteTotals = collect();
        if ($includeSites) {
            $sitiosByBarangay = DB::table('sitio_zones')
                ->whereIn('barangay_id', $barangays->pluck('id'))
                ->orderBy('name')
                ->get(['id', 'name', 'barangay_id'])
                ->groupBy('barangay_id');

            $siteTotals = DB::table('seniors')
                ->select('sitio_zone_id', DB::raw('COUNT(*) as total'))
                ->where('barangay_id', $barangayId)
                ->groupBy('sitio_zone_id')
                ->get()
                ->keyBy('sitio_zone_id');
        }

        $areas = $barangays->map(function ($barangay) use ($barangayTotals, $sitiosByBarangay, $siteTotals, $includeSites) {
            $sites = $includeSites
                ? ($sitiosByBarangay->get($barangay->id) ?? collect())
                    ->map(fn ($sitio) => [
                        'name' => $sitio->name,
                        'total' => (int) ($siteTotals->get($sitio->id)->total ?? 0),
                    ])
                    ->values()
                : collect();

            return [
                'name' => $barangay->name,
                'sites' => $sites,
                'total' => (int) ($barangayTotals->get($barangay->id)->total ?? 0),
            ];
        })->values();

        $total = (int) $statusCounts->sum();
        $urgentHealthAlerts = collect();
        if ($includeHealthAlerts) {
            $urgentHealthAlerts = DB::table('senior_illnesses')
                ->join('seniors', 'seniors.id', '=', 'senior_illnesses.senior_id')
                ->leftJoin('barangays', 'barangays.id', '=', 'seniors.barangay_id')
                ->where('senior_illnesses.treatment_status', 'Hindi')
                ->where('senior_illnesses.contagious_if_untreated', true)
                ->where('seniors.active', 1)
                ->where(function ($query) {
                    $query->whereNull('seniors.is_deceased')
                        ->orWhere('seniors.is_deceased', 0);
                })
                ->when($barangayId, fn ($query) => $query->where('seniors.barangay_id', $barangayId))
                ->orderBy('seniors.last_name')
                ->orderBy('seniors.first_name')
                ->get([
                    'seniors.id as senior_id',
                    'seniors.first_name',
                    'seniors.middle_name',
                    'seniors.last_name',
                    'seniors.barangay_id',
                    'barangays.name as barangay_name',
                    'senior_illnesses.illness_name',
                    'senior_illnesses.treatment_status',
                    'senior_illnesses.contagious_note',
                ]);
        }

        return [
            'total' => $total,
            'pending' => (int) $statusCounts->get('Pending', 0),
            'interview' => (int) $statusCounts->get('Interview', 0),
            'approved' => (int) $statusCounts->get('Approved', 0),
            'rejected' => (int) $statusCounts->get('Rejected', 0),
            'other' => $total - (int) $statusCounts->get('Pending', 0)
                - (int) $statusCounts->get('Interview', 0)
                - (int) $statusCounts->get('Approved', 0)
                - (int) $statusCounts->get('Rejected', 0),
            'areas' => $areas,
            'urgent_health_alerts' => $urgentHealthAlerts,
        ];
    }
}
