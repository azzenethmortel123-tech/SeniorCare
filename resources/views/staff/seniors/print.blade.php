<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Senior Masterlist</title>
    <style>
        body { margin: 0; background: #e9eee9; color: #111; font-family: Arial, Helvetica, sans-serif; }
        .tools { position: sticky; top: 0; display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 16px; background: #fff; border-bottom: 3px solid #c9a227; font-size: .85rem; }
        .tools button { padding: 6px 14px; border: 0; border-radius: 4px; background: #225026; color: #fff; font-weight: 700; cursor: pointer; }
        .page { max-width: 1056px; margin: 16px auto; padding: 32px 40px; background: #fff; box-shadow: 0 6px 24px rgba(13, 36, 15, .16); }
        .head { text-align: center; border-bottom: 2px solid #244b30; padding-bottom: 10px; }
        .head p { margin: 0; font-size: .88rem; }
        .head .office { color: #244b30; font-weight: 700; }
        h1 { margin: 16px 0 4px; font-size: 1.05rem; text-align: center; text-transform: uppercase; }
        .meta { margin: 0 0 12px; text-align: center; color: #334155; font-size: .85rem; }
        table { width: 100%; border-collapse: collapse; font-size: .8rem; }
        th, td { padding: 5px 6px; border: 1px solid #94a3b8; }
        th { background: #eef4ef; font-size: .72rem; text-transform: uppercase; }
        @media (max-width: 767px) { .page { margin: 8px; padding: 16px 10px; overflow-x: auto; } }
        @page { size: Letter landscape; margin: .5in; }
        @media print { body { background: #fff; } .tools { display: none; } .page { margin: 0; padding: 0; box-shadow: none; max-width: none; } }
    </style>
</head>
<body>
    <div class="tools"><span>{{ $seniors->count() }} senior(s)</span><button type="button" onclick="window.print()">Print</button></div>
    <article class="page">
        <header class="head">
            <p>Republic of the Philippines · Province of Oriental Mindoro · Municipality of Bansud</p>
            <p class="office">Office of Senior Citizens Affairs (OSCA)</p>
        </header>
        <h1>Senior Citizen Masterlist</h1>
        <p class="meta">{{ $barangay ? 'Barangay ' . $barangay : 'All barangays' }}{{ request('status') ? ' · ' . request('status') : '' }} · As of {{ now()->format('F d, Y') }}</p>
        <table>
            <thead><tr><th>#</th><th>Name</th><th>OSCA ID</th><th>Birthdate</th><th>Age</th><th>Sex</th><th>Barangay</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($seniors as $senior)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</td>
                        <td>{{ $senior->osca_id_no }}</td>
                        <td>{{ $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->format('m/d/Y') : '' }}</td>
                        <td>{{ $senior->birthdate ? \Carbon\Carbon::parse($senior->birthdate)->age : $senior->age }}</td>
                        <td>{{ $senior->gender }}</td>
                        <td>{{ $senior->barangay_name }}</td>
                        <td>{{ $senior->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" style="text-align:center;padding:20px;">No seniors match these filters.</td></tr>
                @endforelse
            </tbody>
        </table>
        <p style="margin-top:28px;font-size:.82rem;">Printed by {{ session('full_name') ?? 'Staff' }} on {{ now()->format('F d, Y g:i A') }}</p>
    </article>
@include('reports.partials.report-kit')
</body>
</html>
