<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Citizen Login - OSCA Bansud</title>
    @include('partials.auth_head')
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => route('login.choice', [], false), 'backLabel' => 'Login options'])

        <span class="lc-kicker">SENIOR CITIZEN PORTAL</span>
        <h1>Welcome</h1>
        <p class="lc-intro">Mag-sign in para makita ang iyong mga serbisyo, request at records.</p>

        @if(session('status'))
            <div class="au-alert is-ok"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>
        @endif

        @if($errors->has('archived'))
            <div class="au-alert" role="alert">
                <i class="bi bi-person-x"></i>
                <span>You are no longer eligible to use SeniorCare. If this is a mistake, file a complaint
                    <a href="#" data-help-open data-help-category="archived" data-help-source="archived">here</a>.</span>
            </div>
        @endif

        @if($errors->any() && ! $errors->has('unlock') && ! $errors->has('archived'))
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first() }}</span></div>
        @endif

        <form method="POST" action="{{ route('senior.login', [], false) }}" id="seniorLoginForm">
            @csrf
            <div class="au-field">
                <label for="username">Username o OSCA ID</label>
                <div class="au-input">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <input type="text" id="username" name="username" placeholder="Username o OSCA ID number" required autocomplete="username" value="{{ old('username') }}">
                </div>
            </div>
            <div class="au-field">
                <label for="password">Password</label>
                <div class="au-input">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input type="password" id="password" name="password" placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="au-eye password-toggle" data-password-toggle="password" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button>
                </div>
            </div>
            <button type="submit" class="au-btn"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Sign In</button>
        </form>
        @include('partials.login_form_lock', ['form' => 'seniorLoginForm', 'seconds' => $formLockSeconds ?? 0, 'message' => 'Mali ang username/OSCA ID o password. Muling magagamit ang login form sa loob ng'])

        <div class="au-links">
            <a href="{{ route('senior.password.request', [], false) }}">Forgot password?</a>
            <span>Locked account? <button type="button" class="au-linkbtn unlock-link" id="openUnlockDialog" aria-haspopup="dialog">Request unlock here</button></span>
        </div>

        <div class="au-divider">or</div>
        <p class="lc-register">Wala pang account? <a href="{{ route('senior.register') }}">Magparehistro</a></p>
        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> Secure login</span>
            <span>Data Privacy Act of 2012</span>
        </div>

        <dialog class="au-dialog" id="unlockDialog" aria-labelledby="unlockDialogTitle">
            <form method="POST" action="{{ route('senior.unlock.request', [], false) }}">
                @csrf
                <div class="au-dialog-head">
                    <h3 id="unlockDialogTitle">Request account unlock</h3>
                    <button type="button" class="au-close" data-close-unlock aria-label="Close">&times;</button>
                </div>
                <p class="lc-intro">Kung na-lock ang account matapos ang 3 maling attempts, ipadala ang request na ito. Susuriin ito ng System Admin.</p>
                @if($errors->has('unlock'))
                    <div class="au-alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first('unlock') }}</span></div>
                @endif
                <div class="au-field">
                    <label for="unlockUsername">Username o OSCA ID</label>
                    <div class="au-input">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <input type="text" id="unlockUsername" name="username" placeholder="Username o OSCA ID number" value="{{ old('username') }}" required>
                    </div>
                </div>
                <div class="au-field">
                    <label for="unlockReason">Reason (optional)</label>
                    <textarea id="unlockReason" name="reason" rows="3" maxlength="500" placeholder="Briefly explain your request"></textarea>
                </div>
                <div class="au-row">
                    <button type="button" class="au-btn is-light" data-close-unlock>Cancel</button>
                    <button type="submit" class="au-btn"><i class="bi bi-send" aria-hidden="true"></i> Send request</button>
                </div>
            </form>
        </dialog>
    </main>

<script>
    (() => {
        const dialog = document.getElementById('unlockDialog');
        const open = () => { dialog.showModal(); document.getElementById('unlockUsername').focus(); };
        document.getElementById('openUnlockDialog').addEventListener('click', open);
        dialog.querySelectorAll('[data-close-unlock]').forEach((button) => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
        @if($errors->has('unlock'))
            open();
        @endif
    })();

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            const icon = button.querySelector('i');
            const showing = input.type === 'text';
            input.type = showing ? 'password' : 'text';
            icon.classList.toggle('bi-eye', showing);
            icon.classList.toggle('bi-eye-slash', !showing);
            button.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
            button.setAttribute('title', showing ? 'Show password' : 'Hide password');
        });
    });
</script>

@include('partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
