@extends('layouts.staff')

@section('title', 'Social Pension No-Show List')
@section('page_title', 'Social Pension No-Show List')

@section('content')
<div class="d-print-none mb-3 d-flex justify-content-between align-items-center gap-2">
    <a href="{{ route('staff.reports') }}" class="btn btn-sm btn-outline-secondary">Back to Reports</a>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-teal btn-sm">Print / Save as PDF</button>
    </div>
</div>

<article class="official-document">
    <header class="letterhead">
        <div>REPUBLIC OF THE PHILIPPINES</div>
        <div>Province of Oriental Mindoro</div>
        <div>Municipality of Bansud</div>
        <h1>OFFICE OF THE SENIOR CITIZENS AFFAIRS</h1>
        <div class="office-acronym">OSCA</div>
    </header>

    <h2>LIST OF SOCIAL PENSION BENEFICIARIES WHO DID NOT CLAIM</h2>
    <p class="document-meta">Status: NO SHOW <span>·</span> Prepared on {{ now()->format('F d, Y') }}</p>

    <p class="summary">
        This report contains <strong>{{ $summary['count'] }}</strong> unclaimed pension record(s),
        with a total allocation of <strong>₱{{ number_format($summary['amount'], 2) }}</strong>.
    </p>

    <table class="report-table">
        <thead>
            <tr>
                <th>No.</th>
                <th>OSCA ID</th>
                <th>Beneficiary Name</th>
                <th>Barangay</th>
                <th>Social Pension Release</th>
                <th>Date of Release</th>
                <th>Amount</th>
                <th>Funding Agency</th>
            </tr>
        </thead>
        <tbody>
            @forelse($allowances as $index => $allowance)
                <tr>
                    <td class="center">{{ $index + 1 }}</td>
                    <td>{{ $allowance->osca_id_no ?: '—' }}</td>
                    <td>{{ $allowance->last_name }}, {{ $allowance->first_name }} {{ $allowance->middle_name }}</td>
                    <td>{{ $allowance->barangay ?: '—' }}</td>
                    <td>{{ $allowance->release_title }}</td>
                    <td class="center">{{ $allowance->date_released ? \Carbon\Carbon::parse($allowance->date_released)->format('M d, Y') : '—' }}</td>
                    <td class="amount">₱{{ number_format((float) $allowance->amount, 2) }}</td>
                    <td>{{ $allowance->funding_agency ?: '—' }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="empty-row">No social pension no-show records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <p class="certification">
        Certified as a true and correct list of social pension beneficiaries who did not claim their scheduled pension release.
        This document is prepared for submission to the concerned funding agency.
    </p>

    <table class="signature-table">
        <tbody>
            <tr>
                <td>
                    <div>Prepared by:</div>
                    <div class="signature-line"></div>
                    <strong>{{ session('admin') ?? ' ' }}</strong>
                    <div>OSCA Staff</div>
                </td>
                <td>
                    <div>Verified / Endorsed by:</div>
                    <div class="signature-line"></div>
                    <strong>&nbsp;</strong>
                    <div>OSCA Head / Authorized Official</div>
                </td>
                <td>
                    <div>Received by the Funding Agency:</div>
                    <div class="signature-line"></div>
                    <strong>&nbsp;</strong>
                    <div>Name, Signature and Date</div>
                </td>
            </tr>
        </tbody>
    </table>
</article>

@push('styles')
<style>
    .official-document {
        max-width: 1100px;
        margin: 0 auto;
        padding: 32px 40px;
        background: #fff;
        color: #111;
        font-family: "Times New Roman", Times, serif;
        font-size: 11pt;
    }

    .letterhead {
        text-align: center;
        line-height: 1.35;
        padding-bottom: 12px;
        border-bottom: 2px solid #111;
    }

    .letterhead h1 {
        margin: 5px 0 0;
        font-size: 14pt;
        font-weight: 700;
    }

    .office-acronym { font-weight: 700; }

    .official-document h2 {
        margin: 20px 0 4px;
        text-align: center;
        font-size: 13pt;
        font-weight: 700;
    }

    .document-meta {
        margin: 0 0 16px;
        text-align: center;
        font-size: 10pt;
    }

    .document-meta span { padding: 0 5px; }
    .summary { margin: 0 0 12px; }

    .report-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 9.5pt;
    }

    .report-table th,
    .report-table td {
        border: 1px solid #333;
        padding: 6px;
        vertical-align: top;
    }

    .report-table th {
        text-align: center;
        font-weight: 700;
    }

    .center { text-align: center; }
    .amount { text-align: right; white-space: nowrap; }
    .empty-row { padding: 18px !important; text-align: center; }

    .certification {
        margin: 24px 0 30px;
        text-align: justify;
    }

    .signature-table {
        width: 100%;
        border-collapse: collapse;
        page-break-inside: avoid;
        font-size: 10pt;
        text-align: center;
    }

    .signature-table td {
        width: 33.33%;
        padding: 0 12px;
        vertical-align: bottom;
    }

    .signature-line {
        height: 36px;
        margin-top: 6px;
        border-bottom: 1px solid #111;
    }

    @media print {
        .official-document {
            max-width: none;
            padding: 0;
        }

        @page {
            size: A4 landscape;
            margin: 12mm;
        }
    }
</style>
@endpush
@include('reports.partials.report-kit')
@endsection
