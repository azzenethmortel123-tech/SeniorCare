{{--
    Admin PIN (App\Services\AdminPin).
    $mode: enter (after the password), setup (first sign-in), unlock (after the pages locked when idle),
           change / setup-signed-in (from the profile box)
    $name, $action, $backUrl (only change / setup-signed-in), $tries (left on enter and unlock)
--}}
@php
    $copy = [
        'enter' => ['ADMIN PORTAL', 'Enter your PIN', 'Hi, ' . $name . '. ' . (session('admin_pin.new_device') ? 'This is a new device for your account, so type your PIN to finish signing in. After this it is asked only when the screen locks.' : 'Type your PIN to finish signing in.'), 'Continue', 'bi-box-arrow-in-right'],
        'setup' => ['ADMIN PORTAL', 'Set your PIN', 'Hi, ' . $name . '. Make a 4 to 6 digit PIN. You will type it when the screen locks after you are idle.', 'Save PIN and continue', 'bi-check2-circle'],
        'unlock' => ['SCREEN LOCKED', 'Welcome back', 'The admin pages locked because there was no activity. Type your PIN to go on, ' . $name . '.', 'Unlock', 'bi-unlock'],
        'change' => ['MY ACCOUNT', 'Change your PIN', 'Type your current PIN, then the new one twice.', 'Change PIN', 'bi-check2-circle'],
        'setup-signed-in' => ['MY ACCOUNT', 'Set your PIN', 'Make a 4 to 6 digit PIN. You will type it when the screen locks after you are idle.', 'Save PIN', 'bi-check2-circle'],
    ][$mode];
    [$kicker, $title, $intro, $button, $icon] = $copy;
    $newPin = in_array($mode, ['setup', 'change', 'setup-signed-in'], true);
    // The sign-in and the lock screen cannot be left with the browser's Back button.
    $noBack = in_array($mode, ['enter', 'setup', 'unlock'], true);
    $pinField = fn (string $name, string $label, bool $focus = false) => [$name, $label, $focus];
    $fields = match (true) {
        $mode === 'change' => [$pinField('current_pin', 'Current PIN', true), $pinField('pin', 'New PIN'), $pinField('pin_confirmation', 'Type the new PIN again')],
        $newPin => [$pinField('pin', 'New PIN', true), $pinField('pin_confirmation', 'Type the PIN again')],
        default => [$pinField('pin', 'PIN', true)],
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - OSCA SeniorCare</title>
    @include('partials.auth_head')
    <style>
        .pin-input { font-size: 1.5rem; font-weight: 800; letter-spacing: .45em; text-align: center; padding-left: .45em; }
        .pin-foot { display: flex; align-items: center; justify-content: space-between; gap: .75rem; margin-top: 1rem; font-size: .92rem; flex-wrap: wrap; }
        .pin-foot form { margin: 0; }
    </style>
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => $backUrl ?? false, 'backLabel' => 'Back'])

        <span class="lc-kicker">{{ $kicker }}</span>
        <h1>{{ $title }}</h1>
        <p class="lc-intro">{{ $intro }}</p>
        @if(in_array($mode, ['enter', 'setup'], true) && session('admin_pin.remember_device'))
            <p class="small text-muted">This browser will stay signed in for up to {{ \App\Services\AdminDeviceSessions::REMEMBER_DAYS }} days.</p>
        @endif

        @if(session('status'))
            <div class="au-alert is-ok" role="status"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>
        @endif
        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ $action }}" autocomplete="off" id="pinForm">
            @csrf
            @foreach($fields as [$field, $label, $focus])
                <div class="au-field">
                    <label for="{{ $field }}">{{ $label }}</label>
                    <div class="au-input">
                        <i class="bi bi-key" aria-hidden="true"></i>
                        <input type="password" id="{{ $field }}" name="{{ $field }}" class="pin-input" inputmode="numeric" pattern="\d{4,6}" minlength="4" maxlength="6"
                               autocomplete="off" required placeholder="••••" @if($focus) autofocus @endif>
                        <button type="button" class="au-eye password-toggle" data-password-toggle="{{ $field }}" aria-label="Show PIN" title="Show PIN"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
            @endforeach
            @if($newPin)
                <p class="text-muted small mb-3">4 to 6 digits. Not the same digit (1111) or digits in order (1234).</p>
            @endif

            <button type="submit" class="au-btn"><i class="bi {{ $icon }}" aria-hidden="true"></i> {{ $button }}</button>
        </form>

        @if(in_array($mode, ['enter', 'unlock'], true))
            <div class="pin-foot">
                <span class="text-muted">Forgot your PIN? Ask the System Admin to reset your password; the PIN is cleared with it.</span>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit" class="au-linkbtn">{{ $mode === 'unlock' ? 'Sign out' : 'Use another account' }}</button>
                </form>
            </div>
        @endif

        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> {{ in_array($mode, ['enter', 'unlock'], true) ? 'After ' . \App\Services\AdminPin::MAX_TRIES . ' wrong PINs you sign in again' : 'Keep your PIN to yourself' }}</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>

<script>
    // Digits only.
    document.querySelectorAll('.pin-input').forEach((input) => {
        input.addEventListener('input', () => { input.value = input.value.replace(/\D+/g, '').slice(0, 6); });
    });
    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.getElementById(button.dataset.passwordToggle);
            input.type = input.type === 'text' ? 'password' : 'text';
        });
    });
    @if($noBack)
    // The Back button stays on this page.
    history.pushState(null, '', location.href);
    window.addEventListener('popstate', () => history.pushState(null, '', location.href));
    @endif
    @if($mode === 'unlock')
    // One lock for all tabs: the other admin tabs lock too, and this page goes on when another tab is unlocked.
    try { localStorage.setItem('osca_admin_locked', '1'); } catch (e) { /* private mode */ }
    window.addEventListener('storage', (event) => {
        if (event.key === 'osca_admin_locked' && event.newValue === '0') location.reload();
    });
    @endif
</script>
</body>
</html>
