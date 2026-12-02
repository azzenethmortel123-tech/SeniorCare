<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>List of Registered Senior Citizens - OSCA Masterlist</title>
    <style>
        @page { size: legal landscape; margin: 12mm; }

        body {
            font-family: 'Segoe UI', Calibri, Arial, sans-serif;
            font-size: 11px;
            color: #111;
            margin: 0;
        }

        .header-block { text-align: center; margin-bottom: 6px; }
        .header-block h4, .header-block h5, .header-block h3 { margin: 0; }
        .header-block h4 { font-size: 14px; font-weight: 700; }
        .header-block h5 { font-size: 13px; font-weight: 600; }
        .header-block h3 {
            font-size: 15px;
            font-weight: 800;
            margin-top: 14px;
            text-transform: uppercase;
        }
        .header-block .as-of { font-size: 12px; margin-top: 2px; }

        .legend-row {
            display: flex;
            justify-content: flex-end;
            gap: 18px;
            font-size: 10px;
            margin: 10px 0 6px;
        }
        .legend-row span { display: inline-flex; align-items: center; gap: 5px; }
        .dot {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 50%;
        }

        table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        th, td { border: 1px solid #999; padding: 4px 6px; text-align: center; }
        thead th {
            background: #d9ead3;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
        }
        td.text-left, th.text-left { text-align: left; }
        tbody td { font-size: 10.5px; }
        tbody tr:nth-child(even) { background: #fafafa; }

        .footer-note {
            margin-top: 26px;
            display: flex;
            justify-content: space-between;
            font-size: 11px;
        }
        .footer-note div { text-align: center; width: 260px; }
        .footer-note .line { border-top: 1px solid #333; margin-top: 34px; padding-top: 4px; }

        .no-print { text-align: right; margin-bottom: 10px; }
        .btn { padding: 8px 16px; border: 1px solid #4d7c0f; color: #4d7c0f; background: #fff; border-radius: 6px; cursor: pointer; font-weight: 600; text-decoration: none; }

        @media print {
            .no-print { display: none !important; }
        }
        @include('reports.partials.print-styles', ['printPageSize' => 'legal landscape'])
    </style>
</head>
<body>

    <div class="no-print">
        <a href="javascript:window.print()" class="btn"><i>🖶</i> Print</a>
    </div>

    <div class="header-block">
        <h4>Republic of the Philippines</h4>
        <h5>Province of Oriental Mindoro</h5>
        <h5>Municipality of Bansud</h5>
        <h5>Office of Senior Citizens Affairs (OSCA)</h5>
        <h3>List of Registered Senior Citizens</h3>
        <div class="as-of">Barangay: {{ $barangayName }} &nbsp; | &nbsp; Data as of {{ now()->format('F d, Y') }}</div>
    </div>

    <div class="legend-row">
        <span><span class="dot" style="background:#ef4444;"></span>Deceased</span>
        <span><span class="dot" style="background:#f4d03f;"></span>SSS/GSIS/PVAO</span>
        <span><span class="dot" style="background:#fff;border:1px solid #64748b;"></span>Not Validated</span>
        <span><span class="dot" style="background:#225026;"></span>Social Pensioner</span>
    </div>

    <table>
        <thead>
            <tr>
                <th rowspan="2">No.</th>
                <th rowspan="2">OSCA ID #</th>
                <th rowspan="2" class="text-left">Surname</th>
                <th rowspan="2" class="text-left">First Name</th>
                <th rowspan="2" class="text-left">Middle Name</th>
                <th colspan="3">Birthdate</th>
                <th rowspan="2">Age</th>
                <th rowspan="2">Sex</th>
                <th rowspan="2">Barangay</th>
                <th rowspan="2">IP (Yes/No/NC)</th>
                <th rowspan="2">Social Pensioner</th>
                <th rowspan="2">SSS, GSIS, PVAO</th>
                <th rowspan="2" class="text-left">Remarks</th>
                <th rowspan="2">Status</th>
            </tr>
            <tr>
                <th>Month</th>
                <th>Date</th>
                <th>Year</th>
            </tr>
        </thead>
        <tbody>
            @forelse($seniors as $i => $senior)
                @php $bd = $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate) : null; @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $senior->osca_id_no ?? '' }}</td>
                    <td class="text-left">{{ $senior->last_name }}</td>
                    <td class="text-left">{{ $senior->first_name }}</td>
                    <td class="text-left">{{ $senior->middle_name }}</td>
                    <td>{{ $bd?->format('F') }}</td>
                    <td>{{ $bd?->format('j') }}</td>
                    <td>{{ $bd?->format('Y') }}</td>
                    <td>{{ $senior->age }}</td>
                    <td>{{ $senior->gender === 'Babae' ? 'F' : ($senior->gender === 'Lalaki' ? 'M' : $senior->gender) }}</td>
                    <td>{{ $senior->barangay->name ?? '' }}</td>
                    <td>{{ $senior->ip_status ?? 'No' }}</td>
                    <td>{{ ($senior->social_pensioner ?? 'No') === 'Yes' ? '/' : '' }}</td>
                    <td>{{ ($senior->sss_gsis_pvao ?? 'No') === 'Yes' ? '/' : '' }}</td>
                    <td class="text-left">
                        {{ $senior->remarks }}
                        @if($senior->is_deceased) Deceased @endif
                    </td>
                    <td>
                        {{ strtoupper($senior->status ?? 'Pending') }}
                        @if(!$senior->active) / INACTIVE @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="16">No records found.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer-note">
        <div>
            <div class="line">Prepared by</div>
        </div>
        <div>
            <div class="line">OSCA Head / Municipal Mayor</div>
        </div>
    </div>

@include('reports.partials.report-kit')
</body>
</html>
