<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Account Status - OSCA Bansud</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/osca-logo.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/mobile-responsive.css') }}">

    <style>
        :root {
            --primary-green: #225026;
            --dark-green: #17381a;
            --soft-green: #edf5ee;
            --gold: #f4d03f;
            --text-dark: #0f172a;
            --text-muted: #64748b;
            --border: #dfe7ee;
        }

        body {
            background: linear-gradient(135deg, #17381a 0%, #1f4d29 35%, #225026 100%);
            font-family: 'Inter', Arial, sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 36px 20px;
        }

        .status-wrapper {
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 22px 40px rgba(15, 23, 42, 0.2);
            overflow: hidden;
            width: 100%;
            max-width: 1100px;
            display: grid;
            grid-template-columns: 1.1fr 1fr;
            border: 1px solid rgba(255,255,255,0.2);
        }

        .brand-panel {
            background: linear-gradient(180deg, #17381a 0%, #1d4621 100%);
            padding: 38px 32px 28px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: stretch;
            text-align: left;
            color: #ffffff;
            position: relative;
        }

        .brand-panel::after {
            content: "";
            position: absolute;
            right: 0;
            top: 0;
            bottom: 0;
            width: 5px;
            background: linear-gradient(180deg, var(--gold), #f7d75c, var(--gold));
        }

        .brand-logo-icon {
            width: 62px;
            height: 62px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: rgba(255,255,255,0.08);
            border: 1px solid rgba(255,255,255,0.12);
            font-size: 1.8rem;
            color: var(--gold);
            line-height: 1;
            flex: 0 0 62px;
        }

        .brand-title {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            margin: 0;
        }

        .brand-subtitle {
            font-size: 0.78rem;
            color: rgba(255,255,255,0.75);
            letter-spacing: 0.08em;
            text-transform: uppercase;
            font-weight: 700;
            margin-top: 5px;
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
            color: rgba(255,255,255,0.55);
        }

        .brand-footer strong {
            color: var(--gold);
            font-weight: 700;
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

        .brand-eyebrow {
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: rgba(255,255,255,0.72);
            margin-bottom: 4px;
        }

        .brand-panel-copy {
            margin: 0;
            color: rgba(255,255,255,0.8);
            font-size: 0.96rem;
            line-height: 1.7;
            max-width: 420px;
        }

        .content-panel {
            min-width: 0;
            padding: 32px 34px 28px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: #ffffff;
            overflow-wrap: break-word;
            word-break: break-word;
        }

        .status-badge {
            display: inline-block;
            white-space: normal;
            max-width: 100%;
        }

        .status-icon-box {
            width: 64px;
            height: 64px;
            border-radius: 12px;
            background: #fef2f2;
            color: #dc2626;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 20px;
            border: 1px solid rgba(220,38,38,0.08);
        }

        .status-title {
            font-size: 2rem;
            font-weight: 800;
            letter-spacing: -0.04em;
            color: var(--text-dark);
            margin-bottom: 8px;
        }

        .location-card {
            background-color: #f8fafc;
            border: 1px solid var(--border);
            border-left: 4px solid var(--primary-green);
            border-radius: 12px;
            padding: 16px 20px;
            margin: 20px 0;
        }

        .btn-return {
            background: linear-gradient(135deg, var(--primary-green) 0%, var(--dark-green) 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            height: 52px;
            padding: 12px 24px;
            font-size: 0.95rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.2s ease;
            box-shadow: 0 10px 20px rgba(34,80,38,0.15);
        }

        .btn-return:hover {
            background: linear-gradient(135deg, var(--dark-green) 0%, #0f2f14 100%);
            color: #ffffff;
            transform: translateY(-1px);
        }

        @media (max-width: 768px) {
            .status-wrapper {
                display: flex;
                flex-direction: column;
            }
            .brand-panel {
                padding: 30px 20px;
            }
            .brand-panel::after {
                width: 100%;
                height: 5px;
                top: auto;
                bottom: 0;
            }
            .brand-footer {
                display: none;
            }
            .content-panel {
                padding: 35px 25px;
            }
        }

        /* Match the compact light-green Senior login variant. */
        body {
            padding: 24px 16px;
            background: #dcefe0 url('{{ asset('assets/img/osca_office.jpg') }}') center center / cover no-repeat fixed;
        }

        .status-wrapper {
            display: block;
            width: min(390px, 100%);
            max-width: none;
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
            align-items: center;
        }

        .brand-panel-top {
            gap: 10px;
            align-items: center;
        }

        .panel-badge {
            padding: 5px 10px;
            background: #f7fcf8;
            color: #477b50;
            border: 1px solid #c9dfcd;
            font-size: 0.64rem;
        }

        .brand-header {
            justify-content: center;
            gap: 10px;
        }

        .brand-logo-icon {
            width: 52px;
            height: 52px;
            border-radius: 50%;
            background: #f7fcf8;
            border: 1px solid #b9d6bd;
            font-size: 1.45rem;
        }

        .brand-logo-icon img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            border-radius: inherit;
        }

        .brand-title {
            font-size: 1.45rem;
            color: #234d2c;
            letter-spacing: 0.02em;
        }

        .brand-eyebrow {
            color: #5b8062;
            font-size: 0.62rem;
        }

        .brand-panel-copy,
        .brand-footer {
            display: none;
        }

        .content-panel {
            padding: 10px 28px 24px;
            background: #edf7ef;
        }

        .status-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .status-tag {
            padding: 5px 9px;
            border: 1px solid #c9dfcd;
            border-radius: 999px;
            background: #f7fcf8;
            color: #477b50;
            font-size: 0.64rem;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .status-home {
            color: #607a65;
            font-size: 0.78rem;
            font-weight: 600;
            text-decoration: none;
        }

        .status-home:hover {
            color: var(--primary-green);
        }

        .status-icon-box {
            width: 52px;
            height: 52px;
            border-radius: 10px;
            font-size: 1.5rem;
            margin-bottom: 16px;
        }

        .status-title {
            font-size: 1.45rem;
            color: #234d2c;
            margin-bottom: 5px;
        }

        .content-panel > p,
        .content-panel .text-secondary,
        .content-panel .text-muted {
            color: #6b8170 !important;
            font-size: 0.78rem;
        }

        .location-card {
            margin: 16px 0;
            padding: 13px 15px;
            border-radius: 8px;
            border-color: #c9dfcd;
            background: #fff;
        }

        .btn-return {
            height: 40px;
            border-radius: 8px;
            padding: 8px 18px;
            background: #4d8b58;
            font-size: 0.84rem;
            box-shadow: 0 6px 14px rgba(77, 139, 88, 0.18);
        }

        .btn-return:hover {
            background: #3f7649;
        }

        @media (max-width: 520px) {
            .status-wrapper { width: min(360px, 100%); }
            .brand-panel { padding: 20px 22px 6px; }
            .content-panel { padding: 8px 22px 20px; }
            .brand-logo-icon { width: 46px; height: 46px; font-size: 1.3rem; }
            .brand-title { font-size: 1.3rem; }
            .status-title { font-size: 1.3rem; }
        }
    </style>
</head>
<body>

<div class="status-wrapper">
    <!-- Left Section: Branding -->
    <div class="brand-panel">
        <div class="brand-panel-top">
            <span class="panel-badge">Official Portal</span>
            <div class="brand-header">
                <div class="brand-logo-icon">
                    <img src="{{ asset('assets/img/osca-logo.png') }}" alt="OSCA SeniorCare logo">
                </div>
                <div>
                    <div class="brand-eyebrow">OSCA Bansud</div>
                    <h1 class="brand-title">SENIORCARE</h1>
                </div>
            </div>
            <p class="brand-panel-copy">Secure access to your records, application status, health updates, and available benefits from the OSCA senior portal.</p>
        </div>
        <div class="brand-footer">
            <span>Portal status</span>
            <strong>Active</strong>
        </div>
    </div>

    <!-- Right Section: Account Status Notice -->
    <div class="content-panel">
        <div class="status-topbar">
            <span class="status-tag">Account Status</span>
            <a href="{{ url('/') }}" class="status-home"><i class="bi bi-house-door me-1"></i>Home</a>
        </div>

        <div class="status-icon-box">
            <i class="bi bi-exclamation-triangle-fill"></i>
        </div>

        @php
            $sStatus = session('senior_status', 'Pending');
        @endphp

        <h2 class="status-title">
            @if($sStatus === 'Rejected' && session('reject_stage') === 'pending') Ibinalik ang Registration
            @elseif($sStatus === 'Rejected') Account Rejected
            @elseif($sStatus === 'Interview') Kailangan ng Panayam
            @else Account Not Approved
            @endif
        </h2>

        <p class="text-secondary mb-3">
            Ang status ng iyong account ay kasalukuyang
            <span class="badge bg-warning text-dark px-2 py-1 fs-6 fw-bold ms-1 status-badge">
                {{ $sStatus }}
            </span>
        </p>

        @if($sStatus === 'Rejected' && session('reject_stage') === 'pending')
            <p class="text-muted small mb-1">
                May kulang o mali sa iyong registration: <strong>{{ session('reject_reason') ?? 'Hindi tinukoy' }}</strong>.
                Ayusin ito at bumalik sa iyong Barangay dala ang tamang dokumento para maipasa muli.
            </p>
        @elseif($sStatus === 'Rejected')
            <p class="text-muted small mb-1">
                Hindi naaprubahan ang iyong registration matapos ang interview. Dahilan: <strong>{{ session('reject_reason') ?? 'Hindi tinukoy' }}</strong>.
                @if(session('resubmission_allowed'))
                    Pinayagan ka nang mag-apply muli. Pumunta sa iyong Barangay dala ang mga kailangang dokumento.
                @else
                    Makipag-ugnayan sa iyong Barangay o sa OSCA office kung nais mong humiling na mag-apply muli.
                @endif
            </p>
        @elseif($sStatus === 'Interview')
            <p class="text-muted small mb-1">
                Kailangan mo munang dumaan sa panayam bago ma-approve ang iyong account.
                @if(session('interview_at'))
                    Iskedyul: <strong>{{ \Carbon\Carbon::parse(session('interview_at'))->format('F d, Y g:i A') }}</strong>.
                @endif
                Bisitahin ang:
            </p>
        @else
            <p class="text-muted small mb-1">
                Upang ma-aktibo ang iyong account at makagamit ng SeniorCare services, mangyaring magpasa ng mga kinakailangang dokumento at pumunta sa:
            </p>
        @endif

        <!-- Location Information -->
        <div class="location-card">
            <div class="d-flex align-items-start gap-3">
                <i class="bi bi-geo-alt-fill text-success fs-5 mt-1"></i>
                <div>
                    <strong class="d-block text-dark small text-uppercase">Tanggapan ng OSCA Bansud</strong>
                    <span class="text-secondary small">Poblacion Bansud, Oriental Mindoro</span>
                </div>
            </div>
        </div>

        <!-- Return Button -->
        <div class="mt-2">
            <a href="{{ route('senior.login.form') }}" class="btn btn-return w-100">
                <i class="bi bi-arrow-left"></i> Bumalik sa Login
            </a>
        </div>
    </div>
</div>

</body>
</html>
