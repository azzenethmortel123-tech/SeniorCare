<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Registration - OSCA Bansud</title>
    @include('partials.auth_head')
    <style>
        .rg-ways { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 12px; }
        .rg-way { display: inline-flex; gap: 6px; align-items: center; padding: 8px 16px; border: 1px solid var(--gold); border-radius: 999px; background: var(--gold); color: var(--green); font-size: 14px; font-weight: 600; text-decoration: none; }
        .rg-way:hover { background: #b8923d; color: var(--green); }
        .rg-way.is-outline { background: transparent; color: var(--cream); }
        .rg-way.is-outline:hover { background: rgba(247, 241, 227, .1); color: var(--cream); }
        .lc-option.is-split { cursor: default; }
        .lc-option.is-split:hover { transform: none; box-shadow: none; }
    </style>
</head>
<body>
    {{-- First step of senior registration: pick the kind of registration. Same look as the login choice page. --}}
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => route('senior.login.form', [], false), 'backLabel' => 'Sign in'])

        <span class="lc-kicker">SENIOR REGISTRATION</span>
        <h1>Registration Type</h1>
        <p class="lc-intro">Piliin ang tumutugma sa iyo.</p>

        {{-- A new member chooses: fill in the form online, or print the form and bring it. --}}
        <div class="lc-option is-dark is-split">
            <span class="lc-icon" aria-hidden="true"><i class="bi bi-person-plus"></i></span>
            <span>
                <h2>New OSCA member</h2>
                <p>Wala ka pang OSCA ID. Magpaparehistro ka sa unang pagkakataon.</p>
                <span class="rg-ways">
                    <a href="{{ route('senior.register', ['type' => 'new'], false) }}" class="rg-way"><i class="bi bi-laptop"></i> Online</a>
                    <a href="{{ route('senior.register.printed', [], false) }}" class="rg-way is-outline"><i class="bi bi-printer"></i> Printed form</a>
                </span>
            </span>
        </div>
        <a href="{{ route('senior.register', ['type' => 'transfer'], false) }}" class="lc-option">
            <span class="lc-icon" aria-hidden="true"><i class="bi bi-arrow-left-right"></i></span>
            <span><h2>Transfer</h2><p>Lumipat ka sa Bansud mula sa ibang bayan o lungsod. Bibigyan ka ng bagong OSCA ID.</p></span>
            <i class="bi bi-arrow-right lc-arrow" aria-hidden="true"></i>
        </a>
        <a href="{{ route('senior.register.record', [], false) }}" class="lc-option">
            <span class="lc-icon" aria-hidden="true"><i class="bi bi-person-vcard"></i></span>
            <span><h2>Existing OSCA record</h2><p>Nakatala ka na sa OSCA Bansud pero wala ka pang online account.</p></span>
            <i class="bi bi-arrow-right lc-arrow" aria-hidden="true"></i>
        </a>

        <p class="lc-register">May account ka na? <a href="{{ route('senior.login.form', [], false) }}">Mag-sign in</a></p>
    </main>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
