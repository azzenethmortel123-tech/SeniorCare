<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $release->title }} - No-Show Report</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #fff; font: 10pt "Times New Roman", Times, serif; }
        .toolbar { display: flex; justify-content: space-between; gap: 12px; max-width: 1100px; margin: 16px auto; padding: 0 12px; font: 14px Arial, sans-serif; }
        .toolbar a, .toolbar button { padding: 8px 12px; border: 1px solid #555; border-radius: 2px; color: #111; background: #fff; text-decoration: none; cursor: pointer; }
        .document { max-width: 1100px; margin: 0 auto; padding: 20px 28px; }
        .letterhead { text-align: center; line-height: 1.35; }
        .letterhead h1 { margin: 5px 0 2px; font-size: 15pt; }
        .letterhead h2 { margin: 0; font-size: 11pt; font-weight: normal; }
        .rule { margin: 10px 0 14px; border: 0; border-top: 2px solid #111; }
        .report-title { margin: 14px 0 4px; text-align: center; font-size: 13pt; }
        .report-subtitle { margin: 0 0 14px; text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        .metadata td { width: 50%; padding: 3px 8px 3px 0; vertical-align: top; }
        .grid th, .grid td { border: 1px solid #333; padding: 5px 6px; vertical-align: top; }
        .grid th { background: #f1f1f1; text-align: center; }
        .grid thead { display: table-header-group; }
        .grid tr { page-break-inside: avoid; }
        .summary { margin: 12px 0; }
        .summary td { text-align: right; }
        h3 { margin: 16px 0 6px; font-size: 11pt; }
        .right { text-align: right; white-space: nowrap; }
        .center { text-align: center; }
        .note { margin: 14px 0; font-size: 9pt; text-align: justify; }
        .signatures { margin-top: 28px; page-break-inside: avoid; }
        .signatures td { width: 50%; padding: 0 24px; text-align: center; vertical-align: bottom; }
        .signature-line { height: 38px; border-bottom: 1px solid #111; }
        .generated { margin-top: 20px; text-align: center; font-size: 8pt; }
        @page { size: A4 landscape; margin: 12mm; }
        @media print { .toolbar { display: none; } .document { max-width: none; margin: 0; padding: 0; } }
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Report actions">
        <a href="{{ $scope ? route('barangay.allowances') : route('admin.head.allowances.view', $release->id) }}">Back</a>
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

        <h2 class="report-title">{{ $quarterTitle ?? (($scope ? 'BARANGAY' : 'MUNICIPAL') . ' NO-SHOW REPORT') }}</h2>
        <p class="report-subtitle">@if($quarterTitle){{ $scope ? 'BARANGAY' : 'MUNICIPAL' }} NO-SHOW REPORT · @endif{{ $scope ? 'Barangay ' . $scope : 'Consolidated by barangay' }}</p>

        <table class="metadata">
            <tbody>
                <tr>
                    <td><strong>Release / Program:</strong> {{ $release->title }}</td>
                    <td><strong>Payout date:</strong> {{ $release->date_released ? \Carbon\Carbon::parse($release->date_released)->format('F d, Y') : '—' }}</td>
                </tr>
                <tr>
                    <td><strong>Release status:</strong> {{ $release->archived ? 'Closed' : 'Open (no-shows are set when the release is closed)' }}</td>
                    <td><strong>Funding agency:</strong> {{ $release->funding_agency ?: 'Not recorded' }}</td>
                </tr>
            </tbody>
        </table>

        <table class="grid summary">
            <thead><tr><th>No-show seniors</th><th>Unclaimed amount</th><th>Settled at a follow-up</th><th>Settled amount</th><th>Still not claimed</th></tr></thead>
            <tbody>
                <tr>
                    <td>{{ number_format($totals['count']) }}</td>
                    <td>₱{{ number_format($totals['amount'], 2) }}</td>
                    <td>{{ number_format($totals['settled']) }}</td>
                    <td>₱{{ number_format($totals['settled_amount'], 2) }}</td>
                    <td>{{ number_format($totals['count'] - $totals['settled']) }}</td>
                </tr>
            </tbody>
        </table>

        @if(!$scope && $groups->count() > 1)
            <table class="grid summary">
                <thead><tr><th>Barangay</th><th>No-show seniors</th><th>Unclaimed amount</th><th>Settled at a follow-up</th></tr></thead>
                <tbody>
                    @foreach($groups as $barangay => $rows)
                        <tr>
                            <td style="text-align:left">{{ $barangay }}</td>
                            <td>{{ $rows->count() }}</td>
                            <td>₱{{ number_format((float) $rows->sum('amount'), 2) }}</td>
                            <td>{{ $rows->filter(fn ($row) => $followUps->has($row->id))->count() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif

        @forelse($groups as $barangay => $rows)
            <h3>Barangay {{ $barangay }} ({{ $rows->count() }})</h3>
            <table class="grid">
                <thead><tr><th>No.</th><th>OSCA ID</th><th>Full Name</th><th>Birthday</th><th>Amount</th><th>Follow-up</th><th>Remarks</th></tr></thead>
                <tbody>
                    @foreach($rows->values() as $index => $row)
                        @php($follow = $followUps->get($row->id))
                        <tr>
                            <td class="center">{{ $index + 1 }}</td>
                            <td>{{ $row->osca_id_no ?: '—' }}</td>
                            <td>{{ mb_strtoupper(trim($row->last_name . ', ' . $row->first_name . ' ' . $row->middle_name)) }}</td>
                            <td class="center" style="white-space:nowrap">{{ $row->birthdate ? \Carbon\Carbon::parse($row->birthdate)->format('j-M-y') : '—' }}</td>
                            <td class="right">₱{{ number_format((float) $row->amount, 2) }}</td>
                            <td>
                                @if($follow)
                                    Settled {{ \Carbon\Carbon::parse($follow->claimed_at)->format('M d, Y') }}
                                    {{ $follow->representative_name ? '(representative: ' . $follow->representative_name . (!empty($follow->representative_relation) ? ', ' . $follow->representative_relation : '') . ')' : '(in person)' }}
                                @else
                                    Not yet claimed
                                @endif
                            </td>
                            <td>{{ $row->remarks ?: '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p class="center"><strong>No seniors are recorded as No Show for this release{{ $scope ? ' in this barangay' : '' }}.</strong></p>
        @endforelse

        <p class="note">The No Show status is kept as the official record of the original payout. A settlement at a later follow-up collection is listed beside it and does not change the original record.</p>

        <table class="signatures">
            <tbody>
                <tr>
                    <td><div class="signature-line"></div><div>Prepared by</div></td>
                    <td><div class="signature-line"></div><div>{{ $scope ? 'Barangay President / Punong Barangay' : 'OSCA Head' }}</div></td>
                </tr>
            </tbody>
        </table>
        <p class="generated">Generated {{ now()->format('F d, Y g:i A') }}</p>
    </main>
</body>
</html>
