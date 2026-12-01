@extends('layouts.staff')
@section('title', 'Announcements')
@section('page_title', 'Announcements')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-0">Announcements</h4>
        <small class="text-muted">Lahat ng announcements/events na ipinost ng OSCA</small>
    </div>
</div>

<div class="card stat-card">
    <div class="table-responsive">
        <table class="table mb-0 align-middle">
            <thead>
                <tr>
                    <th class="ps-4">Titulo</th>
                    <th>Layunin</th>
                    <th>Lugar</th>
                    <th>Petsa &amp; Oras</th>
                    <th>Audience</th>
                    <th class="pe-4">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($announcements as $a)
                    <tr>
                        <td class="ps-4 fw-semibold">{{ $a->title }}</td>
                        <td class="small text-muted" style="max-width:280px;">{{ \Illuminate\Support\Str::limit($a->purpose, 100) }}</td>
                        <td class="small">{{ $a->place }}</td>
                        <td class="small">
                            {{ \Carbon\Carbon::parse($a->date)->format('M d, Y') }}
                            &middot; {{ \Carbon\Carbon::parse($a->time)->format('g:i A') }}
                        </td>
                        <td class="small">{{ $a->audience ?? 'Lahat ng Senior Citizens' }}</td>
                        <td class="pe-4">
                            @if($a->archived)
                                <span class="badge bg-secondary-subtle text-secondary border">Archived</span>
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-megaphone fs-1 d-block mb-2 opacity-50"></i>
                            Wala pang announcements sa kasalukuyan.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($announcements->hasPages())
        <div class="p-3">
            {{ $announcements->links() }}
        </div>
    @endif
</div>
@endsection
