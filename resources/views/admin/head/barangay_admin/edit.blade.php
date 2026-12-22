@extends('admin.head.layout')

@section('title', 'Edit Barangay Admin')

@section('page_title', 'Edit Barangay Admin')

@section('page_subtitle', 'Update the account assigned to its barangay.')

@push('styles')
<style>
        body { background: var(--os-ivory, #f4f6f5); font-family: Arial, Helvetica, sans-serif; }
        .account-edit-grid { max-width: 920px; }
        .account-edit-grid .card { border-color: var(--os-beige, #d9e1dc); border-radius: 6px; box-shadow: 0 1px 4px rgba(20,40,26,.06); }
        .account-edit-grid .card-header { padding: 9px 12px; font-size: .82rem; }
        .account-edit-grid .card-body { padding: 12px; }
        .account-edit-grid .form-label { margin-bottom: 4px; font-size: .76rem; font-weight: 600; }
        .account-edit-grid .form-control { min-height: 36px; border-radius: 5px; font-size: .82rem; }
        .account-edit-grid .mb-3 { margin-bottom: 10px !important; }
    </style>
@endpush

@section('content')
@if($errors->any())
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
    <div class="row g-3 account-edit-grid">
        <div class="col-md-7">
            <div class="card h-100">
                <div class="card-header bg-white fw-semibold">Account Details</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.barangay_admin.update', $admin->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Full Name</label>
                            <input type="text" name="brgy_staff_name" value="{{ old('brgy_staff_name', $admin->brgy_staff_name) }}" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" value="{{ old('email', $admin->email) }}" class="form-control">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" value="{{ old('phone', $admin->phone) }}" class="form-control">
                        </div>
                        <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Save Changes</button>
                        <a href="{{ route('admin.head.barangay_admin') }}" class="btn btn-outline-secondary">Back</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="card mb-3">
                <div class="card-header bg-white fw-semibold">Reset Password</div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.barangay_admin.reset', $admin->id) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">New Password</label>
                            <input type="password" name="password" class="form-control" minlength="6" required>
                        </div>
                        <button type="submit" class="btn btn-outline-warning w-100"><i class="bi bi-key"></i> Reset Password</button>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header bg-white fw-semibold">Account Status</div>
                <div class="card-body d-flex gap-2">
                    <form method="POST" action="{{ route('admin.barangay_admin.activate', $admin->id) }}" class="flex-fill">
                        @csrf
                        <button class="btn btn-success w-100" {{ $admin->status=='Active'?'disabled':'' }}><i class="bi bi-check-circle"></i> Activate</button>
                    </form>
                    <form method="POST" action="{{ route('admin.barangay_admin.deactivate', $admin->id) }}" class="flex-fill">
                        @csrf
                        <button class="btn btn-outline-danger w-100" {{ $admin->status=='Inactive'?'disabled':'' }}><i class="bi bi-slash-circle"></i> Deactivate</button>
                    </form>
                </div>
            </div>
        </div>
        </div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    if (sidebarToggle) sidebarToggle.addEventListener('click', function () {
        const sidebar = document.getElementById('sidebarPanel');
        const backdrop = document.getElementById('sidebarMobileBackdrop');
        if (sidebar) sidebar.classList.toggle('show');
        if (backdrop) backdrop.classList.toggle('show');
    });
</script>
@endpush
