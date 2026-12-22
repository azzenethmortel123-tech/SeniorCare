{{-- One empty state for admin pages: icon, short title, text and an optional button.
     @include('partials.empty_state', ['icon' => 'bi-inbox', 'title' => '...', 'text' => '...', 'action' => ['url' => ..., 'label' => ...], 'compact' => false, 'boxed' => false]) --}}
@php
    $emptyClasses = trim('osca-empty-box ' . (($compact ?? false) ? 'is-compact ' : '') . (($boxed ?? false) ? 'is-boxed ' : '') . ($class ?? ''));
@endphp
<div class="{{ $emptyClasses }}" {!! $attrs ?? '' !!}>
    <span class="osca-empty-box-icon" aria-hidden="true"><i class="bi {{ $icon ?? 'bi-inbox' }}"></i></span>
    @if($compact ?? false)<div>@endif
    @if(!empty($title))<span class="osca-empty-box-title">{{ $title }}</span>@endif
    @if(!empty($text))<p class="osca-empty-box-text" data-empty-text>{{ $text }}</p>@endif
    @if($compact ?? false)</div>@endif
    @if(!empty($action['url']))
        <a href="{{ $action['url'] }}" class="btn btn-sm btn-success">@if(!empty($action['icon']))<i class="bi {{ $action['icon'] }} me-1"></i>@endif{{ $action['label'] }}</a>
    @endif
</div>
