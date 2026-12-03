@extends('layouts.staff')

@section('title', 'Allowance Management')
@section('page_title', 'Allowance Management')

@section('content')
@include('partials.confirm-modal')

@if($errors->any())
    <div class="alert alert-danger py-2">
        <i class="bi bi-exclamation-triangle me-1"></i>{{ $errors->first() }}
    </div>
@endif

@if(!$selectedRelease)
    <div class="row g-3 mb-3">
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="metric-label">Total Records</div>
                    <h2>{{ $allowanceStats['total'] ?? 0 }}</h2>
                </div>
                <div class="stat-icon bg-icon-blue">
                    <i class="bi bi-cash-coin"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="metric-label">Claimed</div>
                    <h2>{{ $allowanceStats['claimed'] ?? 0 }}</h2>
                </div>
                <div class="stat-icon bg-icon-green">
                    <i class="bi bi-check-circle-fill"></i>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4">
            <div class="stat-card d-flex align-items-center justify-content-between">
                <div>
                    <div class="metric-label">Unclaimed / No Show</div>
                    <h2>{{ $allowanceStats['unclaimed'] ?? 0 }}</h2>
                </div>
                <div class="stat-icon bg-icon-amber">
                    <i class="bi bi-hourglass-split"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="filter-bar p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-9">
                <label class="form-label small text-muted mb-1">Search Allowance Release</label>
                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Release title...">
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-teal btn-sm w-100">
                    <i class="bi bi-search me-1"></i> Search
                </button>
            </div>
        </form>
    </div>

    <div class="content-card">
        <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-cash-stack text-success me-2"></i>
                    {{ ($showArchived ?? false) ? 'Archived Allowance Releases' : 'Allowance Releases' }}
                </h6>
                <small class="text-muted">Choose a release to see its beneficiary list.</small>
            </div>
            <a href="{{ route('staff.allowances', array_merge(request()->except(['page', 'archived', 'release_id']), ['archived' => ($showArchived ?? false) ? 0 : 1])) }}"
               class="btn btn-sm btn-outline-secondary">
                <i class="bi bi-archive me-1"></i>
                {{ ($showArchived ?? false) ? 'Back to Active' : 'View Archived' }}
            </a>
        </div>

        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Release Title</th>
                        <th>Release Date</th>
                        <th>Scope</th>
                        <th class="text-center">Eligible</th>
                        <th class="text-center">Claimed</th>
                        @if($showArchived ?? false)
                            <th>Summary</th>
                            <th>Ended</th>
                        @endif
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($releases as $release)
                        <tr>
                            <td class="fw-semibold">
                                {{ $release->title }}
                                <small class="d-block text-muted">{{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}{{ $release->funding_agency ? ' — ' . $release->funding_agency : '' }}</small>
                            </td>
                            <td>
                                <i class="bi bi-calendar3 me-1 text-secondary"></i>
                                {{ \Carbon\Carbon::parse($release->date_released)->format('M d, Y') }}
                            </td>
                            <td>{{ $release->barangay ?? 'All Barangays' }}</td>
                            <td class="text-center">{{ $release->eligible_count }}</td>
                            <td class="text-center">
                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">
                                    {{ $release->claimed_count }}
                                </span>
                            </td>

                            @if($showArchived ?? false)
                                @php
                                    $releaseSummary = $releaseSummaries->get($release->id) ?? null;
                                @endphp
                                <td class="small text-muted">
                                    @if($releaseSummary)
                                        {{ $releaseSummary->summary['claimed'] ?? 0 }} claimed
                                        @if(($releaseSummary->summary['no_show'] ?? 0) > 0)
                                            · {{ $releaseSummary->summary['no_show'] }} no show
                                        @endif
                                        @if(($releaseSummary->summary['unclaimed'] ?? 0) > ($releaseSummary->summary['no_show'] ?? 0))
                                            · {{ ($releaseSummary->summary['unclaimed'] ?? 0) - ($releaseSummary->summary['no_show'] ?? 0) }} unclaimed
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small text-muted">
                                    {{ optional(optional($releaseSummary)->ended_at)->format('M d, Y') ?? '—' }}
                                </td>
                            @endif

                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('staff.allowances', ['release_id' => $release->id]) }}"
                                       class="btn btn-sm btn-outline-teal">
                                        <i class="bi bi-eye me-1"></i> View List
                                    </a>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ ($showArchived ?? false) ? 8 : 6 }}" class="text-center text-muted py-5">
                                <i class="bi bi-cash-stack fs-3 d-block mb-2 opacity-50"></i>
                                No allowance releases found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-3 pb-3">
            {{ $releases->links() }}
        </div>
    </div>
@else
    @php
        $releaseDate = \Carbon\Carbon::parse($selectedRelease->date_released);
    @endphp

    <div class="page-header d-flex justify-content-between align-items-start">
        <div>
            <h5>
                <i class="bi bi-cash-stack text-success me-2"></i>
                {{ $selectedRelease->title }}
            </h5>
            <p>{{ $releaseDate->format('F d, Y') }} · {{ $selectedRelease->remarks ?: 'Allowance beneficiary list' }}</p>
        </div>
        <a href="{{ route('staff.allowances', ['archived' => ($showArchived ?? false) ? 1 : 0]) }}"
           class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Back to Releases
        </a>
    </div>

    <div class="alert alert-info py-2">
        <i class="bi bi-info-circle me-1"></i>
        The Barangay Admin records the claim status and representative details.
    </div>

    <div class="filter-bar p-3 mb-3">
        <form method="GET" class="row g-2 align-items-end">
            <input type="hidden" name="release_id" value="{{ $selectedRelease->id }}">
            <div class="col-md-5">
                <label class="form-label small text-muted mb-1">Search Beneficiary</label>
                <input type="search" name="search" value="{{ request('search') }}" class="form-control form-control-sm" placeholder="Name or OSCA ID">
            </div>
            <div class="col-md-3">
                <label class="form-label small text-muted mb-1">Barangay</label>
                <select name="barangay" class="form-select form-select-sm">
                    <option value="">All Barangays</option>
                    @foreach($barangays as $barangay)
                        <option value="{{ $barangay->name }}" {{ request('barangay') === $barangay->name ? 'selected' : '' }}>
                            {{ $barangay->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small text-muted mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Status</option>
                    <option value="Claimed" {{ request('status') === 'Claimed' ? 'selected' : '' }}>Claimed</option>
                    <option value="Not Yet Claimed" {{ request('status') === 'Not Yet Claimed' ? 'selected' : '' }}>Not Yet Claimed</option>
                    <option value="No Show" {{ request('status') === 'No Show' ? 'selected' : '' }}>No Show</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-teal btn-sm w-100">
                    <i class="bi bi-search me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>

    <div class="content-card">
        <div class="px-3 py-3 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold mb-0">
                    <i class="bi bi-people-fill text-success me-2"></i>Beneficiary List
                </h6>
                <small class="text-muted">Search results for this release</small>
            </div>
            <span class="badge bg-secondary-subtle text-secondary-emphasis border">Read only</span>
        </div>

        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead>
                    <tr>
                        <th>OSCA ID</th>
                        <th>Beneficiary</th>
                        <th>Barangay</th>
                        <th>Status</th>
                        <th>Date Released</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($allowances as $allowance)
                        <tr>
                            <td>{{ $allowance->osca_id_no ?? '—' }}</td>
                            <td class="fw-semibold">{{ $allowance->last_name }}, {{ $allowance->first_name }}</td>
                            <td>{{ $allowance->barangay }}</td>
                            <td>
                                @if($allowance->status === 'Claimed')
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle">Claimed</span>
                                @elseif($allowance->status === 'No Show')
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis border">No Show</span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">Not Yet Claimed</span>
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($allowance->date_released)->format('M d, Y') }}                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('staff.allowances.print', $allowance->id) }}"
                                       target="_blank"
                                       class="btn btn-sm btn-outline-secondary"
                                       title="Print">
                                        <i class="bi bi-printer"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">No beneficiaries found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-3 pb-3">
            {{ $allowances->links() }}
        </div>
    </div>
@endif

@endsection
