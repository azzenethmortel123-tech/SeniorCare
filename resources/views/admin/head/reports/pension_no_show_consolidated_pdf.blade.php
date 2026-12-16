<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Consolidated Pension No-Show Outcome Report</title>
    <style>
        @page { size: A4 landscape; margin: 28px; }
        body { color: #17212b; font: 11px Arial, sans-serif; }
        h1 { font-size: 18px; margin: 0 0 4px; }
        h2 { border-bottom: 1px solid #777; font-size: 13px; margin: 20px 0 6px; padding-bottom: 4px; }
        p { margin: 4px 0; }
        table { border-collapse: collapse; margin-top: 6px; width: 100%; }
        th, td { border: 1px solid #777; padding: 6px; text-align: left; }
        th { background: #eee; }
        .muted { color: #555; }
    </style>
</head>
<body>
    <h1>OSCA Bansud</h1>
    <p><strong>Consolidated Social Pension No-Show Outcome Report</strong></p>
    <p>Release: {{ $snapshot['release_title'] }} · Original release date: {{ \Carbon\Carbon::parse($snapshot['release_date'])->format('M d, Y') }}</p>
    <p>Follow-up collection: {{ \Carbon\Carbon::parse($snapshot['scheduled_date'])->format('M d, Y') }} · Venue: {{ $snapshot['venue'] }}</p>
    <p class="muted">This report consolidates Barangay-reported outcomes. “Claimed during follow-up” records a late settlement against the original entitlement; it does not create a separate payment.</p>

    @foreach($snapshot['barangays'] as $barangay)
        <h2>{{ $barangay['name'] }}</h2>
        <p class="muted">Barangay report submitted: {{ \Carbon\Carbon::parse($barangay['submitted_at'])->format('M d, Y g:i A') }}</p>
        <table>
            <thead>
                <tr><th>OSCA ID</th><th>Beneficiary</th><th>Reported outcome</th><th>Original entitlement</th><th>Representative</th></tr>
            </thead>
            <tbody>
                @foreach($barangay['items'] as $item)
                    <tr>
                        <td>{{ $item['osca_id_no'] ?: '—' }}</td>
                        <td>{{ $item['senior_name'] }}</td>
                        <td>{{ $item['outcome'] === 'claimed' ? 'Claimed during follow-up' : 'Still not claimed' }}</td>
                        <td>₱{{ number_format($item['amount'], 2) }}</td>
                        <td>{{ $item['representative_name'] ?: '—' }}{{ !empty($item['representative_relation']) ? ' (' . $item['representative_relation'] . ')' : '' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endforeach
</body>
</html>
