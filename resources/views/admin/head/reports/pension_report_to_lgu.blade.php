<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report to LGU - {{ $batch->release_title ?: $batch->file_name }}</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <style>
        @page { size: A4 portrait; margin: 16mm 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eef2ee; color: #17212b; font: 12px/1.45 Arial, Helvetica, sans-serif; }
        .sheet { max-width: 210mm; margin: 18px auto; padding: 18mm 14mm; background: #fff; box-shadow: 0 6px 24px rgba(0, 0, 0, .12); }
        .toolbar { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin: 16px auto 0; }
        .toolbar a, .toolbar button { padding: 8px 16px; border: 1px solid #1f5130; border-radius: 999px; background: #fff; color: #1f5130; font: 700 13px Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .toolbar button { background: #1f5130; color: #fff; }
        .head { display: flex; align-items: center; gap: 12px; padding-bottom: 10px; border-bottom: 2px solid #1f5130; }
        .head img { width: 58px; height: 58px; object-fit: contain; }
        .head .org { font-size: 11px; color: #444; }
        .head .office { font-size: 15px; font-weight: 700; color: #1f5130; }
        h1 { margin: 16px 0 4px; font-size: 16px; text-align: center; text-transform: uppercase; letter-spacing: .02em; }
        .sub { margin: 0 0 12px; text-align: center; color: #444; }
        .meta { display: grid; grid-template-columns: 1fr 1fr; gap: 2px 16px; margin: 10px 0; }
        .note { margin: 10px 0; padding: 8px 10px; border-left: 4px solid #b7791f; background: #fff8e6; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { padding: 5px 6px; border: 1px solid #888; text-align: left; vertical-align: top; }
        th { background: #e9efe9; font-size: 11px; }
        td.num { text-align: center; white-space: nowrap; }
        .empty { padding: 18px; text-align: center; color: #666; }
        .signs { display: grid; grid-template-columns: 1fr 1fr; gap: 36px; margin-top: 40px; }
        .sign .line { margin-top: 34px; padding-top: 4px; border-top: 1px solid #222; font-weight: 700; text-align: center; }
        .sign .role { text-align: center; color: #444; font-size: 11px; }
        @media print {
            body { background: #fff; }
            .sheet { margin: 0; padding: 0; max-width: none; box-shadow: none; }
            .toolbar { display: none; }
            [data-bell-float], .osca-bell-float { display: none !important; }
            tr { break-inside: avoid; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <button type="button" onclick="window.print()">Print</button>
        <a href="{{ route('admin.head.pension_roster.report_to_lgu', [$batch->id, 'format' => 'csv']) }}">Download CSV</a>
        {{-- A list still being checked opens again; older ones are in the masterlist history. --}}
        <a href="{{ in_array($batch->status, ['preview', 'returned', 'submitted'], true) ? route('admin.head.allowances.create', ['roster_import_id' => $batch->id]) : route('admin.head.allowances.create') . '#masterlistHistory' }}">Back</a>
    </div>

    <div class="sheet">
        <div class="head">
            <img src="{{ osca_logo() }}" alt="OSCA logo">
            <div>
                <div class="org">Republic of the Philippines · Municipality of Bansud, Oriental Mindoro</div>
                <div class="office">Office of Senior Citizens Affairs (OSCA)</div>
            </div>
        </div>

        <h1>Seniors on the Social Pension Masterlist<br>Who Are Deceased or Archived in OSCA Records</h1>
        <p class="sub">For the LGU's review and update of the masterlist</p>

        <div class="meta">
            <div><strong>Masterlist:</strong> {{ $batch->release_title ?: $batch->file_name }}</div>
            <div><strong>Imported:</strong> {{ \Illuminate\Support\Carbon::parse($batch->created_at)->format('F j, Y') }}</div>
            <div><strong>Seniors on the list:</strong> {{ number_format((int) $batch->row_count) }}</div>
            <div><strong>Date prepared:</strong> {{ now()->format('F j, Y') }}</div>
        </div>

        <div class="note">
            OSCA did not change the masterlist. The seniors below matched an OSCA record that is marked deceased or archived,
            so they received <strong>no payout</strong> from this list. Please check and update the masterlist.
        </div>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Row on the list</th>
                    <th>OSCA ID</th>
                    <th>Name (as on the list)</th>
                    <th>Birthdate</th>
                    <th>Barangay</th>
                    <th>OSCA record</th>
                    <th>Since</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $i => $row)
                    <tr>
                        <td class="num">{{ $i + 1 }}</td>
                        <td class="num">{{ $row->row_number }}</td>
                        <td>{{ $row->original_provided_osca_id ?: ($row->osca_id_on_record ?: '—') }}</td>
                        <td>{{ trim($row->original_last_name . ', ' . $row->original_first_name . ' ' . $row->original_middle_name) }}</td>
                        <td class="num">{{ $row->original_birthdate ? \Illuminate\Support\Carbon::parse($row->original_birthdate)->format('M j, Y') : '—' }}</td>
                        <td>{{ $row->barangay_name ?: '—' }}</td>
                        <td>
                            <strong>{{ $row->osca_record }}</strong>
                            @if($row->osca_record === 'Archived' && $row->osca_note !== '')<div>{{ $row->osca_note }}</div>@endif
                        </td>
                        <td class="num">{{ $row->since ? \Illuminate\Support\Carbon::parse($row->since)->format('M j, Y') : '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="empty">No senior on this masterlist is deceased or archived in OSCA records.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p><strong>Total: {{ $rows->count() }}</strong></p>

        <div class="signs">
            <div class="sign">
                <div>Prepared by:</div>
                <div class="line">{{ $preparedBy ?: ' ' }}</div>
                <div class="role">OSCA Head</div>
            </div>
            <div class="sign">
                <div>Received by:</div>
                <div class="line">&nbsp;</div>
                <div class="role">LGU Social Pension Focal Person · Date</div>
            </div>
        </div>
    </div>
</body>
</html>
