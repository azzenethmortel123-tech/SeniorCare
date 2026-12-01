@extends('layouts.system_admin')

@section('title', 'Reset Password')
@section('page_title', 'Reset Password')
@section('page_subtitle', 'Find the account and set a new password')

@section('content')

    <div class="sa-card mb-3">
        <div class="p-3">
            <form method="GET" class="d-flex gap-2">
                <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Maghanap ng pangalan o username...">
                <button class="btn-sa-outline"><i class="bi bi-search"></i></button>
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
                        <th style="width:1%;">Aksyon</th>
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
                            <button type="button" class="btn-sa-primary btn-sm" data-bs-toggle="modal" data-bs-target="#resetModal{{ $a->source_key }}{{ $a->id }}">
                                <i class="bi bi-key-fill me-1"></i> Reset
                            </button>

                            <div class="modal fade" id="resetModal{{ $a->source_key }}{{ $a->id }}" tabindex="-1">
                                <div class="modal-dialog">
                                    <div class="modal-content">
                                        <form action="{{ route('admin.system.reset_password.submit', ['source' => $a->source_key, 'id' => $a->id]) }}" method="POST" class="reset-pw-form">
                                            @csrf
                                            <div class="modal-header">
                                                <h6 class="modal-title">Reset Password — {{ $a->display_name }}</h6>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="small fw-bold text-muted d-block mb-1">Bagong Password</label>
                                                    <div class="input-group">
                                                        <input type="text" name="password" class="form-control pw-field" minlength="6" required>
                                                        <button type="button" class="btn-sa-outline gen-pw-btn">Generate</button>
                                                    </div>
                                                </div>
                                                <div class="mb-2">
                                                    <label class="small fw-bold text-muted d-block mb-1">Kumpirmahin ang Password</label>
                                                    <input type="text" name="password_confirmation" class="form-control pw-confirm-field" minlength="6" required>
                                                </div>
                                                <small class="text-muted">Share it with the account owner another way (the system does not send it).</small>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn-sa-outline btn-sm" data-bs-dismiss="modal">Kanselahin</button>
                                                <button type="submit" class="btn-sa-primary btn-sm">I-reset ang Password</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted py-4">Walang nahanap na account.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

@endsection

@section('extra_script')
<script>
    // "Generate" fills both the password and confirm fields with the same
    // random string so the admin can copy it once and hand it to the user.
    document.querySelectorAll('.gen-pw-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const form = btn.closest('form');
            const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
            let pw = '';
            for (let i = 0; i < 10; i++) pw += chars[Math.floor(Math.random() * chars.length)];
            form.querySelector('.pw-field').value = pw;
            form.querySelector('.pw-confirm-field').value = pw;
            form.querySelector('.pw-field').type = 'text';
        });
    });
</script>
@endsection
