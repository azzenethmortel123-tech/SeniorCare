{{-- Deadline of a service application from its processing time: "Overdue by 2 days" (red),
     "Due in 5 hours" (gold, less than a day left) or "Due in 3 days" (green). Needs $application. --}}
@php $dueState = \App\Services\ApplicationDeadlines::state($application); @endphp
@if($dueState)
    @php
        $dueColors = ['overdue' => ['#fdecea', '#b42318', 'bi-alarm-fill'], 'soon' => ['#fef3c7', '#92400e', 'bi-hourglass-split'], 'ok' => ['#e7f4e9', '#2f7d3a', 'bi-hourglass']][$dueState['tone']];
    @endphp
    <span class="d-inline-flex align-items-center gap-1 mt-1 px-2 py-1 rounded-pill fw-semibold" style="background: {{ $dueColors[0] }}; color: {{ $dueColors[1] }}; font-size: .78rem; white-space: nowrap;"
          title="Due {{ $dueState['due']->format('M j, Y g:i A') }}">
        <i class="bi {{ $dueColors[2] }}" aria-hidden="true"></i> {{ $dueState['text'] }}
    </span>
@endif
