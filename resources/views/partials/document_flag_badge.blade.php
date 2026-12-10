{{-- Badge on an application whose files need a closer look (App\Services\DocumentFlags). Needs $app. --}}
@php
    $docFlagCount = \App\Services\DocumentFlags::count($app);
    $docFlaggedByAdmin = $docFlagCount && \App\Services\DocumentFlags::hasAdminFlag($app);
@endphp
@if($docFlagCount)
    <span class="badge {{ $docFlaggedByAdmin ? 'text-bg-danger' : 'text-bg-warning' }} border" title="{{ $docFlaggedByAdmin ? 'An admin flagged a file' : 'The upload check was unsure of a file' }}">
        <i class="bi {{ $docFlaggedByAdmin ? 'bi-flag-fill' : 'bi-exclamation-triangle-fill' }} me-1"></i>{{ $docFlaggedByAdmin ? 'Flagged' : 'Check' }}: {{ $docFlagCount }} file{{ $docFlagCount === 1 ? '' : 's' }}
    </span>
@endif
