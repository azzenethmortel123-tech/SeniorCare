@extends('layouts.system_admin')

@section('title', 'Create Account')
@section('page_title', 'Create New Account')
@section('page_subtitle', 'Choose the role and the OSCA member who will use the account')

@section('content')

    <div class="sa-card" style="max-width: 560px;">
        <div class="sa-card-header"><i class="bi bi-person-plus-fill me-1"></i> New Admin Account</div>
        <div class="p-3">
            <form action="{{ route('admin.system.accounts.store') }}" method="POST">
                @csrf

                <div class="mb-2">
                    <label class="small fw-bold text-muted d-block mb-1">Username</label>
                    <input type="text" name="username" value="{{ old('username') }}" class="form-control" required>
                </div>

                <div class="mb-3">
                    @php
                        // Opened from About OSCA Members: the member and their usual role are already chosen.
                        $preMember = request('member') ? \App\Services\OscaPositions::membersForAccounts()->firstWhere('id', (int) request('member')) : null;
                    @endphp
                    @include('admin.system.accounts.partials.role_select', ['selectId' => 'createRole', 'selected' => old('role', $preMember->roles[0] ?? null), 'memberId' => $preMember->id ?? null])
                </div>

                @include('admin.system.accounts.partials.contact_fields')

                <div class="mb-2">
                    <label class="small fw-bold text-muted d-block mb-1">Password</label>
                    <div class="input-group">
                        <input id="accountPassword" type="password" name="password" class="form-control" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary password-toggle" data-password-target="accountPassword" aria-label="Show password" title="Show password" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="small fw-bold text-muted d-block mb-1">Confirm Password</label>
                    <div class="input-group">
                        <input id="accountPasswordConfirmation" type="password" name="password_confirmation" class="form-control" minlength="6" autocomplete="new-password" required>
                        <button type="button" class="btn btn-outline-secondary password-toggle" data-password-target="accountPasswordConfirmation" aria-label="Show password confirmation" title="Show password confirmation" aria-pressed="false">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn-sa-primary"><i class="bi bi-check-lg me-1"></i> Save</button>
                    <a href="{{ route('admin.system.accounts') }}" class="btn-sa-outline">Cancel</a>
                </div>
            </form>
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
    </script>
@endsection
