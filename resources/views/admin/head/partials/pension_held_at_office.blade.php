{{-- OSCA Head: pensions held at the OSCA Office after the follow-up (view only; the Encoder records the claim). --}}
@php
    $heldReady = \App\Services\PensionHeldAtOffice::ready();
    $heldRows = $heldReady ? \App\Services\PensionHeldAtOffice::rows(null, null, null) : collect();
    $heldTotal = $heldRows->sum(fn ($row) => (float) $row->amount);
@endphp
@if($heldReady)
<section class="schedule-card mt-3" id="held-at-office">
    <details @if($heldRows->isNotEmpty() && request('held')) open @endif>
        <summary class="d-flex flex-wrap justify-content-between align-items-center gap-2" style="cursor:pointer;">
            <span class="fw-bold"><i class="bi bi-safe2 text-success me-1"></i> Held at Office <small class="text-muted fw-normal">(unclaimed after the follow-up, kept until claimed)</small></span>
            <span class="badge rounded-pill {{ $heldRows->isEmpty() ? 'text-bg-light border' : 'text-bg-warning' }}">{{ $heldRows->count() }} · ₱{{ number_format($heldTotal, 2) }}</span>
        </summary>
        <p class="small text-muted mt-2 mb-2">After you review a follow-up, whoever still did not claim keeps the pension at the OSCA Office. The Encoder records the claim when the senior comes. Scheduling another follow-up moves them back to that schedule.</p>
        @if($heldRows->isEmpty())
            <p class="text-muted small mb-0">No pension is held at the office right now.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead><tr><th>Senior</th><th>Barangay</th><th>Release</th><th class="text-end">Amount</th><th>Held since</th></tr></thead>
                    <tbody>
                        @foreach($heldRows as $row)
                            <tr>
                                <td>{{ $row->last_name }}, {{ $row->first_name }} <small class="text-muted d-block">{{ $row->osca_id_no ?: '—' }}</small></td>
                                <td>{{ $row->barangay_name ?? '—' }}</td>
                                <td>{{ $row->release_title }}</td>
                                <td class="text-end">₱{{ number_format((float) $row->amount, 2) }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($row->held_since)->format('M d, Y') }} <small class="text-muted">({{ (int) \Illuminate\Support\Carbon::parse($row->held_since)->diffInDays(now()) }} days)</small></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </details>
</section>
@endif
