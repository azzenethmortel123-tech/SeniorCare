{{-- One ID with its front and back on a single page, to view or print. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - {{ $senior->last_name }}, {{ $senior->first_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: var(--os-forest, #183324); --gold: var(--os-amber, #c9a24a); --cream: var(--os-ivory, #f7f1e3); }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--cream); color: var(--os-text, #1f2937); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; }
        .dp-bar { position: sticky; top: 0; z-index: 2; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between;
            padding: 12px 18px; background: #fff; border-bottom: 2px solid var(--gold); }
        .dp-bar h1 { margin: 0; font-size: 1.05rem; color: var(--green); }
        .dp-bar small { display: block; color: var(--os-text-2, #6b7280); font-weight: 600; }
        .dp-actions { display: flex; gap: 8px; }
        .dp-btn { display: inline-flex; gap: 6px; align-items: center; padding: 8px 14px; border-radius: 6px; border: 1px solid var(--green);
            background: var(--green); color: #fff; font-weight: 700; font-size: .88rem; text-decoration: none; cursor: pointer; }
        .dp-btn.is-light { background: #fff; color: var(--green); }
        .dp-page { max-width: 900px; margin: 18px auto; padding: 18px; background: #fff; border: 1px solid #e5dcc6; border-radius: 10px; }
        .dp-head { margin-bottom: 12px; padding-bottom: 10px; border-bottom: 1px solid #eee; }
        .dp-head strong { font-size: 1rem; }
        .dp-head span { display: block; color: var(--os-text-2, #6b7280); font-size: .85rem; }
        .dp-sides { display: grid; grid-template-columns: repeat({{ count($sides) }}, minmax(0, 1fr)); gap: 16px; }
        .dp-side figcaption { margin-bottom: 6px; font-size: .75rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; color: var(--green); }
        .dp-side figure { margin: 0; }
        .dp-side img { display: block; width: 100%; max-height: 70vh; object-fit: contain; border: 1px solid #ddd; border-radius: 6px; background: var(--os-ivory-2, #fafafa); }
        .dp-side iframe { width: 100%; height: 70vh; border: 1px solid #ddd; border-radius: 6px; }
        @media (max-width: 640px) { .dp-sides { grid-template-columns: 1fr; } .dp-page { margin: 10px; padding: 12px; } }
        @media print {
            @page { size: A4 portrait; margin: 12mm; }
            body { background: #fff; }
            .dp-bar { display: none; }
            .dp-page { margin: 0; padding: 0; border: 0; max-width: none; }
            .dp-sides { grid-template-columns: 1fr; gap: 8mm; }
            .dp-side img { max-height: 115mm; border-color: #999; }
        }
    </style>
</head>
<body>
    <div class="dp-bar">
        <div>
            <h1>{{ $title }}</h1>
            <small>{{ count($sides) > 1 ? 'Front and back' : 'Document' }} · {{ $senior->last_name }}, {{ $senior->first_name }}</small>
        </div>
        <div class="dp-actions">
            <button type="button" class="dp-btn" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
            <button type="button" class="dp-btn is-light" onclick="history.length > 1 ? history.back() : window.close()"><i class="bi bi-arrow-left"></i> Back</button>
        </div>
    </div>
    <main class="dp-page">
        <div class="dp-head">
            <strong>{{ $senior->last_name }}, {{ $senior->first_name }} {{ $senior->middle_name }}</strong>
            <span>{{ $title }}@if($senior->osca_id_no) · OSCA ID {{ $senior->osca_id_no }}@endif @if($senior->barangay_name) · {{ $senior->barangay_name }}@endif</span>
        </div>
        <div class="dp-sides">
            @foreach($sides as $side)
                @php $url = \App\Services\SeniorFiles::url($side['row']->file_path); @endphp
                <div class="dp-side">
                    <figure>
                        <figcaption>{{ $side['label'] }}</figcaption>
                        @if(str_ends_with(strtolower((string) $side['row']->file_path), '.pdf'))
                            <iframe src="{{ $url }}" title="{{ $side['label'] }}"></iframe>
                        @else
                            <img src="{{ $url }}" alt="{{ $title }} - {{ $side['label'] }}">
                        @endif
                    </figure>
                </div>
            @endforeach
        </div>
    </main>
</body>
</html>
