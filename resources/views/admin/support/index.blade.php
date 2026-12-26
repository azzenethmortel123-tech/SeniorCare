@extends($layout)

@section('title', 'Help Desk Tickets')
@section('page_title', 'Help Desk Tickets')
@section('page_subtitle', 'Concerns and questions from seniors')

@section('content')
<style>
    .hd-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 12px; }
    .hd-tab { display: inline-flex; align-items: center; min-height: 34px; padding: 0 12px; border: 1px solid #cfe0d2; border-radius: 999px; background: #fff; color: var(--os-forest-2, #225026); font-size: .82rem; font-weight: 700; text-decoration: none; }
    .hd-tab.active { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
    .hd-status { display: inline-block; padding: 2px 8px; border-radius: 3px; font-size: .75rem; font-weight: 700; white-space: nowrap; }
    .hd-status.is-open { background: var(--os-warning-soft, #fdf3d0); color: var(--os-warning-ink, #7a5c00); }
    .hd-status.is-in_progress { background: #e0ecfb; color: #1d4f91; }
    .hd-status.is-escalated { background: var(--os-danger-soft, #fdecec); color: var(--os-danger-ink, #9b1c1c); }
    .hd-status.is-resolved, .hd-status.is-closed { background: var(--os-forest-soft, #e3f1e5); color: var(--os-forest-2, #1f6b2a); }
    .hd-sub { display: block; color: var(--os-text-2, #64748b); font-size: .78rem; }
    @media (max-width: 767px) {
        .hd-table thead { display: none; }
        .hd-table, .hd-table tbody, .hd-table tr, .hd-table td { display: block; width: 100%; }
        .hd-table tr { margin-bottom: 10px; padding: 10px 12px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 4px; background: #fff; }
        .hd-table td { padding: 3px 0 !important; border: 0 !important; }
    }
</style>

<p class="sa-intro">
    Answer each ticket here; the senior gets the answer by email and can track it with the ticket number.
    Open a ticket for the overrides: restore access, unlock, reset the password or correct the record.
</p>
{{-- The To-do list (backups, unlock requests, ...) lives on the dashboard; this page is only for tickets. --}}
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif

<nav class="hd-tabs" aria-label="Ticket status">
    @foreach(['active' => 'Active', 'open' => 'New', 'in_progress' => 'In progress', 'escalated' => 'Escalated', 'resolved' => 'Resolved', 'closed' => 'Closed', 'all' => 'All'] as $key => $label)
        <a class="hd-tab {{ $status === $key ? 'active' : '' }}" href="{{ route($routePrefix . '.index', ['status' => $key, 'q' => $search ?: null]) }}">
            {{ $label }}@if(isset($counts[$key])) ({{ $counts[$key] }})@endif
        </a>
    @endforeach
</nav>

<form method="GET" class="d-flex gap-2 mb-3" role="search">
    <input type="hidden" name="status" value="{{ $status }}">
    <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" placeholder="Ticket number, name or OSCA ID" style="max-width: 320px;">
    <button class="btn btn-sm btn-success" type="submit"><i class="bi bi-search"></i> Search</button>
</form>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table align-middle mb-0 hd-table">
            <thead><tr><th>Ticket</th><th>Senior</th><th>Concern</th><th>Status</th><th>Updated</th></tr></thead>
            <tbody>
                @forelse($tickets as $ticket)
                    <tr>
                        <td><a href="{{ route($routePrefix . '.show', $ticket->id) }}" class="fw-bold">{{ $ticket->ticket_no }}</a></td>
                        <td>{{ $ticket->name }}<span class="hd-sub">{{ $ticket->osca_id_no ?: 'No OSCA ID' }}{{ $ticket->senior_id ? '' : ' · record not found' }}</span></td>
                        <td>{{ \App\Services\SupportDesk::CATEGORIES[$ticket->category] ?? $ticket->category }}<span class="hd-sub">{{ \Illuminate\Support\Str::limit($ticket->message, 80) }}</span></td>
                        <td><span class="hd-status is-{{ $ticket->status }}">{{ \App\Services\SupportDesk::STATUSES[$ticket->status] ?? $ticket->status }}</span></td>
                        <td class="text-nowrap">{{ \Carbon\Carbon::parse($ticket->updated_at)->format('M d, g:i A') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No tickets here.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-3">{{ $tickets->links() }}</div>
@endsection
