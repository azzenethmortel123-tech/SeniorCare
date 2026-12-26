@extends('layouts.senior')

@section('title', __('Edit Profile'))
@section('page_title', __('Edit Profile'))
@section('page_subtitle', __('Update your contact, health and organization details'))

@section('content')
    @if($errors->any())
        <div class="sc-notice tone-red" role="alert">
            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Shown in the page (not only in the header line, which is cut short on computers and hidden on phones). --}}
    <div class="sc-notice tone-info" role="note" style="max-width: 860px;">
        <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
        <div>{{ __('Only some details can be edited here. To change your name, birthdate or other basic details, contact the OSCA office.') }}</div>
    </div>

    <form action="{{ route('senior.profile.update') }}" method="POST" style="max-width: 860px;">
        @csrf

        <section class="sc-card">
            <div class="sc-card-head"><h2><i class="bi bi-telephone"></i> {{ __('Contact Details') }}</h2></div>
            <div class="sc-app-note mb-3"><i class="bi bi-shield-check me-1"></i>{{ __('Changes to your email, phone, barangay or sitio are checked by OSCA first. Your record updates once they are approved.') }}</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="email">{{ __('Email') }} *</label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $senior->email) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">{{ __('Phone') }} *</label>
                    <input type="text" id="phone" name="phone" class="form-control" value="{{ old('phone', $senior->phone) }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="barangay">{{ __('Barangay') }} *</label>
                    <select name="barangay_id" id="barangay" class="form-select" required>
                        @foreach($barangays as $b)
                            <option value="{{ $b->id }}" @selected(old('barangay_id', $senior->barangay_id) == $b->id)>{{ $b->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="sitio_zone">{{ __('Sitio / Zone') }} *</label>
                    <select name="sitio_zone_id" id="sitio_zone" class="form-select" required>
                        @foreach($sitioZones as $sz)
                            <option value="{{ $sz->id }}" @selected(old('sitio_zone_id', $senior->sitio_zone_id) == $sz->id)>{{ $sz->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </section>

        <section class="sc-card">
            <div class="sc-card-head"><h2><i class="bi bi-heart-pulse"></i> {{ __('Health and Skills') }}</h2></div>
            <div class="row g-3">
                <div class="col-md-3"><label class="form-label" for="weight_kg">{{ __('Weight (kg)') }}</label><input type="number" step="0.1" id="weight_kg" name="weight_kg" class="form-control" value="{{ old('weight_kg', $senior->weight_kg) }}"></div>
                <div class="col-md-3"><label class="form-label" for="height_in">{{ __('Height (in)') }}</label><input type="number" step="0.1" id="height_in" name="height_in" class="form-control" value="{{ old('height_in', $senior->height_in) }}"></div>
                <div class="col-md-6"><label class="form-label" for="skills">{{ __('Skills') }}</label><input type="text" id="skills" name="skills" class="form-control" value="{{ old('skills', $senior->skills) }}"></div>
                <div class="col-md-6"><label class="form-label" for="language_used">{{ __('Language used') }}</label><input type="text" id="language_used" name="language_used" class="form-control" value="{{ old('language_used', $senior->language_used) }}"></div>
            </div>
        </section>

        <section class="sc-card">
            <div class="sc-card-head"><h2><i class="bi bi-people"></i> {{ __('Organization') }}</h2></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="org_affiliated">{{ __('Senior Citizens Organization') }}</label><input type="text" id="org_affiliated" name="org_affiliated" class="form-control" value="{{ old('org_affiliated', $senior->org_affiliated) }}"></div>
                <div class="col-md-6"><label class="form-label" for="org_position">{{ __('Position') }}</label><input type="text" id="org_position" name="org_position" class="form-control" value="{{ old('org_position', $senior->org_position) }}"></div>
            </div>
        </section>

        <section class="sc-card">
            <div class="sc-card-head"><h2><i class="bi bi-key"></i> {{ __('Change Password (optional)') }}</h2><p>{{ __('Leave blank if you do not want to change your password.') }}</p></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label" for="new_password">{{ __('New Password') }}</label><input type="password" id="new_password" name="new_password" class="form-control" minlength="8" autocomplete="new-password" data-password-rules><script src="/assets/js/osca-password-rules.js"></script></div>
                <div class="col-md-6"><label class="form-label" for="new_password_confirmation">{{ __('Confirm New Password') }}</label><input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" minlength="6" autocomplete="new-password"></div>
            </div>
        </section>

        <div class="d-flex flex-wrap gap-2 justify-content-end sc-inline">
            <a href="{{ route('senior.profile') }}" class="sc-btn outline">{{ __('Cancel') }}</a>
            <button type="submit" class="sc-btn"><i class="bi bi-check2"></i> {{ __('Save Changes') }}</button>
        </div>
    </form>
@endsection

@push('scripts')
<script>
    (() => {
        // The page starts with the sitios of the saved barangay. If the browser
        // brings back another barangay (Back button, restored tab), the list is
        // loaded again on page show or when the Sitio field is touched.
        const barangaySelect = document.getElementById('barangay');
        const sitioSelect = document.getElementById('sitio_zone');
        const placeholder = '-- ' + @json(__('Select Sitio/Zone')) + ' --';
        let loadedFor = @json((string) old('barangay_id', $senior->barangay_id));
        let requestId = 0;
        function loadSitios(attempt = 1) {
            const barangayId = barangaySelect.value;
            const current = ++requestId;
            loadedFor = null;
            sitioSelect.innerHTML = '';
            sitioSelect.add(new Option(placeholder, ''));
            if (!barangayId) return;
            fetch(@json(url('get-sitios')) + '/' + encodeURIComponent(barangayId), {
                cache: 'no-store', credentials: 'same-origin', headers: { 'Accept': 'application/json' },
            })
                .then((r) => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
                .then((data) => {
                    if (current !== requestId) return;
                    data.forEach((sitio) => sitioSelect.add(new Option(sitio.name, sitio.id)));
                    loadedFor = barangayId;
                })
                .catch(() => {
                    if (current === requestId && attempt < 2) setTimeout(() => { if (current === requestId) loadSitios(attempt + 1); }, 800);
                });
        }
        function ensureSitios() {
            if (barangaySelect.value && loadedFor !== barangaySelect.value) loadSitios();
        }
        barangaySelect.addEventListener('change', () => loadSitios());
        ['focus', 'mousedown', 'touchstart'].forEach((evt) => sitioSelect.addEventListener(evt, ensureSitios, { passive: true }));
        window.addEventListener('pageshow', ensureSitios);
    })();
</script>
@endpush
