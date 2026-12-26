<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - OSCA SeniorCare</title>
    @include('partials.auth_head')
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => route('senior.login.form', [], false), 'backLabel' => 'Bumalik sa login'])

        <span class="lc-kicker">SENIOR CITIZEN PORTAL</span>
        <h1>Nakalimutan ang Password?</h1>
        <p class="lc-intro">Ilagay ang email o cellphone number na naka-register sa iyong account. Magpapadala kami ng 6-digit na code para makagawa ka ng bagong password.</p>

        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ route('senior.password.email') }}">
            @csrf
            <div class="au-field">
                <label for="contact">Email o cellphone number</label>
                <div class="au-input">
                    <i class="bi bi-person-badge" aria-hidden="true"></i>
                    <input type="text" id="contact" name="contact" value="{{ old('contact') }}" placeholder="name@example.com o 0917 123 4567" required autocomplete="username" autofocus>
                </div>
            </div>
            <button type="submit" class="au-btn"><i class="bi bi-send" aria-hidden="true"></i> Ipadala ang code</button>
        </form>

        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> Secure</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
