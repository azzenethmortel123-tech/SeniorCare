{{-- Up to three files, each with what it is. Photos can be taken with the phone camera. $tl = Tagalog hints for seniors. --}}
@php
    $tl = $tl ?? false;
    $presets = ['checkup_summary', 'prescription', 'lab_result'];
@endphp
<div class="hr-upload">
    <div class="fw-semibold small mb-1">{{ $tl ? 'Mag-upload (check-up summary, reseta, lab result)' : 'Attach files (check-up summary, prescription, lab result)' }}</div>
    @foreach($presets as $i => $preset)
        <div class="hr-upload-row">
            <select name="kinds[{{ $i }}]" class="form-select form-select-sm" aria-label="File type {{ $i + 1 }}">
                @foreach(\App\Services\HealthReferrals::FILE_KINDS as $key => $label)
                    <option value="{{ $key }}" @selected($key === $preset)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="file" name="files[{{ $i }}]" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,application/pdf">
        </div>
    @endforeach
    <small class="text-muted">{{ $tl ? 'Litrato (JPG, PNG) o PDF, hanggang 5 MB bawat isa. Pwedeng kunan ng litrato gamit ang cellphone.' : 'Photo (JPG, PNG, WEBP) or PDF, up to 5 MB each.' }}</small>
</div>

@once
<style>
    .hr-upload { padding: 12px; border: 1px dashed #cfe0d1; border-radius: 10px; background: #f8fbf8; }
    .hr-upload-row { display: grid; grid-template-columns: minmax(140px, 190px) 1fr; gap: 8px; margin-bottom: 8px; }
    @media (max-width: 575px) { .hr-upload-row { grid-template-columns: 1fr; padding-bottom: 8px; border-bottom: 1px solid #e5ece6; } }
</style>
@endonce
