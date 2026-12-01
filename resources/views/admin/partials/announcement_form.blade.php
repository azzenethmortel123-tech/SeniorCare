{{-- The announcement form of the OSCA Head, the Encoder and the MSWDO. It is posted at once; no approval.
     Expects $action (URL) and $barangays. --}}
<form method="POST" action="{{ $action }}" data-confirm="Post this announcement now? Everyone it is for will see it right away." data-confirm-ok="Post" data-confirm-tone="success">
    @csrf
    <div class="alert alert-success small py-2"><i class="bi bi-broadcast me-1"></i> Posted right away to everyone it is for. No approval needed.</div>
    <div class="mb-3">
        <label class="form-label small fw-semibold" for="announcementCategory">Announcement type <span class="text-danger">*</span></label>
        <select id="announcementCategory" name="category" class="form-select" required>
            <option value="">-- Select announcement type --</option>
            @foreach(config('portal_content.announcement_categories') as $key => $label)
                <option value="{{ $key }}" @selected(old('category') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold" for="announcementTitle">Title <span class="text-danger">*</span></label>
        <input type="text" id="announcementTitle" name="title" class="form-control" maxlength="255" required value="{{ old('title') }}" placeholder="Specific announcement title">
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold" for="announcementPurpose">Details <span class="text-danger">*</span></label>
        <textarea id="announcementPurpose" name="purpose" class="form-control" rows="3" maxlength="5000" required placeholder="What it is, who should come, what to bring">{{ old('purpose') }}</textarea>
    </div>
    <div class="mb-3">
        <label class="form-label small fw-semibold" for="announcementPlace">Place <span class="text-danger">*</span></label>
        <input type="text" id="announcementPlace" name="place" class="form-control" maxlength="255" required value="{{ old('place') }}">
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label small fw-semibold" for="announcementDate">Date <span class="text-danger">*</span></label>
            <input type="date" id="announcementDate" name="date" class="form-control" min="{{ today()->addDay()->toDateString() }}" required value="{{ old('date') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold" for="announcementTime">Time <span class="text-danger">*</span></label>
            <input type="time" id="announcementTime" name="time" class="form-control" required value="{{ old('time') }}">
        </div>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-5">
            <label class="form-label small fw-semibold" for="announcementAudience">For</label>
            <select id="announcementAudience" name="audience" class="form-select" required>
                <option value="Panglahatan" @selected(old('audience', 'Panglahatan') === 'Panglahatan')>Everyone (seniors and officers)</option>
                <option value="Seniors" @selected(old('audience') === 'Seniors')>Seniors</option>
                <option value="Officers" @selected(old('audience') === 'Officers')>Officers</option>
            </select>
        </div>
        <div class="col-md-7">
            <label class="form-label small fw-semibold" for="announcementBarangays">Barangays <span class="text-muted">(optional)</span></label>
            <select id="announcementBarangays" name="barangay_ids[]" class="form-select" multiple size="3">
                @foreach($barangays as $barangay)
                    <option value="{{ $barangay->id }}" @selected(in_array($barangay->id, (array) old('barangay_ids', [])))>{{ $barangay->name }}</option>
                @endforeach
            </select>
            <small class="text-muted">None selected = all barangays.</small>
        </div>
    </div>
    <div class="d-grid">
        <button type="submit" class="btn btn-success"><i class="bi bi-send me-1"></i> Post announcement</button>
    </div>
</form>
