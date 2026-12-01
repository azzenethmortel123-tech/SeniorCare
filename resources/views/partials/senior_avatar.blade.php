{{--
    Senior profile photo (registration selfie), with a local initials fallback.
    Params: $seniorId, $name, $size (px, default 42), $class (extra classes)
--}}
@php
    $avatarPath = \App\Models\Senior::profilePhotoPath($seniorId ?? null);
    $avatarSize = (int) ($size ?? 42);
    $avatarInitials = collect(preg_split('/\s+/', trim((string) ($name ?? ''))))
        ->filter()
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->take(2)
        ->implode('') ?: 'SC';
@endphp
@if($avatarPath)
    <img src="{{ \App\Services\SeniorFiles::url($avatarPath) }}" alt="Profile photo of {{ $name ?? 'senior' }}"
         class="osca-avatar {{ $class ?? '' }}" style="width:{{ $avatarSize }}px;height:{{ $avatarSize }}px;">
@else
    <span class="osca-avatar osca-avatar-initials {{ $class ?? '' }}" role="img" aria-label="{{ $name ?? 'Senior' }}"
          style="width:{{ $avatarSize }}px;height:{{ $avatarSize }}px;font-size:{{ max(12, round($avatarSize * 0.38)) }}px;">{{ $avatarInitials }}</span>
@endif
