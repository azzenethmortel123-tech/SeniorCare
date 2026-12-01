@extends('layouts.system_admin')

@section('title', 'I-update ang Account')
@section('page_title', 'I-update ang Account')
@section('page_subtitle', $account->username)

@section('content')

    <div class="sa-card" style="max-width: 560px;">
        <div class="sa-card-header"><i class="bi bi-pencil-square me-1"></i> Update Account</div>
        <div class="p-4">
            <form action="{{ route('admin.system.accounts.update', $account->id) }}" method="POST">
                @csrf

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Buong Pangalan</label>
                    <input type="text" name="full_name" value="{{ old('full_name', $account->full_name) }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Username</label>
                    <input type="text" name="username" value="{{ old('username', $account->username) }}" class="form-control" required>
                </div>

                <div class="mb-4">
                    <label class="small fw-bold text-muted d-block mb-1">Role</label>
                    <select name="role" class="form-select" required>
                        @foreach(['head_admin' => 'Head Admin', 'encoder' => 'Encoder', 'staff' => 'Staff', 'system_admin' => 'System Admin', 'mswdo_president' => 'MSWDO President', 'federation_president' => 'Federation President', 'lgu_admin' => 'LGU Roster Officer', 'treasurer' => 'Treasurer\'s Office', 'support_agent' => 'Support Agent'] as $val => $label)
                            <option value="{{ $val }}" {{ old('role', $account->role) == $val ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="alert alert-light border small mb-4">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    Hindi rito binabago ang password — gamitin ang
                    <a href="{{ route('admin.system.reset_password') }}">Reset Password</a> page para dun.
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> I-save</button>
                    <a href="{{ route('admin.system.accounts') }}" class="btn-sa-outline">Kanselahin</a>
                </div>
            </form>
        </div>
    </div>

@endsection
