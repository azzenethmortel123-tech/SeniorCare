@extends('admin.federation.layout')

@section('title', 'Review Service Application')
@section('page_title', 'Review Service Application')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('admin.federation.service_applications.service', ['service' => \App\Services\ServiceCatalog::find((string) $application->service_slug) ? $application->service_slug : 'all', 'stage' => \App\Services\ServiceApplicationBoard::stageOf($application->step_status)]) }}" class="btn btn-outline-secondary">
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
                        @if($application->step_status === 'Rejected')
                            <dt class="col-sm-4 text-danger">Rejection reason</dt>
                            <dd class="col-sm-8 text-danger">{{ $application->reject_reason ?: 'Not specified' }}</dd>
                        @endif
                    </dl>
                </div>
            </section>

            <section class="card mb-3">
                <div class="card-header fw-semibold">Required documents — {{ $office ?: 'OSCA Office' }}</div>
                <ul class="list-group list-group-flush">
                    @forelse($requirements as $requirement)
                        <li class="list-group-item"><i class="bi bi-check2-square text-success me-2"></i>{{ $requirement }}</li>
                    @empty
                        <li class="list-group-item text-muted">No additional requirements listed.</li>
                    @endforelse
                </ul>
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
                               href="{{ route('admin.federation.service_applications.requirement_file', ['id' => $application->id, 'file' => $index]) }}">
                                <span class="text-break"><i class="bi bi-paperclip me-2"></i>{{ $file['name'] }}</span>
                                <span class="btn btn-sm btn-outline-primary text-nowrap"><i class="bi bi-download me-1"></i>Download</span>
                            </a>
                        @endforeach
                    </div>
                @else
                    <div class="card-body text-muted">No uploaded requirement files.</div>
                @endif
            </section>

            @unless(in_array($application->step_status, ['Claimed', 'Rejected'], true))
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
                        <form method="POST" action="{{ route('admin.federation.service_applications.request_document', $application->id) }}" data-confirm="Ask the senior to upload this document? They will be notified." data-confirm-ok="Send request" data-confirm-tone="success">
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
                    @if($application->step_status === 'Pending')
                        @if($isMayorService)
                            <form action="{{ route('admin.federation.service_applications.forward', $application->id) }}" method="POST">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-send me-1"></i>Forward to Mayor's Office</button>
                            </form>
                        @else
                            <form action="{{ route('admin.federation.service_applications.receive', $application->id) }}" method="POST">
                                @csrf
                                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check2-circle me-1"></i>Accept / Mark Received</button>
                            </form>
                        @endif
                        <form action="{{ route('admin.federation.service_applications.reject', $application->id) }}" method="POST">
                            @csrf
                            <label for="rejectReason" class="form-label">Reason for rejection</label>
                            <textarea id="rejectReason" name="reject_reason" class="form-control mb-2" maxlength="255" required>{{ old('reject_reason') }}</textarea>
                            @error('reject_reason')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                            <button class="btn btn-outline-danger w-100" type="submit"><i class="bi bi-x-circle me-1"></i>Reject application</button>
                        </form>
                    @elseif($application->step_status === 'Forwarded' && $isMayorService)
                        <form action="{{ route('admin.federation.service_applications.at_mayors_office', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark received at Mayor's Office</button>
                        </form>
                    @elseif(in_array($application->step_status, ['Received', 'Forwarded'], true) && !$isMayorService)
                        <form action="{{ route('admin.federation.service_applications.ready_for_pickup', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark ready for pickup</button>
                        </form>
                    @elseif($application->step_status === "At Mayor's Office")
                        <form action="{{ route('admin.federation.service_applications.ready_for_pickup', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark ready for pickup</button>
                        </form>
                    @elseif($application->step_status === 'Ready for Pickup')
                        <form action="{{ route('admin.federation.service_applications.claimed', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-primary w-100" type="submit">Mark as claimed</button>
                        </form>
                    @endif

                    @if(in_array($application->step_status, ['Received', 'Forwarded', "At Mayor's Office", 'Ready for Pickup', 'Claimed', 'Rejected'], true))
                        <form action="{{ route('admin.federation.service_applications.resend_update', $application->id) }}" method="POST">
                            @csrf
                            <button class="btn btn-outline-secondary w-100" type="submit"><i class="bi bi-envelope-arrow-up me-1"></i>Resend status update</button>
                        </form>
                    @endif
                </div>
            </section>
        </div>
    </div>
@endsection
