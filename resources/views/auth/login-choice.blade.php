<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Choose Login - SeniorCare</title>
    @include('partials.auth_head')
</head>
<body>
    <main class="lc-card">
        <div class="lc-top">
            <a href="{{ url('/') }}" class="lc-brand">
                <span class="lc-mark"><img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo"></span>
                <span><span class="lc-eyebrow">OSCA BANSUD</span><span class="lc-name">SeniorCare</span></span>
            </a>
            <a href="{{ url('/') }}" class="lc-home is-site-home">← Home</a>
        </div>

        <span class="lc-kicker">OFFICIAL PORTAL</span>
        <h1>Choose your login</h1>
        <p class="lc-intro">Piliin ang portal na tugma sa iyong account.</p>

        <a href="{{ url('admin/login') }}" class="lc-option">
            <span class="lc-icon" aria-hidden="true"><i class="bi bi-building"></i></span>
            <span><h2>Admin Portal</h2><p>OSCA Head, Encoder, System Admin, Federation President at Barangay Admin</p></span>
            <i class="bi bi-arrow-right lc-arrow" aria-hidden="true"></i>
        </a>
        <a href="{{ url('senior/login') }}" class="lc-option is-dark">
            <span class="lc-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
            <span><h2>Senior Citizen Portal</h2><p>Para sa mga rehistradong senior: serbisyo, request at records</p></span>
            <i class="bi bi-arrow-right lc-arrow" aria-hidden="true"></i>
        </a>

        <p class="lc-register">Wala pang account? <a href="{{ route('senior.register') }}">Magparehistro</a></p>
        @if(\Illuminate\Support\Facades\Route::has('family.login.form'))
            <p class="lc-register">Kapamilya ng senior? <a href="{{ route('family.login.form') }}">Mag-sign in bilang kapamilya</a></p>
        @endif
        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> Secure login</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>
@include('partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
