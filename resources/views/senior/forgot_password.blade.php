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
        @include('partials.auth_top', ['backUrl' => route('senior.login.form', [], false), 'backLabel' => 'Back to login'])

        <span class="lc-kicker">SENIOR CITIZEN PORTAL</span>
        <h1>Forgot Password?</h1>
        <p class="lc-intro">Ilagay ang email na naka-register sa iyong account. Magpapadala kami ng bagong temporary password.</p>

        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ route('senior.password.email') }}">
            @csrf
            <div class="au-field">
                <label for="email">Registered email</label>
                <div class="au-input">
                    <i class="bi bi-envelope" aria-hidden="true"></i>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" placeholder="name@example.com" required autocomplete="email" autofocus>
                </div>
            </div>
            <button type="submit" class="au-btn"><i class="bi bi-send" aria-hidden="true"></i> Send Temporary Password</button>
        </form>

        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> Secure</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
