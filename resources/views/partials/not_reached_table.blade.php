{{-- Not Yet Reached list. Needs $rows (NotYetReached::list), $showBarangay and $applyRoute (route name or null). --}}
<div class="table-responsive">
    <table class="table table-sm align-middle">
        <thead>
            <tr>
                <th>Senior</th>
                @if($showBarangay)<th>Barangay</th>@endif
                <th class="num">Age</th>
                <th>Phone</th>
                <th>Last served</th>
                <th class="num">Points</th>
                <th>Why first</th>
                @if($applyRoute)<th class="text-end bp-noprint">Action</th>@endif
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $senior)
                <tr>
                    <td>
                        <span class="fw-semibold">{{ $senior->last_name }}, {{ $senior->first_name }}</span>
                        <div class="small text-muted">{{ $senior->osca_id_no ?? '' }}@if(!empty($senior->address_line)) · {{ $senior->address_line }}@endif</div>
                    </td>
                    @if($showBarangay)<td>{{ $senior->barangay ?: '—' }}</td>@endif
                    <td class="num">{{ $senior->age }}</td>
                    <td class="text-nowrap">{{ $senior->has_phone ? $senior->phone : '—' }}</td>
                    <td class="text-nowrap">{{ $senior->last_reached ? $senior->last_reached->format('M Y') : 'Never' }}</td>
                    <td class="num">{{ $senior->score }}</td>
                    <td>@forelse($senior->reasons as $reason)<span class="bp-tag">{{ $reason }}</span>@empty<span class="text-muted small">—</span>@endforelse</td>
                    @if($applyRoute)
                        <td class="text-end bp-noprint">
                            <a href="{{ route($applyRoute, $senior->id) }}" class="btn btn-sm btn-success text-nowrap"><i class="bi bi-clipboard2-plus"></i> Apply</a>
                        </td>
                    @endif
                </tr>
            @empty
                <tr><td colspan="8" class="text-center text-muted py-3">Every approved senior was served in the last {{ \App\Services\NotYetReached::MONTHS }} months.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
