@extends('layouts.system_admin')

@section('title', 'Manage Accounts')
@section('page_title', 'Manage Accounts')
@section('page_subtitle', 'Every account in the system — ' . $totalAccounts . ' total')

@section('topbar_actions')
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('admin.system.barangay_officers') }}" class="btn-sa-outline">
            <i class="bi bi-people me-1"></i> Barangay Representatives
        </a>
        <button type="button" class="btn-sa-primary" data-bs-toggle="modal" data-bs-target="#createAccountModal">
            <i class="bi bi-plus-lg me-1"></i> Create Admin Account
        </button>
    </div>
@endsection

@section('extra_style')
    <style>
        .osca-confirm-modal .modal-dialog {
            display: flex;
            align-items: center;
            min-height: calc(100% - 2rem);
            max-width: 430px;
        }
        .osca-confirm-modal .modal-content {
            border: 1px solid #eadb8b;
            border-radius: 10px;
            box-shadow: 0 18px 45px rgba(15, 23, 42, .2);
            overflow: hidden;
        }
        .osca-confirm-modal .modal-body { padding: 28px 28px 12px; text-align: center; }
        .osca-confirm-icon {
            width: 54px;
            height: 54px;
            margin: 0 auto 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            background: #fff0a8;
            color: #a16207;
            font-size: 1.45rem;
        }
        .osca-confirm-modal h5 { color: #806b16; font-weight: 800; margin-bottom: 6px; }
        .osca-confirm-modal p { color: #64748b; margin-bottom: 0; }
        .osca-confirm-modal .modal-footer { justify-content: center; gap: 8px; border-top: 0; padding: 12px 28px 24px; }

        .create-account-modal .modal-dialog {
            width: calc(100% - 1.5rem);
            max-width: 600px;
        }
        .create-account-modal .modal-content {
            overflow: hidden;
            border: 1px solid #d5dedd;
            border-radius: 8px;
            box-shadow: 0 22px 60px rgba(15, 23, 42, .28);
        }
        .create-account-modal .modal-header {
            padding: 14px 18px;
            border-bottom-color: #e5ebea;
        }
        .create-account-modal .modal-title {
            color: #0a1f2e;
            font-size: 1rem;
            font-weight: 750;
        }
        .create-account-modal .modal-body {
            max-height: calc(100vh - 170px);
            overflow-y: auto;
            padding: 16px 18px;
        }
        .create-account-modal .form-group {
            margin-bottom: 11px;
        }
        .create-account-modal .form-control,
        .create-account-modal .form-select,
        .create-account-modal .input-group-text,
        .create-account-modal .btn {
            border-radius: 4px;
        }
        .create-account-modal .form-control,
        .create-account-modal .form-select {
            min-height: 39px;
        }
        .create-account-modal .modal-footer {
            padding: 12px 18px;
            border-top-color: #e5ebea;
        }
        .create-account-modal .password-toggle {
            min-width: 44px;
        }
    </style>
@endsection

@section('content')
    @php
        $roleLabels = [
            'head_admin' => 'Head Admin',
            'encoder' => 'Encoder',
            'staff' => 'Staff',
            'system_admin' => 'System Admin',
            'mswdo_president' => 'MSWDO President',
            'federation_president' => 'Federation President',
            'lgu_admin' => 'LGU Roster Officer',
            'treasurer' => 'Treasurer\'s Office',
            'support_agent' => 'Support Agent',
            'barangay_admin' => 'Barangay Admin',
            'senior' => 'Senior',
        ];
    @endphp

    @include('partials.confirm-modal')

    <div class="modal fade create-account-modal" id="createAccountModal" tabindex="-1" aria-labelledby="createAccountModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('admin.system.accounts.store') }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title" id="createAccountModalTitle">
                            <i class="bi bi-person-plus-fill me-1"></i> Create Admin Account
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        @if($errors->hasAny(['full_name', 'username', 'role', 'password']))
                            <div class="alert alert-danger py-2 small">
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="newAccountFullName" class="small fw-bold text-muted d-block mb-1">Full Name</label>
                            <input id="newAccountFullName" type="text" name="full_name" value="{{ old('full_name') }}" class="form-control" maxlength="150" required>
                        </div>

                        <div class="form-group">
                            <label for="newAccountUsername" class="small fw-bold text-muted d-block mb-1">Username</label>
                            <input id="newAccountUsername" type="text" name="username" value="{{ old('username') }}" class="form-control" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            <label for="newAccountRole" class="small fw-bold text-muted d-block mb-1">Role</label>
                            <select id="newAccountRole" name="role" class="form-select" required>
                                <option value="" disabled {{ old('role') ? '' : 'selected' }}>-- Select a Role --</option>
                                <option value="head_admin" {{ old('role') === 'head_admin' ? 'selected' : '' }}>Head Admin</option>
                                <option value="encoder" {{ old('role') === 'encoder' ? 'selected' : '' }}>Encoder</option>
                                <option value="staff" {{ old('role') === 'staff' ? 'selected' : '' }}>Staff</option>
                                <option value="system_admin" {{ old('role') === 'system_admin' ? 'selected' : '' }}>System Admin</option>
                                <option value="mswdo_president" {{ old('role') === 'mswdo_president' ? 'selected' : '' }}>MSWDO President</option>
                                <option value="federation_president" {{ old('role') === 'federation_president' ? 'selected' : '' }}>Federation President</option>
                                <option value="lgu_admin" {{ old('role') === 'lgu_admin' ? 'selected' : '' }}>LGU Roster Officer</option>
                                <option value="treasurer" {{ old('role') === 'treasurer' ? 'selected' : '' }}>Treasurer's Office</option>
                                <option value="support_agent" {{ old('role') === 'support_agent' ? 'selected' : '' }}>Support Agent</option>
                            </select>
                            <small class="text-muted d-block mt-1">Barangay Admin and Senior accounts are created in their respective system sections.</small>
                        </div>

                        <div class="form-group">
                            <label for="newAccountPassword" class="small fw-bold text-muted d-block mb-1">Password</label>
                            <div class="input-group">
                                <input id="newAccountPassword" type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary password-toggle" data-password-target="newAccountPassword" aria-label="Show password" title="Show password" aria-pressed="false">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>

                        <div class="form-group mb-0">
                            <label for="newAccountPasswordConfirmation" class="small fw-bold text-muted d-block mb-1">Confirm Password</label>
                            <div class="input-group">
                                <input id="newAccountPasswordConfirmation" type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required>
                                <button type="button" class="btn btn-outline-secondary password-toggle" data-password-target="newAccountPasswordConfirmation" aria-label="Show password confirmation" title="Show password confirmation" aria-pressed="false">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-sa-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-sa-primary btn-sm"><i class="bi bi-check-lg me-1"></i> Save Account</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="sa-card mb-3">
        <div class="p-3">
            <form method="GET" class="d-flex flex-wrap gap-2 align-items-center">
                <div class="btn-group flex-wrap gap-1" role="group" style="max-width:100%;">
                    @foreach(['all' => 'Lahat', 'head_admin' => 'Head Admin', 'encoder' => 'Encoder', 'staff' => 'Staff', 'system_admin' => 'System Admin', 'mswdo_president' => 'MSWDO President', 'federation_president' => 'Federation President', 'lgu_admin' => 'LGU Roster Officer', 'treasurer' => 'Treasurer\'s Office', 'support_agent' => 'Support Agent', 'barangay_admin' => 'Barangay Admin', 'senior' => 'Senior'] as $key => $label)
                        <a href="{{ route('admin.system.accounts', ['role' => $key, 'q' => request('q')]) }}"
                           class="btn btn-sm {{ $roleTab === $key ? 'btn-sa-primary' : 'btn-sa-outline' }}">
                            {{ $label }} ({{ $key === 'all' ? $totalAccounts : ($roleSummary[$key] ?? 0) }})
                        </a>
                    @endforeach
                </div>
                <input type="hidden" name="role" value="{{ $roleTab }}">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm ms-auto" style="max-width:220px;" placeholder="Maghanap ng pangalan/username...">
                <button class="btn-sa-outline btn-sm"><i class="bi bi-search"></i></button>
            </form>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>Pangalan</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Lock Status</th>
                        <th>Ginawa</th>
                        <th style="width:1%;">Aksyon</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($accounts as $a)
                    <tr>
                        <td class="fw-semibold">{{ $a->display_name }}</td>
                        <td>{{ $a->username }}</td>
                        <td><span class="sa-badge sa-badge-role">{{ $roleLabels[$a->role] ?? str_replace('_', ' ', $a->role) }}</span></td>
                        <td>
                            @if($a->active)
                                <span class="sa-badge sa-badge-active">Active</span>
                            @else
                                <span class="sa-badge sa-badge-inactive">Inactive</span>
                            @endif
                        </td>
                        <td>
                            @if(!empty($a->login_locked_until) && \Carbon\Carbon::parse($a->login_locked_until)->isFuture())
                                <span class="sa-badge sa-badge-inactive">Locked until {{ \Carbon\Carbon::parse($a->login_locked_until)->format('M d, Y h:i A') }}</span>
                            @else
                                <span class="sa-badge sa-badge-active">Unlocked</span>
                            @endif
                        </td>
                        <td class="small text-muted">{{ \Carbon\Carbon::parse($a->created_at)->format('M d, Y') }}</td>
                        <td>
                            <div class="d-flex gap-1 flex-nowrap">
                                @if(!empty($a->login_locked_until) && \Carbon\Carbon::parse($a->login_locked_until)->isFuture())
                                    <button type="button" class="btn-sa-success btn-sm" data-bs-toggle="modal" data-bs-target="#unlockAccountModal{{ $a->source_key }}{{ $a->id }}">Unlock</button>
                                    <div class="modal fade osca-confirm-modal" id="unlockAccountModal{{ $a->source_key }}{{ $a->id }}" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content">
                                                <div class="modal-body">
                                                    <div class="osca-confirm-icon"><i class="bi bi-exclamation-triangle-fill"></i></div>
                                                    <h5>Unlock account?</h5>
                                                    <p>I-unlock ang account ni <strong>{{ $a->display_name }}</strong>?</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn-sa-outline btn-sm" data-bs-dismiss="modal">Kanselahin</button>
                                                    <form action="{{ route('admin.system.accounts.unlock', ['source' => $a->source_key, 'id' => $a->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="btn-sa-success btn-sm">I-unlock</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if($a->source_key === 'admin')
                                    <a href="{{ route('admin.system.accounts.edit', $a->id) }}" class="btn-sa-outline btn-sm"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.system.accounts.toggle', $a->id) }}" method="POST" data-confirm="Are you sure about this account action?">
                                        @csrf
                                        <button class="{{ $a->active ? 'btn-sa-danger' : 'btn-sa-success' }} btn-sm">
                                            {{ $a->active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @elseif($a->source_key === 'barangay_admin')
                                    <a href="{{ route('admin.system.accounts.barangay_admin.edit', $a->id) }}" class="btn-sa-outline btn-sm" aria-label="I-edit ang Barangay Admin account">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <form action="{{ route($a->active ? 'admin.system.barangay_admin.deactivate' : 'admin.system.barangay_admin.activate', $a->id) }}" method="POST" data-confirm="Are you sure about this account action?">
                                        @csrf
                                        <button class="{{ $a->active ? 'btn-sa-danger' : 'btn-sa-success' }} btn-sm">
                                            {{ $a->active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @elseif($a->source_key === 'senior')
                                    <span class="small text-muted">Via archive review chain</span>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Walang nahanap na account.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@section('extra_script')
    <script>
        document.querySelectorAll('.password-toggle[data-password-target]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(button.dataset.passwordTarget);
                const icon = button.querySelector('i');

                if (!input || !icon) return;

                const showing = input.type === 'password';
                input.type = showing ? 'text' : 'password';
                button.setAttribute('aria-pressed', String(showing));
                button.setAttribute('aria-label', showing ? 'Hide password' : 'Show password');
                button.setAttribute('title', showing ? 'Hide password' : 'Show password');
                icon.classList.toggle('bi-eye', !showing);
                icon.classList.toggle('bi-eye-slash', showing);
            });
        });

        @if($errors->hasAny(['full_name', 'username', 'role', 'password']))
            bootstrap.Modal.getOrCreateInstance(document.getElementById('createAccountModal')).show();
        @endif
    </script>
@endsection
