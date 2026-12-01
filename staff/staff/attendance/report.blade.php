@extends('layouts.staff')

@section('title', 'Attendance Report')

@section('content')
<div class="topbar d-print-none">
    <div>
        <h3 class="fw-bold mb-0">Attendance Report</h3>
    </div>
    <a href="{{ route('staff.attendance') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i> Back
    </a>
</div>

{{-- Formal Report Header --}}
<div class="report-header text-center mb-4">
    <h2 class="fw-bold mb-1 text-uppercase">Attendance Report</h2>
    <h4 class="fw-semibold mb-1">{{ $event->title ?? 'Event' }}</h4>
    <p class="text-muted mb-0">
        {{ $event ? \Carbon\Carbon::parse($event->date)->format('F d, Y') : '' }}
        &nbsp;|&nbsp; Generated on {{ now()->format('F d, Y') }}
    </p>
</div>

{{-- Summary Statistics --}}
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold">{{ $summary['total'] }}</h4>
                <small class="text-muted text-uppercase">Total Registered</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold text-success">{{ $summary['present'] }}</h4>
                <small class="text-muted text-uppercase">Present</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold text-danger">{{ $summary['absent'] }}</h4>
                <small class="text-muted text-uppercase">Absent</small>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center py-3">
                <h4 class="mb-1 fw-bold text-secondary">{{ $summary['unmarked'] }}</h4>
                <small class="text-muted text-uppercase">Unmarked</small>
            </div>
        </div>
    </div>
</div>

{{-- Main Attendance Table --}}
<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-bordered table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width: 5%;">#</th>
                    <th>Name</th>
                    <th>Barangay</th>
                    <th class="text-center">Status</th>
                    <th class="text-center">Marked At</th>
                </tr>
            </thead>
            <tbody>
                @forelse($participants as $p)
                    <tr>
                        <td class="text-center text-muted">{{ $loop->iteration }}</td>
                        <td class="fw-medium">{{ $p->last_name }}, {{ $p->first_name }}</td>
                        <td>{{ $p->barangay }}</td>
                        <td class="text-center">
                            @if($p->status == 'Present')
                                <span class="badge bg-success">Present</span>
                            @elseif($p->status == 'Absent')
                                <span class="badge bg-danger">Absent</span>
                            @else
                                <span class="badge bg-secondary">Registered</span>
                            @endif
                        </td>
                        <td class="text-center">{{ $p->marked_at ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-5">
                            No attendance records found.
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
        <i class="bi bi-printer me-1"></i> Print Report
    </button>
</div>

{{-- Print Styles --}}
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
        body {
            background: white !important;
        }
    }
</style>
@endsection
