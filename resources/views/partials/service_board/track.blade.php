{{-- Track an application from inside Service Applications (same tracking page, no second system). --}}
<form class="{{ $trackCard ?? 'sb-card' }} svc-track" method="GET" action="{{ route('admin.applications.track') }}" role="search">
    <label class="{{ $trackLabel ?? 'sb-filter-label' }} d-block mb-1" for="svcTrackQ"><i class="bi bi-search me-1"></i>Track an application</label>
    <div class="d-flex flex-wrap gap-2">
        <input class="form-control flex-grow-1" style="min-width: 220px; max-width: 520px;" id="svcTrackQ" name="q" placeholder="Tracking no. (OSCA-2026-00123) or senior name" autocomplete="off">
        <button class="btn btn-success fw-semibold" type="submit">Track</button>
    </div>
</form>
