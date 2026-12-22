@extends('admin.encoder.layout')

@section('title', 'Contact Detail Changes')

@section('page_title', 'Contact Detail Changes')

@section('page_subtitle', 'Seniors asked to update their email, phone, barangay or sitio. Approve to update the record.')

@section('styles')
<style>
        body { margin: 0; }
        .main-workspace { margin-left: 260px; min-height: 100vh; }
        .workspace-banner { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 26px; top: 0; z-index: 1020; }
        .change-from { color: var(--os-text-3, #94a3b8); text-decoration: line-through; }
        .change-to { color: var(--os-forest-hover, #123015); font-weight: 700; }
        .pc-dialog { width: min(460px, calc(100vw - 24px)); padding: 0; border: 0; border-radius: 16px; background: transparent; }
        .pc-dialog::backdrop { background: rgba(13, 36, 15, .55); backdrop-filter: blur(2px); }
        .pc-box { padding: 22px; border: 1px solid var(--osca-border); border-top: 5px solid var(--osca-status-rejected); border-radius: 16px; background: #fff; box-shadow: 0 24px 60px rgba(13, 36, 15, .3); }
        @media (max-width: 991.98px) { .main-workspace { margin-left: 0; } }
    </style>
@endsection

@section('content')


        <section class="osca-panel">
            <nav class="osca-chips" aria-label="Filter by status">
                @foreach(['pending' => ['Pending', 'tone-gold'], 'approved' => ['Approved', 'tone-green'], 'rejected' => ['Rejected', 'tone-red']] as $key => [$label, $tone])
                    <a href="{{ route('admin.encoder.profile_changes', ['status' => $key]) }}" class="osca-chip {{ $tone }} {{ $status === $key ? 'active' : '' }}">
                        {{ $label }} <span class="count">{{ number_format($counts[$key] ?? 0) }}</span>
                    </a>
                @endforeach
            </nav>
            <div class="table-responsive mt-3">
                <table class="table align-middle mb-0">
                    <thead class="table-light"><tr><th>Senior</th><th>Requested changes</th><th>Requested</th><th class="text-end">{{ $status === 'pending' ? 'Action' : 'Reviewed' }}</th></tr></thead>
                    <tbody>
                        @forelse($requests as $row)
                            <tr>
                                <td><span class="osca-row-title">{{ $row->last_name }}, {{ $row->first_name }}</span><span class="osca-row-sub">{{ $row->barangay_name ?? '—' }}</span></td>
                                <td class="small">
                                    @foreach($row->changes as $change)
                                        <div><strong>{{ $change['label'] }}:</strong> <span class="change-from">{{ $change['from'] }}</span> <i class="bi bi-arrow-right"></i> <span class="change-to">{{ $change['to'] }}</span></div>
                                    @endforeach
                                    @if($row->review_notes)<div class="text-muted mt-1">Note: {{ $row->review_notes }}</div>@endif
                                </td>
                                <td class="small text-nowrap">{{ \Illuminate\Support\Carbon::parse($row->updated_at)->format('M d, Y g:i A') }}</td>
                                <td class="text-end">
                                    @if($row->status === 'pending')
                                        <div class="d-inline-flex gap-1">
                                            <form method="POST" action="{{ route('admin.encoder.profile_changes.approve', $row->id) }}" data-confirm="Apply these contact details to {{ $row->first_name }}'s record?" data-confirm-ok="Approve" data-confirm-tone="success">
                                                @csrf
                                                <button class="btn btn-sm btn-success"><i class="bi bi-check2"></i> Approve</button>
                                            </form>
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-reject-change="{{ route('admin.encoder.profile_changes.reject', $row->id) }}"><i class="bi bi-x"></i> Reject</button>
                                        </div>
                                    @else
                                        <span class="small text-muted">{{ ucfirst($row->status) }} · {{ $row->reviewed_at ? \Illuminate\Support\Carbon::parse($row->reviewed_at)->format('M d, Y') : '' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-5"><span class="osca-empty-icon"><i class="bi bi-person-check"></i></span>No {{ $status }} requests.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($requests->hasPages())<div class="p-3">{{ $requests->links() }}</div>@endif
        </section>
@endsection

@section('scripts')
<dialog class="pc-dialog" id="rejectChangeDialog" aria-labelledby="rejectChangeTitle">
    <form method="POST" class="pc-box" id="rejectChangeForm">
        @csrf
        <h2 id="rejectChangeTitle" class="h5 fw-bold text-danger"><i class="bi bi-x-octagon-fill"></i> Reject change request</h2>
        <label for="rejectChangeNotes" class="form-label small fw-semibold">Reason (sent to the senior)</label>
        <textarea id="rejectChangeNotes" name="review_notes" class="form-control" rows="3" maxlength="500" required></textarea>
        <div class="d-flex justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" data-close-reject>Cancel</button>
            <button type="submit" class="btn btn-danger">Reject</button>
        </div>
    </form>
</dialog>
<script>
    (() => {
        const dialog = document.getElementById('rejectChangeDialog');
        document.querySelectorAll('[data-reject-change]').forEach((button) => button.addEventListener('click', () => {
            document.getElementById('rejectChangeForm').action = button.dataset.rejectChange;
            document.getElementById('rejectChangeNotes').value = '';
            dialog.showModal();
        }));
        dialog.querySelector('[data-close-reject]').addEventListener('click', () => dialog.close());
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    })();
</script>
@endsection
