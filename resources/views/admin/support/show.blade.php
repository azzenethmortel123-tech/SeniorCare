@extends($layout)

@section('title', 'Ticket ' . $ticket->ticket_no)
@section('page_title', 'Ticket ' . $ticket->ticket_no)

@section('content')
<style>
    .hd-grid { display: grid; grid-template-columns: minmax(0, 1fr) 340px; gap: 16px; }
    .hd-card { margin-bottom: 14px; padding: 16px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; }
    .hd-card h2 { margin: 0 0 10px; color: #17381a; font-size: 1rem; font-weight: 700; }
    .hd-msg { margin-bottom: 10px; padding: 10px 12px; border-radius: 6px; background: #f8fafc; border: 1px solid #e2e8f0; }
    .hd-msg.is-requester { background: #fffbea; border-color: #f2e2a4; }
    .hd-msg.is-internal { background: #f1f5f9; border-style: dashed; }
    .hd-msg small { display: block; margin-bottom: 4px; color: #64748b; }
    .hd-status { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; }
    .hd-status.is-open { background: #fdf3d0; color: #7a5c00; }
    .hd-status.is-in_progress { background: #e0ecfb; color: #1d4f91; }
    .hd-status.is-escalated { background: #fdecec; color: #9b1c1c; }
    .hd-status.is-resolved, .hd-status.is-closed { background: #e3f1e5; color: #1f6b2a; }
    .hd-facts { display: grid; grid-template-columns: auto 1fr; gap: 4px 10px; margin: 0; font-size: .86rem; }
    .hd-facts dt { color: #64748b; }
    .hd-facts dd { margin: 0; font-weight: 600; }
    .hd-actions form { margin-bottom: 8px; }
    .hd-actions .btn { width: 100%; text-align: left; }
    @media (max-width: 991px) { .hd-grid { grid-template-columns: 1fr; } }
</style>

<a href="{{ route($routePrefix . '.index') }}" class="btn btn-outline-secondary btn-sm mb-3"><i class="bi bi-arrow-left"></i> All tickets</a>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="hd-grid">
    <div>
        <section class="hd-card">
            <div class="d-flex flex-wrap justify-content-between gap-2 mb-2">
                <h2 class="mb-0">{{ \App\Services\SupportDesk::CATEGORIES[$ticket->category] ?? $ticket->category }}</h2>
                <span class="hd-status is-{{ $ticket->status }}">{{ \App\Services\SupportDesk::STATUSES[$ticket->status] ?? $ticket->status }}</span>
            </div>
            @foreach($messages as $message)
                <div class="hd-msg {{ $message->author_type === 'requester' ? 'is-requester' : '' }} {{ $message->internal ? 'is-internal' : '' }}">
                    <small>
                        {{ $message->author_name ?: ucfirst($message->author_type) }} · {{ \Carbon\Carbon::parse($message->created_at)->format('M d, Y g:i A') }}
                        @if($message->internal) · <strong>Internal note</strong> (the senior does not see it)@elseif($message->sent_via) · sent by {{ $message->sent_via }}@endif
                    </small>
                    <div style="white-space: pre-line;">{{ $message->body }}</div>
                </div>
            @endforeach
        </section>

        <section class="hd-card">
            <h2>Answer</h2>
            <form method="POST" action="{{ route($routePrefix . '.reply', $ticket->id) }}">
                @csrf
                <textarea name="body" class="form-control mb-2" rows="4" maxlength="3000" required placeholder="Write the answer to the senior. It is emailed to the senior and shown when they track the ticket."></textarea>
                <div class="row g-2 align-items-center">
                    <div class="col-sm-5">
                        <select name="status" class="form-select form-select-sm" aria-label="Status after this answer">
                            <option value="">Keep the status</option>
                            @foreach(\App\Services\SupportDesk::STATUSES as $key => $label)
                                @if($key !== 'escalated')<option value="{{ $key }}">{{ $label }}</option>@endif
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label class="form-check-label small"><input type="checkbox" name="internal" value="1" class="form-check-input me-1">Internal note only</label>
                    </div>
                    <div class="col-sm-3 d-grid">
                        <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-send"></i> Send</button>
                    </div>
                </div>
            </form>
        </section>

        @if($applications->isNotEmpty())
            <section class="hd-card">
                <h2>Applications of the senior</h2>
                <p class="small text-muted">For service concerns: the status and history, to explain why it is not done yet.</p>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Service</th><th>Status</th><th>Applied</th><th>History</th></tr></thead>
                        <tbody>
                            @foreach($applications as $application)
                                <tr @if($ticket->application_id === $application->id) class="table-warning" @endif>
                                    <td>{{ $application->service_name }}@if($ticket->application_id === $application->id)<span class="d-block small text-muted">The ticket is about this one</span>@endif</td>
                                    <td>{{ $application->step_status ?? $application->status }}@if(!empty($application->reject_reason))<span class="d-block small text-muted">{{ $application->reject_reason }}</span>@endif</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($application->applied_at ?? $application->created_at)->format('M d, Y') }}</td>
                                    <td class="small">
                                        @foreach($history->get($application->id, collect()) as $step)
                                            <div>{{ \Carbon\Carbon::parse($step->created_at)->format('M d') }}: {{ $step->to_step_status }}@if($step->note) — {{ $step->note }}@endif</div>
                                        @endforeach
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>

    <aside>
        <section class="hd-card">
            <h2>Senior</h2>
            <dl class="hd-facts">
                <dt>Name</dt><dd>{{ $ticket->name }}</dd>
                <dt>OSCA ID</dt><dd>{{ $ticket->osca_id_no ?: '—' }}</dd>
                <dt>Phone</dt><dd>{{ $ticket->phone ?: '—' }}</dd>
                <dt>Email</dt><dd>{{ $ticket->email ?: 'None on record' }}</dd>
                <dt>From</dt><dd>{{ ucfirst($ticket->source) }}</dd>
                @if($senior)
                    <dt>Record</dt><dd>{{ $senior->status }}{{ $senior->active ? '' : ' · archived' }}{{ $locked ? ' · locked' : '' }}</dd>
                    @if(!empty($senior->deactivation_reason))<dt>Reason</dt><dd>{{ $senior->deactivation_reason }}</dd>@endif
                @else
                    <dt>Record</dt><dd class="text-danger">No senior record matches this OSCA ID</dd>
                @endif
            </dl>
            @unless($ticket->email)
                <p class="small text-muted mt-2 mb-0">No email on record: call the senior at the phone above, then write what you told them here.</p>
            @endunless
        </section>

        @if(!$isSystemAdmin && !in_array($ticket->status, ['escalated', 'closed'], true))
            <section class="hd-card">
                <h2>Needs the System Admin?</h2>
                <p class="small text-muted">For an archived account, a lock, a password, or a wrong record.</p>
                <form method="POST" action="{{ route('admin.support.escalate', $ticket->id) }}">
                    @csrf
                    <textarea name="note" class="form-control form-control-sm mb-2" rows="2" maxlength="1000" required placeholder="What should the System Admin do?"></textarea>
                    <button type="submit" class="btn btn-outline-danger btn-sm w-100"><i class="bi bi-arrow-up-right-circle"></i> Send to System Admin</button>
                </form>
            </section>
        @endif

        @if($isSystemAdmin && $senior)
            <section class="hd-card hd-actions">
                <h2>Overrides</h2>
                @unless($senior->active)
                    <form method="POST" action="{{ route('admin.system.support.restore', $ticket->id) }}" data-confirm="Restore the record and the login of {{ $ticket->name }}?" data-confirm-ok="Restore" data-confirm-tone="success">
                        @csrf<button class="btn btn-sm btn-outline-success"><i class="bi bi-arrow-counterclockwise"></i> Restore account access</button>
                    </form>
                @endunless
                <form method="POST" action="{{ route('admin.system.support.unlock', $ticket->id) }}">
                    @csrf<button class="btn btn-sm btn-outline-secondary" @disabled(!$locked)><i class="bi bi-unlock"></i> Unlock account{{ $locked ? '' : ' (not locked)' }}</button>
                </form>
                <form method="POST" action="{{ route('admin.system.support.reset_password', $ticket->id) }}" data-confirm="Email a temporary password to {{ $senior->email ?: 'the senior' }}?" data-confirm-ok="Send" data-confirm-tone="success">
                    @csrf<button class="btn btn-sm btn-outline-secondary"><i class="bi bi-key"></i> Email a temporary password</button>
                </form>
                <details class="mt-2">
                    <summary class="fw-semibold small">Correct the record</summary>
                    <form method="POST" action="{{ route('admin.system.support.record', $ticket->id) }}" class="mt-2">
                        @csrf
                        <input name="first_name" class="form-control form-control-sm mb-1" value="{{ $senior->first_name }}" required aria-label="First name">
                        <input name="middle_name" class="form-control form-control-sm mb-1" value="{{ $senior->middle_name }}" aria-label="Middle name" placeholder="Middle name">
                        <input name="last_name" class="form-control form-control-sm mb-1" value="{{ $senior->last_name }}" required aria-label="Last name">
                        <input type="date" name="birthdate" class="form-control form-control-sm mb-1" value="{{ substr((string) $senior->birthdate, 0, 10) }}" required aria-label="Birthdate">
                        <select name="barangay_id" class="form-select form-select-sm mb-1" aria-label="Barangay">
                            @foreach($barangays as $barangay)<option value="{{ $barangay->id }}" @selected((int) $senior->barangay_id === (int) $barangay->id)>{{ $barangay->name }}</option>@endforeach
                        </select>
                        <input name="phone" class="form-control form-control-sm mb-1" value="{{ $senior->phone }}" aria-label="Phone" placeholder="Phone">
                        <input type="email" name="email" class="form-control form-control-sm mb-2" value="{{ $senior->email }}" aria-label="Email" placeholder="Email">
                        <button class="btn btn-sm btn-success w-100" type="submit">Save corrections</button>
                    </form>
                </details>
            </section>
        @endif
    </aside>
</div>
@endsection
