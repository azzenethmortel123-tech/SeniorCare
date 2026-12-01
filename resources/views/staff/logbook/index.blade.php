@extends('layouts.staff')

@section('title', 'Office Logbook')
@section('page_title', 'Office Logbook')

@section('content')

<div class="filter-bar mb-3">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Date</label>
            <input type="date" name="date" value="{{ request('date') }}" class="form-control form-control-sm">
        </div>
        <div class="col-md-6">
            <label class="form-label small text-muted mb-1">Search</label>
            <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Search name, address, or purpose">
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="bi bi-search me-1"></i> Filter
            </button>
        </div>
    </form>
</div>

<div class="content-card">
    <div class="d-flex justify-content-between align-items-center px-3 py-3 border-bottom">
        <h6 class="fw-bold m-0"><i class="bi bi-journal-text me-2"></i>Entry List</h6>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#logbookModal">
            <i class="bi bi-plus-lg me-1"></i> Add Entry
        </button>
    </div>

    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Name</th>
                    <th>Address</th>
                    <th>Contact Number</th>
                    <th>Purpose</th>
                    <th>Time In</th>
                </tr>
            </thead>
            <tbody>
                @forelse($entries as $entry)
                    <tr>
                        <td>{{ \Carbon\Carbon::parse($entry->time_in)->format('M d, Y') }}</td>
                        <td class="fw-semibold">{{ $entry->full_name }}</td>
                        <td>{{ $entry->barangay ?? '—' }}</td>
                        <td>{{ $entry->contact_number ?? '—' }}</td>
                        <td>{{ $entry->purpose ?? $entry->office_service ?? '—' }}</td>
                        <td>{{ \Carbon\Carbon::parse($entry->time_in)->format('h:i A') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x fs-3 d-block mb-2 opacity-50"></i>
                            No office logbook entries found.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if($entries->hasPages())
    <div class="mt-3 d-flex justify-content-center">
        {{ $entries->links() }}
    </div>
@endif

<div class="modal fade" id="logbookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('staff.logbook.store') }}">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-semibold">Add Office Log Entry</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Full Name</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Address</label>
                        <input type="text" name="barangay" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Purpose</label>
                        <input type="text" name="purpose" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Entry</button>
            </div>
        </form>
    </div>
</div>

@endsection
