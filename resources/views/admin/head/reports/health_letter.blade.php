{{-- The check-up referral letter. The OSCA Head may edit the text before printing; with $backUrl (senior or Barangay copy) it is read-only. --}}
@php $copy = isset($backUrl); $edit = $copy ? '' : 'contenteditable="true" spellcheck="false"'; @endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Health Check-up Letter - {{ $item->full_name }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="{{ asset('assets/css/osca-theme.css') }}?v=20261218f">
    <style>
        body { background: #e9eee9; color: #111; font-family: Arial, Helvetica, sans-serif; }
        .letter-tools { position: sticky; top: 0; z-index: 5; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; justify-content: space-between; padding: 10px 16px; background: #fff; border-bottom: 3px solid #c9a227; }
        .letter-tools p { margin: 0; color: #475569; font-size: .85rem; }
        .letter-tools .btn { width: auto; }
        .letter-reason { max-width: 816px; margin: 16px auto 0; padding: 10px 14px; border-left: 4px solid #c9a227; background: #fff; font-size: .88rem; }
        .letter-page { width: 816px; max-width: calc(100% - 24px); min-height: 1056px; margin: 16px auto 28px; padding: 64px 76px; background: #fff; box-shadow: 0 6px 24px rgba(13, 36, 15, .16); font-family: "Times New Roman", Times, serif; font-size: 12pt; line-height: 1.5; }
        .letterhead { display: flex; gap: 16px; align-items: center; justify-content: center; padding-bottom: 12px; border-bottom: 2px solid #244b30; text-align: center; }
        .letterhead img { width: 76px; height: 76px; border-radius: 50%; object-fit: contain; }
        .letterhead p { margin: 0; line-height: 1.25; }
        .letterhead .office { color: #244b30; font-size: 13pt; font-weight: 700; }
        .letter-title { margin: 26px 0 22px; font-size: 13pt; font-weight: 700; letter-spacing: .03em; text-align: center; text-transform: uppercase; }
        .letter-recipient { margin: 18px 0; white-space: pre-line; }
        .letter-body p { margin: 0 0 12px; text-align: justify; }
        .letter-sign { margin-top: 44px; }
        .letter-sign .name { margin-top: 42px; font-weight: 700; text-transform: uppercase; }
        [contenteditable="true"] { border-radius: 2px; outline: 1px dashed transparent; }
        [contenteditable="true"]:hover { outline-color: #c9a227; }
        [contenteditable="true"]:focus { outline: 2px solid #477f50; }
        @media (max-width: 767px) {
            .letter-tools { position: static; }
            .letter-tools > div { width: 100%; display: flex; gap: 8px; }
            .letter-tools .btn { flex: 1; }
            .letter-reason { margin: 12px 12px 0; }
            .letter-page { min-height: 0; margin: 12px auto 20px; padding: 28px 20px; font-size: 11pt; }
            .letterhead img { width: 56px; height: 56px; }
        }
        @page { size: Letter; margin: 0; }
        @media print {
            body { background: #fff; }
            .letter-tools, .letter-reason { display: none !important; }
            .letter-page { width: auto; max-width: none; min-height: 0; margin: 0; padding: 0.8in 1in; box-shadow: none; }
            [contenteditable="true"], [contenteditable="true"]:hover, [contenteditable="true"]:focus { outline: 0; }
        }
    </style>
</head>
<body>
    <div class="letter-tools">
        @if($copy)
            <p>{{ ($forSenior ?? false) ? 'I-print ang sulat na ito at dalhin sa health center. Kung wala kang printer, magpa-print sa iyong Barangay.' : 'Print this for the senior if they cannot print it themselves.' }}</p>
        @else
            <p><i class="bi bi-pencil-square me-1"></i>Click any text in the letter to edit it. Changes here are for this letter only.</p>
        @endif
        <div>
            <a href="{{ $backUrl ?? route('admin.reports.health') }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left"></i> Back</a>
            @unless($copy)<button type="button" class="btn btn-sm btn-outline-secondary" onclick="location.reload()"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>@endunless
            <button type="button" class="btn btn-sm btn-success" id="printLetter"><i class="bi bi-printer"></i> Print</button>
        </div>
    </div>

    @unless($copy)<div class="letter-reason"><strong>Why this letter:</strong> {{ $item->recommendation }} The system only recommends. Review the letter before printing.</div>@endunless

    <article class="letter-page">
        <header class="letterhead">
            <img src="{{ osca_logo() }}" alt="OSCA logo">
            <div>
                <p>Republic of the Philippines</p>
                <p>Province of Oriental Mindoro</p>
                <p>Municipality of Bansud</p>
                <p class="office">Office of Senior Citizens Affairs (OSCA)</p>
            </div>
        </header>

        <p class="mt-4 mb-0" {!! $edit !!}>{{ \Carbon\Carbon::parse($letterDate ?? now())->format('F d, Y') }}</p>
        @isset($reference)<p class="mb-0">Referral No. {{ $reference }}</p>@endisset

        <div class="letter-recipient" {!! $edit !!}><strong>The Municipal Health Officer</strong>
Rural Health Unit
Bansud, Oriental Mindoro</div>

        <h1 class="letter-title" {!! $edit !!}>{{ $title }}</h1>

        <p {!! $edit !!}>Dear Sir/Madam:</p>

        <div class="letter-body">
            @foreach($paragraphs as $paragraph)
                <p {!! $edit !!}>{{ $paragraph }}</p>
            @endforeach
            <p {!! $edit !!}>Thank you for your continued service to our senior citizens.</p>
        </div>

        <div class="letter-sign">
            <p class="mb-0" {!! $edit !!}>Respectfully yours,</p>
            <p class="name mb-0" {!! $edit !!}>{{ $signatory->member_name ?? 'Name of OSCA Head' }}</p>
            <p class="mb-0" {!! $edit !!}>{{ $signatory->position ?? 'OSCA Head' }}</p>
            <p class="mb-0">Office of Senior Citizens Affairs, Bansud</p>
        </div>
    </article>
    <script>
        document.getElementById('printLetter').addEventListener('click', () => {
            @isset($printedUrl)
            fetch(@json($printedUrl), { method: 'POST', keepalive: true, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': @json(csrf_token()), Accept: 'application/json' } }).catch(() => {});
            @endisset
            window.print();
        });
    </script>
</body>
</html>
