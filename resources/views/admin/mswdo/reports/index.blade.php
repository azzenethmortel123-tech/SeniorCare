@extends('admin.mswdo.layout')

@section('title', 'Senior List Reports')

@section('content')
    @include('partials.admin_todo')
    @include('partials.calendar', ['calendarFor' => 'admin'])
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <div>
                <h2 class="h6 fw-bold mb-1">Reports from Encoder</h2>
                <small class="text-muted">Senior lists sent to the MSWDO President.</small>
            </div>
            <span class="badge text-bg-success">{{ $reports->total() }} reports</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Report</th>
                        <th>Encoder</th>
                        <th>Senior Count</th>
                        <th>Date Received</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($reports as $report)
                        <tr>
                            <td class="fw-semibold">{{ $report->title }}</td>
                            <td>{{ $report->submitted_by_name }}</td>
                            <td>{{ $report->senior_count }}</td>
                            <td>{{ $report->created_at?->format('M d, Y g:i A') }}</td>
                            <td class="text-end">
                                <a class="btn btn-sm btn-outline-success" href="{{ route('admin.mswdo.reports.show', $report->id) }}">
                                    View list
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-5">No senior list report has been sent yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($reports->hasPages())
            <div class="card-footer bg-white">{{ $reports->links() }}</div>
        @endif
    </div>
@include('reports.partials.report-kit')
@endsection
