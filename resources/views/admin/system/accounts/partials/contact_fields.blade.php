{{-- Contact details shown in the admin's profile box (upper right of the admin pages). $account is optional. --}}
<div class="sa-section-label small fw-bold text-uppercase mt-3 mb-2" style="color:var(--os-forest-2, #225026);letter-spacing:.05em">Contact details <span class="text-muted fw-normal text-lowercase">(shown in the profile box)</span></div>
<div class="row g-2 mb-2">
    <div class="col-sm-6">
        <label for="contactNumber" class="small fw-bold text-muted d-block mb-1">Contact number</label>
        <input id="contactNumber" type="text" name="contact_number" value="{{ old('contact_number', $account->contact_number ?? '') }}" class="form-control" maxlength="50" placeholder="e.g. 09123456789">
    </div>
    <div class="col-sm-6">
        <label for="contactEmail" class="small fw-bold text-muted d-block mb-1">Email</label>
        <input id="contactEmail" type="email" name="email" value="{{ old('email', $account->email ?? '') }}" class="form-control" maxlength="255">
    </div>
    <div class="col-12">
        <label for="contactAddress" class="small fw-bold text-muted d-block mb-1">Address</label>
        <input id="contactAddress" type="text" name="address" value="{{ old('address', $account->address ?? '') }}" class="form-control" maxlength="255" placeholder="e.g. OSCA Office, Municipal Hall, Bansud">
    </div>
</div>
