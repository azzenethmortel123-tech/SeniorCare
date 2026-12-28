@extends('layouts.barangay')
@section('title', $mode === 'applicants' ? ($service['title'] ?? 'All Applications') : 'Service Applications')
@section('page_title', $mode === 'applicants' ? ($service['title'] ?? 'All Applications') : 'Service Applications')
@section('page_subtitle', 'Service applications of ' . $barangayName)

@push('styles')
    @include('partials.service_board.styles')
    <style>
        .incentive-claim-form { display: flex; flex-wrap: wrap; gap: 6px; justify-content: flex-end; margin-top: 6px; }
        .incentive-claim-form .form-select, .incentive-claim-form .form-control { width: auto; min-width: 170px; }
        .incentive-rep { display: flex; flex-wrap: wrap; gap: 6px; }
        .incentive-rep[hidden] { display: none; }
    </style>
@endpush

@section('content')
    @include('partials.service_board.stats', ['totals' => $totals, 'stage' => $stage ?? null,
        'stageUrl' => fn ($key) => route('barangay.applications.service', ['service' => $serviceKey ?? 'all', 'stage' => $key])])

    @if($mode === 'list')
        @include('partials.service_board.list', [
            'rows' => $rows,
            'categories' => $categories,
            'allUrl' => route('barangay.applications.service', 'all'),
        ])
        <p class="text-muted small"><i class="bi bi-info-circle me-1"></i>Only seniors of {{ $barangayName }} are counted. The Federation President accepts or rejects applications; you can record a scheduled incentive as received.</p>
    @else
        @php
            $query = fn (array $change = []) => array_filter(array_merge([
                'service' => $serviceKey, 'stage' => $stage, 'step' => $step, 'search' => request('search'), 'sort' => request('sort'),
            ], $change), fn ($v) => $v !== null && $v !== '');
        @endphp

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <small class="text-muted fw-semibold">Service Applications{{ !empty($service['classification']) ? ' · ' . $service['classification'] : '' }}</small>
            <a href="{{ route('barangay.applications') }}" class="btn btn-sm btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Services</a>
        </div>

        <form method="GET" action="{{ route('barangay.applications.service', $serviceKey) }}" class="sb-card">
            @if($stage)<input type="hidden" name="stage" value="{{ $stage }}">@endif
            @if($step)<input type="hidden" name="step" value="{{ $step }}">@endif
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label class="sb-filter-label" for="filterSearch">Search Senior</label>
                    <input type="search" name="search" id="filterSearch" value="{{ request('search') }}" class="form-control" placeholder="Search name..." autocomplete="off">
                </div>
                <div class="col-md-4">
                    <label class="sb-filter-label" for="filterSort">Order</label>
                    <select name="sort" id="filterSort" class="form-select" onchange="this.form.submit()">
                        <option value="">Deadlines first, then newest</option>
                        <option value="priority" @selected(request('sort') === 'priority') title="Verified IP first, then the oldest, then the higher DSS score">DSS priority</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success flex-fill"><i class="bi bi-funnel me-1"></i>Filter</button>
                    @if(request()->hasAny(['search', 'stage', 'step', 'sort']))
                        <a href="{{ route('barangay.applications.service', $serviceKey) }}" class="btn btn-outline-secondary flex-fill"><i class="bi bi-arrow-clockwise me-1"></i>Clear</a>
                    @endif
                </div>
            </div>
        </form>

        <section class="sb-card">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h2 class="sb-card-title"><i class="bi bi-people text-success me-2"></i>Applicants</h2>
                <span class="text-muted small">{{ number_format($applications->total()) }} records</span>
            </div>
            @include('partials.service_board.stage_tabs', [
                'totals' => $totals,
                'stage' => $stage,
                'tabUrl' => fn ($tab) => route('barangay.applications.service', $query(['stage' => $tab, 'step' => null])),
            ])
            @if($step)
                <div class="alert alert-light border py-2 d-flex justify-content-between align-items-center">
                    <span>Step: <strong>{{ $step }}</strong></span>
                    <a href="{{ route('barangay.applications.service', $query(['step' => null])) }}" class="btn btn-sm btn-outline-secondary">Show all steps</a>
                </div>
            @endif
            <div class="table-responsive">
                <table class="table sb-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Tracking No.</th>
                            <th>Senior Citizen</th>
                            @if($serviceKey === 'all')<th>Service</th>@endif
                            <th>Stage</th>
                            <th>Date Applied</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $app)
                            <tr>
                                <td><a class="fw-bold font-monospace text-success" href="{{ route('admin.applications.track.show', $app->id) }}">{{ \App\Services\ApplicationTracking::number($app) }}</a></td>
                                <td class="fw-semibold">{{ $app->last_name }}, {{ $app->first_name }}@include('partials.application_priority')</td>
                                @if($serviceKey === 'all')
                                    <td data-label="Service">{{ $app->service_name }}@if($app->section_name)<small class="d-block text-muted">{{ $app->section_name }}</small>@endif</td>
                                @endif
                                <td data-label="Stage">
                                    <span class="svc-stage is-{{ $app->stage }}">{{ \App\Services\ServiceApplicationBoard::STAGES[$app->stage] }}</span>
                                    @if($app->stage === 'processing' && $app->step_status)
                                        <small class="d-block text-muted">{{ $app->step_status }}</small>
                                    @endif
                                    <div>@include('partials.due_badge', ['application' => $app])</div>
                                    @include('partials.application_routing')
                                </td>
                                <td data-label="Applied">{{ \Carbon\Carbon::parse($app->created_at)->format('M d, Y') }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.applications.track.show', $app->id) }}" class="btn btn-outline-success btn-sm"><i class="bi bi-eye"></i> View</a>
                                    @if($app->requirement_file_path)
                                        <a href="{{ route('admin.applications.documents', $app->id) }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-printer"></i> Documents</a>
                                        @include('partials.document_flag_badge', ['app' => $app])
                                    @endif
                                    @if($app->step_status === 'Scheduled' && \App\Services\SeniorIncentives::isIncentive($app->service_slug))
                                        @php $payoutRelease = \App\Services\IncentivePayouts::releaseId((int) ($app->payout_batch_id ?? 0)); @endphp
                                        @if($payoutRelease)
                                        <a href="{{ route('barangay.allowances.payout_day', $payoutRelease) }}" class="btn btn-success btn-sm"><i class="bi bi-cash-coin"></i> Payout day</a>
                                        @else
                                        <form method="POST" action="{{ route('barangay.applications.incentive_claimed', $app->id) }}" class="incentive-claim-form" data-confirm="Record that {{ $app->first_name }} {{ $app->last_name }} received this incentive?" data-confirm-ok="Record" data-confirm-tone="success">
                                            @csrf
                                            <select name="claimed_by" class="form-select form-select-sm" aria-label="Received by" onchange="this.form.querySelector('.incentive-rep').hidden = this.value !== 'representative'; this.form.querySelector('.incentive-rep input').required = this.value === 'representative';">
                                                <option value="senior">Received by the senior</option>
                                                <option value="representative">Received by a representative</option>
                                            </select>
                                            <span class="incentive-rep" hidden>
                                                <input type="text" name="representative_name" class="form-control form-control-sm" maxlength="150" placeholder="Representative's name" list="saved-reps-{{ $app->senior_id }}" autocomplete="off">
                                                <input type="text" name="representative_relation" class="form-control form-control-sm" maxlength="80" placeholder="Relationship (e.g. Son)">
                                            </span>
                                            <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> Record Received</button>
                                        </form>
                                        @endif
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="text-center py-5 text-muted"><i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>No applicants found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
                @include('partials.saved_reps_datalist', ['rows' => $applications ?? null])
            </div>
            @if($applications->hasPages())
                <div class="mt-3 d-flex justify-content-end">{{ $applications->links() }}</div>
            @endif
        </section>
    @endif
@endsection
