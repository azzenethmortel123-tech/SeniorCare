{{-- PhilHealth membership of a senior on their record. Barangay and Encoder can update it; others only see it. Needs $senior. --}}
@if(\App\Services\PhilHealthAdvice::ready())
    @php
        $phValue = $senior->has_philhealth ?? null;
        $phService = $phValue === 'No' ? \App\Services\PhilHealthAdvice::service() : null;
        $phApplication = $phValue === 'No' ? \App\Services\PhilHealthAdvice::openApplication((int) $senior->id) : null;
        $phCanEdit = ($canEdit ?? true) && in_array(session('role'), ['barangay_admin', 'encoder'], true);
    @endphp
    <div class="alert {{ $phValue === 'Yes' ? 'alert-success' : 'alert-warning' }} mb-3">
        <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
            <span>
                <i class="bi bi-hospital me-1"></i> <strong>PhilHealth:</strong>
                @if($phValue === 'Yes')
                    Member{{ !empty($senior->philhealth_no) ? ' · PIN ' . $senior->philhealth_no : '' }}
                @elseif($phValue === 'No')
                    No PhilHealth yet.
                    @if($phApplication)
                        Applied for {{ $phApplication->service_name }} ({{ $phApplication->status }}). Update this once OSCA confirms the membership.
                    @else
                        <strong>Recommend applying</strong>{{ $phService ? ' through "' . $phService['title'] . '" in Services' : '' }}.
                    @endif
                @else
                    Not recorded yet. Please ask the senior and record it.
                @endif
                @if(!empty($senior->philhealth_updated_at))
                    <small class="d-block text-muted">Updated {{ \Illuminate\Support\Carbon::parse($senior->philhealth_updated_at)->format('M d, Y') }}{{ !empty($senior->philhealth_updated_by) ? ' by ' . $senior->philhealth_updated_by : '' }}</small>
                @endif
            </span>
            @if($phCanEdit)
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="collapse" data-bs-target="#philhealthForm{{ $senior->id }}" aria-expanded="{{ $errors->has('philhealth_no') ? 'true' : 'false' }}">
                    <i class="bi bi-pencil-square"></i> Update PhilHealth
                </button>
            @endif
        </div>
        @if($phCanEdit)
            <form method="POST" action="{{ route('seniors.philhealth', $senior->id) }}" class="collapse {{ $errors->has('philhealth_no') ? 'show' : '' }} mt-3" id="philhealthForm{{ $senior->id }}">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-sm-4">
                        <label class="form-label small fw-semibold mb-1" for="phHas{{ $senior->id }}">Has PhilHealth?</label>
                        <select id="phHas{{ $senior->id }}" name="has_philhealth" class="form-select form-select-sm" required>
                            <option value="Yes" @selected(old('has_philhealth', $phValue) === 'Yes')>Yes, confirmed member</option>
                            <option value="No" @selected(old('has_philhealth', $phValue) !== 'Yes')>No, not yet</option>
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <label class="form-label small fw-semibold mb-1" for="phNo{{ $senior->id }}">PhilHealth number <span class="text-muted fw-normal">(12 digits, optional)</span></label>
                        <input id="phNo{{ $senior->id }}" type="text" name="philhealth_no" value="{{ old('philhealth_no', $senior->philhealth_no ?? '') }}" class="form-control form-control-sm @error('philhealth_no') is-invalid @enderror" inputmode="numeric" maxlength="20" placeholder="12-345678901-2">
                        @error('philhealth_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-sm-3"><button type="submit" class="btn btn-sm btn-success w-100"><i class="bi bi-check-lg"></i> Save</button></div>
                </div>
                <small class="text-muted d-block mt-2">Mark "Yes" only after OSCA has confirmed the PhilHealth membership.</small>
            </form>
        @endif
    </div>
@endif
