@extends('admin.encoder.layout')

@section('title', 'Notify Senior Approval')

@section('page_title', 'Notify Senior Approval')

@section('page_subtitle', 'Let the senior know the registration is approved')

@section('styles')
<style>
</style>
<link rel="stylesheet" href="{{ asset('assets/css/pages/shared-2.css') }}?v=1">
<style>
    </style>
@endsection

@section('content')
<!-- Sticky top banner (same as Search Records / Applications) -->
        

        <div class="dashboard-container">

            @if (session('status'))
                <div class="alert alert-success-custom alert-dismissible fade show d-flex align-items-center gap-2 mb-4" role="alert">
                    <i class="bi bi-check-circle-fill fs-5"></i>
                    <span>{{ session('status') }}</span>
                    <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            <!-- Main card -->
            <div class="content-card">
                <div class="d-flex justify-content-between align-items-center px-4 py-3 border-bottom">
                    <h6 class="fw-bold m-0">
                        <i class="bi bi-bell-fill me-2" class="text-secondary"></i>
                        Send Approval Notifications
                    </h6>
                    <span class="text-muted small">
                        Send a notice to approved senior citizens
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table custom-table align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">ID</th>
                                <th>Senior Name</th>
                                <th>Age</th>
                                <th>Contact Details</th>
                                <th>Current Status</th>
                                <th class="text-center pe-4">Notify Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($seniors as $senior)
                                <tr>
                                    <td class="ps-4 fw-bold text-muted">#{{ $senior->id }}</td>
                                    <td>
                                        <div class="fw-bold text-dark">{{ $senior->last_name }}, {{ $senior->first_name }}</div>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">{{ $senior->age }} yrs</span>
                                    </td>
                                    <td>
                                        <div class="small text-muted">
                                            <i class="bi bi-envelope me-1"></i>{{ $senior->email ?? '—' }}
                                        </div>
                                        <div class="small text-muted">
                                            <i class="bi bi-telephone me-1"></i>{{ $senior->phone ?? '—' }}
                                        </div>
                                    </td>
                                    <td>
                                        @php $status = $senior->status ?? 'Pending'; @endphp
                                        @if($status === 'Approved')
                                            <span class="badge bg-success-subtle text-success border border-success-subtle">
                                                <i class="bi bi-check-circle me-1"></i>Approved
                                            </span>
                                        @elseif($status === 'Rejected')
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                                <i class="bi bi-x-circle me-1"></i>Rejected
                                            </span>
                                        @elseif($status === 'Interview')
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                                <i class="bi bi-people me-1"></i>Interview
                                            </span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                                <i class="bi bi-clock me-1"></i>Pending
                                            </span>
                                        @endif
                                    </td>
                                    <td class="text-center pe-4">
                                        @if(($senior->status ?? 'Pending') === 'Approved')
                                            <form action="{{ route('admin.encoder.senior_management.notify.approval.submit', $senior->id) }}" method="POST" class="d-inline">
                                                @csrf
                                                <button type="submit" class="btn btn-notify">
                                                    <i class="bi bi-send-fill me-1"></i> Send Notification
                                                </button>
                                            </form>
                                        @else
                                            <span class="badge bg-light text-muted border fw-normal">
                                                <i class="bi bi-dash-circle me-1"></i>Not approved yet
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                        No registered seniors yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
@endsection

@section('scripts')
<script>
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarPanel = document.getElementById('sidebarPanel');
    if (sidebarToggle) sidebarToggle.addEventListener('click', () => sidebarPanel.classList.toggle('show'));
</script>
@endsection
