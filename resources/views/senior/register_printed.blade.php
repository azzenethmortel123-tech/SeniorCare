<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Printed Registration Form - SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    @include('senior.partials.record_shell_styles')
    <style>
        .pf-form { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; padding: 16px 18px; border: 1px solid var(--line); border-radius: 18px; background: var(--card); }
        .pf-form + .pf-form { margin-top: 10px; }
        .pf-form > i { color: var(--gold-text); font-size: 1.7rem; }
        .pf-form > div { flex: 1 1 180px; }
        .pf-form strong { display: block; color: var(--green); }
        .pf-form small { color: var(--muted); }
        .pf-form .rc-btn { min-height: 42px; padding: 0 18px; font-size: 15px; }
        .pf-dl { display: inline-flex; gap: 6px; align-items: center; min-height: 42px; padding: 0 16px; border: 1px solid var(--green); border-radius: 999px; color: var(--green); font-weight: 600; text-decoration: none; }
        .pf-dl:hover { background: #efe6d0; color: var(--green); }
        .pf-steps { margin: 0; padding-left: 20px; color: var(--ink); }
        .pf-steps li { margin-bottom: 8px; }
    </style>
</head>
<body>
    {{-- New senior who prefers paper: print the Senior Registration Form uploaded by the System Admin. --}}
    <main class="rc-shell">
        <header class="rc-brand">
            <span class="rc-badge">Official Portal</span>
            <div class="rc-brand-header">
                <span class="rc-mark"><img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo"></span>
                <div><div class="rc-eyebrow">OSCA Bansud</div><h1>SeniorCare</h1></div>
            </div>
        </header>
        <section class="rc-panel">
            <div class="rc-topbar">
                <a href="{{ route('senior.register', [], false) }}"><i class="bi bi-arrow-left me-1"></i>Bumalik</a>
                <span class="rc-badge">New OSCA member</span>
            </div>
            <h2>Printed Registration Form</h2>
            <p class="rc-intro">Para sa ayaw o hindi makapag-register online. Ang Barangay o OSCA na ang maglalagay ng iyong impormasyon sa system.</p>

            @if($forms->isEmpty())
                <div class="rc-alert" role="status">Wala pang naka-upload na printed form. Pumunta na lang sa iyong Barangay o sa OSCA Office, o <a href="{{ route('senior.register', ['type' => 'new'], false) }}">mag-register online</a>.</div>
            @else
                @foreach($forms as $form)
                    @php $printable = \App\Http\Controllers\FormsLibraryController::printable($form->file_name); @endphp
                    <div class="pf-form">
                        <i class="bi {{ str_ends_with(strtolower($form->file_name), '.pdf') ? 'bi-file-earmark-pdf' : 'bi-file-earmark-text' }}" aria-hidden="true"></i>
                        <div><strong>{{ $form->title }}</strong>@if($form->description)<small>{{ $form->description }}</small>@endif</div>
                        @if($printable)<a href="{{ route('forms.file', $form->id) }}" target="_blank" rel="noopener" class="rc-btn" style="width:auto" data-no-loader><i class="bi bi-printer"></i> I-print</a>@endif
                        <a href="{{ route('forms.file', ['id' => $form->id, 'download' => 1]) }}" class="pf-dl" data-no-loader><i class="bi bi-download"></i> I-download</a>
                    </div>
                @endforeach
            @endif

            @php $transferInForms = \App\Http\Controllers\FormsLibraryController::formsFor('transfer_in'); @endphp
            @if($transferInForms->isNotEmpty())
                <h3 class="h6 fw-bold mt-4 mb-2"><i class="bi bi-arrow-left-right me-1"></i> Lumipat mula sa ibang bayan? I-print din ito:</h3>
                @foreach($transferInForms as $form)
                    @php $printable = \App\Http\Controllers\FormsLibraryController::printable($form->file_name); @endphp
                    <div class="pf-form">
                        <i class="bi {{ str_ends_with(strtolower($form->file_name), '.pdf') ? 'bi-file-earmark-pdf' : 'bi-file-earmark-text' }}" aria-hidden="true"></i>
                        <div><strong>{{ $form->title }}</strong>@if($form->description)<small>{{ $form->description }}</small>@endif</div>
                        @if($printable)<a href="{{ route('forms.file', $form->id) }}" target="_blank" rel="noopener" class="rc-btn" style="width:auto" data-no-loader><i class="bi bi-printer"></i> I-print</a>@endif
                        <a href="{{ route('forms.file', ['id' => $form->id, 'download' => 1]) }}" class="pf-dl" data-no-loader><i class="bi bi-download"></i> I-download</a>
                    </div>
                @endforeach
            @endif

            <div class="rc-box mt-3">
                <h3><i class="bi bi-list-check me-1"></i> Paano</h3>
                <ol class="pf-steps">
                    <li>I-print at sagutan ang form. Puwedeng magpatulong sa kamag-anak.</li>
                    <li>Dalhin sa iyong <strong>Barangay</strong> o sa <strong>OSCA Office</strong>, kasama ang isang <strong>valid ID</strong> (o dalawang secondary ID) at <strong>1x1 picture</strong>.</li>
                    <li>Ang Barangay o OSCA ang maglalagay ng iyong impormasyon sa system. Kung gusto mo, sila na rin ang gagawa ng iyong online account.</li>
                    <li>Hintayin ang interview at ang pag-apruba ng iyong registration.</li>
                </ol>
            </div>
            <p class="text-center mt-3 mb-0 small">Mas gusto mo online? <a href="{{ route('senior.register', ['type' => 'new'], false) }}">Mag-register online</a></p>
        </section>
    </main>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
