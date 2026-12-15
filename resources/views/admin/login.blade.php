<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - SeniorCare</title>
    @include('partials.auth_head')
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => route('login.choice', [], false), 'backLabel' => 'Login options'])

        <span class="lc-kicker">ADMIN PORTAL</span>
        <h1>Admin Login</h1>
        <p class="lc-intro">Secure access for OSCA administrators. Choose your role, then sign in.</p>

        @if(session('status'))
            <div class="au-alert is-ok"><i class="bi bi-check-circle"></i><span>{{ session('status') }}</span></div>
        @endif
        @if($errors->hasAny(['login', 'role', 'barangay_id']))
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first('login') ?: ($errors->first('role') ?: $errors->first('barangay_id')) }}</span></div>
        @endif

        {{-- Step 1: every role as a card. Step 2: the chosen role, its barangay (Barangay Admin), username and password.
             The role and barangay must match the account. --}}
        @php
            $roles = \App\Services\AdminRoles::ROLES;
            $chosenRole = array_key_exists((string) old('role'), $roles) ? old('role') : null;
        @endphp
        <form method="POST" action="{{ route('admin.login.submit', [], false) }}" autocomplete="off" id="adminLoginForm">
            @csrf
            <input type="hidden" name="role" id="roleInput" value="{{ $chosenRole }}">

            <div data-step="role" @if($chosenRole) hidden @endif>
                <p style="margin:0 0 10px;font-size:15px;font-weight:500">Choose your role</p>
                <div class="al-roles">
                    @foreach($roles as $roleKey => [$roleLabel, $roleNote, $roleIcon])
                        <button type="button" class="al-role" data-role-choice="{{ $roleKey }}" data-label="{{ $roleLabel }}" data-icon="{{ $roleIcon }}">
                            <span class="lc-icon" aria-hidden="true"><i class="bi {{ $roleIcon }}"></i></span>
                            <span><strong>{{ $roleLabel }}</strong><small>{{ $roleNote }}</small></span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="credentialStep" data-step="sign-in" @unless($chosenRole) hidden @endunless>
                <div class="al-chosen">
                    <span class="lc-icon" aria-hidden="true"><i class="bi {{ $chosenRole ? $roles[$chosenRole][2] : 'bi-person-badge' }}" data-chosen-icon></i></span>
                    <div><span>Signing in as</span><strong data-chosen-label>{{ $chosenRole ? $roles[$chosenRole][0] : '' }}</strong></div>
                    <button type="button" class="al-change" data-role-change><i class="bi bi-arrow-left-right"></i> Change</button>
                </div>
                <div class="au-field" id="barangayField" @if($chosenRole !== 'barangay_admin') hidden @endif>
                    <label for="barangayInput">Barangay</label>
                    <div class="au-input">
                        <i class="bi bi-house-door" aria-hidden="true"></i>
                        <select name="barangay_id" id="barangayInput" @if($chosenRole !== 'barangay_admin') disabled @else required @endif>
                            <option value="" disabled @selected(!old('barangay_id'))>Choose your barangay</option>
                            @foreach($barangays ?? [] as $barangay)
                                <option value="{{ $barangay->id }}" @selected((string) old('barangay_id') === (string) $barangay->id)>{{ $barangay->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="au-field">
                    <label for="usernameInput">Username</label>
                    <div class="au-input">
                        <i class="bi bi-person" aria-hidden="true"></i>
                        <input type="text" name="username" id="usernameInput" required placeholder="Enter your username" value="{{ old('username') }}" autocomplete="username">
                    </div>
                </div>
                <div class="au-field">
                    <label for="passwordInput">Password</label>
                    <div class="au-input">
                        <i class="bi bi-key" aria-hidden="true"></i>
                        <input type="password" name="password" id="passwordInput" required placeholder="••••••••" autocomplete="current-password">
                        <button type="button" class="au-eye password-toggle" data-password-toggle="passwordInput" aria-label="Show password" title="Show password"><i class="bi bi-eye"></i></button>
                    </div>
                </div>
                <label id="rememberDeviceField" class="d-flex align-items-start gap-2 small mb-3"
                       @if($chosenRole !== 'system_admin') hidden @endif>
                    <input type="checkbox" name="remember_device" value="1" class="mt-1"
                           @checked($chosenRole === 'system_admin' && old('remember_device'))
                           @if($chosenRole !== 'system_admin') disabled @endif>
                    <span><strong>Remember this device for 30 days</strong><br><span class="text-muted">Use this only on a private device. You can sign it out later in System Admin.</span></span>
                </label>
                <button type="submit" class="au-btn"><i class="bi bi-box-arrow-in-right" aria-hidden="true"></i> Log In</button>
            </div>
        </form>
        @include('partials.login_form_lock', ['form' => 'adminLoginForm', 'seconds' => $formLockSeconds ?? 0, 'message' => 'Wrong username or password. The login form opens again in'])

        <div class="lc-note">
            <span><i class="bi bi-lock" aria-hidden="true"></i> Secure login</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>

<script>
    (function () {
        const form = document.getElementById('adminLoginForm');
        const role = document.getElementById('roleInput');
        const pickStep = form.querySelector('[data-step="role"]');
        const signStep = form.querySelector('[data-step="sign-in"]');
        const field = document.getElementById('barangayField');
        const barangay = document.getElementById('barangayInput');
        const rememberField = document.getElementById('rememberDeviceField');
        const rememberCheckbox = rememberField.querySelector('input[name="remember_device"]');
        function show(key, label, icon) {
            role.value = key;
            pickStep.hidden = Boolean(key);
            signStep.hidden = !key;
            const isBarangay = key === 'barangay_admin';
            field.hidden = !isBarangay;
            barangay.disabled = !isBarangay;
            barangay.required = isBarangay;
            const isSystemAdmin = key === 'system_admin';
            rememberField.hidden = !isSystemAdmin;
            rememberCheckbox.disabled = !isSystemAdmin;
            if (!isSystemAdmin) rememberCheckbox.checked = false;
            if (!key) return;
            form.querySelector('[data-chosen-label]').textContent = label;
            form.querySelector('[data-chosen-icon]').className = 'bi ' + icon;
            (isBarangay ? barangay : document.getElementById('usernameInput')).focus();
        }
        form.querySelectorAll('[data-role-choice]').forEach(function (button) {
            button.addEventListener('click', function () { show(button.dataset.roleChoice, button.dataset.label, button.dataset.icon); });
        });
        form.querySelector('[data-role-change]').addEventListener('click', function () {
            show('', '', '');
            form.querySelector('[data-role-choice]').focus();
        });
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
</body>
</html>
