{{-- Edit a senior's information. Used by the Encoder and the Barangay. Needs $senior, $action, $cancelUrl; $barangays (omit to lock the barangay). --}}
@if($errors->any())
    <div class="alert alert-danger">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> {{ $errors->first() }}
    </div>
@endif
<form method="POST" action="{{ $action }}">
    @csrf
    <div class="row g-3">
        <div class="col-md-4">
            <label class="form-label">Last Name</label>
            <input type="text" name="last_name" value="{{ $senior->last_name }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">First Name</label>
            <input type="text" name="first_name" value="{{ $senior->first_name }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Middle Name</label>
            <input type="text" name="middle_name" value="{{ $senior->middle_name }}" class="form-control">
        </div>

        <div class="col-md-4">
            <label class="form-label">Birthdate</label>
            <input type="date" name="birthdate" value="{{ old('birthdate', $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->format('Y-m-d') : '') }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Birthplace</label>
            <input type="text" name="birthplace" value="{{ $senior->birthplace }}" class="form-control" required>
        </div>
        <div class="col-md-4">
            <label class="form-label">Gender</label>
            <select name="gender" class="form-select">
                <option value="Male" {{ $senior->gender=='Male'?'selected':'' }}>Lalaki / Male</option>
                <option value="Female" {{ $senior->gender=='Female'?'selected':'' }}>Babae / Female</option>
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label">Civil Status</label>
            <input type="text" name="civil_status" value="{{ $senior->civil_status }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Spouse Name</label>
            <input type="text" name="spouse_name" value="{{ $senior->spouse_name }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Barangay</label>
            @if(!empty($barangays))
                <select name="barangay_id" class="form-select">
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" {{ $senior->barangay_id == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            @else
                {{-- A Barangay edits only its own seniors; moving barangays is a transfer. --}}
                <input type="text" class="form-control" value="{{ data_get($senior, 'barangay.name') }}" disabled>
            @endif
        </div>

        <div class="col-md-4">
            <label class="form-label">Education Level</label>
            <input type="text" name="education_level" value="{{ $senior->education_level }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Annual Income</label>
            <input type="text" name="annual_income" value="{{ $senior->annual_income }}" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Email</label>
            <input type="email" name="email" value="{{ $senior->email }}" class="form-control">
        </div>

        <div class="col-md-4">
            <label class="form-label">Phone</label>
            <input type="text" name="phone" value="{{ $senior->phone }}" class="form-control">
        </div>
    </div>

    <hr class="my-4">
    <div class="mb-3">
        <h5 class="mb-0"><i class="bi bi-clipboard-data"></i> Masterlist Info</h5>
    </div>
    <div class="row g-3">
        <div class="col-md-3">
            <label class="form-label">IP (Indigenous Person)</label>
            <select name="ip_status" class="form-select">
                <option value="" @selected(blank($senior->ip_status))>Not recorded</option>
                <option value="No" {{ ($senior->ip_status ?? '') == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ ($senior->ip_status ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Social Pensioner</label>
            <select name="social_pensioner" class="form-select">
                <option value="" @selected(blank($senior->social_pensioner))>Not recorded</option>
                <option value="No" {{ ($senior->social_pensioner ?? '') == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ ($senior->social_pensioner ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">SSS, GSIS, or PVAO</label>
            <select name="sss_gsis_pvao" class="form-select">
                <option value="" @selected(blank($senior->sss_gsis_pvao))>Not recorded</option>
                <option value="No" {{ ($senior->sss_gsis_pvao ?? '') == 'No' ? 'selected' : '' }}>No</option>
                <option value="Yes" {{ ($senior->sss_gsis_pvao ?? '') == 'Yes' ? 'selected' : '' }}>Yes</option>
            </select>
        </div>

        <div class="col-md-3">
            <label class="form-label d-block">PWD?</label>
            <div class="form-check form-switch mt-2">
                <input class="form-check-input" type="checkbox" role="switch" name="is_pwd" value="1"
                       id="is_pwd" {{ $senior->is_pwd ? 'checked' : '' }}>
                <label class="form-check-label" for="is_pwd">Person with Disability</label>
            </div>
        </div>

        <div class="col-md-6">
            <label class="form-label">Remarks</label>
            <input type="text" name="remarks" value="{{ $senior->remarks }}" class="form-control" placeholder="e.g. Transferred, For validation, etc.">
        </div>
    </div>

    <div class="alert alert-info mt-3 mb-0">
        Every change is recorded in the senior's activity history with your name and what was changed.
    </div>

    <div class="mt-4">
        <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Save Changes</button>
        <a href="{{ $cancelUrl }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
