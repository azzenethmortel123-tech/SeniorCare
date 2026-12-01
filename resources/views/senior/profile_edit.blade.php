@extends('layouts.senior')

@section('title', __('Edit Profile'))
@section('page_title', __('Edit Profile'))
@section('page_subtitle', __('Only some details can be edited here. To change your name, birthdate or other basic details, contact the OSCA office.'))

@section('content')
    @if($errors->any())
        <div class="sc-notice tone-red" role="alert">
            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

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
            <div class="sc-card-head"><h2><i class="bi bi-cash-coin"></i> {{ __('Pension') }} · {{ __('Organization') }}</h2></div>
            <div class="row g-3">
                <div class="col-md-6">
                    <span class="form-label">{{ __('Receiving a pension?') }}</span>
                    <div class="sc-yesno">
                        <label><input type="radio" name="receives_pension" value="Oo" id="pension_yes" @checked(old('receives_pension', $senior->receives_pension) === 'Oo')> {{ __('Yes') }}</label>
                        <label><input type="radio" name="receives_pension" value="Hindi" id="pension_no" @checked(old('receives_pension', $senior->receives_pension) !== 'Oo')> {{ __('No') }}</label>
                    </div>
                </div>
                <div class="col-md-6" id="pension_source_group" @if(old('receives_pension', $senior->receives_pension) !== 'Oo') hidden @endif>
                    <label class="form-label" for="pension_source">{{ __('Pension source') }}</label>
                    <select id="pension_source" name="pension_source" class="form-select">
                        <option value="">-- {{ __('Select') }} --</option>
                        @foreach(['Government', 'Private', 'Relatives'] as $source)
                            <option value="{{ $source }}" @selected(old('pension_source', $senior->pension_source) === $source)>{{ $source }}</option>
                        @endforeach
                    </select>
                </div>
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
    document.querySelectorAll('input[name="receives_pension"]').forEach((radio) => radio.addEventListener('change', () => {
        document.getElementById('pension_source_group').hidden = !document.getElementById('pension_yes').checked;
    }));
    document.getElementById('barangay').addEventListener('change', function () {
        const sitioSelect = document.getElementById('sitio_zone');
        sitioSelect.innerHTML = '<option value="">-- ' + @json(__('Select Sitio/Zone')) + ' --</option>';
        if (!this.value) return;
        fetch(@json(url('get-sitios')) + '/' + this.value)
            .then((r) => r.json())
            .then((data) => data.forEach((sitio) => sitioSelect.add(new Option(sitio.name, sitio.id))))
            .catch(() => {});
    });
</script>
@endpush
