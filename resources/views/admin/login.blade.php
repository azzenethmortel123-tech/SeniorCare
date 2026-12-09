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

        {{-- The role (and the barangay of a Barangay Admin) must match the account. --}}
        <form method="POST" action="{{ route('admin.login.submit', [], false) }}" autocomplete="off" id="adminLoginForm">
            @csrf
            <div id="credentialStep">
                <div class="au-field">
                    <label for="roleInput">Role</label>
                    <div class="au-input">
                        <i class="bi bi-person-badge" aria-hidden="true"></i>
                        <select name="role" id="roleInput" required>
                            <option value="" disabled @selected(!old('role'))>Choose your role</option>
                            @foreach(\App\Services\AdminRoles::ROLES as $roleKey => [$roleLabel])
                                <option value="{{ $roleKey }}" @selected(old('role') === $roleKey)>{{ $roleLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="au-field" id="barangayField" @if(old('role') !== 'barangay_admin') hidden @endif>
                    <label for="barangayInput">Barangay</label>
                    <div class="au-input">
                        <i class="bi bi-house-door" aria-hidden="true"></i>
                        <select name="barangay_id" id="barangayInput" @if(old('role') !== 'barangay_admin') disabled @endif>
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
        const role = document.getElementById('roleInput');
        const field = document.getElementById('barangayField');
        const barangay = document.getElementById('barangayInput');
        function sync() {
            const show = role.value === 'barangay_admin';
            field.hidden = !show;
            barangay.disabled = !show;
            barangay.required = show;
        }
        role.addEventListener('change', sync);
        sync();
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
