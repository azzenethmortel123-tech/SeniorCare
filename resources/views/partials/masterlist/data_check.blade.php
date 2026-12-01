{{-- Data check shown before the Encoder submits a masterlist. $dataCheck comes from App\Services\MasterlistDataCheck. --}}
@php
    $clean = empty($dataCheck['issues']);
    $tone = $dataCheck['errors'] > 0 ? 'is-error' : ($clean ? 'is-clean' : 'is-warning');
@endphp
<div class="ml-check {{ $tone }}" data-errors="{{ $dataCheck['errors'] }}">
    <div class="ml-check-head">
        <span class="ml-check-icon">
            <i class="bi {{ $clean ? 'bi-patch-check-fill' : ($dataCheck['errors'] > 0 ? 'bi-exclamation-octagon-fill' : 'bi-exclamation-triangle-fill') }}"></i>
        </span>
        <div class="flex-grow-1">
            <strong class="d-block">
                @if($clean)
                    Clean data: {{ number_format($dataCheck['checked']) }} record(s) checked
                @else
                    {{ number_format($dataCheck['affected']) }} of {{ number_format($dataCheck['checked']) }} record(s) need attention
                @endif
            </strong>
            <small class="text-muted">
                @if($clean)
                    No problems found that usually make the LGU return a masterlist.
                @else
                    <span class="text-danger fw-semibold">{{ $dataCheck['errors'] }} error(s)</span> (must fix) ·
                    <span class="text-warning-emphasis fw-semibold">{{ $dataCheck['warnings'] }} warning(s)</span> (should fix)
                @endif
            </small>
        </div>
    </div>

    @unless($clean)
        <div class="ml-check-list">
            @foreach($dataCheck['issues'] as $key => $issue)
                <details class="ml-check-item {{ $issue['severity'] }}">
                    <summary>
                        <span class="badge {{ $issue['severity'] === 'error' ? 'text-bg-danger' : 'text-bg-warning' }}">{{ count($issue['seniors']) }}</span>
                        <span class="fw-semibold">{{ $issue['label'] }}</span>
                        <small class="text-muted d-none d-md-inline">— {{ $issue['hint'] }}</small>
                        <i class="bi bi-chevron-down ms-auto"></i>
                    </summary>
                    <ul>
                        @foreach(array_slice($issue['seniors'], 0, 50) as $senior)
                            <li>
                                <a href="{{ route('admin.encoder.senior_management.show', $senior['id']) }}" target="_blank" rel="noopener">{{ $senior['name'] }}</a>
                                <small class="text-muted">· {{ $senior['barangay'] }}</small>
                            </li>
                        @endforeach
                        @if(count($issue['seniors']) > 50)
                            <li class="text-muted small">and {{ count($issue['seniors']) - 50 }} more…</li>
                        @endif
                    </ul>
                </details>
            @endforeach
        </div>
    @endunless
</div>
