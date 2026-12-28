<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kapamilya Login - OSCA Bansud</title>
    @include('partials.auth_head')
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => route('senior.login.form', [], false), 'backLabel' => 'Login ng senior'])

        <span class="lc-kicker">PARA SA KAPAMILYA</span>
        <h1>Mag-sign in bilang kapamilya</h1>
        <p class="lc-intro">Para sa kapamilyang inaprubahan ng barangay na tumulong sa senior: makita ang mga serbisyo at mag-apply para sa kanya.</p>

        @if(session('status'))
            <div class="au-alert is-ok"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>
        @endif
        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ route('family.login', [], false) }}" id="familyLoginForm">
            @csrf
            <div class="au-field">
                <label for="username">Username</label>
                <div class="au-input">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <input type="text" id="username" name="username" placeholder="Ang username na ginawa mo" required autocomplete="username" value="{{ old('username') }}">
                </div>
            </div>
            <div class="au-field">
                <label for="password">Password</label>
                <div class="au-input">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input type="password" id="password" name="password" placeholder="Ilagay ang iyong password" required autocomplete="current-password">
                    <button type="button" class="au-eye" data-password-toggle="password" aria-label="Ipakita ang password" title="Ipakita ang password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="au-btn"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Mag-sign in</button>
        </form>
        @include('partials.login_form_lock', ['form' => 'familyLoginForm', 'seconds' => $formLockSeconds ?? 0, 'message' => 'Mali ang username o password. Muling magagamit ang login form sa loob ng'])

        <div class="au-divider">o</div>
        <p class="lc-register">Wala pang family access? <a href="{{ route('family.register') }}">Humiling dito</a></p>
        <div class="lc-note">
            <span><i class="bi bi-people" aria-hidden="true"></i> Isang kapamilya bawat senior</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>

@include('family.partials.password_toggle')
@include('partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
