@extends('layouts.system_admin')

@section('title', $showArchived ? 'Archived Barangay Officers' : 'Barangay Officers')
@section('page_title', $showArchived ? 'Archived Barangay Officers' : 'Barangay Officers')
@section('page_subtitle', 'Barangay Admin appointments and archive')

@section('extra_style')
    <style>
        .officer-card { max-width: 100%; }
        .officer-table { table-layout: fixed; font-size: .8rem !important; }
        .officer-table th,
        .officer-table td { padding: 7px 10px !important; }
        .officer-table th:first-child { width: 24%; }
        .officer-table th:last-child { width: 1%; white-space: nowrap; }
        .officer-table .officer-action { white-space: nowrap; }
        .officer-modal .modal-dialog { max-width: 560px; }
        .officer-modal .modal-header { padding: 12px 16px; }
        .officer-modal .modal-body { padding: 14px 16px; }
        .officer-modal .modal-footer { padding: 10px 16px; }
        .officer-modal .form-label { margin-bottom: 4px; font-size: .8rem; font-weight: 600; }
        .officer-modal .form-control { min-height: 36px; padding: 6px 9px; font-size: .85rem; }
        .officer-modal .mb-3 { margin-bottom: 10px !important; }

        @media (max-width: 575.98px) {
            .officer-card { max-width: 100%; }
            .officer-table { min-width: 520px !important; }
            .officer-modal .row > [class*="col-"] { width: 100%; }
        }
    </style>
@endsection

@section('topbar_actions')
    <a href="{{ route($showArchived ? 'admin.system.barangay_officers' : 'admin.system.barangay_officers.archived') }}" class="btn-sa-outline btn-sm">
        <i class="bi bi-{{ $showArchived ? 'arrow-left' : 'archive' }} me-1"></i>
        {{ $showArchived ? 'Current Officers' : 'View Archive' }}
    </a>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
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

    <div class="sa-card officer-card">
        <div class="sa-table-wrap">
            <table class="sa-table officer-table">
                <thead>
                    <tr>
                        @if($showArchived)
                            <th>Barangay</th>
                            <th>Name</th>
                            <th>Username</th>
                            <th>Archived At</th>
                        @else
                            <th>Barangay</th>
                            <th>Barangay Admin</th>
                            <th>Username</th>
                            <th>Action</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @if($showArchived)
                        @forelse($admins as $admin)
                            <tr>
                                <td class="fw-semibold">{{ $admin->barangay }}</td>
                                <td>{{ $admin->brgy_staff_name }}</td>
                                <td>{{ $admin->username }}</td>
                                <td>{{ \Carbon\Carbon::parse($admin->archived_at)->format('M d, Y h:i A') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No archived Barangay Admins.</td></tr>
                        @endforelse
                    @else
                        @forelse($barangays as $barangay)
                            <tr>
                                <td class="fw-semibold">{{ $barangay->name }}</td>
                                <td>{{ $barangay->brgy_staff_name ?? 'No active Barangay Admin' }}</td>
                                <td>{{ $barangay->username ?? '—' }}</td>
                                <td>
                                    <button type="button" class="btn-sa-outline btn-sm" data-bs-toggle="modal" data-bs-target="#appointModal{{ $barangay->id }}">
                                        <i class="bi bi-person-plus me-1"></i>
                                        {{ $barangay->account_id ? 'Replace / Appoint' : 'Appoint' }}
                                    </button>
                                    <div class="modal fade officer-modal" id="appointModal{{ $barangay->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
                                            <div class="modal-content">
                                                <form method="POST" action="{{ route('admin.system.barangay_officers.store', $barangay->id) }}">
                                                    @csrf
                                                    <input type="hidden" name="_modal_barangay_id" value="{{ $barangay->id }}">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Appoint Officer — {{ $barangay->name }}</h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <div class="row g-2">
                                                            <div class="col-12">
                                                                <label class="form-label">Role</label>
                                                                <input type="text" class="form-control" value="Barangay Admin — {{ $barangay->name }}" readonly>
                                                            </div>
                                                            <div class="col-6">
                                                                <label for="fullName{{ $barangay->id }}" class="form-label">Full Name</label>
                                                                <input id="fullName{{ $barangay->id }}" type="text" name="brgy_staff_name" value="{{ old('brgy_staff_name') }}" class="form-control" maxlength="100" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <label for="username{{ $barangay->id }}" class="form-label">Username</label>
                                                                <input id="username{{ $barangay->id }}" type="text" name="username" value="{{ old('username') }}" class="form-control" maxlength="50" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <label for="email{{ $barangay->id }}" class="form-label">Email (optional)</label>
                                                                <input id="email{{ $barangay->id }}" type="email" name="email" value="{{ old('email') }}" class="form-control" maxlength="255">
                                                            </div>
                                                            <div class="col-6">
                                                                <label for="phone{{ $barangay->id }}" class="form-label">Phone (optional)</label>
                                                                <input id="phone{{ $barangay->id }}" type="text" name="phone" value="{{ old('phone') }}" class="form-control" maxlength="50">
                                                            </div>
                                                            <div class="col-6">
                                                                <label for="password{{ $barangay->id }}" class="form-label">Password</label>
                                                                <input id="password{{ $barangay->id }}" type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" required>
                                                            </div>
                                                            <div class="col-6">
                                                                <label for="passwordConfirmation{{ $barangay->id }}" class="form-label">Confirm Password</label>
                                                                <input id="passwordConfirmation{{ $barangay->id }}" type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn-sa-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" class="btn-sa-primary btn-sm">Save Appointment</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">No barangay records.</td></tr>
                        @endforelse
                    @endif
                </tbody>
            </table>
        </div>

        @if($showArchived && $admins->hasPages())
            <div class="p-3 d-flex justify-content-end">{{ $admins->links() }}</div>
        @endif
    </div>
@endsection

@section('extra_script')
    <script>
        @if(old('_modal_barangay_id'))
            const failedAppointmentModal = document.getElementById('appointModal{{ old('_modal_barangay_id') }}');
            if (failedAppointmentModal) {
                bootstrap.Modal.getOrCreateInstance(failedAppointmentModal).show();
            }
        @endif
    </script>
@endsection
