<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot Password - OSCA SeniorCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { min-height:100vh; display:grid; place-items:center; margin:0; padding:20px; background:linear-gradient(135deg,#17381a,#225026); font-family:Arial,Helvetica,sans-serif; }
        .reset-card { width:min(460px,100%); padding:30px; border:1px solid #dfe7ee; border-radius:12px; background:#fff; box-shadow:0 20px 44px rgba(15,23,42,.2); }
        .reset-icon { width:50px; height:50px; display:grid; place-items:center; margin-bottom:18px; border-radius:12px; background:#edf4ee; color:#225026; font-size:1.4rem; }
        h1 { margin:0 0 8px; color:#17381a; font-size:1.55rem; font-weight:800; }
        .subtitle { margin:0 0 22px; color:#64748b; line-height:1.55; }
        .form-label { color:#334155; font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.04em; }
        .form-control { padding:11px 12px; border-color:#cbd5e1; border-radius:8px; }
        .btn-submit { width:100%; padding:11px 14px; border:0; border-radius:8px; background:#225026; color:#fff; font-weight:700; }
        .btn-submit:hover { background:#17381a; }
        .back-link { display:inline-flex; align-items:center; gap:6px; margin-top:18px; color:#64748b; font-size:.85rem; text-decoration:none; }
        .back-link:hover { color:#225026; }
    </style>
</head>
<body>
    <main class="reset-card">
        <div class="reset-icon"><i class="bi bi-envelope-lock-fill"></i></div>
        <h1>Forgot Password?</h1>
        <p class="subtitle">Ilagay ang email na naka-register sa iyong Senior Citizen Portal account. Magpapadala kami ng bagong temporary password.</p>

        @if($errors->any())
            <div class="alert alert-danger small">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('senior.password.email') }}">
            @csrf
            <label for="email" class="form-label">Registered email</label>
            <input type="email" id="email" name="email" value="{{ old('email') }}" class="form-control mb-3" required autocomplete="email" autofocus>
            <button type="submit" class="btn-submit"><i class="bi bi-send me-1"></i> Send Temporary Password</button>
        </form>

        <a href="{{ route('senior.login.form') }}" class="back-link"><i class="bi bi-arrow-left"></i> Back to login</a>
    </main>
</body>
</html>
