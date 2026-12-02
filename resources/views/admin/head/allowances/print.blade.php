<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Allowance Release Print - OSCA</title>
    <style>
        body { font-family: 'Segoe UI', sans-serif; font-size: 14px; color: #333; }
        h3 { text-align: center; margin-bottom: 10px; }
        h5 { text-align: center; margin-top: 0; margin-bottom: 20px; font-weight: normal; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #999; padding: 8px; text-align: left; }
        th { background: #225026; color: #fff; text-transform: uppercase; font-size: 12px; }
        .status-claimed { color: green; font-weight: bold; }
        .status-pending { color: orange; font-weight: bold; }
        .footer { margin-top: 40px; font-size: 12px; text-align: center; }
        @include('reports.partials.print-styles')
    </style>
</head>
<body>

    <h5>Republic of the Philippines</h5>
    <h5>Province of Oriental Mindoro</h5>
    <h3>Office of Senior Citizens Affairs</h3>
    <h5>Municipality of Bansud</h5>
    <h4 style="text-align:center;">Allowance Release List</h4>

    <p><strong>Barangay:</strong> {{ $allowance->barangay }}</p>
    <p><strong>Date Released:</strong> {{ $allowance->date_released ?? 'N/A' }}</p>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Beneficiary</th>
                <th>Status</th>
                <th>Remarks</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>#{{ $allowance->id }}</td>
                <td>{{ $allowance->last_name }}, {{ $allowance->first_name }}</td>
                <td>
                    @if($allowance->status == 'Claimed')
                        <span class="status-claimed">Claimed</span>
                    @else
                        <span class="status-pending">Not Yet Claimed</span>
                    @endif
                </td>
                <td>{{ $allowance->remarks ?? '---' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        <p>Generated on {{ now() }}</p>
        <p>Prepared by: _____________________________</p>
        <p>Signature: _______________________________</p>
    </div>

@include('reports.partials.report-kit')
</body>
</html>
