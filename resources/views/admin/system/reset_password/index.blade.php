@extends('layouts.system_admin')

@section('title', 'Reset Password')
@section('page_title', 'Reset Password')
@section('page_subtitle', 'Find the account and set a new password')

@section('content')

    <div class="sa-card mb-3">
        <div class="p-3">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name or username..." aria-label="Search name or username">
                <button class="btn-sa-outline" aria-label="Search"><i class="bi bi-search"></i></button>
            </form>
            <small class="text-muted d-block mt-2">Only accounts that can sign in are listed. A senior imported without an account has no password to reset.</small>
        </div>
    </div>

    <div class="sa-card">
        <div class="sa-table-wrap">
            <table class="sa-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th style="width:1%;">Action</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($accounts as $a)
                    <tr>
                        <td class="fw-semibold">{{ $a->display_name }}</td>
                        <td>{{ $a->username }}</td>
                        <td><span class="sa-badge sa-badge-role">{{ str_replace('_',' ', $a->role) }}</span></td>
                        <td>
                            @if($a->active)
                                <span class="sa-badge sa-badge-active">Active</span>
                            @else
                                <span class="sa-badge sa-badge-inactive">Inactive</span>
                            @endif
                        </td>
                        <td>
                            {{-- One shared dialog (below) is filled with this account when the button is pressed. --}}
                            <button type="button" class="btn-sa-primary btn-sm" data-bs-toggle="modal" data-bs-target="#resetModal"
                                    data-reset-action="{{ route('admin.system.reset_password.submit', ['source' => $a->source_key, 'id' => $a->id]) }}"
                                    data-reset-name="{{ $a->display_name }}"
                                    data-reset-senior="{{ $a->source_key === 'senior' ? '1' : '0' }}">
                                <i class="bi bi-key-fill me-1"></i> Reset
                            </button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">No accounts found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @if($accounts->hasPages())
            <div class="px-3 pb-3">{{ $accounts->links() }}</div>
        @endif
    </div>

    <div class="modal fade" id="resetModal" tabindex="-1" aria-labelledby="resetModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <form action="" method="POST" class="reset-pw-form" id="resetPwForm">
                    @csrf
                    <div class="modal-header">
                        <h6 class="modal-title" id="resetModalTitle">Reset Password</h6>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="small fw-bold text-muted d-block mb-1" for="resetPwField">New Password</label>
                            <div class="input-group">
                                <input type="text" name="password" id="resetPwField" class="form-control pw-field" minlength="6" required autocomplete="new-password">
                                <button type="button" class="btn-sa-outline gen-pw-btn">Generate</button>
                            </div>
                            <small class="text-muted d-none" id="resetSeniorRule">Senior accounts need at least 8 characters with a capital letter, a number and a special character.</small>
                        </div>
                        <div class="mb-2">
                            <label class="small fw-bold text-muted d-block mb-1" for="resetPwConfirm">Confirm Password</label>
                            <input type="text" name="password_confirmation" id="resetPwConfirm" class="form-control pw-confirm-field" minlength="6" required autocomplete="new-password">
                        </div>
                        <small class="text-muted">Share it with the account owner another way (the system does not send it).</small>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-sa-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn-sa-primary btn-sm">Reset Password</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@section('extra_script')
<script>
    (() => {
        const modal = document.getElementById('resetModal');
        const form = document.getElementById('resetPwForm');
        const field = form.querySelector('.pw-field');
        const confirm = form.querySelector('.pw-confirm-field');

        // Fill the shared dialog with the account whose Reset button was pressed.
        modal.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            if (!button) return;
            const senior = button.dataset.resetSenior === '1';
            form.action = button.dataset.resetAction;
            document.getElementById('resetModalTitle').textContent = 'Reset Password — ' + button.dataset.resetName;
            document.getElementById('resetSeniorRule').classList.toggle('d-none', !senior);
            field.minLength = senior ? 8 : 6;
            confirm.minLength = senior ? 8 : 6;
            field.value = '';
            confirm.value = '';
        });

        // "Generate" fills both fields with the same random password. It always has a capital letter,
        // a small letter, a number and a special character, so it also passes the senior password rules.
        form.querySelector('.gen-pw-btn').addEventListener('click', () => {
            const pick = (set) => set[crypto.getRandomValues(new Uint32Array(1))[0] % set.length];
            const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ', lower = 'abcdefghijkmnpqrstuvwxyz', digits = '23456789', special = '!@#$%*?';
            const all = upper + lower + digits;
            const chars = [pick(upper), pick(lower), pick(digits), pick(special)];
            while (chars.length < 10) chars.push(pick(all));
            for (let i = chars.length - 1; i > 0; i--) { const j = crypto.getRandomValues(new Uint32Array(1))[0] % (i + 1); [chars[i], chars[j]] = [chars[j], chars[i]]; }
            field.value = chars.join('');
            confirm.value = field.value;
        });
    })();
</script>
@endsection
