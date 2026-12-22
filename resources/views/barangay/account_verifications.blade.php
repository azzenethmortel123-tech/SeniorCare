@extends('layouts.barangay')
@section('title', 'Account Verification')
@section('page_title', 'Account Verification')
@section('page_subtitle', 'Seniors with an OSCA ID asking for an online account')

@push('styles')
<style>
    .av-card { margin-bottom: 14px; padding: 16px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; }
    .av-card.is-focus { border-color: var(--os-amber, #c9a227); box-shadow: 0 0 0 3px rgba(201, 162, 39, .18); }
    .av-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .av-head h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .av-head small { display: block; color: var(--text-muted); }
    .av-state { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; border: 1px solid #e7d48f; background: #fdf8e6; color: var(--os-warning-ink, #7a5c00); }
    .av-state.is-pending { border-color: #b9d8bd; background: #eef7ef; color: var(--os-forest-2, #225026); }
    .av-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 8px 16px; margin-bottom: 12px; padding: 10px 12px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 4px; background: var(--os-ivory-2, #f8fafc); font-size: .86rem; }
    .av-facts span { display: block; color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
    .av-records { margin: 0 0 12px; padding: 0; list-style: none; }
    .av-records li { margin-bottom: 6px; }
    .av-records label { display: flex; gap: 10px; align-items: flex-start; padding: 10px 12px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 4px; cursor: pointer; }
    .av-records input:checked + div { color: var(--os-forest-2, #225026); }
    .av-records label:has(input:checked) { border-color: #2e7d32; background: #f1f8f2; }
    .av-records label.is-taken { cursor: not-allowed; opacity: .65; }
    .av-tag { display: inline-block; margin: 2px 4px 0 0; padding: 1px 6px; border-radius: 3px; background: #eef2f7; color: var(--os-text-soft, #334155); font-size: .78rem; font-weight: 700; }
    .av-tag.is-same { background: var(--os-forest-soft, #e3f1e5); color: var(--os-forest-2, #225026); }
    .av-tag.is-diff { background: var(--os-danger-soft, #fdecec); color: var(--os-danger-ink, #9b1c1c); }
    .av-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .av-actions .btn { display: inline-flex; gap: 6px; align-items: center; }
    .av-empty { padding: 10px 12px; border: 1px dashed var(--os-border-strong, #cbd5e1); border-radius: 4px; color: var(--os-text-2, #64748b); font-size: .86rem; }
    @media (max-width: 575.98px) { .av-actions .btn { flex: 1 1 100%; justify-content: center; } }
</style>
@endpush

@section('content')
@php
    $same = fn ($left, $right) => preg_replace('/[^a-z0-9]/', '', \Illuminate\Support\Str::ascii(\Illuminate\Support\Str::lower((string) $left)))
        === preg_replace('/[^a-z0-9]/', '', \Illuminate\Support\Str::ascii(\Illuminate\Support\Str::lower((string) $right)));
@endphp
<div class="alert alert-info">
    Check each request against the record and the senior's ID, then link it. Only {{ $barangayName }} decides.
    <details class="mt-1 small"><summary>Learn more</summary>These seniors already have an OSCA ID, but the system could not open their account on its own (no matching record, or the record has no email). The OSCA Head and Encoder can see this list.</details>
</div>

@forelse($claims as $claim)
    @php
        $identity = $claim->identity;
        $isPending = $claim->status === 'pending';
        $hasAccount = $identity['username'] !== '' && $identity['password_hash'] !== '';
    @endphp
    <section class="av-card {{ $focus === (int) $claim->id ? 'is-focus' : '' }}" id="claim-{{ $claim->id }}">
        <div class="av-head">
            <div>
                <h3>{{ \App\Services\AccountVerifications::fullName($identity) }}</h3>
                <small>Request #{{ $claim->id }} · {{ \Carbon\Carbon::parse($claim->created_at)->format('M d, Y g:i A') }}</small>
            </div>
            <span class="av-state {{ $isPending ? 'is-pending' : '' }}">{{ \App\Services\AccountVerifications::LABELS[$claim->status] ?? $claim->status }}</span>
        </div>

        <div class="av-facts">
            <div><span>OSCA ID</span>{{ $identity['osca_id_no'] ?: 'Not provided' }}</div>
            <div><span>Birthdate</span>{{ $identity['birthdate'] ? \Carbon\Carbon::parse($identity['birthdate'])->format('M d, Y') : 'Not provided' }}</div>
            <div><span>Address</span>{{ $identity['address_line'] ?: 'Not provided' }}</div>
            <div><span>Contact</span>{{ $identity['email'] ?: 'No email' }}@if($identity['phone']) · {{ $identity['phone'] }}@endif</div>
            <div><span>Account</span>{{ $isPending ? 'Verified by email code' : ($hasAccount ? 'Username ' . $identity['username'] . ' ready' : 'Not set up yet') }}</div>
        </div>
        @if($claim->review_notes)<p class="small mb-2"><strong>Earlier note:</strong> {{ $claim->review_notes }}</p>@endif

        <form method="POST" action="{{ route('barangay.account_verifications.review', $claim->id) }}">
            @csrf
            @if($isPending)
                <p class="small mb-2">The senior entered the code sent to the email on the record. Activate if the details match the senior you know.</p>
            @elseif($claim->candidates->isEmpty())
                <div class="av-empty mb-2"><i class="bi bi-search me-1"></i> No record of {{ $barangayName }} matches this OSCA ID or these details. The record may not be imported yet: ask the OSCA Encoder, then mark it for follow-up.</div>
            @else
                <p class="small fw-semibold mb-2">Which record is this senior?</p>
                <ul class="av-records">
                    @foreach($claim->candidates as $record)
                        @php $taken = !empty($record->username) || in_array($record->account_claim_status, ['active', 'pending'], true); @endphp
                        <li>
                            <label class="{{ $taken ? 'is-taken' : '' }}">
                                <input type="radio" name="senior_id" value="{{ $record->id }}" class="form-check-input mt-1" @disabled($taken) @checked($claim->candidates->count() === 1 && !$taken)>
                                <div>
                                    <strong>{{ $record->last_name }}, {{ $record->first_name }} {{ $record->middle_name }}</strong>
                                    <div class="small text-muted">{{ $record->osca_id_no ?: 'No OSCA ID' }} · {{ $record->birthdate ? \Carbon\Carbon::parse($record->birthdate)->format('M d, Y') : '—' }} · {{ $record->address_line ?: '—' }}</div>
                                    <span class="av-tag {{ $same($record->osca_id_no, $identity['osca_id_no']) ? 'is-same' : 'is-diff' }}">OSCA ID {{ $same($record->osca_id_no, $identity['osca_id_no']) ? 'same' : 'different' }}</span>
                                    @php $sameBirthday = substr((string) $record->birthdate, 0, 10) === $identity['birthdate']; @endphp
                                    <span class="av-tag {{ $sameBirthday ? 'is-same' : 'is-diff' }}">Birthday {{ $sameBirthday ? 'same' : 'different' }}</span>
                                    <span class="av-tag {{ $same($record->last_name, $identity['last_name']) && $same($record->first_name, $identity['first_name']) ? 'is-same' : 'is-diff' }}">Name {{ $same($record->last_name, $identity['last_name']) && $same($record->first_name, $identity['first_name']) ? 'same' : 'different' }}</span>
                                    @if($taken)<span class="av-tag">Already has an account</span>@endif
                                </div>
                            </label>
                        </li>
                    @endforeach
                </ul>
            @endif

            <label class="form-label small mb-1" for="note-{{ $claim->id }}">Note to the senior (needed for follow-up or reject)</label>
            <textarea id="note-{{ $claim->id }}" name="review_notes" rows="2" class="form-control form-control-sm" maxlength="1000" placeholder="e.g. Please bring your OSCA ID to the barangay hall."></textarea>

            <div class="av-actions">
                @if($isPending)
                    <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm"><i class="bi bi-check2-circle"></i> Activate account</button>
                @elseif($claim->candidates->isNotEmpty())
                    <button type="submit" name="decision" value="link" class="btn btn-success btn-sm"><i class="bi bi-link-45deg"></i> {{ $hasAccount ? 'Link and activate' : 'Link to record' }}</button>
                @endif
                @unless($isPending)
                    <button type="submit" name="decision" value="follow_up" class="btn btn-outline-secondary btn-sm"><i class="bi bi-chat-left-text"></i> Needs follow-up</button>
                @endunless
                <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Reject</button>
            </div>
        </form>
    </section>
@empty
    <div class="content-card p-4 text-center text-muted">No account requests waiting for {{ $barangayName }}.</div>
@endforelse

@if($history->isNotEmpty())
    <div class="content-card mt-4">
        <div class="p-3 border-bottom"><h2 class="h6 fw-bold mb-0">Decided in the Last 60 Days</h2></div>
        <div class="table-responsive">
            <table class="table custom-table align-middle mb-0">
                <thead><tr><th>Senior</th><th>OSCA ID</th><th>Decision</th><th>Date</th></tr></thead>
                <tbody>
                    @foreach($history as $claim)
                        <tr>
                            <td class="fw-semibold">{{ \App\Services\AccountVerifications::fullName($claim->identity) }}</td>
                            <td>{{ $claim->identity['osca_id_no'] ?: '—' }}</td>
                            <td>{{ \App\Services\AccountVerifications::LABELS[$claim->status] ?? $claim->status }}@if($claim->review_notes)<small class="d-block text-muted">{{ $claim->review_notes }}</small>@endif</td>
                            <td class="text-nowrap">{{ \Carbon\Carbon::parse($claim->reviewed_at)->format('M d, Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
