@extends('layouts.system_admin')

@section('title', 'Update Account')
@section('page_title', 'Update Account')
@section('page_subtitle', $account->username)

@section('content')

    <div class="sa-card" style="max-width: 560px;">
        <div class="sa-card-header"><i class="bi bi-pencil-square me-1"></i> Update Account</div>
        <div class="p-4">
            <form action="{{ route('admin.system.accounts.update', $account->id) }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Full Name</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $account->full_name) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Username</label>
                    <input type="text" name="username" value="{{ old('username', $account->username) }}" class="form-control" required>
                </div>

                <div class="mb-4">
                    <label for="editPosition" class="small fw-bold text-muted d-block mb-1">Position in the municipality</label>
                    @include('admin.system.accounts.partials.position_select', ['selectId' => 'editPosition', 'selected' => old('position', $account->position)])
                </div>

                @include('admin.system.accounts.partials.contact_fields', ['account' => $account])

                <div class="alert alert-light border small mb-4">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    The password is not changed here. Use the
                    <a href="{{ route('admin.system.reset_password') }}">Reset Password</a> page instead.
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
                    <a href="{{ route('admin.system.accounts') }}" class="btn-sa-outline">Cancel</a>
                </div>
            </form>
        </div>
    </div>

@endsection
