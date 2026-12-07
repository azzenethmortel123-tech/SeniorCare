{{--
    Shared page for typing a one-time code (OTP).
    $lang        'en' (admin) or 'fil' (senior)
    $kicker, $title, $intro
    $action      where the code is sent
    $resend      where a new code is asked for (null: no resend)
    $codes       [['name' => 'code', 'label' => 'Code sent to ...'], ...] (one per email or number)
    $wait        seconds before a new code can be asked for
    $remember    show "Remember this device"
    $extra       view with more fields (for example the new password), or null
    $backUrl, $backLabel
--}}
@php
    $en = ($lang ?? 'fil') === 'en';
    $t = fn (string $english, string $tagalog) => $en ? $english : $tagalog;
@endphp
<!DOCTYPE html>
<html lang="{{ $en ? 'en' : 'fil' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - OSCA SeniorCare</title>
    @include('partials.auth_head')
    <style>
        .otp-input { font-size: 1.6rem; font-weight: 800; letter-spacing: .5em; text-align: center; padding-left: .5em; }
        .otp-resend { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; font-size: .92rem; }
        .otp-resend form { margin: 0; }
        .otp-remember { display: flex; gap: .5rem; align-items: center; margin: .25rem 0 1rem; font-size: .95rem; }
    </style>
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => $backUrl, 'backLabel' => $backLabel])

        <span class="lc-kicker">{{ $kicker }}</span>
        <h1>{{ $title }}</h1>
        <p class="lc-intro">{{ $intro }}</p>

        @if(session('status'))
            <div class="au-alert is-ok" role="status"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>
        @endif
        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ $action }}" autocomplete="off" id="otpForm">
            @csrf
            @foreach($codes as $index => $code)
                <div class="au-field">
                    <label for="otp-{{ $index }}">{{ $code['label'] }}</label>
                    <div class="au-input">
                        <i class="bi bi-shield-lock" aria-hidden="true"></i>
                        <input type="text" id="otp-{{ $index }}" name="{{ $code['name'] }}" class="otp-input" inputmode="numeric" pattern="\d{6}" maxlength="6"
                               autocomplete="one-time-code" required placeholder="••••••" @if($index === 0) autofocus @endif>
                    </div>
                </div>
            @endforeach

            @if(!empty($extra))
                @include($extra)
            @endif

            @if(!empty($remember))
                <label class="otp-remember">
                    <input type="checkbox" name="remember_device" value="1">
                    <span>{{ $t('Remember this device for 30 days', 'Tandaan ang device na ito nang 30 araw') }}</span>
                </label>
            @endif

            <button type="submit" class="au-btn"><i class="bi bi-check2-circle" aria-hidden="true"></i> {{ $t('Verify', 'I-verify') }}</button>
        </form>

        @if(!empty($resend))
            <div class="otp-resend">
                <span class="text-muted">{{ $t('Did not get the code?', 'Hindi natanggap ang code?') }}</span>
                <form method="POST" action="{{ $resend }}">
                    @csrf
                    <button type="submit" class="au-linkbtn" id="otpResend" data-wait="{{ (int) ($wait ?? 0) }}"
                            data-label="{{ $t('Send a new code', 'Magpadala ng bagong code') }}">{{ $t('Send a new code', 'Magpadala ng bagong code') }}</button>
                </form>
            </div>
        @endif

        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> {{ $t('The code is valid for 10 minutes', 'May bisa ang code nang 10 minuto') }}</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>

<script>
    // Digits only, and the form is sent once all six are typed (one code box).
    document.querySelectorAll('.otp-input').forEach((input) => {
        input.addEventListener('input', () => {
            input.value = input.value.replace(/\D+/g, '').slice(0, 6);
            const boxes = document.querySelectorAll('.otp-input');
            const extra = document.querySelector('#otpForm [data-otp-extra]');
            if (boxes.length === 1 && !extra && input.value.length === 6) {
                input.form.requestSubmit();
            }
        });
    });
    // "Send a new code" waits for the countdown.
    const resend = document.getElementById('otpResend');
    if (resend) {
        let wait = Number(resend.dataset.wait || 0);
        const tick = () => {
            resend.disabled = wait > 0;
            resend.textContent = wait > 0 ? resend.dataset.label + ' (' + wait + 's)' : resend.dataset.label;
            if (wait-- > 0) setTimeout(tick, 1000);
        };
        tick();
    }
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            input.type = input.type === 'text' ? 'password' : 'text';
        });
    });
</script>
</body>
</html>
