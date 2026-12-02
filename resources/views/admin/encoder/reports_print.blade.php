@php
    $titles = [
        'registration' => 'Registration Report',
        'senior-list' => 'Senior Citizens Masterlist Report',
        'daily-registration' => 'Daily Registration Report',
    ];
    $title = is_string($reportType) && isset($titles[$reportType])
        ? $titles[$reportType]
        : 'Official Report';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    @php($printPageSize = 'A4 landscape')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - OSCA SeniorCare</title>
    <style>
        @page { size: A4 landscape; margin: 14mm 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #fff; font-family: Arial, Helvetica, sans-serif; font-size: 10pt; }
        .document { max-width: 1120px; margin: 0 auto; }
        .letterhead { text-align: center; border-bottom: 2px solid #111; padding-bottom: 10px; }
        .letterhead p { margin: 0 0 2px; }
        .republic { font-size: 10pt; font-weight: 700; text-transform: uppercase; }
        .province, .municipality { font-size: 9.5pt; }
        .office { margin-top: 5px !important; font-size: 13pt; font-weight: 700; text-transform: uppercase; }
        .report-heading { text-align: center; margin: 15px 0 10px; }
        .report-heading h1 { margin: 0 0 4px; font-size: 15pt; text-transform: uppercase; letter-spacing: .3px; }
        .report-heading p { margin: 0; font-size: 9pt; }
        .meta { display: flex; justify-content: space-between; gap: 16px; border-top: 1px solid #777; border-bottom: 1px solid #777; padding: 6px 0; margin-bottom: 14px; font-size: 8.5pt; }
        .summary { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin: 0 0 16px; }
        .summary-box { border: 1px solid #777; padding: 8px 10px; }
        .summary-box h2 { margin: 0 0 7px; font-size: 9pt; text-transform: uppercase; }
        .summary-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
        .summary-table th, .summary-table td { border-bottom: 1px solid #bbb; padding: 4px 5px; text-align: left; }
        .summary-table th:last-child, .summary-table td:last-child { text-align: right; }
        .report-table { width: 100%; border-collapse: collapse; page-break-inside: auto; }
        .report-table thead { display: table-header-group; }
        .report-table tr { page-break-inside: avoid; page-break-after: auto; }
        .report-table th { background: #e8e8e8; border: 1px solid #222; padding: 6px 5px; font-size: 8pt; text-transform: uppercase; text-align: center; }
        .report-table td { border: 1px solid #555; padding: 5px; vertical-align: middle; }
        .report-table td.center { text-align: center; }
        .report-table td.name { font-weight: 700; }
        .empty { text-align: center; padding: 18px !important; color: #555; }
        .signature-row { display: flex; justify-content: space-between; gap: 80px; margin-top: 48px; page-break-inside: avoid; }
        .signature { width: 34%; text-align: center; }
        .signature .line { border-top: 1px solid #111; padding-top: 5px; font-weight: 700; }
        .signature .role { font-size: 8.5pt; margin-top: 2px; }
        .footer-note { margin-top: 24px; text-align: center; color: #555; font-size: 8pt; font-style: italic; }
        .no-print { margin-bottom: 14px; text-align: right; }
        .no-print button { border: 1px solid #555; background: #fff; padding: 7px 12px; cursor: pointer; }
        @media print { .no-print { display: none; } }
        @include('reports.partials.print-styles')
    </style>
</head>
<body>
    <div class="document">
        <div class="no-print"><button onclick="window.print()">Print this report</button></div>

        <header class="letterhead">
            <p class="republic">Republic of the Philippines</p>
            <p class="province">Province of Oriental Mindoro</p>
            <p class="office">Office of Senior Citizens Affairs (OSCA)</p>
            <p class="municipality">Municipality of Bansud, Oriental Mindoro</p>
        </header>

        <section class="report-heading">
            <h1>{{ $title }}</h1>
            @if($reportType === 'daily-registration')
                <p>Reporting date: {{ \Carbon\Carbon::parse($today)->format('F d, Y') }}</p>
            @else
                <p>Current active senior citizen records</p>
            @endif
            <p>Status: {{ $selectedStatus }}</p>
        </section>

        <div class="meta">
            <span><strong>Date generated:</strong> {{ now()->format('F d, Y g:i A') }}</span>
            <span><strong>Total records:</strong> {{ $seniors->count() }}</span>
            <span><strong>Status:</strong> {{ $selectedStatus }}</span>
            <span><strong>Prepared by:</strong> OSCA Encoder / Staff</span>
        </div>
        @if($fromDate || $toDate || $barangayId)
            <p class="report-heading">
                @if($fromDate || $toDate)
                    Registration dates: {{ $fromDate ? \Carbon\Carbon::parse($fromDate)->format('F d, Y') : 'Any start date' }}
                    to {{ $toDate ? \Carbon\Carbon::parse($toDate)->format('F d, Y') : 'Current date' }}.
                @endif
                @if($barangayId)
                    Barangay record ID: {{ $barangayId }}.
                @endif
            </p>
        @endif

        @if($reportType === 'senior-list')
            <div class="summary">
                <div class="summary-box">
                    <h2>Most Common Current Illnesses</h2>
                    <table class="summary-table">
                        <thead><tr><th>Illness</th><th>Active seniors</th></tr></thead>
                        <tbody>
                            @forelse($topIllnesses as $illness)
                                <tr><td>{{ $illness->illness_name }}</td><td>{{ $illness->total }}</td></tr>
                            @empty
                                <tr><td colspan="2">No illness records available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="summary-box">
                    <h2>Quarterly Health Update Trend</h2>
                    <table class="summary-table">
                        <thead><tr><th>Quarter</th><th>Recorded illnesses</th></tr></thead>
                        <tbody>
                            @forelse($illnessTrend as $trend)
                                <tr><td>Q{{ $trend->quarter }} {{ $trend->year }}</td><td>{{ $trend->total }}</td></tr>
                            @empty
                                <tr><td colspan="2">No quarterly health updates available.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <table class="report-table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>OSCA ID</th>
                    <th>Full Name</th>
                    <th>Age</th>
                    <th>Gender</th>
                    <th>Barangay</th>
                    <th>Civil Status</th>
                    <th>Status</th>
                    <th>Date Registered</th>
                </tr>
            </thead>
            <tbody>
                @forelse($seniors as $index => $senior)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td class="center">{{ $senior->osca_id_no ?? 'N/A' }}</td>
                        <td class="name">{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
                        <td class="center">{{ $senior->age ?? 'N/A' }}</td>
                        <td class="center">{{ $senior->gender ?? 'N/A' }}</td>
                        <td>{{ $senior->barangay->name ?? 'N/A' }}</td>
                        <td>{{ $senior->civil_status ?? 'N/A' }}</td>
                        <td class="center">{{ $senior->status ?? 'N/A' }}</td>
                        <td class="center">{{ $senior->created_at ? \Carbon\Carbon::parse($senior->created_at)->format('M d, Y') : 'N/A' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="empty">No active senior records found.</td></tr>
                @endforelse
            </tbody>
        </table>

        <div class="signature-row">
            <div class="signature"><div class="line">Prepared By</div><div class="role">OSCA Encoder / Staff</div></div>
            <div class="signature"><div class="line">Certified True and Correct By</div><div class="role">OSCA Head / Municipal OSCA Officer</div></div>
        </div>
        <div class="footer-note">Generated via OSCA SeniorCare System</div>
    </div>
@include('reports.partials.report-kit')
</body>
</html>
