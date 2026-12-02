<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pension Payroll | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="/assets/img/osca-logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        @page { size: A4 portrait; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #e9eee9; color: #0f172a; font-family: Arial, Helvetica, sans-serif; font-size: 12px; }
        .bar { position: sticky; top: 0; display: flex; flex-wrap: wrap; gap: 8px; align-items: center; padding: 10px 16px; border-bottom: 3px solid #c9a227; background: #17381a; color: #fff; }
        .bar a, .bar button { display: inline-flex; gap: 5px; align-items: center; height: 32px; padding: 0 12px; border: 1px solid rgba(255,255,255,.35); border-radius: 4px; background: transparent; color: #fff; font-size: .84rem; text-decoration: none; cursor: pointer; }
        .bar button { border-color: #c9a227; background: #c9a227; color: #1d1600; font-weight: 700; }
        .sheet { width: min(210mm, 100%); margin: 16px auto; padding: 14mm; background: #fff; box-shadow: 0 2px 10px rgba(15,23,42,.15); }
        h1 { margin: 0; font-size: 16px; text-align: center; }
        .sub { margin: 2px 0 12px; color: #334155; text-align: center; }
        .meta { display: grid; grid-template-columns: repeat(2, 1fr); gap: 4px 16px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 5px 6px; border: 1px solid #94a3b8; text-align: left; vertical-align: top; }
        th { background: #eef4ef; font-size: 11px; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        td.sign { width: 22%; }
        tfoot td { font-weight: 700; }
        .signs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-top: 28px; text-align: center; }
        .signs div { padding-top: 26px; border-top: 1px solid #0f172a; }
        @media (max-width: 640px) { .sheet { padding: 6mm; overflow-x: auto; } .meta { grid-template-columns: 1fr; } }
        @media print { body { background: #fff; } .bar { display: none; } .sheet { width: auto; margin: 0; padding: 0; box-shadow: none; } tr { page-break-inside: avoid; } }
    </style>
</head>
<body>
<div class="bar">
    <a href="{{ route('admin.treasurer.index') }}"><i class="bi bi-arrow-left"></i> Back</a>
    <span style="flex:1"></span>
    <button type="button" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
</div>
<div class="sheet">
    <h1>PENSION PAYROLL</h1>
    <p class="sub">Municipality of Bansud, Oriental Mindoro · Treasurer's Office</p>
    <div class="meta">
        <div><strong>Release:</strong> {{ $release->title }}</div>
        <div><strong>Payout date:</strong> {{ $release->date_released ? \Carbon\Carbon::parse($release->date_released)->format('F d, Y') : '—' }}</div>
        <div><strong>Funding:</strong> {{ config('portal_content.allowance_funding_levels.' . ($release->funding_level ?? ''), 'Not recorded') }}{{ $release->funding_agency ? ' · ' . $release->funding_agency : '' }}</div>
        <div><strong>Beneficiaries:</strong> {{ $rows->count() }}</div>
    </div>
    <table>
        <thead><tr><th>#</th><th>Name</th><th>OSCA ID</th><th>Barangay</th><th class="num">Amount</th><th>Signature / Thumbmark</th></tr></thead>
        <tbody>
            @forelse($rows as $index => $row)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $row->last_name }}, {{ $row->first_name }} {{ $row->middle_name }}</td>
                    <td>{{ $row->osca_id_no ?: '—' }}</td>
                    <td>{{ $row->barangay_name ?: '—' }}</td>
                    <td class="num">₱{{ number_format((float) $row->amount, 2) }}</td>
                    <td class="sign">@if($row->status === 'Claimed')<small>Claimed</small>@endif</td>
                </tr>
            @empty
                <tr><td colspan="6">No beneficiaries on this release.</td></tr>
            @endforelse
        </tbody>
        <tfoot><tr><td colspan="4">Total</td><td class="num">₱{{ number_format((float) $rows->sum('amount'), 2) }}</td><td></td></tr></tfoot>
    </table>
    <div class="signs">
        <div>Prepared by<br><small>Treasurer's Office</small></div>
        <div>Checked by<br><small>MSWDO</small></div>
        <div>Approved by<br><small>OSCA Head</small></div>
    </div>
</div>
@include('reports.partials.report-kit')
</body>
</html>
