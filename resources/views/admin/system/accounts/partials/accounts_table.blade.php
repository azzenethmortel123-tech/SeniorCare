{{-- One table of accounts. Needs $rows, $roleLabels and $emptyText. --}}
<div class="sa-table-wrap">
    <table class="sa-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Role</th>
                <th>Status</th>
                <th>Lock Status</th>
                <th>Created</th>
                <th style="width:1%;">Action</th>
            </tr>
        </thead>
        <tbody>
                @forelse($rows as $a)
                    <tr>
                        <td class="fw-semibold">{{ $a->display_name }}</td>
                        <td>{{ $a->username }}</td>
                        <td>
                            <span class="sa-badge sa-badge-role">{{ $roleLabels[$a->role] ?? str_replace('_', ' ', $a->role) }}</span>
                            @if($a->switch_role)
                                <span class="sa-badge sa-badge-role" title="Can switch to this role with the password">+ {{ $roleLabels[$a->switch_role] ?? $a->switch_role }}</span>
                            @endif
                            @if($a->position)
                                <small class="text-muted d-block mt-1">{{ $a->position }}</small>
                            @endif
                        </td>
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
                                                    <p>Unlock the account of <strong>{{ $a->display_name }}</strong>?</p>
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn-sa-outline btn-sm" data-bs-dismiss="modal">Cancel</button>
                                                    <form action="{{ route('admin.system.accounts.unlock', ['source' => $a->source_key, 'id' => $a->id]) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="btn-sa-success btn-sm">Unlock</button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                @if($a->source_key === 'admin')
                                    <a href="{{ route('admin.system.accounts.edit', $a->id) }}" class="btn-sa-outline btn-sm" aria-label="Edit {{ $a->display_name }}" title="Edit"><i class="bi bi-pencil"></i></a>
                                    <form action="{{ route('admin.system.accounts.toggle', $a->id) }}" method="POST" data-confirm="Are you sure about this account action?">
                                        @csrf
                                        <button class="{{ $a->active ? 'btn-sa-danger' : 'btn-sa-success' }} btn-sm">
                                            {{ $a->active ? 'Deactivate' : 'Activate' }}
                                        </button>
                                    </form>
                                @elseif($a->source_key === 'barangay_admin')
                                    <a href="{{ route('admin.system.accounts.barangay_admin.edit', $a->id) }}" class="btn-sa-outline btn-sm" aria-label="Edit Barangay Admin account" title="Edit" data-edit-popup>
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
                    <tr><td colspan="7" class="text-center text-muted py-4">{{ $emptyText }}</td></tr>
                @endforelse
        </tbody>
    </table>
</div>
