@extends('layouts.staff')

@section('title', 'Senior Summary Report')
@section('page_title', 'Senior Summary Report')

@section('content')
<div class="d-print-none mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('staff.reports') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i> Back to Reports</a>
    <button onclick="window.print()" class="btn btn-teal btn-sm"><i class="bi bi-printer me-1"></i> Print Report</button>
</div>

<div class="official-document">
    <div class="doc-letterhead">
        <div class="doc-republic">REPUBLIC OF THE PHILIPPINES</div>
        <div class="doc-province">Province of Oriental Mindoro</div>
        <div class="doc-province">Municipality of Bansud</div>
        <div class="doc-office">OFFICE OF THE SENIOR CITIZENS AFFAIRS</div>
        <div class="doc-office-sub">(OSCA)</div>
        <div class="doc-line"></div>
    </div>

    <div class="doc-title">SENIOR CITIZEN SUMMARY REPORT</div>
    <div class="doc-meta">Generated {{ now()->format('F d, Y') }}</div>

    <table class="doc-summary-table mb-3">
        <tr>
            <td><strong>Active:</strong> {{ $summary['active'] }}</td>
            <td><strong>Approved:</strong> {{ $summary['approved'] }}</td>
            <td><strong>Pending:</strong> {{ $summary['pending'] }}</td>
            <td><strong>Interview:</strong> {{ $summary['interview'] }}</td>
        </tr>
        <tr>
            <td><strong>Rejected:</strong> {{ $summary['rejected'] }}</td>
            <td><strong>Inactive:</strong> {{ $summary['inactive'] }}</td>
            <td><strong>Deceased:</strong> {{ $summary['deceased'] }}</td>
            <td><strong>Pensioners:</strong> {{ $summary['pensioners'] }}</td>
        </tr>
    </table>

    <h6 class="fw-bold mb-2">Active Approved Seniors by Barangay</h6>
    <table class="doc-table">
        <thead><tr><th style="width:8%;">No.</th><th>Barangay</th><th style="width:30%;">Active Seniors</th></tr></thead>
        <tbody>
            @forelse($byBarangay as $index => $row)
                <tr><td class="text-center">{{ $index + 1 }}</td><td>{{ $row->barangay ?? 'Unassigned' }}</td><td class="text-center">{{ $row->total }}</td></tr>
            @empty
                <tr><td colspan="3" class="text-center" style="padding:24px;">No senior records found.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="doc-certification"><p>This is to certify that the above figures reflect the senior citizen records maintained by OSCA as of the date indicated.</p></div>
    <div class="doc-signatures">
        <div class="sig-block"><div class="sig-label">Prepared by:</div><div class="sig-line"></div><div class="sig-name">{{ session('admin') ?? '________________' }}</div><div class="sig-title">OSCA Staff</div></div>
        <div class="sig-block"><div class="sig-label">Checked by:</div><div class="sig-line"></div><div class="sig-name">________________</div><div class="sig-title">OSCA Head / Supervisor</div></div>
        <div class="sig-block"><div class="sig-label">Noted by:</div><div class="sig-line"></div><div class="sig-name">________________</div><div class="sig-title">Municipal Official</div></div>
    </div>
</div>

@push('styles')
<style>
    .official-document { background:#fff; max-width:800px; margin:0 auto; padding:40px 48px; font-family:"Times New Roman",Times,serif; color:#000; border:1px solid #ddd; }
    .doc-letterhead { text-align:center; margin-bottom:8px; }.doc-republic { font-size:11pt; font-weight:700; letter-spacing:1.5px; }.doc-province { font-size:11pt; }.doc-office { font-size:13pt; font-weight:700; text-transform:uppercase; margin-top:4px; color:#0f766e; }.doc-office-sub { font-size:11pt; font-weight:600; }.doc-line { border-top:2px solid #000; border-bottom:1px solid #000; height:4px; margin:8px auto 16px; }
    .doc-title { text-align:center; font-size:14pt; font-weight:700; letter-spacing:1px; margin-bottom:4px; }.doc-meta { text-align:center; font-size:10pt; margin-bottom:20px; font-style:italic; }.doc-summary-table,.doc-table { width:100%; border-collapse:collapse; font-size:10.5pt; }.doc-summary-table { margin-bottom:18px; }.doc-summary-table td,.doc-table th,.doc-table td { border:1px solid #000; padding:6px 8px; }.doc-summary-table td { text-align:center; }.doc-table { margin-bottom:28px; }.doc-table th { background:#f0f0f0; text-transform:uppercase; text-align:center; font-size:9.5pt; }.text-center { text-align:center; }.doc-certification { font-size:10.5pt; margin-bottom:36px; text-align:justify; }.doc-signatures { display:flex; justify-content:space-between; page-break-inside:avoid; }.sig-block { width:30%; text-align:center; }.sig-label { font-size:10pt; margin-bottom:40px; }.sig-line { border-top:1px solid #000; margin:0 auto 4px; width:90%; }.sig-name { font-size:10.5pt; font-weight:700; }.sig-title { font-size:9.5pt; font-style:italic; }
    @media print { body { background:#fff !important; }.official-document { border:0; max-width:none; } }
    @media (max-width: 600px) { .official-document { padding:24px 16px; }.doc-office { font-size:10pt; }.doc-summary-table,.doc-table { font-size:8.5pt; }.doc-signatures { gap:8px; }.sig-label { margin-bottom:28px; } }
</style>
<style>@include('reports.partials.print-styles')</style>
@endpush
@include('reports.partials.report-kit')
@endsection
