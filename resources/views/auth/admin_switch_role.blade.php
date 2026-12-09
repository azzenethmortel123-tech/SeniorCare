{{--
    Switch role (AdminAuthController::showSwitchRole): an Encoder who is also the System Admin moves between the two
    with the same account, after typing its password again. $name, $current, $target, $backUrl
--}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Switch to {{ $target }} - OSCA SeniorCare</title>
    @include('partials.auth_head')
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => $backUrl, 'backLabel' => 'Back to ' . $current])

        <span class="lc-kicker">SWITCH ROLE</span>
        <h1>Switch to {{ $target }}</h1>
        <p class="lc-intro">Hi, {{ $name }}. You are working as <strong>{{ $current }}</strong>. Type your password to continue as <strong>{{ $target }}</strong>. You can switch back any time from your profile.</p>

        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ route('admin.switch_role.submit') }}" autocomplete="off">
            @csrf
            <div class="au-field">
                <label for="switchPassword">Password</label>
                <div class="au-input">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input type="password" id="switchPassword" name="password" autocomplete="current-password" required autofocus>
                    <button type="button" class="au-eye" data-password-toggle="switchPassword" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>

            <button type="submit" class="au-btn"><i class="bi bi-arrow-left-right" aria-hidden="true"></i> Switch to {{ $target }}</button>
        </form>

        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> After {{ \App\Services\AdminPin::MAX_TRIES }} wrong passwords you sign in again</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>

<script>
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            input.type = input.type === 'text' ? 'password' : 'text';
        });
    });
</script>
</body>
</html>
