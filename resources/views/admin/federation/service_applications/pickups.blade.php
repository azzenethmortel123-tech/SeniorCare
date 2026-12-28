@extends($layout ?? 'admin.federation.layout')
{{-- Pickup Schedule, shared by the Federation (regular services) and the Encoder (OSCA Office services). --}}

@section('title', 'Pickup Schedule')
@section('page_title', 'Pickup Schedule')
@section('page_subtitle', 'Ready applications by day and half-day, so seniors do not all come at once')

@section('page_actions')
    <a class="btn btn-outline-secondary btn-sm" href="{{ route($rp . '.index') }}"><i class="bi bi-arrow-left me-1"></i> Service Applications</a>
    <button class="btn btn-outline-secondary btn-sm" type="button" onclick="window.print()"><i class="bi bi-printer me-1"></i> Print</button>
@endsection

@section('content')
<style>
    .pk-card { margin-bottom: 14px; border: 1px solid var(--osca-border, #dfe5dc); border-radius: var(--osca-radius, 12px); background: #fff; }
    .pk-card > h2 { margin: 0; padding: 12px 16px; border-bottom: 1px solid var(--osca-border, #dfe5dc); font-size: 1rem; font-weight: 700; }
    .pk-card > h2 small { margin-left: 6px; color: var(--os-text-2, #64748b); font-weight: 400; font-size: .85rem; }
    .pk-body { padding: 12px 16px; }
    .pk-slots { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; padding: 12px 16px; }
    .pk-slot { border: 1px solid var(--osca-border, #dfe5dc); border-radius: 10px; padding: 10px 12px; }
    .pk-slot h3 { display: flex; justify-content: space-between; gap: 8px; margin: 0 0 6px; font-size: .9rem; font-weight: 700; }
    .pk-slot ol { margin: 0; padding-left: 1.2rem; font-size: .88rem; }
    .pk-slot li { margin-bottom: 3px; }
    .pk-count { padding: 1px 8px; border-radius: 999px; background: #e3f1e5; color: #1f5f2c; font-size: .78rem; white-space: nowrap; }
    .pk-count.is-full { background: #fde2e1; color: #9b1c1c; }
    .pk-note { color: var(--os-text-2, #64748b); font-size: .85rem; }
    .pk-office { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 8px; }
    .pk-office label { min-width: 180px; font-weight: 600; }
    .pk-office input { width: 90px; }
    @media (max-width: 767.98px) { .pk-slots { grid-template-columns: 1fr; } }
    @media print { .pk-noprint, .sidebar-panel, nav, .osca-page-actions { display: none !important; } .pk-card { break-inside: avoid; } }
</style>

<p class="pk-note"><i class="bi bi-info-circle me-1"></i>
    When you mark an application <strong>Ready for Pickup</strong>, the system gives the senior the first free half-day of that office, from the next weekday.
    The day is in the senior's notice and SMS. Seniors may still come on another office day. To move one day, open the application.
</p>

<section class="pk-card pk-noprint">
    <h2>Seniors per half-day <small>per office</small></h2>
    <div class="pk-body">
        @if($offices)
            <form method="POST" action="{{ route($rp . '.pickups.capacity') }}">
                @csrf
                @foreach($offices as $office => $perSlot)
                    <div class="pk-office">
                        <label for="ps{{ $loop->index }}">{{ $office }}</label>
                        <input id="ps{{ $loop->index }}" type="number" min="1" max="500" class="form-control form-control-sm" name="per_slot[{{ $office }}]" value="{{ old('per_slot.' . $office, $perSlot) }}">
                        <span class="pk-note">seniors each morning and each afternoon</span>
                    </div>
                @endforeach
                @error('per_slot.*')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                <button class="btn btn-success btn-sm" type="submit"><i class="bi bi-save me-1"></i> Save</button>
            </form>
        @else
            <p class="pk-note mb-0">No services to schedule yet.</p>
        @endif
    </div>
</section>

@if($missed->isNotEmpty())
    <section class="pk-card">
        <h2>Day passed, not claimed yet <small>{{ $missed->count() }}; they still get the pickup reminders</small></h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Pickup day</th><th>Senior</th><th>Service</th><th>Tracking no.</th><th class="pk-noprint"></th></tr></thead>
                <tbody>
                    @foreach($missed as $row)
                        <tr>
                            <td class="text-nowrap">{{ \App\Services\PickupSchedule::english($row) }}</td>
                            <td>{{ $row->last_name }}, {{ $row->first_name }}<div class="small text-muted">{{ $row->barangay_name }}</div></td>
                            <td>{{ $row->service_name }}</td>
                            <td class="text-nowrap">{{ \App\Services\ApplicationTracking::number($row) }}</td>
                            <td class="pk-noprint text-end"><a class="btn btn-sm btn-outline-secondary" href="{{ route($rp . '.show', $row->id) }}">Open</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
@endif

@forelse($days as $date => $slots)
    @php $day = \Illuminate\Support\Carbon::parse($date); @endphp
    <section class="pk-card">
        <h2>{{ $day->format('l, F j, Y') }} <small>{{ $day->isToday() ? 'Today' : ($day->isTomorrow() ? 'Tomorrow' : 'In ' . today()->diffInDays($day) . ' days') }} · {{ $slots->flatten(1)->count() }} senior(s)</small></h2>
        <div class="pk-slots">
            @foreach($slots as $slot => $items)
                <div class="pk-slot">
                    <h3>
                        <span>{{ \App\Services\PickupSchedule::SLOTS[$slot][0] }}</span>
                        @php
                            $limits = $items->groupBy('office')->map(fn ($group, $office) => [$group->count(), \App\Services\PickupSchedule::perSlot($office)]);
                            $full = $limits->contains(fn ($pair) => $pair[0] >= $pair[1]);
                        @endphp
                        <span class="pk-count {{ $full ? 'is-full' : '' }}">{{ $items->count() }}{{ $limits->count() === 1 ? ' / ' . $limits->first()[1] : '' }}</span>
                    </h3>
                    @if($items->isEmpty())
                        <span class="pk-note">No one yet.</span>
                    @else
                        <ol>
                            @foreach($items as $row)
                                <li>
                                    <a href="{{ route($rp . '.show', $row->id) }}">{{ $row->last_name }}, {{ $row->first_name }}</a>
                                    <span class="text-muted">· {{ $row->service_name }} · {{ $row->barangay_name }}</span>
                                </li>
                            @endforeach
                        </ol>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@empty
    <section class="pk-card"><p class="pk-note text-center py-4 mb-0">No scheduled pickups from today on.</p></section>
@endforelse
@endsection
