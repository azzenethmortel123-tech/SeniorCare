{{-- One person as a polaroid: square photo, name and position below.
     Needs $name, $role; optional $photo (URL), $icon (shown when there is no photo), $featured. --}}
<figure class="osca-polaroid {{ !empty($featured) ? 'is-featured' : '' }}">
    <span class="osca-polaroid-photo">
        @if(!empty($photo))
            <img src="{{ $photo }}" alt="{{ __('Photo of') }} {{ $name }}" loading="lazy">
        @else
            <i class="bi {{ $icon ?? 'bi-person-fill' }}" aria-hidden="true"></i>
        @endif
    </span>
    <figcaption>
        <span class="osca-polaroid-name">{{ $name }}</span>
        @if(filled($role ?? null))<span class="osca-polaroid-role">{{ $role }}</span>@endif
    </figcaption>
</figure>
