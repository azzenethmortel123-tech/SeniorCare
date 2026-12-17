<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} - {{ $type === 'checklist' ? 'Payout Checklist' : 'Payout List' }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #111; background: #fff; font: 11pt Calibri, Arial, sans-serif; }
        .toolbar { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; max-width: 820px; margin: 16px auto; padding: 0 12px; font: 14px Arial, sans-serif; }
        .toolbar a, .toolbar button, .toolbar select { padding: 7px 12px; border: 1px solid #555; border-radius: 4px; color: #111; background: #fff; text-decoration: none; cursor: pointer; font: inherit; }
        .toolbar a.is-on { background: #1d4d2b; border-color: #1d4d2b; color: #fff; }
        .toolbar .spacer { flex: 1; }
        .draft { max-width: 820px; margin: 0 auto 10px; padding: 8px 12px; border: 1px solid #c9a227; background: #fff8dc; font: 13px Arial, sans-serif; }
        .document { max-width: 820px; margin: 0 auto; padding: 8px 12px 24px; }
        .sheet + .sheet { page-break-before: always; margin-top: 36px; }
        h1 { margin: 0 0 14px; text-align: center; font-size: 17pt; font-weight: 700; }
        h1 sup { font-size: .6em; }
        .sub { margin: -8px 0 12px; text-align: center; font-size: 11pt; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #333; padding: 4px 8px; vertical-align: middle; }
        th { text-align: center; font-weight: 700; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        .no { width: 52px; text-align: center; }
        .brgy { width: 26%; }
        .remarks { width: 30%; }
        .is-checklist td { height: 26px; }
        .is-posting td { font-size: 12.5pt; padding: 5px 10px; }
        .empty { text-align: center; padding: 24px; }
        @page { size: A4 portrait; margin: 12mm; }
        @media print { .toolbar, .draft { display: none; } .document { max-width: none; padding: 0; } .sheet + .sheet { margin-top: 0; } }
    </style>
</head>
<body>
    @php
        $route = $forBarangay ? 'barangay.allowances.payout_list' : 'admin.head.allowances.payout_list';
        $params = fn (array $extra) => array_filter(array_merge(['releaseId' => $release->id, 'type' => $type, 'barangay_id' => $forBarangay ? null : $barangayId], $extra), fn ($v) => $v !== null && $v !== '');
        // "1st Quarter ..." with the "st" raised, as on the printed lists.
        $titleHtml = preg_replace('/^(\d)(st|nd|rd|th)\b/', '$1<sup>$2</sup>', e($title));
    @endphp
    <nav class="toolbar" aria-label="List actions">
        <a href="{{ $forBarangay ? route('barangay.allowances', ['release_id' => $release->id]) : route('admin.head.allowances.view', $release->id) }}">Back</a>
        <a href="{{ route($route, $params(['type' => 'posting'])) }}" class="{{ $type === 'posting' ? 'is-on' : '' }}">List to post</a>
        <a href="{{ route($route, $params(['type' => 'checklist'])) }}" class="{{ $type === 'checklist' ? 'is-on' : '' }}">Payout checklist</a>
        @unless($forBarangay)
            <form method="GET" action="{{ route($route, $release->id) }}">
                <input type="hidden" name="type" value="{{ $type }}">
                <select name="barangay_id" onchange="this.form.submit()" aria-label="Barangay">
                    <option value="">All barangays (one page each)</option>
                    @foreach($barangays as $b)
                        <option value="{{ $b->id }}" @selected((int) $barangayId === (int) $b->id)>{{ $b->name }}</option>
                    @endforeach
                </select>
            </form>
        @endunless
        <span class="spacer"></span>
        <button type="button" onclick="window.print()">Print / Save as PDF</button>
    </nav>
    @unless($approved)
        <p class="draft"><strong>Not approved yet.</strong> This release is still waiting for approval, so the list may still change. Barangays can print it once it is approved.</p>
    @endunless

    <main class="document">
        @forelse($groups as $barangay => $rows)
            <section class="sheet">
                @if($type === 'posting')
                    <h1>{!! $titleHtml !!}</h1>
                    <table class="is-posting">
                        <tbody>
                            @foreach($rows->values() as $i => $row)
                                <tr>
                                    <td class="no">{{ $i + 1 }}.</td>
                                    <td>{{ mb_strtoupper(trim($row->last_name . ', ' . $row->first_name . ' ' . $row->middle_name)) }}</td>
                                    <td class="brgy">{{ mb_strtoupper($barangay) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @else
                    <h1>{!! $titleHtml !!}</h1>
                    <p class="sub">Payout checklist · Barangay {{ $barangay }} · {{ $rows->count() }} {{ \Illuminate\Support\Str::plural('senior', $rows->count()) }}</p>
                    <table class="is-checklist">
                        <thead><tr><th class="no">No.</th><th>Full Name</th><th class="brgy">Address (Brgy.)</th><th class="remarks">REMARKS</th></tr></thead>
                        <tbody>
                            @foreach($rows->values() as $i => $row)
                                <tr>
                                    <td class="no">{{ $i + 1 }}</td>
                                    <td>{{ mb_strtoupper(trim($row->last_name . ', ' . $row->first_name . ' ' . $row->middle_name)) }}</td>
                                    <td>{{ mb_strtoupper($barangay) }}</td>
                                    <td></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        @empty
            <p class="empty"><strong>No beneficiaries in this release{{ $barangayId ? ' for this barangay' : '' }}.</strong></p>
        @endforelse
    </main>
</body>
</html>
