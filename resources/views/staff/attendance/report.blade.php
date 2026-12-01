@extends('layouts.staff')

@section('title', 'Attendance Report')
@section('page_title', 'Attendance Report')

@section('content')

{{-- Screen-only controls --}}
<div class="d-print-none mb-3 d-flex justify-content-between align-items-center">
    <a href="{{ route('staff.attendance') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Back
    </a>
    <button onclick="window.print()" class="btn btn-teal btn-sm">
        <i class="bi bi-printer me-1"></i> Print Report
    </button>
</div>

{{-- ===================== OFFICIAL DOCUMENT ===================== --}}
<div class="official-document">

    {{-- Letterhead --}}
    <div class="doc-letterhead">
        <div class="doc-republic">REPUBLIC OF THE PHILIPPINES</div>
        <div class="doc-province">Province of Oriental Mindoro</div>
        <div class="doc-province">Municipality of Bansud</div>
        <div class="doc-office">OFFICE OF THE SENIOR CITIZENS AFFAIRS</div>
        <div class="doc-office-sub">(OSCA)</div>
        <div class="doc-line"></div>
    </div>

    {{-- Document Title --}}
    <div class="doc-title">
        ATTENDANCE REPORT
    </div>
    <div class="doc-subtitle">
        {{ $eventRow->title ?? 'Event' }}
    </div>
    <div class="doc-meta">
        Event Date: {{ $eventRow ? \Carbon\Carbon::parse($eventRow->date)->format('F d, Y') : '—' }}
        &nbsp;&nbsp;|&nbsp;&nbsp;
        Generated: {{ now()->format('F d, Y') }}
    </div>

    {{-- Summary (plain text, no cards) --}}
    <div class="doc-summary">
        <table class="doc-summary-table">
            <tr>
                <td><strong>Total Registered:</strong> {{ $summary['total'] }}</td>
                <td><strong>Present:</strong> {{ $summary['present'] }}</td>
                <td><strong>Absent:</strong> {{ $summary['absent'] }}</td>
                <td><strong>Unmarked:</strong> {{ $summary['unmarked'] }}</td>
            </tr>
        </table>
    </div>

    {{-- Main Table --}}
    <table class="doc-table">
        <thead>
            <tr>
                <th style="width:6%;">No.</th>
                <th style="width:32%;">Name</th>
                <th style="width:22%;">Barangay</th>
                <th style="width:18%;">Status</th>
                <th style="width:22%;">Marked At</th>
            </tr>
        </thead>
        <tbody>
            @forelse($participants as $p)
                <tr>
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $p->last_name }}, {{ $p->first_name }}</td>
                    <td>{{ $p->barangay }}</td>
                    <td class="text-center">{{ $p->status }}</td>
                    <td class="text-center">
                        {{ $p->marked_at ? \Carbon\Carbon::parse($p->marked_at)->format('M d, Y h:i A') : '—' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding:24px;">No attendance records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Certification --}}
    <div class="doc-certification">
        <p>This is to certify that the above list is a true and correct report of the attendance for the said event as of the date indicated.</p>
    </div>

    <div class="doc-signatures">
        <div class="sig-block">
            <div class="sig-label">Prepared by:</div>
            <div class="sig-line"></div>
            <div class="sig-name">{{ session('admin') ?? '________________' }}</div>
            <div class="sig-title">OSCA Staff</div>
        </div>
        <div class="sig-block">
            <div class="sig-label">Checked by:</div>
            <div class="sig-line"></div>
            <div class="sig-name">________________</div>
            <div class="sig-title">OSCA Head / Supervisor</div>
        </div>
        <div class="sig-block">
            <div class="sig-label">Noted by:</div>
            <div class="sig-line"></div>
            <div class="sig-name">________________</div>
            <div class="sig-title">Municipal Official</div>
        </div>
    </div>

</div>
{{-- ===================== END OFFICIAL DOCUMENT ===================== --}}

@push('styles')
<style>
    .official-document {
        background: #fff;
        max-width: 800px;
        margin: 0 auto;
        padding: 40px 48px;
        font-family: "Times New Roman", Times, serif;
        color: #000;
        border: 1px solid #ddd;
    }

    .doc-letterhead {
        text-align: center;
        margin-bottom: 8px;
    }

    .doc-republic {
        font-size: 11pt;
        font-weight: 700;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        margin-bottom: 2px;
    }

    .doc-province {
        font-size: 11pt;
        margin-bottom: 2px;
    }

    .doc-office {
        font-size: 13pt;
        font-weight: 700;
        text-transform: uppercase;
        margin-top: 4px;
        color: #0f766e;
    }

    .doc-office-sub {
        font-size: 11pt;
        font-weight: 600;
        margin-bottom: 6px;
    }

    .doc-line {
        border-top: 2px solid #000;
        border-bottom: 1px solid #000;
        height: 4px;
        margin: 8px auto 16px;
        width: 100%;
    }

    .doc-title {
        text-align: center;
        font-size: 14pt;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        margin-bottom: 4px;
    }

    .doc-subtitle {
        text-align: center;
        font-size: 12pt;
        font-weight: 600;
        margin-bottom: 4px;
    }

    .doc-meta {
        text-align: center;
        font-size: 10pt;
        margin-bottom: 20px;
        font-style: italic;
    }

    .doc-summary {
        margin-bottom: 16px;
    }

    .doc-summary-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
    }

    .doc-summary-table td {
        padding: 4px 8px;
        border: 1px solid #000;
        text-align: center;
    }

    .doc-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5pt;
        margin-bottom: 28px;
    }

    .doc-table th,
    .doc-table td {
        border: 1px solid #000;
        padding: 6px 8px;
        vertical-align: middle;
    }

    .doc-table th {
        background: #f0f0f0;
        font-weight: 700;
        text-align: center;
        text-transform: uppercase;
        font-size: 9.5pt;
        letter-spacing: 0.3px;
    }

    .doc-table td.text-center {
        text-align: center;
    }

    .doc-certification {
        font-size: 10.5pt;
        margin-bottom: 36px;
        text-align: justify;
    }

    .doc-certification p {
        margin: 0;
    }

    .doc-signatures {
        display: flex;
        justify-content: space-between;
        margin-top: 20px;
        page-break-inside: avoid;
    }

    .sig-block {
        width: 30%;
        text-align: center;
    }

    .sig-label {
        font-size: 10pt;
        margin-bottom: 40px;
    }

    .sig-line {
        border-top: 1px solid #000;
        margin: 0 auto 4px;
        width: 90%;
    }

    .sig-name {
        font-size: 10.5pt;
        font-weight: 700;
    }

    .sig-title {
        font-size: 9.5pt;
        font-style: italic;
    }

    @media print {
        body {
            background: #fff !important;
            margin: 0;
            padding: 0;
        }

        .sidebar-panel,
        .workspace-banner,
        .d-print-none {
            display: none !important;
        }

        .main-workspace {
            margin-left: 0 !important;
        }

        .dashboard-container {
            padding: 0 !important;
        }

        .official-document {
            border: none !important;
            max-width: 100%;
            padding: 15mm 18mm;
            margin: 0;
            box-shadow: none;
        }

        .doc-office {
            color: #000 !important;
        }

        @page {
            size: A4 portrait;
            margin: 12mm;
        }
    }
</style>
<style>@include('reports.partials.print-styles')</style>
@endpush
@include('reports.partials.report-kit')
@endsection
