{{-- IP status of a senior, with the Verify / Not IP actions for the Barangay and Encoder. Needs $senior. --}}
@php
    $ipVerified = ($senior->ip_status ?? null) === 'Yes' && !empty($senior->ip_verified_at);
    $ipClaimed = ($senior->ip_status ?? null) === 'Yes' && !$ipVerified;
    $ipUnknown = empty($senior->ip_status);
    $canUpdateIp = ($showActions ?? true) && in_array(session('role'), ['barangay_admin', 'encoder'], true);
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
    @if($canUpdateIp)
        @if($ipVerified)
            {{-- Taking back a verified IP needs a reason; the OSCA Head is told. --}}
            <button type="button" class="btn btn-sm btn-outline-danger" data-ip-revoke-open @if($errors->has('ip_reason')) hidden @endif>Take back IP</button>
        @else
            <form method="POST" action="{{ route('seniors.ip_status', $senior->id) }}" class="d-flex gap-2 m-0">
                @csrf
                <button type="submit" name="decision" value="verified" class="btn btn-sm btn-success" data-confirm="Confirm that this senior is a verified Indigenous Person? Check the supporting proof first; never decide by surname or address.">Verify as IP</button>
                @if($ipClaimed || $ipUnknown)
                    <button type="submit" name="decision" value="not_ip" class="btn btn-sm btn-outline-secondary" data-confirm="Mark this senior as not an Indigenous Person?">Not IP</button>
                @endif
            </form>
        @endif
    @endif
    @if($ipVerified && $canUpdateIp)
        <form method="POST" action="{{ route('seniors.ip_status', $senior->id) }}" class="w-100 m-0" data-ip-revoke @unless($errors->has('ip_reason')) hidden @endunless>
            @csrf
            <input type="hidden" name="decision" value="not_ip">
            <label class="form-label small fw-bold mb-1" for="ipRevokeReason{{ $senior->id }}">Why is the IP status taken back?</label>
            <div class="d-flex flex-wrap gap-2">
                <input type="text" id="ipRevokeReason{{ $senior->id }}" name="reason" value="{{ old('reason') }}" maxlength="300" required minlength="5"
                       class="form-control form-control-sm flex-grow-1 @error('ip_reason') is-invalid @enderror" style="min-width:220px" placeholder="e.g. Proof turned out to be for another person">
                <button type="submit" class="btn btn-sm btn-danger" data-confirm="Take back the verified IP status? The senior loses IP priority and the OSCA Head is told." data-confirm-ok="Take back">Take back IP</button>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-ip-revoke-cancel>Cancel</button>
            </div>
            @error('ip_reason')<div class="small text-danger mt-1">{{ $message }}</div>@enderror
            <small class="text-muted d-block mt-1">The senior loses IP priority. This is logged and the OSCA Head is told.</small>
        </form>
        @once
            <script>
                document.addEventListener('click', function (event) {
                    var open = event.target.closest('[data-ip-revoke-open]');
                    var cancel = event.target.closest('[data-ip-revoke-cancel]');
                    if (!open && !cancel) return;
                    var box = (open || cancel).closest('.alert');
                    box.querySelector('[data-ip-revoke]').hidden = Boolean(cancel);
                    box.querySelector('[data-ip-revoke-open]').hidden = Boolean(open);
                    if (open) box.querySelector('[data-ip-revoke] input[name=reason]').focus();
                });
            </script>
        @endonce
    @endif
</div>
