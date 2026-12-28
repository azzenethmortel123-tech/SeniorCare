{{-- Public application status (no login): tracking number + birthdate. Params: $number, $result (null or object). --}}
<!DOCTYPE html>
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>I-check ang Aplikasyon | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: var(--os-forest-2, #225026); --green-dark: var(--os-forest, #17381a); --gold: #c9a227; --line: var(--os-border-strong, #cbd5e1); --muted: var(--os-text-2, #5b6660); }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px; background: var(--os-forest-soft, #edf5ee); color: var(--os-text, #1e293b); font-family: Arial, Helvetica, sans-serif; font-size: 17px; line-height: 1.45; }
        .wrap { width: min(640px, 100%); margin: 0 auto; }
        .brand { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; color: var(--green-dark); font-weight: 800; text-decoration: none; }
        .brand img { width: 40px; height: 40px; border-radius: 50%; }
        .card { margin-bottom: 14px; padding: 18px; border: 1px solid var(--line); border-top: 5px solid var(--green); border-radius: 8px; background: #fff; }
        h1 { margin: 0 0 6px; color: var(--green-dark); font-size: 1.4rem; }
        h2 { margin: 0 0 4px; color: var(--green-dark); font-size: 1.15rem; }
        label { display: block; margin: 12px 0 4px; font-weight: 700; }
        input { width: 100%; min-height: 48px; padding: 11px 12px; border: 1px solid var(--line); border-radius: 6px; font-size: 1.05rem; }
        input[name="tracking"] { text-transform: uppercase; }
        input[name="tracking"]::placeholder { text-transform: none; }
        button { width: 100%; min-height: 50px; margin-top: 16px; border: 0; border-radius: 6px; background: var(--green); color: #fff; font-weight: 700; font-size: 1.05rem; cursor: pointer; }
        .muted { color: var(--muted); font-size: .95rem; }
        .error { margin-top: 12px; padding: 10px 12px; border-radius: 6px; background: #fdecec; color: #9b1c1c; }
        .no { display: inline-block; margin: 4px 0 10px; padding: 3px 10px; border: 1px dashed var(--gold); border-radius: 6px; background: #fffaf0; font-weight: 800; letter-spacing: .04em; }
        .steps { list-style: none; margin: 14px 0 6px; padding: 0; }
        .steps li { position: relative; display: flex; gap: 12px; align-items: flex-start; padding: 0 0 16px; }
        .steps li:not(:last-child)::before { content: ""; position: absolute; left: 15px; top: 32px; bottom: 0; width: 2px; background: #d7dfd5; }
        .steps li.is-done:not(:last-child)::before { background: var(--green); }
        .dot { flex: none; width: 32px; height: 32px; border-radius: 50%; display: grid; place-items: center; border: 2px solid #c9d3c7; background: #fff; color: #9aa49f; font-weight: 800; }
        .is-done .dot { border-color: var(--green); background: var(--green); color: #fff; }
        .is-now .dot { border-color: var(--gold); background: #fff6d8; color: #7a5c00; }
        .is-now strong { color: #7a5c00; }
        .steps strong { display: block; padding-top: 4px; }
        .rejected { padding: 10px 12px; border-radius: 6px; background: #fdecec; color: #9b1c1c; font-weight: 700; }
        .box { margin-top: 10px; padding: 10px 12px; border-radius: 6px; background: #eef7ef; color: #1f4d25; }
        .box.is-warn { background: #fff7e0; color: #6b4e00; }
        dl { display: grid; grid-template-columns: auto 1fr; gap: 6px 14px; margin: 12px 0 0; }
        dt { color: var(--muted); }
        dd { margin: 0; font-weight: 700; }
        a.back { color: var(--green); font-weight: 700; }
    </style>
</head>
<body>
<div class="wrap">
    <a class="brand" href="{{ url('/') }}"><img src="{{ osca_logo() }}" alt=""> OSCA SeniorCare</a>

    @if($result)
        @php $p = $result->progress; @endphp
        <section class="card" aria-live="polite">
            <h1><i class="bi bi-clipboard-check"></i> {{ $result->service }}</h1>
            <div class="no">{{ $result->tracking }}</div>
            @if($p['rejected'])
                <div class="rejected"><i class="bi bi-x-circle"></i> Hindi naaprubahan ang aplikasyon.@if($result->reason) Dahilan: {{ $result->reason }}@endif</div>
                <p class="muted">Magtanong sa Barangay o sa OSCA kung ano ang susunod na gagawin.</p>
            @else
                <ol class="steps">
                    @foreach($p['steps'] as $i => $step)
                        @php $state = $p['index'] === null ? '' : ($i < $p['index'] || ($i === $p['index'] && $i === count($p['steps']) - 1) ? 'is-done' : ($i === $p['index'] ? 'is-now' : '')); @endphp
                        <li class="{{ $state }}">
                            <span class="dot">@if($state === 'is-done')<i class="bi bi-check-lg"></i>@else{{ $i + 1 }}@endif</span>
                            <strong>{{ __($step) }}@if($state === 'is-now') <span class="muted">(ngayon)</span>@endif</strong>
                        </li>
                    @endforeach
                </ol>
                @if($p['missing'])
                    <div class="box is-warn"><strong>Kulang pa:</strong> {{ implode(', ', $p['missing']) }}. Dalhin o ipasa sa Barangay o sa OSCA.</div>
                @endif
                @if($result->pickup)
                    <div class="box"><i class="bi bi-calendar-week"></i> <strong>Araw ng pagkuha:</strong> {{ $result->pickup }}, sa {{ $result->office }}. Dalhin ang OSCA ID at ang papel ng aplikasyon. Kung hindi makakapunta, pwede sa ibang araw na bukas ang opisina.</div>
                @elseif($p['index'] === 2)
                    <div class="box"><i class="bi bi-bag-check"></i> Handa nang kunin sa {{ $result->office }}. Dalhin ang OSCA ID at ang papel ng aplikasyon.</div>
                @endif
            @endif
            <dl>
                <dt>Para kay</dt><dd>{{ $result->initials }}</dd>
                <dt>Ipinasa noong</dt><dd>{{ $result->filed->locale('tl')->translatedFormat('F j, Y') }}</dd>
                <dt>Huling update</dt><dd>{{ $result->updated->locale('tl')->translatedFormat('F j, Y') }}</dd>
            </dl>
        </section>
        <p><a class="back" href="{{ route('public.track') }}"><i class="bi bi-arrow-left"></i> Mag-check ng iba</a></p>
    @else
        <section class="card">
            <h1><i class="bi bi-search"></i> I-check ang Aplikasyon</h1>
            <p class="muted" style="margin:0;">Para sa senior o pamilya na walang account. Nasa papel (slip) na ibinigay ng Barangay o OSCA ang tracking number.</p>
            <form method="POST" action="{{ route('public.track.check') }}" novalidate>
                @csrf
                <label for="tracking">Tracking number</label>
                <input id="tracking" name="tracking" value="{{ old('tracking', $number) }}" placeholder="hal. OSCA-2026-00012" autocomplete="off" required>
                <label for="birthdate">Birthday ng senior</label>
                <input id="birthdate" name="birthdate" type="date" value="{{ old('birthdate') }}" max="{{ today()->toDateString() }}" required>
                @if($errors->any())
                    <div class="error" role="alert"><i class="bi bi-exclamation-circle"></i> {{ $errors->first() }}</div>
                @endif
                <button type="submit"><i class="bi bi-search"></i> I-check</button>
            </form>
        </section>
        <p class="muted">May account? <a class="back" href="{{ url('/login') }}">Mag-log in</a> para makita ang lahat ng detalye.</p>
    @endif
</div>
</body>
</html>
