@extends('admin.federation.layout')

@section('title', 'Pension & Allowance Releases')
@section('page_title', 'Pension & Allowance Releases')
@section('content')
@php
    $categories = ['Claimed' => 'is-claimed', 'Not yet claimed' => 'is-waiting', 'No show' => 'is-noshow'];
@endphp
<style>
    .fr-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .fr-tab { padding: 8px 14px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; color: #334155; font-weight: 600; text-decoration: none; }
    .fr-tab.active { border-color: #225026; background: #225026; color: #fff; }
    .fr-summary th, .fr-summary td { white-space: nowrap; }
    .fr-cat { display: inline-block; min-width: 26px; padding: 1px 7px; border-radius: 3px; font-size: .78rem; font-weight: 700; text-align: center; }
    .fr-cat.is-claimed { background: #e3f1e5; color: #1f6b2a; }
    .fr-cat.is-waiting { background: #fdf3d0; color: #7a5c00; }
    .fr-cat.is-noshow { background: #fdecec; color: #9b1c1c; }
    .fr-barangay { margin-bottom: 8px; border: 1px solid #e2e8f0; border-radius: 4px; }
    .fr-barangay > summary { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; justify-content: space-between; padding: 10px 12px; cursor: pointer; font-weight: 700; list-style: none; }
    .fr-barangay > summary::-webkit-details-marker { display: none; }
    .fr-barangay[open] > summary { border-bottom: 1px solid #e2e8f0; background: #f8fafc; }
    .fr-group-title { margin: 10px 12px 6px; font-size: .82rem; font-weight: 700; text-transform: uppercase; }
    @media (max-width: 575px) { .fr-tab { flex: 1 1 auto; text-align: center; } }
</style>
<div>
    <div class="mb-3">
        <h1 class="h4 mb-1">Pension &amp; Allowance Releases</h1>
        <p class="text-muted mb-0">Who receives each release, by barangay and by claim category. Barangay claim forms open on the release date.</p>
    </div>

    <nav class="fr-tabs" aria-label="Kind of release">
        <a href="{{ route('admin.federation.pension_releases') }}" class="fr-tab {{ $type === 'pension' ? 'active' : '' }}"><i class="bi bi-cash-stack me-1"></i>Social Pension ({{ $counts['pension'] }})</a>
        <a href="{{ route('admin.federation.pension_releases', ['type' => 'allowance']) }}" class="fr-tab {{ $type === 'allowance' ? 'active' : '' }}"><i class="bi bi-gift me-1"></i>Allowance / Ayuda ({{ $counts['allowance'] }})</a>
    </nav>

    @forelse($releases as $release)
        @php
            $barangayGroups = $beneficiariesByRelease->get($release->id, collect());
            $all = $barangayGroups->flatten(1);
        @endphp
        <section class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>{{ $release->title }}</strong>
                        <span class="text-muted ms-2">Release date: {{ \Illuminate\Support\Carbon::parse($release->date_released)->format('M j, Y') }}</span>
                        <div class="small text-muted">
                            {{ $all->count() }} beneficiaries · ₱{{ number_format((float) $all->sum('amount'), 2) }}
                            @foreach($categories as $label => $class)
                                · <span class="fr-cat {{ $class }}">{{ $all->filter(fn ($r) => \App\Http\Controllers\FederationPresidentController::claimCategory($r->status) === $label)->count() }}</span> {{ $label }}
                            @endforeach
                        </div>
                    </div>
                    @if($type === 'pension')
                        @if($release->federation_distributed_at)
                            <span class="badge text-bg-success">Distributed to Barangays</span>
                        @else
                            <form method="POST" action="{{ route('admin.federation.pension_releases.distribute', $release->id) }}"
                                  data-confirm="Send this official recipient list to all affected Barangay Admins?">
                                @csrf
                                <button class="btn btn-success btn-sm" type="submit">Distribute lists to Barangays</button>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
            <div class="card-body">
                @if($barangayGroups->isEmpty())
                    <p class="text-muted mb-0">No barangay recipient lists are available for this release.</p>
                @else
                    <div class="table-responsive mb-3">
                        <table class="table table-sm align-middle mb-0 fr-summary">
                            <thead><tr><th>Barangay</th><th class="text-end">Beneficiaries</th>@foreach($categories as $label => $class)<th class="text-end">{{ $label }}</th>@endforeach<th class="text-end">Amount</th></tr></thead>
                            <tbody>
                                @foreach($barangayGroups as $barangayName => $recipients)
                                    <tr>
                                        <td class="fw-semibold">{{ $barangayName }}</td>
                                        <td class="text-end">{{ $recipients->count() }}</td>
                                        @foreach($categories as $label => $class)
                                            <td class="text-end"><span class="fr-cat {{ $class }}">{{ $recipients->filter(fn ($r) => \App\Http\Controllers\FederationPresidentController::claimCategory($r->status) === $label)->count() }}</span></td>
                                        @endforeach
                                        <td class="text-end">₱{{ number_format((float) $recipients->sum('amount'), 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @foreach($barangayGroups as $barangayName => $recipients)
                        <details class="fr-barangay">
                            <summary>
                                <span><i class="bi bi-geo-alt me-1"></i>{{ $barangayName }}</span>
                                <span class="small text-muted fw-normal">{{ $recipients->count() }} beneficiaries · show list</span>
                            </summary>
                            @foreach($recipients->groupBy(fn ($r) => \App\Http\Controllers\FederationPresidentController::claimCategory($r->status))->sortKeysUsing(fn ($a, $b) => array_search($a, array_keys($categories)) <=> array_search($b, array_keys($categories))) as $category => $people)
                                <p class="fr-group-title"><span class="fr-cat {{ $categories[$category] ?? '' }}">{{ $people->count() }}</span> {{ $category }}</p>
                                <div class="table-responsive px-2 pb-2">
                                    <table class="table table-sm table-bordered align-middle mb-0">
                                        <thead><tr><th>OSCA ID</th><th>Senior</th><th class="text-end">Amount</th></tr></thead>
                                        <tbody>
                                            @foreach($people as $recipient)
                                                <tr>
                                                    <td>{{ $recipient->osca_id_no ?: '—' }}</td>
                                                    <td>{{ $recipient->last_name }}, {{ $recipient->first_name }} {{ $recipient->middle_name }}</td>
                                                    <td class="text-end">₱{{ number_format((float) $recipient->amount, 2) }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            @endforeach
                        </details>
                    @endforeach
                @endif
            </div>
        </section>
    @empty
        <div class="card border-0 shadow-sm"><div class="card-body text-muted">No active {{ $type === 'pension' ? 'pension' : 'allowance' }} releases are available.</div></div>
    @endforelse
</div>
@endsection
