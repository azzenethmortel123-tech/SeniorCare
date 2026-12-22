@extends('admin.head.layout')

@section('title', 'Archives')

@section('page_title', 'Archives')

@section('page_subtitle', 'Archive / Restore Requests: monitoring; the Encoder implements Barangay reports')

@push('styles')
<style>
        body { margin:0; background:var(--os-ivory, #f4f6f9); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.88rem; }
        .main-workspace { margin-left:260px; min-height:100vh; padding-bottom:24px; }
        .workspace-banner { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--os-border-strong, #cbd5e1); }
        .dashboard-container { padding:20px 28px; }
        .request-card { border:1px solid var(--os-border-strong, #cbd5e1); background:#fff; }
        .request-table { width:100%; border-collapse:collapse; font-size:.8rem; }
        .request-table th,.request-table td { padding:9px; border:1px solid var(--os-beige, #e2e8f0); vertical-align:middle; }
        .request-table th { background:var(--os-ivory-2, #f8fafc); color:var(--os-text-soft, #334155); font-size:.78rem; text-transform:uppercase; white-space:nowrap; }
        .request-table tbody tr:nth-child(even) { background:var(--os-ivory-2, #fafafa); }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
    </style>
@endpush

@section('content')
@include('partials.archive_tabs', ['active' => 'requests'])
            @include('partials.archive_requests_table', ['requests' => $requests, 'canDecide' => false])
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

@endpush
