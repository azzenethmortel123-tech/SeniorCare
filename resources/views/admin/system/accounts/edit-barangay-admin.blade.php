@extends('layouts.system_admin')

@section('title', 'Update Barangay Admin')
@section('page_title', 'Update Barangay Admin')
@section('page_subtitle', $account->barangay_name)

@section('content')
    <div class="sa-card" style="max-width: 640px;">
        <div class="sa-card-header"><i class="bi bi-pencil-square me-1"></i> Account Details</div>
        <div class="p-4">
            <form action="{{ route('admin.system.accounts.barangay_admin.update', $account->id) }}" method="POST">
                @csrf

                @if($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Barangay</label>
                    <input type="text" class="form-control" value="{{ $account->barangay_name }}" readonly>
                    <small class="text-muted">This account is linked to this barangay.</small>
                </div>

                <div class="mb-3">
                    <label for="brgy_staff_name" class="small fw-bold text-muted d-block mb-1">Barangay Representative Name</label>
                    <input id="brgy_staff_name" type="text" name="brgy_staff_name" value="{{ old('brgy_staff_name', $account->brgy_staff_name) }}" class="form-control" maxlength="100" required>
                    <small class="text-muted">This is also shown automatically as the representative on About OSCA.</small>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Role</label>
                    <input type="text" class="form-control" value="Barangay Admin" readonly>
                    <small class="text-muted">System roles are separate accounts and do not replace this barangay's Barangay Admin.</small>
                </div>

                <div class="mb-3">
                    <label for="username" class="small fw-bold text-muted d-block mb-1">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username', $account->username) }}" class="form-control" maxlength="50" required>
                </div>

                <div class="mb-3">
                    <label for="email" class="small fw-bold text-muted d-block mb-1">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $account->email) }}" class="form-control" maxlength="255">
                </div>

                <div class="mb-3">
                    <label for="phone" class="small fw-bold text-muted d-block mb-1">Phone</label>
                    <input id="phone" type="text" name="phone" value="{{ old('phone', $account->phone) }}" class="form-control" maxlength="50">
                </div>

                <div class="mb-4">
                    <label for="address" class="small fw-bold text-muted d-block mb-1">Address</label>
                    <input id="address" type="text" name="address" value="{{ old('address', $account->address ?? '') }}" class="form-control" maxlength="255" placeholder="e.g. Barangay Hall, Alcadesma">
                    <small class="text-muted">Name, phone, email and address show in this admin's profile box.</small>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
                    <a href="{{ route('admin.system.accounts') }}" class="btn-sa-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>
@endsection
