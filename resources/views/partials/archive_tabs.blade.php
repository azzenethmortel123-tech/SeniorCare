{{-- "Archives" module of the OSCA Head and the Encoder: one sidebar link, two tabs. Needs $active ('requests'|'records'). --}}
@php
    $archiveIsEncoder = session('role') === 'encoder';
    $archivePending = rescue(fn () => \App\Models\SeniorArchiveRequest::where('status', 'Pending')->count(), 0, false);
@endphp
@include('partials.module_tabs', ['label' => 'Archives', 'tabs' => [
    ['url' => route($archiveIsEncoder ? 'admin.encoder.archive_requests' : 'admin.head.archive_requests'), 'icon' => 'bi-inbox', 'label' => 'Archive / Restore Requests', 'active' => $active === 'requests',
        'pills' => $archivePending > 0 ? [[$archivePending . ' pending', 'gold', 'Barangay reports not yet implemented']] : []],
    ['url' => route($archiveIsEncoder ? 'admin.encoder.archived' : 'admin.head.archived'), 'icon' => 'bi-archive', 'label' => 'Archived Records', 'active' => $active === 'records', 'pills' => []],
]])
