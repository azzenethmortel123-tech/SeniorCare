{{-- IP status of a senior, with the Verify / Not IP actions for the Barangay and Encoder. Needs $senior. --}}
@php
    $ipVerified = ($senior->ip_status ?? null) === 'Yes' && !empty($senior->ip_verified_at);
    $ipClaimed = ($senior->ip_status ?? null) === 'Yes' && !$ipVerified;
    $ipUnknown = empty($senior->ip_status);
@endphp
<div class="alert {{ $ipVerified ? 'alert-success' : ($ipClaimed || $ipUnknown ? 'alert-warning' : 'alert-light border') }} d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
    <span>
        <i class="bi bi-people-fill me-1"></i> <strong>Indigenous People (IP):</strong>
        @if($ipVerified)
            Verified on {{ \Illuminate\Support\Carbon::parse($senior->ip_verified_at)->format('M d, Y') }}. This senior gets IP priority.
        @elseif($ipClaimed)
            Stated in the registration, not yet verified. No IP priority until verified.
        @elseif($ipUnknown)
            Not recorded yet. Please confirm.
        @else
            No
        @endif
    </span>
    @if(in_array(session('role'), ['barangay_admin', 'encoder'], true))
        <form method="POST" action="{{ route('seniors.ip_status', $senior->id) }}" class="d-flex gap-2 m-0">
            @csrf
            @unless($ipVerified)
                <button type="submit" name="decision" value="verified" class="btn btn-sm btn-success" data-confirm="Confirm that this senior is a verified Indigenous Person? Check the supporting proof first; never decide by surname or address.">Verify as IP</button>
            @endunless
            @if($ipVerified || $ipClaimed || $ipUnknown)
                <button type="submit" name="decision" value="not_ip" class="btn btn-sm btn-outline-secondary" data-confirm="Mark this senior as not an Indigenous Person?">Not IP</button>
            @endif
        </form>
    @endif
</div>
