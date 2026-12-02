{{-- "Nothing here yet" in one look on every senior page: icon, message, and what to do next.
     $icon, $title; optional $text, $actionUrl + $actionLabel (a link) or $actionOpen (id of a dialog to open), $card (default true). --}}
<div class="sc-empty-state {{ ($card ?? true) ? 'sc-card' : '' }}" role="status">
    <span class="sc-empty-icon" aria-hidden="true"><i class="bi {{ $icon ?? 'bi-inbox' }}"></i></span>
    <strong>{{ $title }}</strong>
    @if(!empty($text))<p>{{ $text }}</p>@endif
    @if(!empty($actionUrl) && !empty($actionLabel))
        <a href="{{ $actionUrl }}" class="sc-btn small">{!! !empty($actionIcon) ? '<i class="bi ' . e($actionIcon) . '"></i> ' : '' !!}{{ $actionLabel }}</a>
    @elseif(!empty($actionOpen) && !empty($actionLabel))
        <button type="button" class="sc-btn small" data-sc-open="{{ $actionOpen }}">{!! !empty($actionIcon) ? '<i class="bi ' . e($actionIcon) . '"></i> ' : '' !!}{{ $actionLabel }}</button>
    @endif
</div>
