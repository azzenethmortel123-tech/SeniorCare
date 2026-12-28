@extends('admin.head.layout')

@section('title', 'Decision Support (DSS)')
@section('page_title', 'Decision Support (DSS)')
@section('page_subtitle', 'Not Yet Reached: seniors the office has not served in the last ' . \App\Services\NotYetReached::MONTHS . ' months')

@section('page_actions')
    <form method="GET" action="{{ route('admin.head.not_reached') }}" class="d-flex gap-2 bp-noprint">
        <select name="barangay" class="form-select form-select-sm" aria-label="Barangay" onchange="this.form.submit()">
            <option value="">All barangays</option>
            @foreach($barangays as $id => $name)
                <option value="{{ $id }}" @selected($barangayId === (int) $id)>{{ $name }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
    </form>
@endsection

@include('admin.head.partials.dss_page_styles')

@section('content')
    <div class="bp-noprint">@include('admin.head.partials.dss_tabs', ['active' => 'not_reached'])</div>
    <div class="bp-print-title">Seniors Not Yet Reached{{ $barangayId ? ' — ' . $barangays[$barangayId] : '' }}, {{ now()->format('M d, Y') }}</div>

    <p class="bp-note"><i class="bi bi-info-circle me-1"></i>
        "Not yet reached" means no service or incentive application (other than a rejected one) and no pension or allowance claimed in the last {{ \App\Services\NotYetReached::MONTHS }} months.
        Points show who is hardest to reach on their own:
        @foreach(\App\Services\NotYetReached::POINTS as [$points, $label]){{ $label }} (+{{ $points }}){{ $loop->last ? '.' : ', ' }}@endforeach
        The Barangay sees the same list for its seniors and can apply for them.
    </p>

    @php
        $total = $summary->sum('total');
        $notReached = $summary->sum('not_reached');
    @endphp
    <section class="osca-stat-grid" aria-label="Reach summary">
        <div class="osca-stat tone-gold">
            <span class="osca-stat-icon"><i class="bi bi-person-exclamation"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($notReached) }}</span><span class="osca-stat-label d-block">Not yet reached (all barangays)</span></span>
        </div>
        <div class="osca-stat tone-green">
            <span class="osca-stat-icon"><i class="bi bi-people"></i></span>
            <span><span class="osca-stat-value d-block">{{ $total ? round(100 * ($total - $notReached) / $total) : 0 }}%</span><span class="osca-stat-label d-block">Approved seniors reached</span></span>
        </div>
        <div class="osca-stat tone-red">
            <span class="osca-stat-icon"><i class="bi bi-telephone-x"></i></span>
            <span><span class="osca-stat-value d-block">{{ number_format($list->where('has_phone', false)->count()) }}</span><span class="osca-stat-label d-block">{{ $barangayId ? 'In this barangay' : 'Of them' }}, no phone number</span></span>
        </div>
    </section>

    @unless($barangayId)
        <section class="bp-card">
            <h2>Per barangay <small>highest share first</small></h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead><tr><th>Barangay</th><th class="num">Approved seniors</th><th class="num">Not yet reached</th><th class="num">Share</th></tr></thead>
                    <tbody>
                        @forelse($summary as $row)
                            <tr>
                                <td><a href="{{ route('admin.head.not_reached', ['barangay' => $row->barangay_id]) }}">{{ $row->barangay }}</a></td>
                                <td class="num">{{ number_format($row->total) }}</td>
                                <td class="num">{{ number_format($row->not_reached) }}</td>
                                <td class="num">{{ $row->percent }}%</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">No approved seniors yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endunless

    <section class="bp-card">
        <h2>Seniors <small>most points first{{ $list->count() > 200 ? ', first 200 shown' : '' }}</small></h2>
        @include('partials.not_reached_table', ['rows' => $list->take(200), 'showBarangay' => !$barangayId, 'applyRoute' => null])
    </section>
@endsection
