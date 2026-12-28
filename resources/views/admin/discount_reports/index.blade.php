@extends($layout)

@section('title', 'Discount Reports')
@section('page_title', 'Discount Reports')
@section('page_subtitle', 'Businesses reported by seniors for not giving the senior citizen discount (RA 9994)')

@section('content')
@php
    $svc = \App\Services\DiscountReports::class;
    $chips = [
        'open' => ['Open', (int) ($counts['submitted'] ?? 0) + (int) ($counts['in_review'] ?? 0)],
        'resolved' => ['Resolved', (int) ($counts['resolved'] ?? 0)],
        'closed' => ['Closed', (int) ($counts['closed'] ?? 0)],
        'all' => ['All', (int) collect($counts)->sum()],
    ];
    $stateClass = ['submitted' => 'text-bg-warning', 'in_review' => 'text-bg-info', 'resolved' => 'text-bg-success', 'closed' => 'text-bg-secondary'];
@endphp
<style>
    .dr-card { margin-bottom: 14px; padding: 16px; border: 1px solid var(--card-border, #e2e8f0); border-radius: 6px; background: #fff; }
    .dr-card.is-focus { border-color: var(--os-amber, #c9a227); box-shadow: 0 0 0 3px rgba(201, 162, 39, .18); }
    .dr-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .dr-head h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .dr-head small { display: block; color: var(--text-muted, #64748b); }
    .dr-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 8px 16px; margin-bottom: 10px; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 4px; background: #f8fafc; font-size: .86rem; }
    .dr-facts span { display: block; color: #64748b; font-size: .76rem; font-weight: 700; text-transform: uppercase; }
    .dr-form { display: grid; grid-template-columns: 190px 1fr auto; gap: 8px; align-items: start; }
    @media (max-width: 767.98px) { .dr-form { grid-template-columns: 1fr; } }
    .dr-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .dr-chips a { padding: 6px 12px; border: 1px solid #d6dbe1; border-radius: 4px; background: #fff; color: #334155; font-size: .86rem; font-weight: 700; text-decoration: none; }
    .dr-chips a.active { border-color: #225026; background: #225026; color: #fff; }
</style>

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<div class="alert alert-info small">
    Call the business or visit, remind them of RA 9994 (20% discount and VAT exemption), and write what happened. The senior reads your note on their page. Businesses reported more than once are listed at the bottom.
</div>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <nav class="dr-chips" aria-label="Filter">
        @foreach($chips as $key => [$label, $count])
            <a href="{{ route('admin.discount_reports.index', ['status' => $key, 'q' => $search ?: null]) }}" class="{{ $status === $key ? 'active' : '' }}">{{ $label }} ({{ $count }})</a>
        @endforeach
    </nav>
    <form method="GET" class="d-flex gap-2" role="search">
        <input type="hidden" name="status" value="{{ $status }}">
        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Business, senior or tracking no." aria-label="Search">
        <button class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
    </form>
</div>

@forelse($reports as $report)
    <section class="dr-card {{ $focus === (int) $report->id ? 'is-focus' : '' }}" id="report-{{ $report->id }}">
        <div class="dr-head">
            <div>
                <h3>{{ $report->business_name }} <span class="fw-normal text-muted">· {{ $svc::BUSINESS_TYPES[$report->business_type] ?? $report->business_type }}</span></h3>
                <small>{{ $report->tracking_no }} · Reported {{ \Illuminate\Support\Carbon::parse($report->created_at)->format('M d, Y g:i A') }}</small>
            </div>
            <span class="badge {{ $stateClass[$report->status] ?? 'text-bg-secondary' }} align-self-start">{{ $svc::STATUSES[$report->status] ?? $report->status }}</span>
        </div>
        <div class="dr-facts">
            <div><span>Problem</span>{{ $svc::ISSUES[$report->issue] ?? $report->issue }}</div>
            <div><span>Date</span>{{ \Illuminate\Support\Carbon::parse($report->incident_date)->format('M d, Y') }}</div>
            <div><span>Where</span>{{ $report->business_address ?: '—' }}</div>
            <div><span>Amount paid</span>{{ $report->amount !== null ? '₱' . number_format((float) $report->amount, 2) : '—' }}</div>
            <div><span>Senior</span>{{ $report->last_name }}, {{ $report->first_name }}<small class="d-block text-muted">{{ $report->barangay_name ?: '—' }}@if($report->senior_phone) · {{ $report->senior_phone }}@endif</small></div>
            @if($report->submitted_by)<div><span>Sent by</span>{{ $report->submitted_by }}</div>@endif
            @if($report->receipt_path)<div><span>Receipt</span><a href="{{ \App\Services\SeniorFiles::url($report->receipt_path) }}" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> Open</a></div>@endif
        </div>
        @if($report->details)<p class="small mb-2"><strong>Senior's account:</strong> {{ $report->details }}</p>@endif
        @if($report->office_note)<p class="small mb-2 text-muted"><strong>Last note to the senior:</strong> {{ $report->office_note }} @if($report->handled_by_name)({{ $report->handled_by_name }}, {{ \Illuminate\Support\Carbon::parse($report->handled_at)->format('M d, Y') }})@endif</p>@endif

        <form method="POST" action="{{ route('admin.discount_reports.update', $report->id) }}" class="dr-form">
            @csrf
            <select name="status" class="form-select form-select-sm" aria-label="Status">
                @foreach($svc::STATUSES as $key => $label)
                    <option value="{{ $key }}" @selected($report->status === $key || ($report->status === 'submitted' && $key === 'in_review'))>{{ $label }}</option>
                @endforeach
            </select>
            <textarea name="office_note" rows="2" maxlength="1000" class="form-control form-control-sm" placeholder="Note to the senior (needed for Resolved or Closed), e.g. We called the pharmacy; they will give the discount."></textarea>
            <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Save and tell the senior</button>
        </form>
    </section>
@empty
    <div class="content-card p-4 text-center text-muted">No reports here.</div>
@endforelse

@if($reports->hasPages())<div class="mt-3">{{ $reports->links() }}</div>@endif

@if($repeat->isNotEmpty())
    <div class="content-card mt-4 p-3">
        <h2 class="h6 fw-bold mb-2"><i class="bi bi-exclamation-triangle text-warning"></i> Reported more than once</h2>
        <ul class="mb-0 small">
            @foreach($repeat as $row)
                <li><a href="{{ route('admin.discount_reports.index', ['status' => 'all', 'q' => $row->business_name]) }}">{{ $row->business_name }}</a>: {{ $row->total }} reports</li>
            @endforeach
        </ul>
    </div>
@endif
@endsection
