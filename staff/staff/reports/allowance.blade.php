@extends('layouts.staff')

@section('title', 'Allowance Release Report')

@section('content')
<div class="topbar d-print-none">
    <div>
        <h3 class="fw-bold mb-0">Allowance Release Report</h3>
    </div>
    <a href="{{ route('staff.reports') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

{{-- Formal Report Header (visible on screen + print) --}}
<div class="report-header text-center mb-4">
    <h2 class="fw-bold mb-1">ALLOWANCE RELEASE REPORT</h2>
    <p class="text-muted mb-0">Generated on {{ now()->format('F d, Y') }}</p>
</div>

{{-- Summary Section --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold">{{ $summary['total'] }}</h4>
                <small class="text-muted text-uppercase">Total Records</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold text-success">{{ $summary['claimed'] }}</h4>
                <small class="text-muted text-uppercase">Claimed</small>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold text-warning">{{ $summary['unclaimed'] }}</h4>
                <small class="text-muted text-uppercase">Not Yet Claimed</small>
            </div>
        </div>
    </div>
</div>

{{-- Main Table --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-bordered table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 5%;">#</th>
                    <th>Beneficiary</th>
                    <th>Barangay</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Date Released</th>
                </tr>
            </thead>
            <tbody>
                @forelse($allowances as $index => $a)
                    <tr>
                        <td class="text-center text-muted">{{ $index + 1 }}</td>
                        <td class="fw-medium">{{ $a->last_name }}, {{ $a->first_name }}</td>
                        <td>{{ $a->barangay }}</td>
                        <td class="text-center">
                            @if($a->status == 'Claimed')
                                <span class="badge bg-success">Claimed</span>
                            @else
                                <span class="badge bg-warning text-dark">Not Yet Claimed</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $a->date_released ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            No allowance records found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Print Button --}}
<div class="mt-4 d-print-none">
    <button onclick="window.print()" class="btn btn-success">
        <i class="bi bi-printer"></i> Print Report
    </button>
</div>

{{-- Optional Print Styles --}}
<style>
    @media print {
        .topbar,
        .d-print-none {
            display: none !important;
        }
        .report-header {
            margin-bottom: 1.5rem;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        .table {
            font-size: 0.9rem;
        }
        .badge {
            border: 1px solid #000;
            color: #000 !important;
            background: transparent !important;
        }
    }
</style>
@endsection
