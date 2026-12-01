<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Senior Citizen Login - OSCA Bansud</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/osca-logo.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}">

    <style>
        :root {
            --primary-green: #225026;
            --sidebar-green: #18371b;
            --hover-green: #295b2e;
            --light-bg: #f4f6f9;
            --card-bg: #ffffff;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --card-border: #dfe7ee;
            --soft-green: #edf4ee;
            --soft-gold: #f4d03f;
            --shadow-soft: 0 12px 28px rgba(15, 23, 42, 0.08);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 36px 20px;
            background: linear-gradient(135deg, #17381a 0%, #1f4d29 35%, #225026 100%);
            color: var(--text-dark);
            font-family: 'Inter', Arial, sans-serif;
        }

        .auth-shell {
            width: min(1100px, 100%);
            background: var(--card-bg);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 10px;
            box-shadow: 0 22px 40px rgba(15, 23, 42, 0.2);
            overflow: hidden;
            display: grid;
            grid-template-columns: 1.1fr 1fr;
        }

        .brand-panel {
            background: linear-gradient(180deg, #17381a 0%, #1d4621 100%);
            padding: 38px 32px 28px;
            border-right: 1px solid rgba(255,255,255,0.12);
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .brand-panel-top {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .panel-badge {
            display: inline-flex;
            align-items: center;
            width: fit-content;
            padding: 6px 12px;
            border-radius: 999px;
            background: var(--soft-green);
            color: var(--primary-green);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .brand-header {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .brand-mark {
            width: 62px;
            height: 62px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(34, 80, 38, 0.08);
            border: 1px solid rgba(34, 80, 38, 0.18);
            color: var(--primary-green);
            font-size: 1.8rem;
        }

        .brand-mark img { width: 100%; height: 100%; object-fit: contain; border-radius: inherit; }

        .brand-header h1 {
            margin: 0;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: #fff;
        }

        .brand-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255,255,255,0.72);
            margin-bottom: 4px;
        }

        .brand-panel p {
            margin: 0;
            color: rgba(255,255,255,0.8);
            font-size: 0.96rem;
            line-height: 1.7;
            max-width: 420px;
        }

        .mini-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 14px;
            margin-top: 12px;
        }

        .mini-stat {
            background: rgba(255,255,255,0.06);
            border: 1px solid rgba(255,255,255,0.12);
            border-radius: 8px;
            padding: 14px 12px;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }

        .mini-stat .icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: rgba(255,255,255,0.1);
            color: #f4d03f;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-size: 1rem;
        }

        .mini-stat strong {
            display: block;
            font-size: 1rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 4px;
        }

        .mini-stat span {
            color: rgba(255,255,255,0.72);
            font-size: 0.74rem;
        }

        .brand-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: rgba(255,255,255,0.05);
            border: 1px solid rgba(255,255,255,0.1);
            border-radius: 8px;
            padding: 14px 16px;
            font-size: 0.72rem;
            color: rgba(255,255,255,0.72);
        }

        .brand-footer strong {
            color: #f4d03f;
            font-weight: 700;
        }

        .login-panel {
            background: #fff;
            padding: 32px 34px 28px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .panel-topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 26px;
        }

        .panel-tag {
            display: inline-flex;
            align-items: center;
            padding: 6px 10px;
            border-radius: 999px;
            background: rgba(34, 80, 38, 0.06);
            color: var(--primary-green);
            border: 1px solid rgba(34, 80, 38, 0.12);
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .ghost-link {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 0.8rem;
            font-weight: 600;
        }

        .ghost-link:hover {
            color: var(--primary-green);
        }

        .login-header {
            margin-bottom: 22px;
        }

        .login-header h2 {
            margin: 0 0 8px;
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: var(--text-dark);
        }

        .login-header p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.96rem;
        }

        .alert-custom {
            display: flex;
            align-items: flex-start;
            justify-content: center;
            gap: 10px;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 0.9rem;
            font-weight: 500;
            margin-bottom: 20px;
            text-align: center;
        }

        .alert-success {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #166534;
        }

        .alert-danger {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            color: var(--text-dark);
            font-size: 0.76rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .input-wrap {
            position: relative;
        }

        .input-wrap i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 1rem;
            pointer-events: none;
        }

        .form-control {
            width: 100%;
            background: #f8fafc;
            border: 1px solid #dfe7ee;
            border-radius: 12px;
            height: 52px;
            padding: 12px 44px 12px 42px;
            color: var(--text-dark);
            font-size: 0.96rem;
            transition: 0.2s ease;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            padding: 0;
            border: 0;
            background: transparent;
            color: #77a17d;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }

        .password-toggle:hover,
        .password-toggle:focus-visible {
            color: #225026;
        }

        .form-control:focus {
            background: #fff;
            border-color: rgba(34, 80, 38, 0.5);
            box-shadow: 0 0 0 4px rgba(34, 80, 38, 0.08);
            outline: none;
        }

        .btn-login {
            width: 100%;
            height: 52px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--sidebar-green) 100%);
            color: #fff;
            font-weight: 700;
            font-size: 0.98rem;
            letter-spacing: 0.02em;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 24px rgba(34, 80, 38, 0.18);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 28px rgba(34, 80, 38, 0.2);
        }

        .divider {
            display: flex;
            align-items: center;
            gap: 16px;
            margin: 22px 0 18px;
            color: var(--text-muted);
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .divider::before,
        .divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: #e4ebf1;
        }

        .footer-actions {
            text-align: center;
        }

        .register-link {
            color: var(--text-muted);
            font-size: 0.92rem;
        }

        .register-link a {
            color: var(--primary-green);
            font-weight: 700;
            text-decoration: none;
        }

        .register-link a:hover {
            text-decoration: underline;
        }

        .back-home {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-top: 16px;
            color: var(--text-muted);
            text-decoration: none;
            font-size: 0.88rem;
            font-weight: 600;
        }

        .back-home:hover {
            color: var(--primary-green);
        }

        @media (max-width: 900px) {
            .auth-shell {
                grid-template-columns: 1fr;
                max-width: 520px;
            }

            .brand-panel {
                border-right: none;
                border-bottom: 1px solid var(--card-border);
            }

            .mini-stats {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 520px) {
            body {
                padding: 18px 12px;
            }

            .brand-panel,
            .login-panel {
                padding-left: 22px;
                padding-right: 22px;
            }

            .login-header h2 {
                font-size: 1.6rem;
            }
        }

        /* Compact light-green member login */
        body {
            padding: 24px 16px;
            background: #dcefe0 url('{{ asset('assets/img/osca_office.jpg') }}') center center / cover no-repeat fixed;
        }

        .auth-shell {
            display: block;
            width: min(390px, 100%);
            background: #edf7ef;
            border: 1px solid #c9dfcd;
            border-radius: 8px;
            box-shadow: 0 14px 32px rgba(28, 72, 37, 0.24);
        }

        .brand-panel {
            min-height: 0;
            padding: 24px 28px 8px;
            background: #dcefe0;
            border: 0;
            color: #234d2c;
            text-align: center;
        }

        .brand-panel-top {
            gap: 10px;
            align-items: center;
        }

        .panel-badge {
            padding: 5px 10px;
            border-radius: 999px;
            background: #f7fcf8;
            color: #477b50;
            border: 1px solid #c9dfcd;
            font-size: 0.64rem;
        }

        .brand-header {
            justify-content: center;
            gap: 10px;
        }

        .brand-mark {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: #f7fcf8;
            border: 1px solid #b9d6bd;
            color: #4d8b58;
            font-size: 1.45rem;
        }

        .brand-header h1 {
            font-size: 1.45rem;
            color: #234d2c;
            letter-spacing: 0.02em;
        }

        .brand-eyebrow {
            color: #5b8062;
            font-size: 0.62rem;
        }

        .brand-panel p,
        .brand-footer,
        .mini-stats {
            display: none;
        }

        .login-panel {
            padding: 10px 28px 24px;
            background: #edf7ef;
        }

        .panel-topbar {
            margin-bottom: 16px;
        }

        .panel-tag {
            padding: 5px 9px;
            background: #f7fcf8;
            color: #477b50;
            border: 1px solid #c9dfcd;
            font-size: 0.64rem;
        }

        .ghost-link,
        .back-home {
            color: #607a65;
            font-size: 0.78rem;
        }

        .login-header {
            margin-bottom: 16px;
        }

        .login-header h2 {
            font-size: 1.45rem;
            color: #234d2c;
            margin-bottom: 5px;
        }

        .login-header p {
            color: #6b8170;
            font-size: 0.78rem;
        }

        .alert-custom {
            border-radius: 8px;
            padding: 9px 11px;
            margin-bottom: 14px;
            font-size: 0.78rem;
        }

        .form-group {
            margin-bottom: 12px;
        }

        .form-label {
            margin-bottom: 5px;
            color: #46664c;
            font-size: 0.68rem;
        }

        .form-control {
            height: 40px;
            padding: 8px 12px 8px 38px;
            border: 1px solid #c9dfcd;
            border-radius: 8px;
            background: #fff;
            font-size: 0.82rem;
        }

        .input-wrap i {
            left: 13px;
            color: #77a17d;
            font-size: 0.9rem;
        }

        .form-control:focus {
            border-color: #72a27a;
            box-shadow: 0 0 0 3px rgba(114, 162, 122, 0.14);
        }

        .btn-login {
            height: 40px;
            border-radius: 8px;
            background: #4d8b58;
            font-size: 0.84rem;
            box-shadow: 0 6px 14px rgba(77, 139, 88, 0.18);
        }

        .btn-login:hover {
            background: #3f7649;
            box-shadow: 0 8px 16px rgba(77, 139, 88, 0.22);
        }

        .divider {
            margin: 16px 0 12px;
            color: #78917c;
            font-size: 0.66rem;
        }

        .register-link {
            color: #6b8170;
            font-size: 0.78rem;
        }

        .register-link a {
            color: #3f7649;
        }

        @media (max-width: 520px) {
            .auth-shell { width: min(360px, 100%); }
            .brand-panel { padding: 20px 22px 6px; }
            .login-panel { padding: 8px 22px 20px; }
            .brand-mark { width: 46px; height: 46px; font-size: 1.3rem; }
            .brand-header h1 { font-size: 1.3rem; }
            .login-header h2 { font-size: 1.3rem; }
        }
    </style>
</head>
<body>

<div class="auth-shell">
    <aside class="brand-panel">
        <div class="brand-panel-top">
            <span class="panel-badge">Official Portal</span>

            <div class="brand-header">
                <div class="brand-mark"><img src="{{ asset('assets/img/osca-logo.png') }}" alt="OSCA SeniorCare logo"></div>
                <div>
                    <div class="brand-eyebrow">OSCA Bansud</div>
                    <h1>SeniorCare</h1>
                </div>
            </div>

            <p>
                Secure access to your records, application status, health updates, and available benefits from the OSCA senior portal.
            </p>

            <div class="mini-stats">
                <div class="mini-stat">
                    <div class="icon"><i class="bi bi-file-earmark-text"></i></div>
                    <strong>Services</strong>
                    <span>Application tracking</span>
                </div>
                <div class="mini-stat">
                    <div class="icon"><i class="bi bi-shield-check"></i></div>
                    <strong>Verified</strong>
                    <span>Secure member access</span>
                </div>
                <div class="mini-stat">
                    <div class="icon"><i class="bi bi-calendar-heart"></i></div>
                    <strong>Support</strong>
                    <span>Assistance & reports</span>
                </div>
            </div>
        </div>

        <div class="brand-footer">
            <span>Portal status</span>
            <strong>Active</strong>
        </div>
    </aside>

    <main class="login-panel">
        <div class="panel-topbar">
            <span class="panel-tag">Member Access</span>
            <a href="{{ url('/') }}" class="ghost-link"><i class="bi bi-house-door"></i> Home</a>
        </div>

        <div class="login-header">
            <h2>Welcome</h2>
            <p>Sign in to continue to your OSCA dashboard.</p>
        </div>

        @if(session('status'))
            <div class="alert-custom alert-success">
                <i class="bi bi-check-circle-fill mt-1"></i>
                <div>{{ session('status') }}</div>
            </div>
        @endif

        @if($errors->has('archived'))
            <div class="alert-custom alert-danger" role="alert">
                <i class="bi bi-person-x-fill mt-1"></i>
                <div>You are no longer eligible to use SeniorCare. If this is a mistake, file a complaint
                    <a href="#" data-help-open data-help-category="archived" data-help-source="archived" style="font-weight:700;text-decoration:underline;">here</a>.</div>
            </div>
        @endif

        @if($errors->any() && ! $errors->has('unlock') && ! $errors->has('archived'))
            <div class="alert-custom alert-danger">
                <i class="bi bi-exclamation-triangle-fill mt-1"></i>
                <div>{{ $errors->first() }}</div>
            </div>
        @endif

        <form method="POST" action="{{ route('senior.login', [], false) }}">
            @csrf

            <div class="form-group">
                <label for="username" class="form-label">Username</label>
                <div class="input-wrap">
                    <i class="bi bi-person"></i>
                    <input type="text" id="username" name="username" class="form-control"
                           placeholder="Enter your username" required autocomplete="username"
                           value="{{ old('username') }}">
                </div>
            </div>

            <div class="form-group">
                <label for="password" class="form-label">Password</label>
                <div class="input-wrap">
                    <i class="bi bi-lock"></i>
                    <input type="password" id="password" name="password" class="form-control"
                           placeholder="Enter your password" required autocomplete="current-password">
                    <button type="button" class="password-toggle" data-password-toggle="password" aria-label="Show password" title="Show password">
                        <i class="bi bi-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right"></i>
                Sign In
            </button>

            <div class="text-end mt-3">
                <a href="{{ route('senior.password.request', [], false) }}" class="ghost-link">
                    <i class="bi bi-key"></i> Forgot password?
                </a>
            </div>
        </form>

        <p class="unlock-hint">
            <i class="bi bi-lock"></i> Locked account?
            <button type="button" class="unlock-link" id="openUnlockDialog" aria-haspopup="dialog">Request unlock here</button>
        </p>

        <dialog class="unlock-dialog" id="unlockDialog" aria-labelledby="unlockDialogTitle">
            <form method="POST" action="{{ route('senior.unlock.request', [], false) }}">
                @csrf
                <div class="unlock-dialog-head">
                    <h3 id="unlockDialogTitle"><i class="bi bi-unlock"></i> Request account unlock</h3>
                    <button type="button" class="unlock-close" data-close-unlock aria-label="Close">&times;</button>
                </div>
                <p class="small text-muted mb-3">Kung na-lock ang account matapos ang 3 maling attempts, ipadala ang request na ito. Susuriin ito ng System Admin.</p>
                @if($errors->has('unlock'))
                    <div class="alert-custom alert-danger mb-3"><i class="bi bi-exclamation-triangle-fill mt-1"></i><div>{{ $errors->first('unlock') }}</div></div>
                @endif
                <div class="form-group mb-3">
                    <label for="unlockUsername" class="form-label">Username</label>
                    <div class="input-wrap">
                        <i class="bi bi-person"></i>
                        <input type="text" id="unlockUsername" name="username" class="form-control" placeholder="Enter your username" value="{{ old('username') }}" required>
                    </div>
                </div>
                <div class="form-group mb-3">
                    <label for="unlockReason" class="form-label">Reason (optional)</label>
                    <textarea id="unlockReason" name="reason" class="form-control" rows="3" maxlength="500" placeholder="Briefly explain your request"></textarea>
                </div>
                <div class="d-flex gap-2 justify-content-end">
                    <button type="button" class="btn btn-outline-secondary" data-close-unlock>Cancel</button>
                    <button type="submit" class="btn btn-success"><i class="bi bi-send me-1"></i> Send request</button>
                </div>
            </form>
        </dialog>

        <div class="divider">or</div>

        <div class="footer-actions">
            <div class="register-link">
                No account yet? <a href="{{ route('senior.register') }}">Register here</a>
            </div>

            <a href="{{ route('login.choice', [], false) }}" class="back-home">
                <i class="bi bi-arrow-left"></i>
                Back to portal selection
            </a>
        </div>
    </main>
</div>

<style>
    .unlock-hint { margin: 18px 0 0; color: #64748b; font-size: .88rem; text-align: center; }
    .unlock-link { padding: 0; border: 0; background: none; color: #1e4d23; font-weight: 700; text-decoration: underline; text-underline-offset: 3px; cursor: pointer; }
    .unlock-link:hover { color: #123015; }
    .unlock-dialog { width: min(440px, calc(100vw - 32px)); padding: 22px; border: 1px solid #dbe5dc; border-radius: 16px; box-shadow: 0 24px 60px rgba(13, 36, 15, .28); }
    .unlock-dialog::backdrop { background: rgba(15, 23, 42, .5); }
    .unlock-dialog-head { display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px; }
    .unlock-dialog-head h3 { margin: 0; color: #123015; font-size: 1.1rem; font-weight: 800; }
    .unlock-dialog-head h3 i { color: #d97706; }
    .unlock-close { width: 34px; height: 34px; border: 0; border-radius: 50%; background: #f1f5f2; color: #334155; font-size: 1.3rem; line-height: 1; }
</style>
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
