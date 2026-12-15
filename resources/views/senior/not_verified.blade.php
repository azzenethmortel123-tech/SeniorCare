<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Status - OSCA Bansud</title>
    @include('partials.auth_head')
    <style>
        .st-icon { display: grid; width: 60px; height: 60px; place-items: center; margin-top: 26px; border-radius: 16px; background: var(--os-gold-soft, #f3e7c6); color: var(--gold-text); font-size: 26px; }
        .st-status { display: inline-block; margin-left: 4px; padding: 4px 12px; border-radius: 999px; background: var(--os-gold-soft, #f3e7c6); color: var(--gold-text); font-size: 14px; font-weight: 600; }
        .st-text { margin: 0 0 14px; color: var(--muted); font-size: 16px; line-height: 1.55; }
        .st-text strong { color: var(--ink); }
        .st-place { display: flex; gap: 14px; align-items: flex-start; margin: 6px 0 22px; padding: 18px 20px; border: 1px solid var(--line); border-radius: 18px; background: var(--card); }
        .st-place i { color: var(--gold-text); font-size: 22px; }
        .st-place strong { display: block; color: var(--green); }
        .st-place span { color: var(--muted); font-size: 15px; }
    </style>
</head>
<body>
    @php
        $sStatus = session('senior_status', 'Pending');
        $office = app(\App\Services\SystemSettingsService::class);
        $officeAddress = rescue(fn () => $office->get('office_address'), null, false) ?: 'Poblacion Bansud, Oriental Mindoro';
        $officeHours = rescue(fn () => $office->get('office_hours'), null, false);
    @endphp
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => url('/'), 'backLabel' => 'Home'])

        <div class="st-icon" aria-hidden="true"><i class="bi bi-hourglass-split"></i></div>
        <span class="lc-kicker" style="margin-top:18px">ACCOUNT STATUS</span>
        <h1>
            @if($sStatus === 'Rejected' && session('reject_stage') === 'pending') Ibinalik ang Registration
            @elseif($sStatus === 'Rejected') Account Rejected
            @elseif($sStatus === 'Interview') Kailangan ng Panayam
            @else Account Not Approved
            @endif
        </h1>
        <p class="st-text">Ang status ng iyong account ay kasalukuyang <span class="st-status status-badge">{{ $sStatus }}</span></p>

        @if($sStatus === 'Rejected' && session('reject_stage') === 'pending')
            <p class="st-text">
                May kulang o mali sa iyong registration: <strong>{{ session('reject_reason') ?? 'Hindi tinukoy' }}</strong>.
                Ayusin ito at bumalik sa iyong Barangay dala ang tamang dokumento para maipasa muli.
            </p>
        @elseif($sStatus === 'Rejected')
            <p class="st-text">
                Hindi naaprubahan ang iyong registration matapos ang interview. Dahilan: <strong>{{ session('reject_reason') ?? 'Hindi tinukoy' }}</strong>.
                @if(session('resubmission_allowed'))
                    Pinayagan ka nang mag-apply muli. Pumunta sa iyong Barangay dala ang mga kailangang dokumento.
                @else
                    Makipag-ugnayan sa iyong Barangay o sa OSCA office kung nais mong humiling na mag-apply muli.
                @endif
            </p>
        @elseif($sStatus === 'Interview')
            <p class="st-text">
                Kailangan mo munang dumaan sa panayam bago ma-approve ang iyong account.
                @if(session('interview_at'))
                    Iskedyul: <strong>{{ \Carbon\Carbon::parse(session('interview_at'))->format('F d, Y g:i A') }}</strong>.
                @endif
                Bisitahin ang:
            </p>
        @else
            <p class="st-text">
                Upang ma-aktibo ang iyong account at makagamit ng SeniorCare services, mangyaring magpasa ng mga kinakailangang dokumento at pumunta sa:
            </p>
        @endif

        <div class="st-place">
            <i class="bi bi-geo-alt" aria-hidden="true"></i>
            <div>
                <strong>Tanggapan ng OSCA Bansud</strong>
                <span>{{ $officeAddress }}</span>
                @if($officeHours)<span style="display:block">{{ $officeHours }}</span>@endif
            </div>
        </div>

        <a href="{{ route('senior.login.form') }}" class="au-btn"><i class="bi bi-arrow-left" aria-hidden="true"></i> Bumalik sa Login</a>
    </main>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
