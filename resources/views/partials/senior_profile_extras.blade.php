{{-- Saved representatives and what the senior has received, on the shared senior profile.
     The Encoder and the senior's Barangay add or remove representatives (not inside the pop-up). --}}
@php
    $representatives = $representatives ?? collect();
    $benefitsReceived = $benefitsReceived ?? collect();
    $canEditReps = !($frame ?? false) && in_array(session('role'), ['encoder', 'barangay_admin'], true) && \App\Services\SeniorRepresentatives::ready();
    $repErrors = $errors->getBag('representative');
    $benefitSummary = \App\Services\SeniorBenefitsReceived::summary($benefitsReceived);
    $benefitShown = $benefitsReceived->take(10);
@endphp
@once
<style>
    .sp-sum { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
    .sp-sum span { background: var(--os-ivory-2, #FBF9F4); border: 1px solid var(--os-border, #E4DED0); border-radius: 10px; padding: 6px 10px; font-size: .82rem; color: var(--os-text-2, #68756C); }
    .sp-sum b { display: block; color: var(--os-forest, #123B2A); font-size: 1rem; }
    .sp-rep { display: flex; gap: 10px; align-items: flex-start; padding: 8px 0; border-bottom: 1px solid var(--os-beige, #EAE6DC); }
    .sp-rep:last-child { border-bottom: 0; }
    .sp-rep-body { flex: 1; min-width: 0; font-size: .9rem; }
    .sp-rep-body small { display: block; color: var(--os-text-2, #68756C); overflow-wrap: anywhere; }
    .sp-rep-tag { display: inline-block; font-size: .72rem; font-weight: 700; border-radius: 999px; padding: 1px 8px; background: var(--os-amber-soft, #F6EBD3); color: #7A5310; margin-left: 4px; }
    .sp-rep-form { border-top: 1px dashed var(--os-border, #E4DED0); margin-top: 8px; padding-top: 10px; }
    .sp-benefit-kind { font-size: .75rem; color: var(--os-text-2, #68756C); display: block; }
</style>
@endonce

<div class="sp-card" id="sp-benefits">
    <div class="sp-card-title"><i class="bi bi-gift"></i> Benefits Received</div>
    <div class="sp-card-body">
        @if($benefitsReceived->isNotEmpty())
            <div class="sp-sum">
                <span><b>₱{{ number_format($benefitSummary['cash_total'], 2) }}</b>Cash received (all)</span>
                <span><b>₱{{ number_format($benefitSummary['cash_this_year'], 2) }}</b>This year ({{ now()->year }})</span>
                <span><b>{{ $benefitSummary['count'] }}</b>Items</span>
            </div>
            <table class="sp-table">
                <thead><tr><th>Date</th><th>Received</th><th class="text-end">Amount</th></tr></thead>
                <tbody>
                    @foreach($benefitShown as $item)
                        <tr>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($item['date'])->format('M d, Y') }}</td>
                            <td>
                                <span class="fw-semibold">{{ $item['title'] }}</span>
                                <span class="sp-benefit-kind"><i class="bi {{ \App\Services\SeniorBenefitsReceived::kindIcon($item['kind']) }}"></i> {{ \App\Services\SeniorBenefitsReceived::kindLabel($item['kind']) }}@if($item['representative']) · claimed by {{ $item['representative'] }}@endif @if($item['late']) · late claim @endif</span>
                            </td>
                            <td class="text-end text-nowrap">{{ $item['amount'] !== null ? '₱' . number_format($item['amount'], 2) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if($benefitsReceived->count() > $benefitShown->count())
                <div class="sp-empty">Showing the latest {{ $benefitShown->count() }} of {{ $benefitsReceived->count() }}.</div>
            @endif
        @else
            <div class="sp-empty">Nothing received yet (claimed pension, payouts, aid and completed services show here).</div>
        @endif
    </div>
</div>

<div class="sp-card" id="sp-representatives">
    <div class="sp-card-title"><i class="bi bi-person-check"></i> Saved Representatives</div>
    <div class="sp-card-body">
        @if(session('rep_success'))<div class="alert alert-success py-2 small mb-2"><i class="bi bi-check-circle-fill me-1"></i>{{ session('rep_success') }}</div>@endif
        @if(session('rep_error'))<div class="alert alert-warning py-2 small mb-2"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ session('rep_error') }}</div>@endif
        @forelse($representatives as $rep)
            <div class="sp-rep">
                <i class="bi bi-person-circle fs-4 text-success"></i>
                <div class="sp-rep-body">
                    <span class="fw-semibold">{{ $rep->full_name }}</span> <span class="sp-rep-tag">{{ $rep->relation }}</span>
                    @if($loop->first && $representatives->count() > 1)<span class="sp-rep-tag">Main</span>@endif
                    @if($rep->phone || $rep->address)<small>{{ collect([$rep->phone, $rep->address])->filter()->implode(' · ') }}</small>@endif
                    <small>Added by {{ $rep->added_by_type === 'senior' ? 'the senior' : ($rep->added_by_name ?: 'the office') }} · {{ \Carbon\Carbon::parse($rep->created_at)->format('M d, Y') }}</small>
                </div>
                @if($canEditReps)
                    <form method="POST" action="{{ route('admin.seniors.representatives.remove', [$senior->id, $rep->id]) }}" data-confirm="Remove {{ $rep->full_name }} as a saved representative?" data-confirm-ok="Remove" data-confirm-tone="danger">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Remove"><i class="bi bi-trash"></i></button>
                    </form>
                @endif
            </div>
        @empty
            <div class="sp-empty">No saved representative. They are picked at payouts and printed on the authorization letter.</div>
        @endforelse

        @if($canEditReps && $representatives->count() < \App\Services\SeniorRepresentatives::MAX)
            <details class="sp-rep-form" @if($repErrors->any()) open @endif>
                <summary class="fw-semibold text-success" style="cursor: pointer;"><i class="bi bi-plus-lg"></i> Add a representative</summary>
                <form method="POST" action="{{ route('admin.seniors.representatives.store', $senior->id) }}" class="row g-2 mt-1">
                    @csrf
                    @if($repErrors->any())<div class="col-12"><div class="alert alert-danger py-2 small mb-0">{{ $repErrors->first() }}</div></div>@endif
                    <div class="col-sm-7"><label class="form-label small mb-1">Full name</label><input type="text" name="full_name" value="{{ old('full_name') }}" class="form-control form-control-sm" maxlength="150" required></div>
                    <div class="col-sm-5"><label class="form-label small mb-1">Relationship</label>
                        <select name="relation" class="form-select form-select-sm" required>
                            <option value="">Choose</option>
                            @foreach(\App\Services\SeniorRepresentatives::relations() as $relation)
                                <option value="{{ $relation }}" @selected(old('relation') === $relation)>{{ $relation }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-5"><label class="form-label small mb-1">Contact number <span class="text-muted">(optional)</span></label><input type="tel" name="phone" value="{{ old('phone') }}" class="form-control form-control-sm" maxlength="20"></div>
                    <div class="col-sm-7"><label class="form-label small mb-1">Address <span class="text-muted">(optional)</span></label><input type="text" name="address" value="{{ old('address') }}" class="form-control form-control-sm" maxlength="255"></div>
                    <div class="col-12"><button type="submit" class="btn btn-sm btn-success"><i class="bi bi-person-plus me-1"></i>Save representative</button></div>
                </form>
            </details>
        @endif
    </div>
</div>
@if($canEditReps)
    @include('partials.confirm-modal')
@endif
