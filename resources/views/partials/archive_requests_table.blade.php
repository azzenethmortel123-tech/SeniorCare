{{-- Barangay death / transfer / restore reports. The Encoder implements them ($canDecide); others only monitor. --}}
@php
    $canDecide = $canDecide ?? false;
    $pendingCount = $requests->getCollection()->where('status', 'Pending')->count();
@endphp
<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-inbox-fill"></i></span>
            <div>
                <h2>Barangay Reports: Deceased, Transferred or Restore</h2>
                <p>{{ $canDecide
                    ? 'Implement a report to update the senior record, or reject it with a reason. Federation can see these too.'
                    : 'For monitoring. The Encoder implements these reports in the system.' }}</p>
            </div>
        </div>
        <div class="osca-panel-actions">
            <span class="badge rounded-pill {{ $pendingCount ? 'text-bg-warning' : 'text-bg-light border' }}">{{ $pendingCount }} waiting on this page</span>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light">
                <tr><th>Senior</th><th>Barangay</th><th>Type</th><th>Details</th><th>Date of event</th><th>Federation</th><th>Status</th><th class="text-end">{{ $canDecide ? 'Action' : 'Decided' }}</th></tr>
            </thead>
            <tbody>
                @forelse($requests as $archiveRequest)
                    @php
                        $seniorName = $archiveRequest->senior ? $archiveRequest->senior->last_name . ', ' . $archiveRequest->senior->first_name : 'Senior record removed';
                        $kind = ($archiveRequest->request_type ?? 'archive') === 'restore' ? 'Restore to list' : $archiveRequest->reason;
                    @endphp
                    <tr>
                        <td><span class="osca-row-title">{{ $seniorName }}</span><span class="osca-row-sub">Reported {{ $archiveRequest->created_at?->format('M d, Y') }}</span></td>
                        <td>{{ $archiveRequest->barangay->name ?? $archiveRequest->senior?->barangay?->name ?? '—' }}</td>
                        <td><span class="badge {{ str_contains((string) $kind, 'Deceased') || $kind === 'Deceased' ? 'bg-danger-subtle text-danger-emphasis' : 'bg-secondary-subtle text-secondary-emphasis' }}">{{ $kind }}</span></td>
                        <td class="small">
                            {{ $archiveRequest->notes ?: '—' }}
                            @if(!empty($archiveRequest->proof_document_path))<a href="{{ \App\Services\SeniorFiles::url($archiveRequest->proof_document_path) }}" target="_blank" rel="noopener" class="d-inline-block mt-1 small"><i class="bi bi-image"></i> View document</a>@endif
                            @if($archiveRequest->review_notes)<div class="text-muted">Note: {{ $archiveRequest->review_notes }}</div>@endif
                            @if(($archiveRequest->request_type ?? 'archive') !== 'restore' && $archiveRequest->reason === 'Transferred')
                                <div class="mt-1">@include('partials.category_forms', ['category' => 'transfer_out', 'compact' => true])</div>
                            @endif
                        </td>
                        <td class="small text-nowrap">{{ $archiveRequest->event_date?->format('M d, Y') ?? '—' }}</td>
                        <td class="small">
                            @if($archiveRequest->federation_forwarded_at)
                                <span class="text-success"><i class="bi bi-check-circle-fill"></i> Reviewed {{ $archiveRequest->federation_forwarded_at->format('M d') }}</span>
                            @else
                                <span class="text-muted">Notified</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $archiveRequest->status === 'Pending' ? 'text-bg-warning' : ($archiveRequest->status === 'Approved' ? 'text-bg-success' : 'text-bg-danger') }}">
                                {{ $archiveRequest->status === 'Approved' ? 'Implemented' : $archiveRequest->status }}
                            </span>
                        </td>
                        <td class="text-end">
                            @if($canDecide && $archiveRequest->status === 'Pending')
                                <div class="d-inline-flex gap-1">
                                    <form method="POST" action="{{ route($approveRoute, $archiveRequest->id) }}"
                                          data-confirm="Implement the report for {{ $seniorName }}? The senior record will be updated ({{ $kind }})."
                                          data-confirm-title="Implement this report?" data-confirm-ok="Implement" data-confirm-tone="{{ ($archiveRequest->request_type ?? 'archive') === 'restore' ? 'success' : 'danger' }}">
                                        @csrf
                                        <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-check2"></i> Implement</button>
                                    </form>
                                    <button type="button" class="btn btn-sm btn-outline-danger" data-reject-archive="{{ route($rejectRoute, $archiveRequest->id) }}" data-name="{{ $seniorName }}"><i class="bi bi-x"></i> Reject</button>
                                </div>
                            @elseif($archiveRequest->status !== 'Pending')
                                <span class="small text-muted">{{ $archiveRequest->reviewer?->display_name ?? 'Decided' }} · {{ $archiveRequest->reviewed_at?->format('M d, Y') }}</span>
                            @else
                                <span class="small text-muted">Waiting for the Encoder</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center text-muted py-5"><span class="osca-empty-icon"><i class="bi bi-inbox"></i></span>No reports from barangays yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($requests->hasPages())
        <div class="p-3">{{ $requests->links() }}</div>
    @endif
</section>

@if($canDecide)
    <dialog class="archive-reject-dialog" id="archiveRejectDialog" aria-labelledby="archiveRejectTitle">
        <form method="POST" class="archive-reject-box" id="archiveRejectForm">
            @csrf
            <h2 id="archiveRejectTitle"><i class="bi bi-x-octagon-fill"></i> Reject Report</h2>
            <p class="small text-muted mb-2" id="archiveRejectText"></p>
            <label for="archiveRejectNotes" class="form-label small fw-semibold mb-1">Reason (visible to the Barangay)</label>
            <textarea id="archiveRejectNotes" name="review_notes" class="form-control" rows="3" maxlength="255" required></textarea>
            <div class="d-flex justify-content-end gap-2 mt-3">
                <button type="button" class="btn btn-outline-secondary" data-close-archive-reject>Cancel</button>
                <button type="submit" class="btn btn-danger">Reject</button>
            </div>
        </form>
    </dialog>
    <style>
        .archive-reject-dialog { width: min(460px, calc(100vw - 24px)); padding: 0; border: 0; border-radius: 16px; background: transparent; }
        .archive-reject-dialog::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
        .archive-reject-box { padding: 22px; border: 1px solid var(--osca-border); border-top: 5px solid var(--osca-status-rejected); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
        .archive-reject-box h2 { margin: 0 0 6px; color: var(--osca-status-rejected); font-size: 1.1rem; font-weight: 800; }
    </style>
    <script>
        (() => {
            const dialog = document.getElementById('archiveRejectDialog');
            const form = document.getElementById('archiveRejectForm');
            document.querySelectorAll('[data-reject-archive]').forEach((button) => button.addEventListener('click', () => {
                form.action = button.dataset.rejectArchive;
                document.getElementById('archiveRejectText').textContent = 'The report for ' + button.dataset.name + ' will not be implemented.';
                document.getElementById('archiveRejectNotes').value = '';
                dialog.showModal();
            }));
            dialog.querySelector('[data-close-archive-reject]').addEventListener('click', () => dialog.close());
            dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
        })();
    </script>
@endif
