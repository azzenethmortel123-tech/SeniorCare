@extends('layouts.barangay')
@section('title', 'Family Access')
@section('page_title', 'Family Access')
@section('page_subtitle', 'Family members asking to sign in for a senior')

@push('styles')
<style>
    .fa-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .fa-tabs a { padding: 6px 12px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; color: var(--os-text-soft, #334155); font-size: .86rem; font-weight: 700; text-decoration: none; }
    .fa-tabs a.active { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
    .av-card { margin-bottom: 14px; padding: 16px; border: 1px solid var(--card-border); border-radius: 4px; background: #fff; }
    .av-card.is-focus { border-color: var(--os-amber, #c9a227); box-shadow: 0 0 0 3px rgba(201, 162, 39, .18); }
    .av-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; margin-bottom: 10px; }
    .av-head h3 { margin: 0; font-size: 1rem; font-weight: 700; }
    .av-head small { display: block; color: var(--text-muted); }
    .av-state { display: inline-block; padding: 3px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; border: 1px solid #e7d48f; background: #fdf8e6; color: var(--os-warning-ink, #7a5c00); }
    .av-state.is-approved { border-color: #b9d8bd; background: #eef7ef; color: var(--os-forest-2, #225026); }
    .av-state.is-closed { border-color: #d6dbe1; background: #f3f5f7; color: var(--os-text-2, #64748b); }
    .av-facts { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 8px 16px; margin-bottom: 12px; padding: 10px 12px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 4px; background: var(--os-ivory-2, #f8fafc); font-size: .86rem; }
    .av-facts span { display: block; color: var(--os-text-2, #64748b); font-size: .78rem; font-weight: 700; text-transform: uppercase; }
    .av-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
    .av-actions .btn { display: inline-flex; gap: 6px; align-items: center; }
    @media (max-width: 575.98px) { .av-actions .btn { flex: 1 1 100%; justify-content: center; } }
</style>
@endpush

@section('content')
<div class="alert alert-info">
    A family member who is approved can sign in for the senior: see the senior's services and records, apply, and answer "will attend". Applications they send show "Sent by Family member …". They cannot change the senior's password, contact details or saved representatives. One family member per senior.
    <details class="mt-1 small"><summary>Before you approve</summary>Call the senior (or visit) to make sure they know this person and agree. The senior is told about every request and can remove the access in their Account Settings.</details>
</div>

<nav class="fa-tabs" aria-label="Filter">
    <a href="{{ route('barangay.family_access', ['status' => 'pending']) }}" class="{{ $status === 'pending' ? 'active' : '' }}">Waiting ({{ (int) ($counts['pending'] ?? 0) }})</a>
    <a href="{{ route('barangay.family_access', ['status' => 'approved']) }}" class="{{ $status === 'approved' ? 'active' : '' }}">Approved ({{ (int) ($counts['approved'] ?? 0) }})</a>
    <a href="{{ route('barangay.family_access', ['status' => 'all']) }}" class="{{ $status === 'all' ? 'active' : '' }}">All</a>
</nav>

@forelse($requests as $row)
    @php
        $seniorName = trim("{$row->last_name}, {$row->first_name} " . ($row->middle_name ?? ''));
        $stateClass = $row->status === 'approved' ? 'is-approved' : ($row->status === 'pending' ? '' : 'is-closed');
    @endphp
    <section class="av-card {{ $focus === (int) $row->id ? 'is-focus' : '' }}" id="family-{{ $row->id }}">
        <div class="av-head">
            <div>
                <h3>{{ $row->full_name }} <span class="fw-normal text-muted">· {{ $row->relation }}</span></h3>
                <small>For <a href="{{ route('barangay.seniors.show', $row->senior_id) }}">{{ $seniorName }}</a> · Request #{{ $row->id }} · {{ \Carbon\Carbon::parse($row->created_at)->format('M d, Y g:i A') }}</small>
            </div>
            <span class="av-state {{ $stateClass }}">{{ \App\Services\SeniorFamilyAccess::STATUSES[$row->status] ?? $row->status }}</span>
        </div>

        <div class="av-facts">
            <div><span>Family member's mobile</span>{{ $row->phone ?: '—' }}</div>
            <div><span>Username</span>{{ $row->username }}</div>
            <div><span>Senior's OSCA ID</span>{{ $row->osca_id_no ?: '—' }}</div>
            <div><span>Senior's mobile</span>{{ $row->senior_phone ?: '—' }}</div>
            <div><span>Senior's own account</span>{{ $row->account_claim_status === 'active' && $row->senior_username ? 'Yes (will be told)' : 'None' }}</div>
            @if($row->status === 'approved')
                <div><span>Last sign-in</span>{{ $row->last_login_at ? \Carbon\Carbon::parse($row->last_login_at)->format('M d, Y g:i A') : 'Not yet' }}</div>
            @endif
        </div>
        @if($row->reviewed_at)
            <p class="small mb-2 text-muted">{{ \App\Services\SeniorFamilyAccess::STATUSES[$row->status] ?? $row->status }} by {{ $row->reviewed_by_name ?: '—' }} on {{ \Carbon\Carbon::parse($row->reviewed_at)->format('M d, Y') }}@if($row->review_note) · “{{ $row->review_note }}”@endif</p>
        @endif

        @if($row->status === 'pending')
            <form method="POST" action="{{ route('barangay.family_access.review', $row->id) }}">
                @csrf
                <label class="form-label small mb-1" for="note-{{ $row->id }}">Note (needed when you do not approve)</label>
                <textarea id="note-{{ $row->id }}" name="note" rows="2" class="form-control form-control-sm" maxlength="255" placeholder="e.g. The senior did not know this person."></textarea>
                <div class="av-actions">
                    <button type="submit" name="decision" value="approve" class="btn btn-success btn-sm"
                            data-confirm="Let {{ $row->full_name }} sign in for {{ $row->first_name }} {{ $row->last_name }}?" data-confirm-ok="Approve" data-confirm-tone="success">
                        <i class="bi bi-check2-circle"></i> Approve
                    </button>
                    <button type="submit" name="decision" value="reject" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle"></i> Do not approve</button>
                </div>
            </form>
        @elseif($row->status === 'approved')
            <form method="POST" action="{{ route('barangay.family_access.review', $row->id) }}"
                  data-confirm="Remove the access of {{ $row->full_name }}? They are signed out right away." data-confirm-ok="Remove access" data-confirm-tone="danger">
                @csrf
                <input type="hidden" name="decision" value="revoke">
                <div class="av-actions">
                    <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-person-x"></i> Remove access</button>
                </div>
            </form>
        @endif
    </section>
@empty
    <div class="content-card p-4 text-center text-muted">
        {{ $status === 'pending' ? "No family access requests waiting for {$barangayName}." : 'Nothing to show.' }}
    </div>
@endforelse

@if($requests->hasPages())
    <div class="mt-3">{{ $requests->links() }}</div>
@endif
@endsection
