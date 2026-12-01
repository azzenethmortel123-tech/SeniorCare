@extends('layouts.system_admin')

@section('title', 'Appoint Barangay Officer')
@section('page_title', 'Magtalaga ng Kinatawan')
@section('page_subtitle', $barangay->name)

@section('content')
    <div class="sa-card" style="max-width: 680px;">
        <div class="p-4">
            @if($currentAdmin)
                <div class="alert alert-warning">
                    Si <strong>{{ $currentAdmin->brgy_staff_name }}</strong> ay maa-archive lamang kapag Barangay Admin ang bagong itinalaga para sa barangay na ito.
                </div>
            @else
                <div class="alert alert-info">This barangay has no active appointee.</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.system.barangay_officers.store', $barangay->id) }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label fw-semibold">Barangay</label>
                    <input type="text" class="form-control" value="{{ $barangay->name }}" readonly>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Role</label>
                    <input type="text" class="form-control" value="Barangay Admin" readonly>
                    <small class="text-muted">The Barangay Admin is assigned to {{ $barangay->name }} automatically.</small>
                </div>
                <div class="mb-3">
                    <label for="brgy_staff_name" class="form-label fw-semibold">Full Name</label>
                    <input id="brgy_staff_name" type="text" name="brgy_staff_name" value="{{ old('brgy_staff_name') }}" class="form-control" maxlength="100" required>
                </div>
                <div class="mb-3">
                    <label for="username" class="form-label fw-semibold">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}" class="form-control" maxlength="50" required>
                </div>
                <div class="mb-3">
                    <label for="email" class="form-label fw-semibold">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control" maxlength="255">
                </div>
                <div class="mb-3">
                    <label for="phone" class="form-label fw-semibold">Phone</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="50">
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label fw-semibold">Password</label>
                    <input id="password" type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" required>
                </div>
                <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold">Kumpirmahin ang Password</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required>
                </div>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Appoint</button>
                    <a href="{{ route('admin.system.barangay_officers') }}" class="btn-sa-outline">Kanselahin</a>
                </div>
            </form>
        </div>
    </div>
@endsection
