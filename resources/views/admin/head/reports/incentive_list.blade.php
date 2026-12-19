<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $batch ? 'Payout List' : 'Endorsement List' }} - {{ $rules['label'] }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background: #e9eee9; color: #111; font-family: Arial, Helvetica, sans-serif; }
        .list-tools { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 10px 16px; background: #fff; border-bottom: 3px solid #c9a227; }
        .list-tools p { margin: 0; color: #475569; font-size: .85rem; }
        .list-page { max-width: 1056px; margin: 16px auto 28px; padding: 40px 48px; background: #fff; box-shadow: 0 6px 24px rgba(13, 36, 15, .16); }
        .letterhead { display: flex; gap: 14px; align-items: center; justify-content: center; padding-bottom: 10px; border-bottom: 2px solid #244b30; text-align: center; }
        .letterhead img { width: 64px; height: 64px; border-radius: 50%; object-fit: contain; }
        .letterhead p { margin: 0; line-height: 1.25; font-size: .9rem; }
        .letterhead .office { color: #244b30; font-weight: 700; }
        h1 { margin: 18px 0 4px; font-size: 1.1rem; font-weight: 700; text-align: center; text-transform: uppercase; }
        .list-meta { margin-bottom: 14px; color: #334155; font-size: .88rem; text-align: center; }
        table { width: 100%; border-collapse: collapse; font-size: .82rem; }
        th, td { padding: 6px 7px; border: 1px solid #94a3b8; vertical-align: middle; }
        th { background: #eef4ef; font-size: .78rem; text-transform: uppercase; }
        td.num { text-align: right; white-space: nowrap; }
        td.sign { min-width: 130px; }
        tfoot td { font-weight: 700; }
        .sign-block { display: flex; justify-content: space-between; gap: 30px; margin-top: 40px; font-size: .88rem; }
        .sign-block .name { margin-top: 34px; font-weight: 700; text-transform: uppercase; }
        @media (max-width: 767px) { .list-page { margin: 10px 8px; padding: 18px 12px; overflow-x: auto; } .sign-block { flex-direction: column; } }
        .osca-bell, .osca-bell-btn, [data-profile-slot] { display: none !important; } /* a paper page: no bell over the Print button */
        @page { size: Letter landscape; margin: 0.5in; }
        @media print {
            body { background: #fff; }
            .list-tools { display: none !important; }
            .list-page { max-width: none; margin: 0; padding: 0; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="list-tools">
        <p><i class="bi bi-info-circle me-1"></i>{{ $batch ? 'Bring this list on the payout day. Each senior or representative signs or puts a thumbmark.' : 'Submit this list to the ' . $rules['agency'] . '.' }}</p>
        <div class="d-flex gap-2">
            <a href="{{ session('role') === 'encoder' ? route('admin.encoder.incentives', ['status' => 'payout']) : route('admin.reports.incentives') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
            <button type="button" class="btn btn-sm btn-success" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
        </div>
    </div>

    <article class="list-page">
        <div class="letterhead">
            <img src="{{ osca_logo() }}" alt="OSCA logo">
            <div>
                <p>Republic of the Philippines</p>
                <p>Province of Oriental Mindoro · Municipality of Bansud</p>
                <p class="office">Office of Senior Citizens Affairs (OSCA)</p>
            </div>
        </div>

        <h1>{{ $batch ? 'Payout List' : 'List of Qualified Applicants' }}: {{ $rules['label'] }}</h1>
        <p class="list-meta">
            @if($batch)
                {{ $batch->title }} · {{ \Carbon\Carbon::parse($batch->payout_date)->format('F d, Y') }}@if($batch->payout_time), {{ $batch->payout_time }}@endif · {{ $batch->venue }}
            @else
                {{ $rules['source'] }} ({{ $rules['agency'] }}) · {{ $period }}
            @endif
        </p>

        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Name</th>
                    <th>Sex</th>
                    <th>Birthdate</th>
                    <th>Age</th>
                    <th>Barangay</th>
                    <th>OSCA ID No.</th>
                    <th>Bracket</th>
                    <th>Amount</th>
                    @if($batch)<th>Received by</th><th>Signature / Thumbmark</th>@endif
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $row->full_name }}@if(in_array($row->mobility_status ?? null, ['Bedridden', 'Needs assistance'], true))<br><small>({{ $row->mobility_status }})</small>@endif</td>
                        <td>{{ $row->gender }}</td>
                        <td>{{ $row->birthdate ? \Carbon\Carbon::parse($row->birthdate)->format('m/d/Y') : '' }}</td>
                        <td>{{ $row->current_age }}</td>
                        <td>{{ $row->barangay_name }}</td>
                        <td>{{ $row->osca_id_no }}</td>
                        <td>{{ $row->bracket }}</td>
                        <td class="num">{{ $row->amount_label }}</td>
                        @if($batch)
                            <td>{{ $row->step_status === 'Claimed' ? ($row->claimed_by === 'representative' ? $row->representative_name : 'Senior') : '' }}</td>
                            <td class="sign"></td>
                        @endif
                    </tr>
                @empty
                    <tr><td colspan="{{ $batch ? 11 : 9 }}" class="text-center text-muted py-4">No seniors on this list yet.</td></tr>
                @endforelse
            </tbody>
            @if($rows->isNotEmpty())
                <tfoot>
                    <tr><td colspan="8">Total: {{ $rows->count() }} senior(s)</td><td class="num">₱{{ number_format($rows->sum('amount'), 2) }}{{ ($rules['prefix'] ?? '') === 'social_pension_incentive_' ? ' a month' : '' }}</td>@if($batch)<td colspan="2"></td>@endif</tr>
                </tfoot>
            @endif
        </table>

        <div class="sign-block">
            <div>Prepared by:<div class="name">&nbsp;</div><div>OSCA Staff</div></div>
            <div>Noted by:<div class="name">{{ $signatory->member_name ?? 'Name of OSCA Head' }}</div><div>{{ $signatory->position ?? 'OSCA Head' }}</div></div>
        </div>
    </article>
@include('reports.partials.report-kit')
</body>
</html>
