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
        .sa-pill-radio {
            display: inline-flex; align-items: center; min-height: 34px; padding: 0 12px; margin: 0; cursor: pointer;
            border: 1px solid #cfe0d2; border-radius: 999px; background: #fff; color: var(--os-forest-2, #225026); font-size: .82rem; font-weight: 700; white-space: nowrap;
        }
        .sa-pill-radio:hover { border-color: var(--os-forest-2, #225026); }
        .sa-pill-radio:has(input:checked) { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
        .sa-pill-radio:has(input:focus-visible) { outline: 2px solid var(--os-amber, #c9a227); outline-offset: 2px; }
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
            background: var(--os-warning-soft, #fff0a8);
            color: var(--os-warning-ink, #a16207);
            font-size: 1.45rem;
        }
        .osca-confirm-modal h5 { color: #806b16; font-weight: 800; margin-bottom: 6px; }
        .osca-confirm-modal p { color: var(--os-text-2, #64748b); margin-bottom: 0; }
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
        $roleLabels = collect(\App\Services\AdminRoles::ROLES)->map(fn ($meta) => $meta[0])->all() + ['senior' => 'Senior'];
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
                        @if($errors->hasAny(['full_name', 'username', 'role', 'designation', 'barangay_id', 'password', 'contact_number', 'email', 'address']))
                            <div class="alert alert-danger py-2 small">
                                <ul class="mb-0 ps-3">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="form-group">
                            <label for="newAccountUsername" class="small fw-bold text-muted d-block mb-1">Username</label>
                            <input id="newAccountUsername" type="text" name="username" value="{{ old('username') }}" class="form-control" maxlength="100" required>
                        </div>

                        <div class="form-group">
                            @include('admin.system.accounts.partials.role_select', ['selectId' => 'newAccountRole', 'selected' => old('role')])
                        </div>

                        @include('admin.system.accounts.partials.contact_fields')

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
            <form method="GET" action="{{ route('admin.system.accounts') }}" class="d-flex flex-wrap gap-2 align-items-center" data-live-filter>
                <div class="sa-pills" role="radiogroup" aria-label="Filter by role">
                    @foreach(['all' => 'All'] + $roleLabels as $key => $label)
                        <label class="sa-pill-radio">
                            <input type="radio" name="role" value="{{ $key }}" class="visually-hidden" @checked($roleTab === $key)>
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div class="d-flex gap-2 w-100 mt-1">
                    <div class="position-relative flex-grow-1">
                        <i class="bi bi-search position-absolute top-50 translate-middle-y text-muted" style="left:12px;" aria-hidden="true"></i>
                        <input type="search" name="q" value="{{ $search }}" class="form-control" style="padding-left:34px;" placeholder="Type a name, username, role or position..." aria-label="Search accounts" autocomplete="off">
                    </div>
                    @if($search !== '' || $roleTab !== 'all')
                        <a href="{{ route('admin.system.accounts') }}" class="btn-sa-outline">Clear</a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <div data-live-results>
        <p class="small text-muted mb-2">
            {{ $activeAccounts->count() + $inactiveAccounts->count() }} account(s) found{{ $search !== '' ? ' for "' . $search . '"' : '' }}.
        </p>

        <div class="sa-card mb-3">
            <div class="sa-card-header"><i class="bi bi-person-check-fill me-1"></i> Active accounts ({{ $activeAccounts->count() }})</div>
            @include('admin.system.accounts.partials.accounts_table', ['rows' => $activeAccounts, 'emptyText' => 'No active accounts found.'])
        </div>

        @if($inactiveAccounts->isNotEmpty())
            <div class="sa-card">
                <div class="sa-card-header"><i class="bi bi-person-dash-fill me-1"></i> Inactive accounts ({{ $inactiveAccounts->count() }})</div>
                @include('admin.system.accounts.partials.accounts_table', ['rows' => $inactiveAccounts, 'emptyText' => 'No inactive accounts.'])
            </div>
        @endif
    </div>

@endsection

@section('extra_script')
    <script src="{{ asset('assets/js/osca-edit-popup.js') }}?v=1" defer></script>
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
