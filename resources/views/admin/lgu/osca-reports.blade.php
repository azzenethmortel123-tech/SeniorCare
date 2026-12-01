@extends('admin.lgu.layout')

@section('title', 'Reports from OSCA')
@section('page_title', 'Reports from OSCA')

@section('styles')
<style>
        .lr-state { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
        .lr-state.is-new { border: 1px solid #e7d48f; background: #fdf8e6; color: #7a5c00; }
        .lr-state.is-done { border: 1px solid #b9d8bd; background: #eef7ef; color: #225026; }
        .lr-sub { display: block; color: #64748b; font-size: .78rem; }
        .lr-actions-inner { display: flex; flex-direction: column; gap: 6px; min-width: 140px; }
        .lr-actions-inner form { display: flex; margin: 0; }
        .lr-actions .btn { display: inline-flex !important; gap: 6px; align-items: center; justify-content: center; width: 100% !important; height: auto !important; padding: 6px 12px !important; font-size: .8rem !important; white-space: nowrap; }
        @media (max-width: 767px) {
            .lr-stack thead { display: none; }
            .lr-stack, .lr-stack tbody, .lr-stack tr, .lr-stack td { display: block; width: 100%; }
            .lr-stack tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; }
            .lr-stack td { padding: 4px 0 !important; border: 0 !important; }
            .lr-stack td[data-label]::before { content: attr(data-label); display: block; color: #64748b; font-size: .72rem; font-weight: 700; text-transform: uppercase; }
            .lr-actions-inner { flex-direction: row; flex-wrap: wrap; }
            .lr-actions-inner > * { flex: 1 1 140px; }
        }
</style>
@endsection

@section('content')
    <p class="text-muted mb-3">Reports the OSCA Encoder sent for the Mayor's Office, Budget, Accounting, Treasurer, GSO and MSWDO. Open the file, then mark it received.</p>
    

    @include('partials.admin_todo')
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif

    <section class="osca-panel">
        @if($reports->isEmpty())
            <p class="text-center text-muted py-4 mb-0">No reports from OSCA yet.</p>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0 lr-stack">
                    <thead><tr><th>Report</th><th>Period</th><th>Sent by OSCA</th><th>Status</th><th><span class="visually-hidden">Action</span></th></tr></thead>
                    <tbody>
                        @foreach($reports as $report)
                            <tr>
                                <td data-label="Report"><strong>{{ \App\Services\ReportCalendar::REPORTS[$report->report_key]['label'] ?? $report->report_key }}</strong>@if($report->notes)<span class="lr-sub">{{ $report->notes }}</span>@endif</td>
                                <td data-label="Period" class="text-nowrap">{{ $report->period }}</td>
                                <td data-label="Sent by OSCA">{{ \Carbon\Carbon::parse($report->submitted_on)->format('M d, Y') }}<span class="lr-sub">{{ $report->submitted_by_name }}</span></td>
                                <td data-label="Status">
                                    @if($report->received_at ?? null)
                                        <span class="lr-state is-done"><i class="bi bi-check2"></i> Received {{ \Carbon\Carbon::parse($report->received_at)->format('M d') }}</span>
                                        <span class="lr-sub">{{ $report->received_by_name }}</span>
                                    @else
                                        <span class="lr-state is-new">New</span>
                                    @endif
                                </td>
                                <td class="lr-actions"><div class="lr-actions-inner">
                                    @if($report->file_path)
                                        <a href="{{ route('admin.lgu.osca_reports.download', $report->id) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-download"></i> Open file</a>
                                    @endif
                                    @unless($report->received_at ?? null)
                                        <form method="POST" action="{{ route('admin.lgu.osca_reports.receive', $report->id) }}" data-confirm="Mark this report as received? OSCA will be told." data-confirm-ok="Received" data-confirm-tone="success">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-circle"></i> Received</button>
                                        </form>
                                    @endunless
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@include('reports.partials.report-kit')
@endsection
