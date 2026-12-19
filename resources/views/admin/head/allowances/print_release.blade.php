<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $release->title }} - OSCA Release Report</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #fff; font: 10pt "Times New Roman", Times, serif; }
        .toolbar { display: flex; justify-content: space-between; gap: 12px; max-width: 1100px; margin: 16px auto; font: 14px Arial, sans-serif; }
        .toolbar a, .toolbar button { padding: 8px 12px; border: 1px solid #555; border-radius: 2px; color: #111; background: #fff; text-decoration: none; cursor: pointer; }
        .document { max-width: 1100px; margin: 0 auto; padding: 20px 28px; }
        .letterhead { text-align: center; line-height: 1.35; }
        .letterhead h1 { margin: 5px 0 2px; font-size: 15pt; }
        .letterhead h2 { margin: 0; font-size: 11pt; font-weight: normal; }
        .rule { margin: 10px 0 14px; border: 0; border-top: 2px solid #111; }
        .report-title { margin: 14px 0 4px; text-align: center; font-size: 13pt; }
        .report-subtitle { margin: 0 0 14px; text-align: center; }
        .metadata, .summary, .beneficiary-table, .signatures { width: 100%; border-collapse: collapse; }
        .metadata { margin: 12px 0; }
        .metadata td { width: 50%; padding: 3px 8px 3px 0; vertical-align: top; }
        .summary { margin: 12px 0; }
        .summary th, .summary td, .beneficiary-table th, .beneficiary-table td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        .summary th { text-align: left; background: #f1f1f1; }
        .summary td { text-align: right; }
        .beneficiary-table { margin-top: 12px; font-size: 9pt; }
        .beneficiary-table thead { display: table-header-group; }
        .beneficiary-table th { text-align: center; background: #f1f1f1; }
        .beneficiary-table tr { page-break-inside: avoid; }
        .center { text-align: center; }
        .right { text-align: right; white-space: nowrap; }
        .certification { margin: 18px 0; text-align: justify; }
        .signatures { margin-top: 28px; page-break-inside: avoid; }
        .signatures td { width: 33.33%; padding: 0 14px; text-align: center; vertical-align: bottom; }
        .signature-line { height: 38px; border-bottom: 1px solid #111; }
        .signature-label { padding-top: 5px; }
        .generated { margin-top: 20px; text-align: center; font-size: 8pt; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print {
            .toolbar { display: none; }
            .document { max-width: none; margin: 0; padding: 0; }
        }
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Report actions">
        <a href="{{ route('admin.head.archived') }}">Back to Archived Records</a>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </nav>

    <main class="document">
        <header class="letterhead">
            <div>REPUBLIC OF THE PHILIPPINES</div>
            <div>Province of Oriental Mindoro</div>
            <div>Municipality of Bansud</div>
            <h1>OFFICE OF THE SENIOR CITIZENS AFFAIRS</h1>
            <h2>OSCA</h2>
        </header>
        <hr class="rule">

        <h2 class="report-title">ALLOWANCE RELEASE AND BENEFICIARY RECONCILIATION REPORT</h2>
        <p class="report-subtitle">
            {{ in_array($release->release_type ?? '', ['pension', 'incentive'], true) ? strtoupper(\App\Services\IncentivePayouts::typeLabel($release->release_type)) : ucfirst($release->release_type ?? 'Allowance') }}
            · {{ $release->archived ? 'ARCHIVED RELEASE' : 'RELEASE RECORD' }}
        </p>

        <table class="metadata">
            <tbody>
                <tr>
                    <td><strong>Release / Program:</strong> {{ $release->title }}</td>
                    <td><strong>Release date:</strong> {{ $release->date_released ? \Carbon\Carbon::parse($release->date_released)->format('F d, Y') : '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Funding agency:</strong> {{ $release->funding_agency ?: 'Not recorded' }}</td>
                    <td><strong>Funding source:</strong> {{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}</td>
                </tr>
                <tr>
                    <td><strong>Coverage:</strong> {{ $release->barangay_name ?? 'All Barangays' }}</td>
                    <td><strong>Approval status:</strong> {{ ucfirst(str_replace('_', ' ', $release->approval_status ?? 'legacy')) }}</td>
                </tr>
                @if(($release->release_type ?? '') === 'pension')
                    <tr>
                        <td><strong>Monthly pension:</strong> ₱{{ number_format((float) ($release->social_pension_monthly_amount ?? 0), 2) }}</td>
                        <td><strong>Coverage months:</strong> {{ $release->social_pension_coverage_months ?? 'Not recorded' }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        @if($release->remarks)
            <p><strong>Remarks:</strong> {{ $release->remarks }}</p>
        @endif

        <table class="summary">
            <thead>
                <tr>
                    <th>Beneficiaries</th>
                    <th>Claimed</th>
                    <th>No Show</th>
                    <th>Not Yet Claimed</th>
                    <th>Total Allocated</th>
                    <th>Amount Claimed</th>
                    <th>Unclaimed Allocation</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $claimSummary['total'] }}</td>
                    <td>{{ $claimSummary['claimed'] }}</td>
                    <td>{{ $claimSummary['no_show'] }}</td>
                    <td>{{ $claimSummary['unclaimed'] }}</td>
                    <td>₱{{ number_format($claimSummary['allocated_amount'], 2) }}</td>
                    <td>₱{{ number_format($claimSummary['claimed_amount'], 2) }}</td>
                    <td>₱{{ number_format(max(0, $claimSummary['allocated_amount'] - $claimSummary['claimed_amount']), 2) }}</td>
                </tr>
            </tbody>
        </table>

        <table class="beneficiary-table">
            <thead>
                <tr>
                    <th>No.</th>
                    <th>OSCA ID</th>
                    <th>Beneficiary Name</th>
                    <th>Barangay</th>
                    <th>Amount</th>
                    <th>Claim Status</th>
                    <th>Date Claimed</th>
                    <th>Representative</th>
                </tr>
            </thead>
            <tbody>
                @forelse($beneficiaries as $index => $beneficiary)
                    <tr>
                        <td class="center">{{ $index + 1 }}</td>
                        <td>{{ $beneficiary->osca_id_no ?: '—' }}</td>
                        <td>{{ $beneficiary->last_name }}, {{ $beneficiary->first_name }} {{ $beneficiary->middle_name }}</td>
                        <td>{{ $beneficiary->beneficiary_barangay ?? '—' }}</td>
                        <td class="right">₱{{ number_format((float) $beneficiary->amount, 2) }}</td>
                        <td>{{ $beneficiary->status ?: 'Not recorded' }}</td>
                        <td class="center">{{ $beneficiary->claimed_at ? \Carbon\Carbon::parse($beneficiary->claimed_at)->format('M d, Y') : '—' }}</td>
                        <td>{{ $beneficiary->representative_name ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="center">No beneficiaries recorded for this release.</td></tr>
                @endforelse
            </tbody>
        </table>

        <p class="certification">
            I hereby certify that the foregoing entries are based on the OSCA allowance release records and that the claim status and amounts shown above are true and correct to the best of our knowledge. This report is submitted for official reconciliation and records purposes.
        </p>

        <table class="signatures">
            <tbody>
                <tr>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label"><strong>Prepared by</strong><br>OSCA Staff</div>
                    </td>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label"><strong>Certified correct by</strong><br>OSCA Head</div>
                    </td>
                    <td>
                        <div class="signature-line"></div>
                        <div class="signature-label"><strong>Received by</strong><br>Funding Agency / Authorized Representative</div>
                    </td>
                </tr>
            </tbody>
        </table>
        <p class="generated">Generated {{ now()->format('F d, Y h:i A') }}</p>
    </main>
@include('reports.partials.report-kit')
</body>
</html>
