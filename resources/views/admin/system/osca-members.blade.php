@extends('layouts.system_admin')

@section('title', 'About OSCA Members')
@section('page_title', 'About OSCA Members')
@section('page_subtitle', 'Manage the people displayed on the Senior Portal')

@section('extra_style')
    <style>
        .osca-member-table {
            max-width: 980px;
            table-layout: fixed;
        }
        .osca-member-card { max-width: 980px; }
        .osca-member-table th,
        .osca-member-table td {
            padding: 7px 10px !important;
        }
        .osca-member-table .member-photo { width: 150px; }
        .osca-member-table .member-name { width: 220px; }
        .osca-member-table .member-position { width: 190px; }
        .osca-member-table .member-actions { width: 130px; }
        .osca-member-table input[type="file"] { max-width: 140px; font-size: .72rem; }
        .osca-member-table .member-avatar { width: 42px; height: 42px; object-fit: cover; }
    </style>
@endsection

@section('topbar_actions')
    <a href="{{ route($showArchived ? 'admin.system.osca_members' : 'admin.system.osca_members.archived') }}" class="btn-sa-outline">
        <i class="bi bi-{{ $showArchived ? 'arrow-left' : 'archive' }} me-1"></i>
        {{ $showArchived ? 'Current Members' : 'View Archive' }}
    </a>
@endsection

@section('content')
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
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

    @if(!$showArchived)
    <div class="alert alert-info">
        Manage OSCA members and add multiple people to a position. Barangay representative names are linked to their Barangay Admin accounts. Upload JPG, PNG, or WEBP images up to 4 MB.
    </div>

    <div class="sa-card mb-4">
        <div class="sa-card-header"><i class="bi bi-person-plus-fill me-1"></i> Add Member</div>
        <div class="p-4">
            <form method="POST" enctype="multipart/form-data" action="{{ route('admin.system.osca_members.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-md-3">
                    <label class="form-label" for="group_key">Group</label>
                    <select class="form-select" id="group_key" name="group_key" required>
                        @foreach($memberGroups as $key => $label)
                            <option value="{{ $key }}" @selected(old('group_key') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="position">Position</label>
                    <input class="form-control" id="position" name="position" maxlength="150" value="{{ old('position') }}" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="member_name">Name</label>
                    <input class="form-control" id="member_name" name="member_name" maxlength="150" value="{{ old('member_name') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="member-photo">Photo (optional)</label>
                    <input class="form-control" id="member-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="col-md-1 d-grid">
                    <button class="btn-sa-primary" type="submit" aria-label="Magdagdag"><i class="bi bi-plus-lg"></i></button>
                </div>
            </form>
            <small class="text-muted d-block mt-2">To add another member to the same position, select the same group and enter the position.</small>
        </div>
    </div>
    @else
        <div class="alert alert-secondary">Archived members are hidden from the Senior Portal. You can restore a member at any time.</div>
    @endif

    @foreach($memberGroups as $groupKey => $groupLabel)
        <div class="sa-card osca-member-card mb-3">
            <div class="sa-card-header">{{ $groupLabel }}</div>
            <div class="sa-table-wrap">
                <table class="sa-table osca-member-table">
                    <thead>
                        <tr><th colspan="{{ $showArchived ? 5 : 4 }}">Photo · Name · Position · {{ $showArchived ? 'Archived · ' : '' }}Actions</th></tr>
                    </thead>
                    <tbody>
                        @forelse($officeMembers->get($groupKey, collect()) as $member)
                            <tr>
                                <td colspan="{{ $showArchived ? 5 : 4 }}">
                                    @if($showArchived)
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-2">
                                            @if($member->photo_path)
                                                <img src="{{ asset('storage/' . $member->photo_path) }}" alt="Photo of {{ $member->member_name }}" class="rounded-circle member-avatar">
                                            @else
                                                <span class="d-inline-flex rounded-circle align-items-center justify-content-center member-avatar" style="background:#e8f0e9;color:#1e4d24;"><i class="bi bi-person-fill"></i></span>
                                            @endif
                                        </div>
                                        <div class="col-md-4 fw-semibold">{{ $member->member_name }}</div>
                                        <div class="col-md-3">{{ $member->position }}</div>
                                        <div class="col-md-2 small text-muted">{{ \Carbon\Carbon::parse($member->archived_at)->format('M d, Y') }}</div>
                                        <div class="col-md-1">
                                            <form method="POST" action="{{ route('admin.system.osca_members.restore', $member->id) }}">
                                                @csrf
                                                <button class="btn-sa-success btn-sm" type="submit" aria-label="Restore {{ $member->member_name }}"><i class="bi bi-arrow-counterclockwise"></i></button>
                                            </form>
                                        </div>
                                    </div>
                                    @else
                                    <form method="POST" enctype="multipart/form-data" action="{{ route('admin.system.osca_members.update', $member->id) }}" class="row g-2 align-items-center">
                                        @csrf
                                        <div class="col-md-2 text-center">
                                            @if($member->photo_path)
                                                <img src="{{ asset('storage/' . $member->photo_path) }}" alt="Photo of {{ $member->member_name }}" class="rounded-circle mb-1 member-avatar">
                                                <div class="form-check">
                                                    <input class="form-check-input" type="checkbox" id="remove-photo-{{ $member->id }}" name="remove_photo" value="1">
                                                    <label class="form-check-label small" for="remove-photo-{{ $member->id }}">Remove</label>
                                                </div>
                                            @else
                                                <span class="d-inline-flex rounded-circle align-items-center justify-content-center mb-1 member-avatar" style="background:#e8f0e9;color:#1e4d24;"><i class="bi bi-person-fill"></i></span>
                                            @endif
                                            <input class="form-control form-control-sm" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-label="Change photo of {{ $member->member_name }}">
                                        </div>
                                        <div class="col-md-4">
                                            <label class="visually-hidden" for="member-name-{{ $member->id }}">Name</label>
                                            <input class="form-control" id="member-name-{{ $member->id }}" name="member_name" maxlength="150" value="{{ $member->member_name }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="visually-hidden" for="member-position-{{ $member->id }}">Position</label>
                                            <input class="form-control" id="member-position-{{ $member->id }}" name="position" maxlength="150" value="{{ $member->position }}" required>
                                        </div>
                                        <div class="col-md-3 d-flex gap-2">
                                            <button class="btn-sa-outline btn-sm" type="submit"><i class="bi bi-save me-1"></i> Save</button>
                                            <button class="btn-sa-danger btn-sm" type="submit" formaction="{{ route('admin.system.osca_members.archive', $member->id) }}" data-confirm="Archive this OSCA member?"><i class="bi bi-archive"></i></button>
                                        </div>
                                    </form>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="{{ $showArchived ? 5 : 4 }}" class="text-center text-muted py-3">No members in this group.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach

    @if(!$showArchived)
    <div class="sa-card">
        <div class="sa-card-header"><i class="bi bi-geo-alt-fill me-1"></i> Barangay Representatives</div>
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead><tr><th>Barangay</th><th>Representative</th><th>Account</th></tr></thead>
                <tbody>
                    @forelse($barangays as $barangay)
                        <tr>
                            <td>{{ $barangay->name }}</td>
                            <td>
                                @if($barangay->photo_path)
                                    <img src="{{ asset('storage/' . $barangay->photo_path) }}" alt="Photo of {{ $barangay->name }} representative" class="rounded-circle me-2" style="width:40px;height:40px;object-fit:cover;">
                                @else
                                    <span class="d-inline-flex rounded-circle align-items-center justify-content-center me-2" style="width:40px;height:40px;background:#e8f0e9;color:#1e4d24;"><i class="bi bi-person-fill"></i></span>
                                @endif
                                {{ $barangay->member_name ?: 'Not appointed' }}
                            </td>
                            <td>
                                <form method="POST" enctype="multipart/form-data" action="{{ route('admin.system.osca_members.barangay.photo', $barangay->id) }}" class="d-flex flex-wrap gap-2 align-items-center">
                                    @csrf
                                    <input class="form-control form-control-sm" type="file" name="photo" accept="image/jpeg,image/png,image/webp" aria-label="Representative photo for {{ $barangay->name }}">
                                    @if($barangay->photo_path)
                                        <input type="hidden" name="remove_photo" value="0">
                                        <label class="form-check small mb-0">
                                            <input class="form-check-input" type="checkbox" name="remove_photo" value="1">
                                            Remove
                                        </label>
                                    @endif
                                    <button class="btn-sa-outline btn-sm text-nowrap" type="submit"><i class="bi bi-save me-1"></i> Save</button>
                                    @if($barangay->account_id)
                                        <a class="btn-sa-outline btn-sm" href="{{ route('admin.system.accounts.barangay_admin.edit', $barangay->account_id) }}" aria-label="Edit account for {{ $barangay->name }}">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                    @endif
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-muted py-3">No barangays found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @endif
@endsection
