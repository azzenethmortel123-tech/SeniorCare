<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrative Portal - SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/osca-logo.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f2d19;
            --brand-green: #2f5f37;
            --brand-green-deep: #183c23;
            --brand-green-soft: #edf7ef;
            --brand-gold: #f4d262;
            --brand-gold-soft: #f7e7a7;
            --card-white: rgba(255, 255, 255, 0.96);
            --text-dark: #1e293b;
            --text-soft: #5f6f7d;
            --border-soft: #dfeae0;
            --shadow-soft: 0 24px 60px rgba(11, 26, 18, 0.25);
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 22px;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #17381a url('{{ asset('assets/img/osca_office.jpg') }}') center center / cover no-repeat fixed;
            color: var(--text-dark);
        }

        .login-card {
            width: min(980px, 100%);
            min-height: 560px;
            background: #ffffff;
            border: 1px solid rgba(255,255,255,0.26);
            border-radius: 18px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
        }

        .brand-side {
            position: relative;
                background: #173d23;
            color: #fff;
            padding: 44px 36px 32px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            text-align: center;
            min-height: 560px;
        }

        .brand-side::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 6px;
              height: 100%;
              background: var(--brand-gold);
        }

        .brand-logo {
            width: 108px;
            height: 108px;
            border-radius: 20px;
            background: rgba(244, 210, 98, 0.12);
            border: 2px solid rgba(244, 210, 98, 0.42);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 22px;
            box-shadow: inset 0 0 0 1px rgba(255,255,255,0.08);
        }

        .brand-logo i {
            font-size: 3.3rem;
            color: var(--brand-gold);
        }

        .brand-logo img { width: 100%; height: 100%; object-fit: contain; border-radius: inherit; }

        .brand-title {
            margin: 0;
            font-size: clamp(1.8rem, 2.3vw, 2.5rem);
            font-weight: 800;
            letter-spacing: 2px;
            line-height: 1.1;
        }

        .brand-subtitle {
            margin: 8px 0 0;
            font-size: 0.72rem;
            letter-spacing: 2.5px;
            text-transform: uppercase;
            color: rgba(255,255,255,0.7);
        }

        .brand-tagline {
            margin-top: 26px;
            max-width: 280px;
            font-size: 0.96rem;
            line-height: 1.6;
            color: rgba(255,255,255,0.76);
        }

        .copyright-text {
            font-size: 0.72rem;
            color: rgba(255,255,255,0.55);
            letter-spacing: 0.04em;
        }

        .form-side {
            background: rgba(248, 251, 249, 0.98);
            padding: 50px 46px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .form-title {
            margin: 0 0 8px;
            font-size: clamp(2rem, 2.4vw, 2.7rem);
            font-weight: 800;
            color: var(--text-dark);
            letter-spacing: -0.04em;
        }

        .form-subtitle {
            margin: 0 0 26px;
            color: var(--text-soft);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            color: #475569;
            letter-spacing: 0.02em;
        }

        .input-group {
            display: flex;
            align-items: stretch;
            margin-bottom: 18px;
        }

        .input-group-text {
            min-width: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f8fafb;
            border: 1.5px solid var(--border-soft);
            border-right: none;
            border-radius: 12px 0 0 12px;
            color: #6b7280;
            font-size: 1rem;
        }

        .form-control,
        .form-select {
            width: 100%;
            height: 52px;
            border: 1.5px solid var(--border-soft);
            border-left: none;
            border-radius: 0 12px 12px 0;
            background: #f8fafb;
            color: var(--text-dark);
            font-size: 0.96rem;
            padding: 0.75rem 1rem;
            outline: none;
            transition: all 0.2s ease;
        }

        .form-select {
            border-left: 1.5px solid var(--border-soft);
            border-radius: 12px;
        }

        .form-control::placeholder {
            color: #94a3b8;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: rgba(47, 95, 55, 0.7);
            box-shadow: 0 0 0 4px rgba(47, 95, 55, 0.10);
            background: #fff;
        }

        .input-group:focus-within .input-group-text {
            border-color: rgba(47, 95, 55, 0.7);
            background: #fff;
            color: var(--brand-green-deep);
        }

        .alert-login {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #fff1f2;
            border: 1px solid #fecdd3;
            color: #b42318;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            font-size: 0.9rem;
            font-weight: 600;
        }

        .btn-login {
            width: 100%;
            border: none;
            border-radius: 12px;
            padding: 14px 18px;
                background: var(--brand-green);
            color: #fff;
            font-weight: 800;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            box-shadow: 0 12px 22px rgba(24, 60, 35, 0.18);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .btn-login:hover {
            transform: translateY(-1px);
            box-shadow: 0 14px 26px rgba(24, 60, 35, 0.22);
            color: #fff;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            margin-top: 18px;
            font-size: 0.92rem;
            color: #4b5563;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link:hover {
            color: var(--brand-green-deep);
        }

        #barangaySelect {
            animation: fadeIn 0.2s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-5px); }
            to { opacity: 1; transform: translateY(0); }
        }

        @media (max-width: 991.98px) {
            body {
                padding: 18px 14px;
            }

            .login-card {
                min-height: auto;
            }

            .brand-side {
                min-height: 220px;
                padding: 30px 24px 22px;
            }

            .brand-side::after {
                width: 100%;
                height: 5px;
                top: auto;
                bottom: 0;
                right: 0;
            }

            .brand-logo {
                width: 80px;
                height: 80px;
                border-radius: 18px;
            }

            .brand-logo i {
                font-size: 2.4rem;
            }

            .brand-tagline {
                display: none;
            }

            .copyright-text {
                margin-top: 16px;
                font-size: 0.68rem;
            }

            .form-side {
                padding: 28px 20px 24px;
            }

            .form-title {
                font-size: 2rem;
            }

            .input-group-text {
                min-width: 46px;
            }

            .form-control,
            .form-select {
                height: 48px;
            }
        }

        /* Compact single-panel login layout */
        .login-card {
            display: block;
            width: min(380px, 100%);
            min-height: 0;
            background: rgba(9, 43, 39, 0.95);
            border-radius: 4px;
            border: 1px solid rgba(255,255,255,0.18);
            box-shadow: 8px 8px 0 rgba(4, 25, 23, 0.28), 0 18px 42px rgba(4, 25, 23, 0.35);
        }

        .login-card .brand-side,
        .login-card .form-side {
            width: 100%;
            max-width: none;
            min-height: 0;
        }

        .login-card .brand-side {
            padding: 20px 28px 8px;
            background: transparent;
            justify-content: center;
        }

        .login-card .brand-side::after { display: none; }
        .login-card .brand-logo {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            margin-bottom: 8px;
            background: #173d23;
            box-shadow: none;
        }
        .login-card .brand-logo i { font-size: 1.6rem; }
        .login-card .brand-title { font-size: 1.3rem; letter-spacing: 0.14em; }
        .login-card .brand-subtitle { font-size: 0.65rem; letter-spacing: 0.18em; }
        .login-card .brand-tagline { display: none; }
        .login-card .copyright-text { margin-top: 8px; font-size: 0.6rem; }

        .login-card .form-side {
            padding: 8px 32px 20px;
            background: transparent;
        }
        .login-card .form-title { font-size: 1.35rem; color: #fff; margin-bottom: 5px; }
        .login-card .form-subtitle { font-size: 0.72rem; color: rgba(255,255,255,0.7); margin-bottom: 14px; }
        .login-card .form-label { color: var(--brand-gold-soft); font-size: 0.72rem; margin-bottom: 5px; }
        .login-card .input-group { margin-bottom: 10px; }
        .login-card .input-group-text {
            min-width: 42px;
            height: 36px;
            background: var(--brand-gold);
            border-color: var(--brand-gold);
            color: #314b34;
        }
        .login-card .form-control,
        .login-card .form-select {
            height: 36px;
            font-size: 0.78rem;
            padding: 0.35rem 0.65rem;
        }
        .login-card .form-select { border-left: 1.5px solid var(--border-soft); }
        .login-card .btn-login {
            padding: 8px 16px;
            border-radius: 2px;
            background: #0878a0;
            box-shadow: none;
            letter-spacing: 0.04em;
            text-transform: none;
        }
        .login-card .back-link { margin-top: 10px; color: rgba(255,255,255,0.7); font-size: 0.72rem; }
        .login-card .back-link:hover { color: var(--brand-gold-soft); }

        @media (max-width: 991.98px) {
            .login-card { width: min(360px, 100%); }
            .login-card .brand-side { padding: 18px 20px 6px; }
            .login-card .brand-logo { width: 48px; height: 48px; }
            .login-card .brand-logo i { font-size: 1.45rem; }
            .login-card .brand-title { font-size: 1.2rem; }
            .login-card .form-side { padding: 6px 22px 18px; }
            .login-card .form-title { font-size: 1.2rem; }
            .login-card .form-control,
            .login-card .form-select { height: 36px; }
        }
        .role-step-title { margin: 0 0 10px; color: var(--brand-gold-soft); font-size: .8rem; font-weight: 700; }
        .role-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; }
        .role-option { display: flex; gap: 10px; align-items: center; min-height: 52px; padding: 8px 10px; border: 1px solid rgba(255,255,255,.22); border-radius: 8px; background: rgba(255,255,255,.06); color: #fff; text-align: left; cursor: pointer; transition: background .15s, border-color .15s; }
        .role-option:hover, .role-option:focus-visible { border-color: var(--brand-gold); background: rgba(244,210,98,.14); outline: none; }
        .role-option i { flex: 0 0 auto; color: var(--brand-gold); font-size: 1.15rem; }
        .role-option strong { display: block; font-size: .8rem; line-height: 1.2; }
        .role-option small { display: block; color: rgba(255,255,255,.65); font-size: .68rem; line-height: 1.2; }
        .role-chosen { display: flex; flex-wrap: wrap; gap: 6px; align-items: center; justify-content: space-between; margin-bottom: 12px; padding: 8px 10px; border: 1px solid rgba(244,210,98,.45); border-radius: 8px; background: rgba(244,210,98,.1); color: #fff; font-size: .8rem; }
        .role-chosen i { color: var(--brand-gold); }
        .role-change { padding: 2px 8px; border: 1px solid rgba(255,255,255,.35); border-radius: 6px; background: transparent; color: #fff; font-size: .72rem; cursor: pointer; }
        .role-change:hover { border-color: var(--brand-gold); color: var(--brand-gold-soft); }
        #roleStep[hidden], #credentialStep[hidden], #barangaySelect[hidden] { display: none !important; }
        @media (max-width: 400px) { .role-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

<div class="login-card row g-0">
    <div class="col-lg-5 brand-side">
        <div>
            <div class="brand-logo">
                <i class="bi bi-building-fill"></i>
            </div>
            <h1 class="brand-title">SENIORCARE</h1>
            <p class="brand-subtitle">Information Portal</p>
            <p class="brand-tagline">
                Secure access for Head Admin, Encoder, Staff, and Barangay Administrators.
            </p>
        </div>
        <div class="copyright-text">© 2026 SeniorCare System</div>
    </div>

    <div class="col-lg-7 form-side">
        <h2 class="form-title">Admin Login</h2>
        <p class="form-subtitle">I-type ang iyong kredensyal upang pumasok sa pamamahala.</p>

        @if($errors->has('login'))
            <div class="alert-login">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <span>{{ $errors->first('login') }}</span>
            </div>
        @endif

        @php
            $adminRoles = [
                'head_admin' => ['Head Admin', 'OSCA Office', 'bi-person-badge-fill'],
                'encoder' => ['Encoder', 'OSCA Staff', 'bi-pencil-square'],
                'staff' => ['Staff', 'Attendance / Allowance', 'bi-people-fill'],
                'barangay_admin' => ['Barangay Admin', 'Barangay Portal', 'bi-house-door-fill'],
                'federation_president' => ['Federation President', 'Senior Federation', 'bi-diagram-3-fill'],
                'mswdo_president' => ['MSWDO', 'Social Welfare Office', 'bi-heart-pulse-fill'],
                'lgu_admin' => ['LGU Roster Officer', 'LGU Bansud', 'bi-bank2'],
                'treasurer' => ["Treasurer's Office", 'Payroll and funds', 'bi-cash-coin'],
                'support_agent' => ['Support Agent', 'Help desk tickets', 'bi-headset'],
                'system_admin' => ['System Admin', 'Accounts and settings', 'bi-gear-fill'],
            ];
            // Back from a failed login: go straight to the credentials of the same role.
            $chosenRole = array_key_exists((string) old('role'), $adminRoles) ? old('role') : null;
        @endphp

        <form method="POST" action="{{ route('admin.login.submit', [], false) }}" autocomplete="off" id="adminLoginForm">
            @csrf
            <input type="hidden" name="role" id="roleInput" value="{{ $chosenRole }}">

            {{-- Step 1: what kind of admin --}}
            <div id="roleStep" @if($chosenRole) hidden @endif>
                <p class="role-step-title">Anong uri ng admin ka?</p>
                <div class="role-grid" role="list">
                    @foreach($adminRoles as $value => [$label, $hint, $icon])
                        <button type="button" class="role-option" data-role="{{ $value }}" data-label="{{ $label }}" role="listitem">
                            <i class="bi {{ $icon }}" aria-hidden="true"></i>
                            <span><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                        </button>
                    @endforeach
                </div>
                <noscript>
                    <select name="role" class="form-select mt-2" required>
                        @foreach($adminRoles as $value => [$label])<option value="{{ $value }}">{{ $label }}</option>@endforeach
                    </select>
                </noscript>
            </div>

            {{-- Step 2: username and password --}}
            <div id="credentialStep" @unless($chosenRole) hidden @endunless>
                <div class="role-chosen">
                    <span><i class="bi bi-person-check-fill"></i> Mag-login bilang <strong id="roleChosenLabel">{{ $chosenRole ? $adminRoles[$chosenRole][0] : '' }}</strong></span>
                    <button type="button" class="role-change" id="roleChange"><i class="bi bi-arrow-repeat"></i> Palitan</button>
                </div>

                <div id="barangaySelect" @if($chosenRole !== 'barangay_admin') hidden @endif>
                    <label class="form-label">Piliin ang Barangay</label>
                    <select name="barangay" class="form-select">
                        @foreach(['Alcadesma', 'Bato', 'Conrazon', 'Malo', 'Manihala', 'Pag-asa', 'Poblacion', 'Proper Bansud', 'Rosacara', 'Salcedo', 'Sumagui', 'Proper Tiguisan', 'Villa Pag-Asa'] as $barangayName)
                            <option value="{{ $barangayName }}" @selected(old('barangay') === $barangayName)>{{ $barangayName }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label" for="usernameInput">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                        <input type="text" name="username" id="usernameInput" class="form-control" required
                               placeholder="I-type ang iyong username" value="{{ old('username') }}">
                    </div>
                </div>

                <div>
                    <label class="form-label" for="passwordInput">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-key-fill"></i></span>
                        <input type="password" name="password" id="passwordInput" class="form-control" required placeholder="••••••••">
                        <button type="button" class="btn btn-outline-secondary password-toggle" aria-label="Show password" title="Show password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div style="margin-top: 24px;">
                    <button type="submit" class="btn btn-login">
                        <i class="bi bi-box-arrow-in-right"></i> Log In
                    </button>
                </div>
            </div>

            <div class="text-center">
                <a href="{{ route('login.choice', [], false) }}" class="back-link">
                    <i class="bi bi-arrow-left"></i> Bumalik sa pagpili ng login
                </a>
            </div>
        </form>
    </div>
</div>

<script>
    const roleInput = document.getElementById('roleInput');
    const roleStep = document.getElementById('roleStep');
    const credentialStep = document.getElementById('credentialStep');
    const barangaySelect = document.getElementById('barangaySelect');

    // Step 1 -> step 2: the chosen kind of admin, then the username and password.
    document.querySelectorAll('.role-option').forEach(function (button) {
        button.addEventListener('click', function () {
            roleInput.value = button.dataset.role;
            document.getElementById('roleChosenLabel').textContent = button.dataset.label;
            barangaySelect.hidden = button.dataset.role !== 'barangay_admin';
            roleStep.hidden = true;
            credentialStep.hidden = false;
            document.getElementById('usernameInput').focus();
        });
    });
    document.getElementById('roleChange').addEventListener('click', function () {
        roleStep.hidden = false;
        credentialStep.hidden = true;
        roleInput.value = '';
    });

    document.querySelectorAll('.password-toggle').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = button.closest('.input-group').querySelector('input[type="password"], input[type="text"]');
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
