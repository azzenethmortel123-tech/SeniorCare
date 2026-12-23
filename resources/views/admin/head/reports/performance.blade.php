@php
    $fmt = fn ($value) => $value === null ? '—' : number_format((float) $value, 1);
    $pct = fn ($part, $whole) => $whole ? number_format($part / $whole * 100, 1) . '%' : '—';
@endphp

@extends('admin.head.layout')

@section('title', 'Performance Report')

@section('page_title', 'Performance Report')

@section('page_subtitle', 'How fast requests and releases are handled')

@section('page_actions')
<div class="d-flex gap-2 no-print">
                <button onclick="window.print()" class="btn btn-outline-secondary fw-bold"><i class="bi bi-printer me-1"></i> Print</button>
                <a href="{{ route('admin.head.reports') }}" class="btn btn-outline-success fw-bold"><i class="bi bi-arrow-left me-1"></i> Back</a>
            </div>
@endsection

@push('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-1.css') }}?v=1">
<style>

    </style>
<style>@include('admin.head.reports._formal-overrides')</style>
<style>
        .perf-filter { display: flex; flex-wrap: wrap; gap: 8px; align-items: end; }
        .perf-filter .form-select, .perf-filter .form-control { min-width: 150px; }
        .perf-filter [hidden] { display: none !important; }
        .perf-note { font-size: .82rem; color: #64748b; }
        .perf-num { font-variant-numeric: tabular-nums; }
        .perf-section { break-inside: avoid; }
        .perf-empty { color: #94a3b8; }
    </style>
@endpush

@section('content')
<form method="GET" action="{{ route('admin.reports.performance') }}" class="content-card perf-filter no-print mb-3">
                <div>
                    <label class="form-label small fw-semibold mb-1" for="perfPeriod">Period</label>
                    <select class="form-select form-select-sm" id="perfPeriod" name="period" onchange="document.getElementById('perfDates').hidden = this.value !== 'custom'">
                        @foreach($presets as $key => $label)
                            <option value="{{ $key }}" @selected($preset === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div id="perfDates" class="d-flex gap-2" @if($preset !== 'custom') hidden @endif>
                    <div>
                        <label class="form-label small fw-semibold mb-1" for="perfFrom">From</label>
                        <input type="date" class="form-control form-control-sm" id="perfFrom" name="from" value="{{ $period['from']->toDateString() }}">
                    </div>
                    <div>
                        <label class="form-label small fw-semibold mb-1" for="perfTo">To</label>
                        <input type="date" class="form-control form-control-sm" id="perfTo" name="to" value="{{ $period['to']->toDateString() }}">
                    </div>
                </div>
                <div>
                    <label class="form-label small fw-semibold mb-1" for="perfBrgy">Barangay</label>
                    <select class="form-select form-select-sm" id="perfBrgy" name="brgy">
                        <option value="">All barangays</option>
                        @foreach($barangays as $id => $name)
                            <option value="{{ $id }}" @selected($barangayId === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn btn-success btn-sm fw-bold"><i class="bi bi-funnel me-1"></i> Show</button>
            </form>

            @include('reports.partials.document-header', [
                'title' => 'Performance Report',
                'period' => $period['label'],
                'description' => 'Processing times, reach per barangay, Social Pension claim rates and senior feedback' . ($barangayName ? ' — Barangay ' . $barangayName : ' — all barangays') . '.',
            ])

            <p class="perf-note mb-3">
                Days are calendar days. Only records with the needed dates are counted (for example, masterlist imports have no registration history);
                the <strong>Counted</strong> column shows how many. Period: <strong>{{ $period['label'] }}</strong>{{ $barangayName ? ' · Barangay ' . $barangayName : '' }}.
            </p>

            {{-- 1. Processing times --}}
            @php
                $timeSections = [
                    ['title' => '1. Registration (approved in the period)', 'data' => $report['registration'], 'rows' => $report['registration']['rows'] ?? [], 'first' => 'Step'],
                    ['title' => '2. Service applications (claimed in the period)', 'data' => $report['services'], 'rows' => ($report['services']['ready'] ?? false) ? array_merge([$report['services']['whole']], $report['services']['per_service']) : [], 'first' => 'Service'],
                    ['title' => '3. Time at each step of a service application', 'data' => $report['services'], 'rows' => $report['services']['per_step'] ?? [], 'first' => 'Step (who has it)'],
                    ['title' => '4. OSCA ID', 'data' => $report['ids'], 'rows' => $report['ids']['rows'] ?? [], 'first' => 'Step'],
                ];
            @endphp
            <h5 class="fw-bold mt-2 mb-2">I. Processing Time (days)</h5>
            @foreach($timeSections as $section)
                <div class="content-card mb-3 perf-section">
                    <h6 class="fw-bold mb-2">{{ $section['title'] }}</h6>
                    @if(!($section['data']['ready'] ?? false))
                        <p class="perf-empty small mb-0">Not available on this system.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table custom-table align-middle mb-0">
                                <thead><tr><th>{{ $section['first'] }}</th><th class="text-end">Counted</th><th class="text-end">Average</th><th class="text-end">Median</th><th class="text-end">Longest</th></tr></thead>
                                <tbody>
                                    @forelse($section['rows'] as $row)
                                        <tr @class(['fw-bold' => str_contains($row['label'], 'whole process') || str_contains($row['label'], 'all services')])>
                                            <td>{{ $row['label'] }}</td>
                                            <td class="text-end perf-num">{{ $row['count'] }}</td>
                                            <td class="text-end perf-num">{{ $fmt($row['average']) }}</td>
                                            <td class="text-end perf-num">{{ $fmt($row['median']) }}</td>
                                            <td class="text-end perf-num">{{ $fmt($row['longest']) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="5" class="text-center perf-empty py-3">No records in this period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @endforeach

            {{-- 2. Reach --}}
            <h5 class="fw-bold mt-4 mb-2">II. Reach per Barangay</h5>
            <div class="content-card mb-3 perf-section">
                <p class="perf-note mb-2">Members = approved, active and living seniors. Online accounts are as of today; new registrations and seniors served are for the period. Served = received a service or a pension / allowance. Older records with no recorded source are not counted as online or staff-encoded.</p>
                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead><tr><th>Barangay</th><th class="text-end">Members</th><th class="text-end">With online account</th><th class="text-end">New: online</th><th class="text-end">New: encoded by staff</th><th class="text-end">Served</th></tr></thead>
                        <tbody>
                            @forelse($report['reach']['rows'] as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row['barangay'] }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['members']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['with_account']) }} <span class="text-muted small">({{ $pct($row['with_account'], $row['members']) }})</span></td>
                                    <td class="text-end perf-num">{{ number_format($row['registered_online']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['registered_by_staff']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($row['served']) }} <span class="text-muted small">({{ $pct($row['served'], $row['members']) }})</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center perf-empty py-3">No seniors yet.</td></tr>
                            @endforelse
                        </tbody>
                        @if(count($report['reach']['rows']) > 1)
                            @php $t = $report['reach']['totals']; @endphp
                            <tfoot>
                                <tr class="fw-bold">
                                    <td>Total</td>
                                    <td class="text-end perf-num">{{ number_format($t['members']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($t['with_account']) }} <span class="small">({{ $pct($t['with_account'], $t['members']) }})</span></td>
                                    <td class="text-end perf-num">{{ number_format($t['registered_online']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($t['registered_by_staff']) }}</td>
                                    <td class="text-end perf-num">{{ number_format($t['served']) }} <span class="small">({{ $pct($t['served'], $t['members']) }})</span></td>
                                </tr>
                            </tfoot>
                        @endif
                    </table>
                </div>
            </div>

            {{-- 3. Pension --}}
            <h5 class="fw-bold mt-4 mb-2">III. Social Pension Payouts</h5>
            <div class="content-card mb-3 perf-section">
                <p class="perf-note mb-2">Payouts dated in the period. The list of seniors comes from the LGU masterlist.</p>
                @if(!($report['pension']['ready'] ?? false))
                    <p class="perf-empty small mb-0">Not available on this system.</p>
                @else
                    <div class="table-responsive">
                        <table class="table custom-table align-middle mb-0">
                            <thead><tr><th>Payout</th><th class="text-end">On the list</th><th class="text-end">Claimed on the day</th><th class="text-end">Claimed at follow-up</th><th class="text-end">Not claimed</th><th class="text-end">By a representative</th><th class="text-end">Claim rate</th></tr></thead>
                            <tbody>
                                @forelse($report['pension']['rows'] as $row)
                                    <tr>
                                        <td><div class="fw-semibold">{{ $row['title'] }}</div><div class="small text-muted">{{ \Illuminate\Support\Carbon::parse($row['date'])->format('M j, Y') }}</div></td>
                                        <td class="text-end perf-num">{{ number_format($row['listed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['on_the_day']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['at_follow_up']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['not_claimed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($row['by_representative']) }}</td>
                                        <td class="text-end perf-num fw-bold">{{ $row['claim_rate'] === null ? '—' : number_format($row['claim_rate'], 1) . '%' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center perf-empty py-3">No Social Pension payout in this period.</td></tr>
                                @endforelse
                            </tbody>
                            @if(count($report['pension']['rows']) > 1)
                                @php $t = $report['pension']['totals']; @endphp
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td>Total</td>
                                        <td class="text-end perf-num">{{ number_format($t['listed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['on_the_day']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['at_follow_up']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['not_claimed']) }}</td>
                                        <td class="text-end perf-num">{{ number_format($t['by_representative']) }}</td>
                                        <td class="text-end perf-num">{{ $t['claim_rate'] === null ? '—' : number_format($t['claim_rate'], 1) . '%' }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                @endif
            </div>

            {{-- 4. Senior feedback --}}
            <h5 class="fw-bold mt-4 mb-2">IV. Senior Feedback</h5>
            <div class="content-card mb-3 perf-section">
                <p class="perf-note mb-2">Ratings (1 to 5 stars) that seniors gave after claiming an application, in the period. Satisfied = 4 or 5 stars.</p>
                @php $fb = $report['feedback']; @endphp
                @if(!($fb['ready'] ?? false))
                    <p class="perf-empty small mb-0">Not available on this system.</p>
                @elseif(!$fb['overall']['count'])
                    <p class="perf-empty small mb-0">No feedback in this period.</p>
                @else
                    @foreach(['per_service' => 'Service', 'per_office' => 'Responsible office'] as $key => $first)
                        <div class="table-responsive mb-3">
                            <table class="table custom-table align-middle mb-0">
                                <thead><tr><th>{{ $first }}</th><th class="text-end">Ratings</th><th class="text-end">Average</th><th class="text-end">Satisfied</th></tr></thead>
                                <tbody>
                                    @foreach($fb[$key] as $row)
                                        <tr><td>{{ $row['label'] }}</td><td class="text-end perf-num">{{ number_format($row['count']) }}</td><td class="text-end perf-num">{{ number_format($row['average'], 1) }} / 5</td><td class="text-end perf-num">{{ $row['satisfied'] }}%</td></tr>
                                    @endforeach
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold"><td>All feedback</td><td class="text-end perf-num">{{ number_format($fb['overall']['count']) }}</td><td class="text-end perf-num">{{ number_format($fb['overall']['average'], 1) }} / 5</td><td class="text-end perf-num">{{ $fb['overall']['satisfied'] }}%</td></tr>
                                </tfoot>
                            </table>
                        </div>
                    @endforeach
                    @if($fb['comments'])
                        <h6 class="fw-bold mb-2">Latest comments</h6>
                        <ul class="list-unstyled mb-0">
                            @foreach($fb['comments'] as $comment)
                                <li class="mb-2"><span class="fw-semibold">{{ $comment->rating }}/5 · {{ $comment->service_name ?: 'Service' }}</span> <span class="text-muted small">{{ \Illuminate\Support\Carbon::parse($comment->created_at)->format('M j, Y') }}</span><br>{{ $comment->comment }}</li>
                            @endforeach
                        </ul>
                    @endif
                @endif
            </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@include('reports.partials.report-kit')
@endpush
