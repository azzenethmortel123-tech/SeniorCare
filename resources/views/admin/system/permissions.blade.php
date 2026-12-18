@extends('layouts.system_admin')

@section('title', 'Permissions')
@section('page_title', 'Permissions')
@section('page_subtitle', 'Turn actions on or off for each role')

@section('content')
<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-toggles"></i></span>
            <div>
                <h2>Role permissions</h2>
                <p>Everything is on unless you turn it off. The Head (OSCA) and the System Admin are never limited here.</p>
            </div>
        </div>
    </div>
    <div class="osca-panel-body">
        <form method="POST" action="{{ route('admin.system.permissions.update') }}">
            @csrf
            <div class="table-responsive perm-wrap">
                <table class="table align-middle perm-table mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Action</th>
                            @foreach(\App\Services\RolePermissions::ROLES as $roleLabel)
                                <th scope="col" class="text-center">{{ $roleLabel }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(\App\Services\RolePermissions::ACTIONS as $action => $definition)
                            <tr>
                                <th scope="row">
                                    <span class="perm-label">{{ $definition['label'] }}</span>
                                    <small class="d-block text-muted fw-normal">{{ $definition['description'] }}</small>
                                </th>
                                @foreach(\App\Services\RolePermissions::ROLES as $role => $roleLabel)
                                    @php $cell = $matrix[$action][$role]; @endphp
                                    <td class="text-center {{ $cell ? '' : 'perm-none' }}" data-label="{{ $roleLabel }}">
                                        @if($cell)
                                            <label class="perm-cell">
                                                <span class="form-check form-switch m-0 d-inline-block">
                                                    <input class="form-check-input" type="checkbox" role="switch" name="allow[{{ $role }}][{{ $action }}]" value="1" @checked($cell['on'])
                                                           aria-label="{{ $definition['label'] }} for {{ $roleLabel }}">
                                                </span>
                                                <small class="d-block text-muted">{{ $cell['note'] }}</small>
                                            </label>
                                        @else
                                            <span class="text-muted" title="This role has no such action">—</span>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mt-3">
                <p class="small text-muted mb-0"><i class="bi bi-info-circle me-1"></i>A turned-off action is blocked and its button shows a notice. Every change is saved in Activity &amp; Audit.</p>
                <button type="submit" class="btn btn-success"><i class="bi bi-check2-circle me-1"></i> Save permissions</button>
            </div>
        </form>
    </div>
</section>

<style>
    .osca-panel .perm-table { table-layout: fixed; }
    .osca-panel .perm-table thead th:first-child { width: 40%; }
    .osca-panel .perm-table tbody th { text-transform: none !important; letter-spacing: normal !important; font-size: .95rem !important; white-space: normal; color: inherit; }
    .osca-panel .perm-table tbody th small { font-size: .82rem; margin-top: 2px; }
    .osca-panel .perm-table thead th, .osca-panel .perm-table tbody th, .osca-panel .perm-table td, .osca-panel .perm-table small { white-space: normal !important; overflow-wrap: anywhere; }
    .osca-panel .perm-table tbody th small { font-size: .82rem !important; font-weight: 400; color: #6b7570; }
    .osca-panel .perm-table .perm-label { font-size: .98rem !important; font-weight: 700; color: var(--os-forest, #1d4a36); }
    .perm-cell { display: block; cursor: pointer; margin: 0; }
    .perm-cell .form-check-input { width: 2.6em; height: 1.4em; cursor: pointer; }
    .perm-cell .form-check-input:checked { background-color: var(--os-forest, #1d4a36); border-color: var(--os-forest, #1d4a36); }
    .perm-cell small { font-size: .76rem; margin-top: 2px; }
    @media (max-width: 767.98px) {
        .perm-table thead { display: none; }
        .osca-panel .perm-table { table-layout: auto; }
        .perm-table, .perm-table tbody, .perm-table tr, .perm-table th, .perm-table td { display: block; width: 100%; }
        .perm-table tr { border: 1px solid var(--os-beige, #e3ddcc); border-radius: 10px; margin-bottom: 10px; padding: 6px 10px; }
        .perm-table tbody th { border: 0; padding: 6px 0; }
        .perm-table td { display: flex; justify-content: space-between; align-items: center; gap: 10px; text-align: left !important; border: 0; border-top: 1px dashed var(--os-beige, #e3ddcc); padding: 8px 0; }
        .perm-table td::before { content: attr(data-label); font-weight: 600; font-size: .85rem; }
        .perm-table td.perm-none { display: none; }
        .perm-cell { display: flex; flex-direction: row-reverse; align-items: center; gap: 8px; text-align: right; }
    }
</style>
@endsection
