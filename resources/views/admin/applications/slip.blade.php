<!DOCTYPE html>
{{-- Printed slip handed to the senior after an application (Tagalog: the senior keeps it). --}}
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Katibayan ng Aplikasyon - {{ $trackingNo }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f0e6; color: #1e2b22; font-family: Arial, Helvetica, sans-serif; font-size: 15px; }
        .slip-toolbar { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; margin: 18px auto 0; }
        .slip-toolbar button, .slip-toolbar a { display: inline-flex; gap: 6px; align-items: center; min-height: 42px; padding: 9px 18px; border: 1px solid #123B2A; border-radius: 10px; background: #fff; color: #123B2A; font: 700 .95rem Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .slip-toolbar button { background: #123B2A; color: #fff; }
        .slip { max-width: 720px; margin: 16px auto 32px; padding: 26px 30px; border: 2px solid #123B2A; border-radius: 14px; background: #fff; }
        .slip-head { display: flex; gap: 14px; align-items: center; padding-bottom: 14px; border-bottom: 3px solid #c9a227; }
        .slip-head img { width: 64px; height: 64px; object-fit: contain; }
        .slip-head h1 { margin: 0; color: #123B2A; font-size: 1.35rem; }
        .slip-head p { margin: 2px 0 0; color: #5b6b60; font-size: .9rem; }
        .slip-track { margin: 16px 0; padding: 12px 16px; border: 1px dashed #87591A; border-radius: 10px; background: #fffaf0; text-align: center; }
        .slip-track span { display: block; color: #5b6b60; font-size: .85rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; }
        .slip-track strong { display: block; margin-top: 2px; color: #123B2A; font-size: 1.9rem; letter-spacing: .04em; }
        .slip-rows { display: grid; grid-template-columns: 170px 1fr; gap: 7px 14px; margin: 0; }
        .slip-rows dt { color: #5b6b60; font-weight: 700; }
        .slip-rows dd { margin: 0; font-weight: 700; }
        .slip h2 { margin: 18px 0 6px; color: #123B2A; font-size: 1.02rem; }
        .slip ul, .slip ol { margin: 0; padding-left: 22px; line-height: 1.55; }
        .slip-sign { display: grid; grid-template-columns: 1fr 1fr; gap: 26px; margin-top: 32px; }
        .slip-sign div { padding-top: 6px; border-top: 1px solid #1e2b22; color: #5b6b60; font-size: .85rem; text-align: center; }
        .slip-foot { margin-top: 18px; color: #5b6b60; font-size: .8rem; text-align: center; }
        @media print {
            body { background: #fff; }
            .slip-toolbar { display: none; }
            .slip { margin: 0 auto; border-width: 1.5px; }
            @page { margin: 12mm; }
        }
    </style>
</head>
<body>
    <div class="slip-toolbar">
        <button type="button" onclick="window.print()"><i class="bi bi-printer"></i> I-print</button>
        <a href="{{ url()->previous() }}"><i class="bi bi-arrow-left"></i> Bumalik</a>
    </div>

    <main class="slip">
        <header class="slip-head">
            <img src="{{ osca_logo() }}" alt="OSCA logo">
            <div>
                <h1>Katibayan ng Aplikasyon</h1>
                <p>Office of Senior Citizens Affairs (OSCA) · SeniorCare</p>
            </div>
        </header>

        <div class="slip-track">
            <span>Tracking number</span>
            <strong>{{ $trackingNo }}</strong>
        </div>

        <dl class="slip-rows">
            <dt>Pangalan</dt>
            <dd>{{ $application->last_name }}, {{ $application->first_name }} {{ $application->middle_name }}</dd>
            <dt>OSCA ID</dt>
            <dd>{{ $application->osca_id_no ?: '—' }}</dd>
            <dt>Barangay</dt>
            <dd>{{ $application->barangay_name ?: '—' }}</dd>
            <dt>Serbisyo</dt>
            <dd>{{ $application->service_name }}</dd>
            <dt>Petsa ng aplikasyon</dt>
            <dd>{{ \Carbon\Carbon::parse($application->applied_at ?? $application->created_at)->locale('tl')->translatedFormat('F j, Y') }}</dd>
            <dt>Ipinasa ng</dt>
            <dd>{{ $application->submitted_by ?? 'Ang senior (online)' }}</dd>
            <dt>Saan pupunta</dt>
            <dd>{{ $office }}@if($location) · {{ $location }}@endif</dd>
        </dl>

        <h2>Mga dadalhing original</h2>
        @if($originals->isEmpty())
            <p class="m-0">Wala nang kailangang dalhin na original sa ngayon.</p>
        @else
            <ul>@foreach($originals as $label)<li>{{ $label }}</li>@endforeach</ul>
        @endif

        <h2>Ano ang susunod</h2>
        <ol>
            <li>Susuriin ng opisina ang aplikasyon at ang mga dokumento.</li>
            @if($maskedPhone)
                <li>Ite-text kayo sa {{ $maskedPhone }} sa bawat update, pati kung kailan pwede nang kunin.</li>
            @else
                <li>Walang naka-save na cellphone number. Magtanong sa inyong Barangay o sa OSCA Office para sa update.</li>
            @endif
            <li>Pwedeng i-check ang status kahit walang account: buksan ang <strong>{{ preg_replace('#^https?://#', '', route('public.track')) }}</strong>, ilagay ang tracking number at ang birthday ng senior.</li>
            <li>Dalhin ang papel na ito at ang inyong OSCA ID kapag kukunin na.</li>
        </ol>

        <div class="slip-sign">
            <div>Lagda ng senior o kinatawan</div>
            <div>Tinanggap ni{{ $printedBy ? ': ' . $printedBy : '' }}</div>
        </div>

        <p class="slip-foot">Itago ang papel na ito. Gamitin ang tracking number kapag nagtatanong tungkol sa aplikasyon. Na-print noong {{ now()->locale('tl')->translatedFormat('F j, Y g:i A') }}.</p>
    </main>
</body>
</html>
