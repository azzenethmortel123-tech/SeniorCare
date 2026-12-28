@extends($layout ?? 'admin.federation.layout')
@php
    $rp = $rp ?? 'admin.federation.service_applications';
    $canAct = is_bool($canAct ?? null) ? $canAct : true;
    $isOscaOffice = $isOscaOffice ?? false;
@endphp

@section('title', 'Review Service Application')
@section('page_title', 'Review Service Application')
@section('page_subtitle', 'Check the application and its requirements')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route($rp . '.service', ['service' => \App\Services\ServiceCatalog::find((string) $application->service_slug) ? $application->service_slug : 'all', 'stage' => \App\Services\ServiceApplicationBoard::stageOf($application->step_status)]) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to applications
        </a>
        <span class="badge fs-6 text-bg-secondary">{{ $application->step_status }}</span>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <section class="card mb-3">
                <div class="card-header fw-semibold">Applicant details</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Senior</dt>
                        <dd class="col-sm-8">{{ $application->last_name }}, {{ $application->first_name }}</dd>
                        <dt class="col-sm-4">Contact number</dt>
                        <dd class="col-sm-8">{{ $application->phone ?: '—' }}</dd>
                        <dt class="col-sm-4">Email</dt>
                        <dd class="col-sm-8">{{ $application->email ?: '—' }}</dd>
                        <dt class="col-sm-4">Service</dt>
                        <dd class="col-sm-8">{{ $application->service_name }}</dd>
                        <dt class="col-sm-4">Applied</dt>
                        <dd class="col-sm-8">
                            {{ \Carbon\Carbon::parse($application->applied_at ?? $application->created_at)->format('M d, Y g:i A') }}
                        </dd>
                        @if(!empty($application->submitted_by))
                            <dt class="col-sm-4">Sent by</dt>
                            <dd class="col-sm-8">{{ $application->submitted_by }}, for the senior</dd>
                        @endif
                        @if($application->step_status === 'Rejected')
                            <dt class="col-sm-4 text-danger">Rejection reason</dt>
                            <dd class="col-sm-8 text-danger">{{ $application->reject_reason ?: 'Not specified' }}</dd>
                        @endif
                    </dl>
                </div>
            </section>

            @php
                $checklistReady = \App\Services\ApplicationChecklist::ready();
                $checklist = $checklistReady ? \App\Services\ApplicationChecklist::items($application) : [];
                $checklistOpen = $checklistReady && $canAct && !in_array($application->step_status, ['Claimed', 'Rejected'], true);
                $checklistMissing = array_values(array_filter($checklist, [\App\Services\ApplicationChecklist::class, 'isMissing']));
            @endphp
            <section class="card mb-3" id="documents-checklist">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Required documents — {{ $office ?: 'OSCA Office' }}</span>
                    @if($checklist)
                        @if($checklistMissing)
                            <span class="badge rounded-pill text-bg-warning">{{ count($checklistMissing) }} still to hand in</span>
                        @else
                            <span class="badge rounded-pill text-bg-success">Complete</span>
                        @endif
                    @endif
                </div>
                @if(!$checklistReady)
                    <ul class="list-group list-group-flush">
                        @forelse($requirements as $requirement)
                            <li class="list-group-item"><i class="bi bi-check2-square text-success me-2"></i>{{ $requirement }}</li>
                        @empty
                            <li class="list-group-item text-muted">No additional requirements listed.</li>
                        @endforelse
                    </ul>
                @elseif(!$checklist)
                    <div class="card-body text-muted">No additional requirements listed.</div>
                @else
                    <form method="POST" action="{{ route($rp . '.documents_received', $application->id) }}">
                        @csrf
                        <ul class="list-group list-group-flush">
                            @foreach($checklist as $item)
                                @php $isMissing = \App\Services\ApplicationChecklist::isMissing($item); @endphp
                                <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                                    <label class="d-flex align-items-start gap-2 flex-grow-1 mb-0" style="min-width: 0; cursor: {{ $checklistOpen ? 'pointer' : 'default' }};">
                                        <input type="checkbox" class="form-check-input mt-1 flex-shrink-0" name="received[]" value="{{ $item['label'] }}" @checked($item['received_at']) @disabled(!$checklistOpen) aria-label="Received: {{ $item['label'] }}">
                                        <span class="text-break">
                                            {{ $item['label'] }}
                                            @if($item['original'])<span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border ms-1">Paper copy needed</span>@endif
                                            @unless($item['needed'])<span class="badge rounded-pill bg-light text-secondary border ms-1">Optional</span>@endunless
                                        </span>
                                    </label>
                                    <small class="text-nowrap {{ $item['received_at'] ? 'text-success' : ($isMissing ? 'text-danger' : 'text-muted') }} fw-semibold">
                                        @if($item['received_at'])
                                            <i class="bi bi-check-circle-fill"></i> Received {{ \Carbon\Carbon::parse($item['received_at'])->format('M d, Y') }}
                                        @elseif($isMissing)
                                            <i class="bi bi-exclamation-circle"></i> Not yet received
                                        @elseif($item['uploaded'])
                                            <i class="bi bi-paperclip"></i> Uploaded
                                        @else
                                            —
                                        @endif
                                    </small>
                                </li>
                            @endforeach
                        </ul>
                        @if($checklistOpen)
                            <div class="card-body border-top d-flex flex-wrap align-items-center gap-2">
                                <button type="submit" class="btn btn-sm btn-success"><i class="bi bi-check2-square me-1"></i>Save received documents</button>
                                <small class="text-muted">Tick each paper the senior has handed in at the office.</small>
                            </div>
                        @endif
                    </form>
                    @if($checklistOpen && $checklistMissing)
                        <div class="card-body border-top bg-light-subtle">
                            <form method="POST" action="{{ route($rp . '.documents_reminder', $application->id) }}" class="d-flex flex-wrap align-items-center gap-2"
                                  data-confirm="Remind the senior to bring: {{ implode(', ', array_column($checklistMissing, 'label')) }}? They get a portal notice and an SMS." data-confirm-ok="Send reminder" data-confirm-tone="warning">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-outline-warning text-dark" @disabled(\App\Services\ApplicationChecklist::remindedRecently($application))><i class="bi bi-bell me-1"></i>Remind the senior of the missing documents</button>
                                @if(!empty($application->documents_reminded_at))
                                    <small class="text-muted">Last reminder {{ \Carbon\Carbon::parse($application->documents_reminded_at)->format('M d, Y g:i A') }} ({{ (int) ($application->documents_reminders ?? 0) }} sent)@if(\App\Services\ApplicationChecklist::remindedRecently($application)) · next one tomorrow @endif</small>
                                @else
                                    <small class="text-muted">The senior gets a portal notice and an SMS.</small>
                                @endif
                            </form>
                        </div>
                    @endif
                @endif
            </section>

            <section class="card mb-3">
                <div class="card-header fw-semibold d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Uploaded requirements @include('partials.document_flag_badge', ['app' => $application])</span>
                    @if(count($uploadedRequirementFiles))
                        <a href="{{ route('admin.applications.documents', $application->id) }}" class="btn btn-sm btn-success"><i class="bi bi-printer me-1"></i>Arrange &amp; print</a>
                    @endif
                </div>
                @if(count($uploadedRequirementFiles))
                    <div class="list-group list-group-flush">
                        @foreach($uploadedRequirementFiles as $index => $file)
                            <a class="list-group-item list-group-item-action d-flex justify-content-between align-items-center gap-3"
                               href="{{ route($rp . '.requirement_file', ['id' => $application->id, 'file' => $index]) }}">
                                <span class="text-break"><i class="bi bi-paperclip me-2"></i>{{ $file['name'] }}</span>
                                <span class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-download me-1"></i>Download</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="card-body text-muted">No uploaded requirement files.</div>
                @endif
            </section>

            @unless(!$canAct || in_array($application->step_status, ['Claimed', 'Rejected'], true))
                <section class="card mb-3">
                    <div class="card-header fw-semibold"><i class="bi bi-file-earmark-arrow-up me-1"></i> Request a document from the senior</div>
                    <div class="card-body">
                        @if(filled($application->document_request ?? null))
                            <div class="alert {{ empty($application->document_request_fulfilled_at) ? 'alert-warning' : 'alert-success' }} small">
                                <strong>{{ empty($application->document_request_fulfilled_at) ? 'Waiting for the senior:' : 'Uploaded by the senior:' }}</strong>
                                {{ $application->document_request }}
                                <span class="d-block text-muted">
                                    Requested {{ \Illuminate\Support\Carbon::parse($application->document_requested_at)->format('M d, Y g:i A') }}
                                    @if(!empty($application->document_request_fulfilled_at)) · uploaded {{ \Illuminate\Support\Carbon::parse($application->document_request_fulfilled_at)->format('M d, Y g:i A') }} (see Uploaded requirements) @endif
                                </span>
                            </div>
                        @endif
                        <form method="POST" action="{{ route($rp . '.request_document', $application->id) }}" data-confirm="Ask the senior to upload this document? They will be notified." data-confirm-ok="Send request" data-confirm-tone="success">
                            @csrf
                            <label for="documentRequest" class="form-label small fw-semibold">What document is missing?</label>
                            <textarea id="documentRequest" name="document_request" class="form-control" rows="2" maxlength="500" required placeholder="e.g. Clear copy of the death certificate"></textarea>
                            <button type="submit" class="btn btn-outline-success btn-sm mt-2"><i class="bi bi-send"></i> Send request</button>
                        </form>
                        <small class="text-muted d-block mt-2">The senior uploads it from My Applications, so they do not need to visit the office.</small>
                    </div>
                </section>
            @endunless

            <section class="card">
                <div class="card-header fw-semibold">Status history</div>
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>From</th><th>To</th><th>Note</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            @forelse($statusHistory as $log)
                                <tr>
                                    <td>{{ $log->from_step_status ?: 'Submitted' }}</td>
                                    <td>{{ $log->to_step_status }}</td>
                                    <td>{{ $log->note ?: '—' }}</td>
                                    <td class="text-nowrap">{{ \Carbon\Carbon::parse($log->created_at)->format('M d, Y g:i A') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="text-center text-muted py-3">No status history available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div class="col-lg-4">
            <section class="card">
                <div class="card-header fw-semibold">Application actions</div>
                <div class="card-body d-grid gap-2">
                    @if(!$canAct)
                        <div class="alert alert-light border small mb-0">
                            <i class="bi bi-eye me-1"></i>
                            @if($isOscaOffice)
                                <strong>View only.</strong> This is a service of the OSCA Office itself, so it does not pass through the Federation. The Encoder receives it, marks it ready for pickup and records the claim.
                            @else
                                <strong>Handled by the Federation.</strong>
                            @endif
                            <span class="d-block mt-1 text-muted">Now with: {{ \App\Services\ApplicationRouting::for($application)['with'] }}</span>
                        </div>
                    @elseif($application->step_status === 'Pending')
                        @if($isMayorService)
                            <form action="{{ route($rp . '.forward', $application->id) }}" method="POST">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-send me-1"></i>Forward to Mayor's Office</button>
                            </form>
                        @else
                            <form action="{{ route($rp . '.receive', $application->id) }}" method="POST">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2-circle me-1"></i>Accept / Mark Received</button>
                            </form>
                        @endif
                        <form action="{{ route($rp . '.reject', $application->id) }}" method="POST">
                            @csrf
                            <label for="rejectReason" class="form-label">Reason for rejection</label>
                            <textarea id="rejectReason" name="reject_reason" class="form-control mb-2" maxlength="255" required>{{ old('reject_reason') }}</textarea>
                            @error('reject_reason')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-x-circle me-1"></i>Reject application</button>
                        </form>
                    @elseif($application->step_status === 'Forwarded' && $isMayorService)
                        <form action="{{ route($rp . '.at_mayors_office', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark received at Mayor's Office</button>
                        </form>
                    @elseif(in_array($application->step_status, ['Received', 'Forwarded'], true) && !$isMayorService)
                        <form action="{{ route($rp . '.ready_for_pickup', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark ready for pickup</button>
                        </form>
                    @elseif($application->step_status === "At Mayor's Office")
                        <form action="{{ route($rp . '.ready_for_pickup', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark ready for pickup</button>
                        </form>
                    @elseif($application->step_status === 'Ready for Pickup')
                        <form action="{{ route($rp . '.claimed', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark as claimed</button>
                        </form>
                    @endif

                    @if($application->step_status === 'Ready for Pickup' && \App\Services\PickupSchedule::ready() && !\App\Services\SeniorIncentives::isIncentive($application->service_slug))
                        <div class="border rounded p-2 small">
                            <div class="fw-semibold mb-1"><i class="bi bi-calendar-week me-1"></i>Pickup day</div>
                            <div class="mb-2">{{ \App\Services\PickupSchedule::english($application) ?? 'Not scheduled' }}</div>
                            @if($canAct)
                                <form action="{{ route($rp . '.pickup', $application->id) }}" method="POST" class="d-grid gap-2">
                                    @csrf
                                    <div class="d-flex gap-2">
                                        <input type="date" name="pickup_date" class="form-control form-control-sm" min="{{ today()->toDateString() }}" value="{{ old('pickup_date', $application->pickup_date) }}" required aria-label="Pickup date">
                                        <select name="pickup_slot" class="form-select form-select-sm" aria-label="Half-day">
                                            @foreach(\App\Services\PickupSchedule::SLOTS as $slotKey => $slotLabels)
                                                <option value="{{ $slotKey }}" @selected(old('pickup_slot', $application->pickup_slot) === $slotKey)>{{ $slotKey === 'AM' ? 'Morning' : 'Afternoon' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @error('pickup_date')<div class="text-danger">{{ $message }}</div>@enderror
                                    <button class="btn btn-outline-success btn-sm" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Move and tell the senior</button>
                                </form>
                            @endif
                        </div>
                    @endif

                    @if($canAct && in_array($application->step_status, ['Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup', 'Claimed', 'Rejected'], true))
                        <form action="{{ route($rp . '.resend_update', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-envelope-arrow-up me-1"></i>Resend status update</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
