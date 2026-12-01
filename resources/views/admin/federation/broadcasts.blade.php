@extends('admin.federation.layout')

@section('title', 'Barangay Broadcasts')
@section('page_title', 'Barangay Broadcasts')

@push('styles')
<style>
    .bc-recipient-picker { display: none; margin-top: 10px; padding: 10px; border: 1px solid var(--osca-border); border-radius: 10px; background: var(--osca-green-tint); }
    .bc-recipient-picker.is-open { display: block; }
    .bc-barangay-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(140px, 1fr)); gap: 4px 10px; max-height: 190px; margin-top: 8px; overflow-y: auto; }
    .bc-barangay-list label { display: flex; gap: 6px; align-items: center; padding: 3px 4px; border-radius: 6px; font-size: .86rem; cursor: pointer; }
    .bc-barangay-list label:hover { background: #fff; }
    .bc-table td, .bc-table th { vertical-align: middle; }
    .bc-table .bc-title { font-weight: 700; color: var(--osca-green-dark); line-height: 1.25; }
    .bc-ack { min-width: 92px; }
    .bc-ack .progress { height: 6px; }
    .bc-dialog { width: min(720px, calc(100vw - 24px)); max-width: none; max-height: calc(100vh - 32px); padding: 0; border: 0; border-radius: 16px; background: transparent; }
    .bc-dialog::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
    .bc-dialog-box { display: flex; flex-direction: column; max-height: calc(100vh - 32px); border: 1px solid var(--osca-border); border-top: 5px solid var(--osca-green-mid); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
    .bc-dialog-head { display: flex; gap: 12px; align-items: flex-start; justify-content: space-between; padding: 18px 20px 12px; border-bottom: 1px solid #edf2ee; }
    .bc-dialog-head h2 { margin: 4px 0 0; color: var(--osca-green-dark); font-size: 1.15rem; font-weight: 800; }
    .bc-dialog-body { padding: 16px 20px 20px; overflow-y: auto; }
    .bc-dialog-close { flex: 0 0 auto; width: 36px; height: 36px; padding: 0; border: 1px solid var(--osca-border); border-radius: 10px; background: var(--osca-green-soft); color: var(--osca-green-dark); }
    .bc-section-title { margin: 18px 0 8px; color: var(--osca-muted); font-size: .74rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
    .bc-receipts { max-height: 240px; overflow-y: auto; border: 1px solid var(--osca-border); border-radius: 10px; }
    .bc-receipts table { margin: 0; }
    .bc-receipts thead th { position: sticky; top: 0; z-index: 1; background: #f6f9f6; }
    .bc-minutes { padding: 12px 14px; border-left: 4px solid var(--osca-gold); border-radius: 8px; background: #fffbf0; white-space: pre-line; }
</style>
@endpush

@section('content')
    @php
        $statusOf = function ($broadcast) {
            if (!$broadcast->event_date) return ['Sent', 'secondary'];
            $date = \Illuminate\Support\Carbon::parse($broadcast->event_date);
            if ($date->isFuture()) return ['Upcoming', 'info'];
            if ($date->isToday()) return ['Today', 'warning'];
            return !empty($broadcast->minutes) ? ['Minutes recorded', 'success'] : ['Needs minutes', 'danger'];
        };
    @endphp

    @if($fromMswdo->isNotEmpty())
        <section class="card border-0 shadow-sm mb-3 border-start border-4 border-warning">
            <div class="card-header bg-white py-3">
                <h2 class="h6 fw-bold mb-1"><i class="bi bi-inbox-fill me-1"></i> From the MSWDO ({{ $fromMswdo->count() }})</h2>
                <p class="text-muted small mb-0">Forward these to the Barangay Presidents. The form below is filled in for you; check it, then send.</p>
            </div>
            <div class="list-group list-group-flush">
                @foreach($fromMswdo as $item)
                    <div class="list-group-item d-flex flex-wrap gap-2 justify-content-between align-items-center {{ $prefill && $prefill->id === $item->id ? 'bg-warning-subtle' : '' }}">
                        <div>
                            <strong>{{ $item->title }}</strong>
                            <div class="small text-muted">From {{ $item->sent_by_name ?: 'MSWDO' }} · {{ \Carbon\Carbon::parse($item->created_at)->format('M d, Y') }}@if($item->event_date) · For {{ \Carbon\Carbon::parse($item->event_date)->format('M d, Y') }}@endif</div>
                        </div>
                        <a href="{{ route('admin.federation.broadcasts', ['from_mswdo' => $item->id]) }}#broadcastForm" class="btn btn-sm btn-success"><i class="bi bi-forward-fill me-1"></i> Forward to Barangays</a>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <div class="row g-3">
        <div class="col-xl-5">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h2 class="h6 fw-bold mb-1">{{ $prefill ? 'Forward the MSWDO Announcement' : 'Send a Broadcast' }}</h2>
                    <p class="text-muted small mb-0">Selected barangays receive it as a notification. A reminder is sent automatically on the scheduled day.</p>
                </div>
                <form method="POST" action="{{ route('admin.federation.broadcasts.store') }}" class="card-body" id="broadcastForm"
                      data-confirm="Send this broadcast to all {{ $barangayCount }} barangays?"
                      data-confirm-title="Send broadcast?" data-confirm-ok="Yes, send" data-confirm-tone="success">
                    @csrf
                    @if($prefill)
                        <input type="hidden" name="mswdo_announcement_id" value="{{ $prefill->id }}">
                    @elseif(old('mswdo_announcement_id'))
                        <input type="hidden" name="mswdo_announcement_id" value="{{ old('mswdo_announcement_id') }}">
                    @endif
                    <div class="mb-3">
                        <label class="form-label fw-semibold d-block">Send to <span class="text-danger">*</span></label>
                        <div class="d-flex flex-wrap gap-3">
                            <label class="form-check m-0">
                                <input class="form-check-input" type="radio" name="recipient_scope" value="all" @checked(old('recipient_scope', 'all') === 'all')>
                                All barangays ({{ $barangayCount }})
                            </label>
                            <label class="form-check m-0">
                                <input class="form-check-input" type="radio" name="recipient_scope" value="selected" @checked(old('recipient_scope') === 'selected')>
                                Selected barangays
                            </label>
                        </div>
                        <div class="bc-recipient-picker {{ old('recipient_scope') === 'selected' ? 'is-open' : '' }}" id="recipientPicker">
                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                <input type="search" class="form-control form-control-sm flex-grow-1" id="barangaySearch" placeholder="Search barangay" style="min-width: 150px; max-width: 240px;">
                                <button type="button" class="btn btn-sm btn-outline-success" data-pick="all">Select all</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-pick="none">Clear all</button>
                                <span class="small fw-semibold text-success ms-auto"><span id="pickedCount">0</span> selected</span>
                            </div>
                            <div class="bc-barangay-list">
                                @foreach($barangays as $barangay)
                                    <label data-name="{{ strtolower($barangay->name) }}">
                                        <input type="checkbox" class="form-check-input m-0" name="barangay_ids[]" value="{{ $barangay->id }}" @checked(in_array($barangay->id, old('barangay_ids', [])))>
                                        {{ $barangay->name }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        @error('barangay_ids') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-5">
                            <label for="broadcastPurpose" class="form-label fw-semibold">Purpose <span class="text-danger">*</span></label>
                            <select id="broadcastPurpose" name="purpose" class="form-select @error('purpose') is-invalid @enderror" required>
                                <option value="" disabled @selected(!old('purpose', $prefill ? 'advisory' : null))>Select</option>
                                @foreach($purposes as $purposeKey => $purposeLabel)
                                    <option value="{{ $purposeKey }}" @selected(old('purpose', $prefill ? 'advisory' : null) === $purposeKey)>{{ $purposeLabel }}</option>
                                @endforeach
                            </select>
                            @error('purpose') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-7">
                            <label for="broadcastTitle" class="form-label fw-semibold">Title <span class="text-danger">*</span></label>
                            <input id="broadcastTitle" name="title" type="text" class="form-control @error('title') is-invalid @enderror" maxlength="150" value="{{ old('title', $prefill->title ?? '') }}" placeholder="e.g. Monthly meeting" required>
                            @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <fieldset class="mb-3">
                        <legend class="form-label fw-semibold fs-6 mb-2">Schedule <span class="text-muted fw-normal small" id="scheduleHint">(if any)</span></legend>
                        <div class="row g-2">
                            <div class="col-6">
                                <label for="broadcastDate" class="form-label small mb-1">Date <span class="text-danger d-none" id="dateRequiredMark">*</span></label>
                                <input id="broadcastDate" name="event_date" type="date" class="form-control @error('event_date') is-invalid @enderror" min="{{ today()->addDay()->toDateString() }}" value="{{ old('event_date', $prefill->event_date ?? '') }}">
                                @error('event_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-6">
                                <label for="broadcastTime" class="form-label small mb-1">Time <span class="text-muted">(optional)</span></label>
                                <input id="broadcastTime" name="event_time" type="time" class="form-control @error('event_time') is-invalid @enderror" value="{{ old('event_time', $prefill->event_time ?? '') }}">
                                @error('event_time') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="broadcastVenue" class="form-label small mb-1">Venue <span class="text-muted">(optional)</span></label>
                                <input id="broadcastVenue" name="venue" type="text" class="form-control @error('venue') is-invalid @enderror" maxlength="150" value="{{ old('venue', $prefill->venue ?? '') }}" placeholder="e.g. OSCA Office, Municipal Hall">
                                @error('venue') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </fieldset>

                    <div class="mb-3">
                        <label for="broadcastMessage" class="form-label fw-semibold">Message <span class="text-danger">*</span></label>
                        <textarea id="broadcastMessage" name="message" class="form-control @error('message') is-invalid @enderror" rows="4" maxlength="2000" placeholder="Details, what to bring, or what the barangay should do." required>{{ old('message', $prefill ? 'Mula sa MSWDO: ' . $prefill->message : '') }}</textarea>
                        @error('message') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text text-end"><span id="messageCount">0</span>/2000</div>
                    </div>
                    <button type="submit" class="btn btn-success w-100">
                        <i class="bi bi-broadcast me-1"></i><span id="sendLabel">Send to All Barangays</span>
                    </button>
                </form>
            </section>
        </div>

        <div class="col-xl-7">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-2">
                    <div>
                        <h2 class="h6 fw-bold mb-0">Broadcast History</h2>
                        <p class="text-muted small mb-0">Press <strong>View</strong> for details, acknowledgements and minutes.</p>
                    </div>
                    <span class="badge rounded-pill text-bg-light border">{{ $broadcasts->total() }} total</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover bc-table mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Broadcast</th>
                                <th>Schedule</th>
                                <th class="text-center">Ack.</th>
                                <th>Status</th>
                                <th class="text-end"><span class="visually-hidden">Action</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($broadcasts as $broadcast)
                                @php
                                    [$statusLabel, $statusTone] = $statusOf($broadcast);
                                @endphp
                                <tr>
                                    <td>
                                        @if(!empty($broadcast->purpose))<span class="badge rounded-pill text-bg-light border mb-1">{{ $purposes[$broadcast->purpose] ?? $broadcast->purpose }}</span>@endif
                                        <div class="bc-title">{{ $broadcast->title }}</div>
                                        <small class="text-muted">{{ \Illuminate\Support\Carbon::parse($broadcast->created_at)->format('M d, Y') }} · {{ ($broadcast->recipient_scope ?? 'all') === 'selected' ? $broadcast->recipient_count . ' selected barangay(s)' : 'All barangays' }}</small>
                                    </td>
                                    <td class="small text-nowrap">
                                        @if($broadcast->event_date)
                                            {{ \Illuminate\Support\Carbon::parse($broadcast->event_date)->format('M d, Y') }}
                                            @if($broadcast->event_time)<div class="text-muted">{{ \Illuminate\Support\Carbon::parse($broadcast->event_time)->format('g:i A') }}</div>@endif
                                        @else
                                            <span class="text-muted">—</span>
                                        @endif
                                    </td>
                                    <td class="text-center bc-ack">
                                        @if($broadcast->recipients->isNotEmpty())
                                            <div class="small fw-bold">{{ $broadcast->acknowledged_count }}/{{ $broadcast->recipients->count() }}</div>
                                            <div class="progress" role="progressbar" aria-label="Acknowledged" aria-valuenow="{{ $broadcast->acknowledged_count }}" aria-valuemin="0" aria-valuemax="{{ $broadcast->recipients->count() }}">
                                                <div class="progress-bar bg-success" style="width: {{ round($broadcast->acknowledged_count / max(1, $broadcast->recipients->count()) * 100) }}%"></div>
                                            </div>
                                        @else
                                            <span class="text-muted small">—</span>
                                        @endif
                                    </td>
                                    <td><span class="badge text-bg-{{ $statusTone }}">{{ $statusLabel }}</span></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-success" data-open-dialog="bcView{{ $broadcast->id }}">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-5">No broadcasts sent yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($broadcasts->hasPages()) <div class="card-footer bg-white">{{ $broadcasts->links() }}</div> @endif
            </section>
        </div>
    </div>

    {{-- One pop-up per broadcast on this page --}}
    @foreach($broadcasts as $broadcast)
        @php
            [$statusLabel, $statusTone] = $statusOf($broadcast);
            $canRecordMinutes = $broadcast->event_date && !\Illuminate\Support\Carbon::parse($broadcast->event_date)->isFuture();
        @endphp
        <dialog class="bc-dialog" id="bcView{{ $broadcast->id }}" aria-labelledby="bcViewTitle{{ $broadcast->id }}">
            <div class="bc-dialog-box">
                <div class="bc-dialog-head">
                    <div>
                        @if(!empty($broadcast->purpose))<span class="badge rounded-pill text-bg-light border">{{ $purposes[$broadcast->purpose] ?? $broadcast->purpose }}</span>@endif
                        <span class="badge text-bg-{{ $statusTone }}">{{ $statusLabel }}</span>
                        <h2 id="bcViewTitle{{ $broadcast->id }}">{{ $broadcast->title }}</h2>
                        <small class="text-muted">Sent by {{ $broadcast->sender_name ?: 'Federation President' }} · {{ \Illuminate\Support\Carbon::parse($broadcast->created_at)->format('M d, Y g:i A') }}</small>
                    </div>
                    <button type="button" class="bc-dialog-close" data-close-dialog aria-label="Close"><i class="bi bi-x-lg"></i></button>
                </div>
                <div class="bc-dialog-body">
                    @include('partials.broadcast_schedule', ['broadcast' => $broadcast])
                    <p class="mb-0 text-break" style="white-space: pre-line;">{{ $broadcast->message }}</p>

                    <div class="bc-section-title">Barangay acknowledgements</div>
                    @if($broadcast->recipients->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mb-2 small">
                            <span class="badge text-bg-secondary">{{ $broadcast->recipients->count() }} sent</span>
                            <span class="badge text-bg-info">{{ $broadcast->read_count }} read</span>
                            <span class="badge text-bg-success">{{ $broadcast->acknowledged_count }} acknowledged</span>
                        </div>
                        <div class="bc-receipts">
                            <table class="table table-sm align-middle">
                                <thead><tr><th>Barangay</th><th>Read</th><th>Acknowledged</th></tr></thead>
                                <tbody>
                                    @foreach($broadcast->recipients as $recipient)
                                        <tr>
                                            <td>{{ $recipient->barangay_name }}</td>
                                            <td>{!! $recipient->is_read ? '<span class="text-success fw-semibold">Yes</span>' : '<span class="text-muted">Not yet</span>' !!}</td>
                                            <td>
                                                @if($recipient->acknowledged_at)
                                                    <span class="text-success fw-semibold"><i class="bi bi-check-circle-fill"></i> {{ \Illuminate\Support\Carbon::parse($recipient->acknowledged_at)->format('M d, g:i A') }}</span>
                                                @else
                                                    <span class="text-muted">Not yet</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="small text-muted mb-0">This older broadcast has no per-barangay tracking.</p>
                    @endif

                    <div class="bc-section-title">Minutes / Remarks</div>
                    @if(!empty($broadcast->minutes))
                        <div class="bc-minutes mb-2">{{ $broadcast->minutes }}</div>
                        @if($broadcast->minutes_recorded_at)
                            <small class="text-muted d-block mb-2">Last updated {{ \Illuminate\Support\Carbon::parse($broadcast->minutes_recorded_at)->format('M d, Y g:i A') }}</small>
                        @endif
                    @endif
                    @if($canRecordMinutes)
                        <form method="POST" action="{{ route('admin.federation.broadcasts.minutes', $broadcast->id) }}">
                            @csrf
                            <input type="hidden" name="minutes_for" value="{{ $broadcast->id }}">
                            <textarea name="minutes" rows="4" maxlength="5000" class="form-control @if($errors->has('minutes') && (int) old('minutes_for') === $broadcast->id) is-invalid @endif"
                                      placeholder="e.g. Attendees, agreements, next steps..." required>{{ (int) old('minutes_for') === $broadcast->id ? old('minutes') : $broadcast->minutes }}</textarea>
                            @if((int) old('minutes_for') === $broadcast->id) @error('minutes') <div class="invalid-feedback">{{ $message }}</div> @enderror @endif
                            <div class="d-flex justify-content-end mt-2">
                                <button type="submit" class="btn btn-success btn-sm"><i class="bi bi-save me-1"></i>{{ $broadcast->minutes ? 'Update minutes' : 'Save minutes' }}</button>
                            </div>
                        </form>
                    @elseif(empty($broadcast->minutes))
                        <p class="small text-muted mb-0">
                            {{ $broadcast->event_date ? 'Minutes can be added on or after the scheduled date.' : 'This broadcast has no schedule, so it has no minutes.' }}
                        </p>
                    @endif
                </div>
            </div>
        </dialog>
    @endforeach

<script>
    (() => {
        const form = document.getElementById('broadcastForm');
        if (!form) return;
        const scheduled = @json(\App\Http\Controllers\FederationPresidentController::SCHEDULED_BROADCAST_PURPOSES);
        const total = {{ $barangayCount }};
        const purpose = document.getElementById('broadcastPurpose');
        const date = document.getElementById('broadcastDate');
        const hint = document.getElementById('scheduleHint');
        const mark = document.getElementById('dateRequiredMark');
        const message = document.getElementById('broadcastMessage');
        const count = document.getElementById('messageCount');
        const picker = document.getElementById('recipientPicker');
        const boxes = Array.from(picker.querySelectorAll('input[type="checkbox"]'));
        const pickedCount = document.getElementById('pickedCount');
        const sendLabel = document.getElementById('sendLabel');

        const syncPurpose = () => {
            const needsDate = scheduled.includes(purpose.value);
            date.required = needsDate;
            mark.classList.toggle('d-none', !needsDate);
            hint.textContent = needsDate ? '(date required)' : '(if any)';
        };
        const syncRecipients = () => {
            const selected = form.querySelector('input[name="recipient_scope"]:checked')?.value === 'selected';
            const picked = boxes.filter((box) => box.checked);
            picker.classList.toggle('is-open', selected);
            pickedCount.textContent = picked.length;
            if (selected) {
                const names = picked.map((box) => box.parentElement.textContent.trim());
                sendLabel.textContent = 'Send to ' + picked.length + ' Barangay(s)';
                form.dataset.confirm = picked.length
                    ? 'Send this broadcast to ' + picked.length + ' barangay(s):\n' + names.join(', ')
                    : 'No barangay selected yet.';
            } else {
                sendLabel.textContent = 'Send to All Barangays';
                form.dataset.confirm = 'Send this broadcast to all ' + total + ' barangays?';
            }
        };

        purpose.addEventListener('change', syncPurpose);
        form.querySelectorAll('input[name="recipient_scope"]').forEach((radio) => radio.addEventListener('change', syncRecipients));
        boxes.forEach((box) => box.addEventListener('change', syncRecipients));
        picker.querySelectorAll('[data-pick]').forEach((btn) => btn.addEventListener('click', () => {
            const on = btn.dataset.pick === 'all';
            boxes.forEach((box) => { if (!box.closest('label').hidden) box.checked = on; });
            syncRecipients();
        }));
        document.getElementById('barangaySearch').addEventListener('input', (event) => {
            const term = event.target.value.trim().toLowerCase();
            picker.querySelectorAll('.bc-barangay-list label').forEach((label) => { label.hidden = term !== '' && !label.dataset.name.includes(term); });
        });
        // Stop "selected" with nothing picked before the confirmation pop-up appears.
        form.addEventListener('submit', (event) => {
            const selected = form.querySelector('input[name="recipient_scope"]:checked')?.value === 'selected';
            if (selected && !boxes.some((box) => box.checked)) {
                event.preventDefault();
                event.stopImmediatePropagation();
                picker.scrollIntoView({ block: 'center', behavior: 'smooth' });
                picker.classList.add('border-danger');
            }
        }, true);
        message.addEventListener('input', () => { count.textContent = message.value.length; });
        count.textContent = message.value.length;
        syncPurpose();
        syncRecipients();
    })();

    (() => {
        document.querySelectorAll('[data-open-dialog]').forEach((btn) => btn.addEventListener('click', () => {
            document.getElementById(btn.dataset.openDialog)?.showModal();
        }));
        document.querySelectorAll('.bc-dialog').forEach((dialog) => {
            dialog.querySelector('[data-close-dialog]')?.addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
        });
        const reopen = @json((int) (old('minutes_for') ?: request('view')));
        if (reopen) document.getElementById('bcView' + reopen)?.showModal();
    })();
</script>
@endsection
