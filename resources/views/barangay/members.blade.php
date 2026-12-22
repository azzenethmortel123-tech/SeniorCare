@extends('layouts.barangay')

@section('title', 'Members')
@section('page_title', 'Members')
@section('page_subtitle', 'Barangay senior member directory')

@push('styles')
<style>
    .members-page { margin-top: -4px; }
    .members-page .stat-banner-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); margin-bottom: 12px; }
    @media (max-width: 767.98px) { .members-page .stat-banner-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .members-page .content-card > .p-3 { padding: 12px 14px !important; }
    .members-page .member-empty-message { min-height: 96px; padding: 14px; }
    .members-page .member-empty-message i { font-size: 1.5rem; }
</style>
@endpush

@section('content')
<div class="members-page">
<div class="stat-banner-grid">
    @php
        $memberMetrics = [
            ['label' => 'Total Members', 'value' => $memberSummary['total'] ?? 0, 'icon' => 'bi-people-fill', 'tone' => ''],
            ['label' => 'Approved', 'value' => $memberSummary['approved'] ?? 0, 'icon' => 'bi-check-circle-fill', 'tone' => 'success'],
            ['label' => 'Pending', 'value' => $memberSummary['pending'] ?? 0, 'icon' => 'bi-hourglass-split', 'tone' => 'warning'],
            ['label' => 'Active', 'value' => $memberSummary['active'] ?? 0, 'icon' => 'bi-person-check-fill', 'tone' => 'info'],
            ['label' => 'Interview', 'value' => $memberSummary['interview'] ?? 0, 'icon' => 'bi-person-video2', 'tone' => 'info'],
            ['label' => 'Rejected', 'value' => $memberSummary['rejected'] ?? 0, 'icon' => 'bi-x-circle-fill', 'tone' => 'danger'],
            ['label' => 'Inactive', 'value' => $memberSummary['inactive'] ?? 0, 'icon' => 'bi-person-dash-fill', 'tone' => 'neutral'],
            ['label' => 'Deceased', 'value' => $memberSummary['deceased'] ?? 0, 'icon' => 'bi-person-x-fill', 'tone' => 'danger'],
        ];
    @endphp
    @foreach($memberMetrics as $metric)
        <div class="stat-banner-card {{ $metric['tone'] }}">
            <div><p class="stat-banner-value">{{ $metric['value'] }}</p><p class="stat-banner-label">{{ $metric['label'] }}</p></div>
            <div class="stat-banner-icon"><i class="bi {{ $metric['icon'] }}"></i></div>
        </div>
    @endforeach
</div>

<div class="content-card">
    <div class="p-3 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div><h6 class="fw-bold mb-1"><i class="bi bi-people-fill text-success me-2"></i>Members List</h6><small class="text-muted">Senior members registered in {{ $barangayName }} · names and sitio only</small></div>
        <a href="{{ route('barangay.seniors.register') }}" class="btn btn-sm text-white" style="background:var(--os-forest-2, #225026);">
            <i class="bi bi-person-plus-fill me-1"></i> Register Senior
        </a>
        <form method="GET" class="d-flex gap-2">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Search name">
            <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table custom-table align-middle mb-0">
            <thead><tr><th>Name</th><th>Sitio / Zone</th></tr></thead>
            <tbody>
                @forelse($members as $member)
                    <tr>
                        <td class="fw-semibold">{{ $member->last_name }}, {{ $member->first_name }}</td>
                        <td>{{ $member->sitio_name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="2">@include('partials.empty_state', ['icon' => 'bi-people', 'title' => 'No members found', 'text' => 'No registered senior members in this barangay.'])</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="p-3">{{ $members->links() }}</div>
</div>
</div>
@endsection
