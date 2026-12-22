@extends('layouts.system_admin')

@section('title', 'Signed-in Devices')
@section('page_title', 'Signed-in Devices')
@section('page_subtitle', 'Review and secure the devices signed in to SeniorCare admin accounts')

@section('content')
<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-laptop"></i></span>
            <div>
                <h2>Devices signed in to your account</h2>
                <p>Remembered devices can stay signed in for up to {{ \App\Services\AdminDeviceSessions::REMEMBER_DAYS }} days.</p>
            </div>
        </div>
        @if($trackingAvailable)
            <form method="POST" action="{{ route('admin.system.devices.sign_out_others') }}">
                @csrf
                <button type="submit" class="btn btn-outline-danger" data-confirm="Sign out all other devices using your System Admin account?" data-confirm-ok="Sign out devices">
                    <i class="bi bi-box-arrow-right me-1"></i> Sign out of all other devices
                </button>
            </form>
        @endif
    </div>

    <div class="osca-panel-body">
        @unless($trackingAvailable)
            <div class="alert alert-warning mb-0" role="alert">
                Device tracking is unavailable. Run the latest database migrations to enable this page.
            </div>
        @else
            <p class="text-muted small">Phones and computers where you signed in to the System Admin portal are listed here. Only your own account is shown.</p>
            <div class="d-grid gap-2">
                @forelse($devices as $device)
                    <article class="border rounded-4 p-3 d-flex flex-wrap gap-3 align-items-center" style="border-color:{{ $device->current ? 'var(--os-danger-soft, #f2caca)' : 'var(--os-beige, #dfe7e3)' }} !important;background:{{ $device->current ? '#fffafa' : '#fff' }};">
                        <span class="d-grid flex-shrink-0 rounded-3 bg-light text-danger" style="width:44px;height:44px;place-items:center;">
                            <i class="bi bi-laptop fs-5" aria-hidden="true"></i>
                        </span>
                        <div class="flex-grow-1">
                            <strong>{{ $device->name }}</strong>
                            @if($device->current)
                                <span class="badge rounded-pill text-bg-danger ms-1">This device</span>
                            @endif
                            <div class="small text-muted mt-1">
                                @if($device->remembered)
                                    Remembered until {{ $device->remembered_until->format('M d, Y') }}.
                                @else
                                    Not remembered: signs out after the session expires from inactivity.
                                @endif
                            </div>
                        </div>
                        <div class="small text-muted text-md-end">
                            <span class="d-block">Last active {{ $device->last_activity->diffForHumans() }}</span>
                            <span>{{ $device->last_activity->format('M d, Y g:i A') }}</span>
                        </div>
                    </article>
                @empty
                    <p class="text-muted mb-0">No active devices are currently recorded.</p>
                @endforelse
            </div>
            <p class="small text-muted mt-3 mb-0">Signing out other devices ends those sessions the next time they contact SeniorCare. If a device is lost, also change your password and PIN.</p>
        @endunless
    </div>
</section>

@if($trackingAvailable)
<section class="osca-panel mt-4">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-people"></i></span>
            <div>
                <h2>Other admin accounts</h2>
                <p>OSCA office and Barangay accounts signed in on a phone or computer right now.</p>
            </div>
        </div>
    </div>
    <div class="osca-panel-body">
        <div class="d-grid gap-2">
            @forelse($otherDevices ?? [] as $device)
                <article class="border rounded-4 p-3 d-flex flex-wrap gap-3 align-items-center" style="border-color:var(--os-beige, #dfe7e3) !important;background:#fff;">
                    <span class="d-grid flex-shrink-0 rounded-3 bg-light text-success" style="width:44px;height:44px;place-items:center;">
                        <i class="bi {{ preg_match('/Android|iOS/', $device->name) ? 'bi-phone' : 'bi-laptop' }} fs-5" aria-hidden="true"></i>
                    </span>
                    <div class="flex-grow-1" style="min-width:200px;">
                        <strong>{{ $device->person }}</strong>
                        <span class="small text-muted ms-1">{{ $device->role }}</span>
                        <div class="small text-muted mt-1">{{ $device->name }}</div>
                    </div>
                    <div class="small text-muted text-md-end">
                        <span class="d-block">Last active {{ $device->last_activity->diffForHumans() }}</span>
                        <span>{{ $device->last_activity->format('M d, Y g:i A') }}</span>
                    </div>
                    <form method="POST" action="{{ route('admin.system.devices.revoke', $device->id) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-danger" data-confirm="Sign out {{ $device->person }} on {{ $device->name }}?" data-confirm-ok="Sign out">
                            <i class="bi bi-box-arrow-right me-1"></i> Sign out
                        </button>
                    </form>
                </article>
            @empty
                <p class="text-muted mb-0">No other admin account is signed in right now.</p>
            @endforelse
        </div>
        <p class="small text-muted mt-3 mb-0">A device signed out here goes back to the sign-in page on its next click. Devices are listed once their account opens a page after this update.</p>
    </div>
</section>
@endif
@endsection
