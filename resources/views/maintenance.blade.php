<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Under Maintenance | SeniorCare E-Services System</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    @include('includes.public-page-theme')
    <style>
        * { box-sizing: border-box; }

        body {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            margin: 0;
        }

        .maintenance-accent {
            height: 5px;
            background: linear-gradient(90deg, var(--os-warning, #d97706), var(--os-warning, #f59e0b) 28%, var(--os-forest-2, #1e4d23) 76%, var(--os-forest-hover, #123015));
        }

        .maintenance-header {
            padding: 1rem max(1.25rem, calc((100% - 1140px) / 2));
            border-bottom: 1px solid #d5e0d6;
            background: #fff;
        }

        .maintenance-brand {
            display: inline-flex;
            align-items: center;
            gap: .75rem;
            color: var(--os-forest-hover, #123015);
            font-size: 1.1rem;
            font-weight: 800;
            text-decoration: none;
        }

        .maintenance-logo {
            width: 42px;
            height: 42px;
            border: 1px solid rgba(217, 119, 6, .35);
            border-radius: 12px;
            background: var(--os-forest-soft, #eaf5ec);
            object-fit: contain;
        }

        .maintenance-main {
            display: grid;
            flex: 1;
            place-items: center;
            padding: clamp(2rem, 6vw, 5rem) 1.25rem;
        }

        .maintenance-card {
            width: min(100%, 700px);
            padding: clamp(2rem, 6vw, 4rem);
            border: 1px solid #d5e0d6;
            border-top: 5px solid var(--os-warning, #d97706);
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .09);
            text-align: center;
        }

        .maintenance-icon {
            display: grid;
            width: 76px;
            height: 76px;
            place-items: center;
            margin: 0 auto 1.25rem;
            border: 1px solid rgba(30, 77, 35, .14);
            border-radius: 22px;
            background: var(--os-forest-soft, #eaf5ec);
            color: var(--os-forest-2, #1e4d23);
            font-size: 2rem;
        }

        .maintenance-label {
            margin-bottom: .5rem;
            color: #a65b08;
            font-size: .78rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }

        .maintenance-card h1 {
            margin: 0 0 1rem;
            color: var(--os-forest-hover, #123015);
            font-size: clamp(1.7rem, 4vw, 2.5rem);
            font-weight: 800;
            letter-spacing: -.035em;
        }

        .maintenance-card p {
            margin: 0;
            color: var(--os-text-soft, #334155);
            font-size: 1.05rem;
            line-height: 1.75;
        }

        .maintenance-footer {
            padding: 1.25rem;
            border-top: 1px solid rgba(255, 255, 255, .12);
            background: linear-gradient(135deg, var(--os-forest-hover, #123015), var(--os-forest-2, #1e4d23));
            color: rgba(255, 255, 255, .75);
            font-size: .85rem;
            text-align: center;
        }

        @media (max-width: 480px) {
            .maintenance-brand { font-size: .95rem; }
            .maintenance-logo { width: 38px; height: 38px; }
        }
    </style>
</head>
<body>
    <div class="maintenance-accent" aria-hidden="true"></div>

    <header class="maintenance-header">
        <a class="maintenance-brand" href="{{ url('/') }}" aria-label="SeniorCare E-Services System">
            <img class="maintenance-logo" src="{{ osca_logo() }}" alt="">
            <span>SeniorCare E-Services System</span>
        </a>
    </header>

    <main class="maintenance-main">
        <section class="maintenance-card" aria-labelledby="maintenance-title">
            <div class="maintenance-icon" aria-hidden="true">
                <i class="bi bi-tools"></i>
            </div>
            <div class="maintenance-label">OSCA Bansud · Service Update</div>
            <h1 id="maintenance-title">The system is temporarily under maintenance</h1>
            <p>{{ $message }}</p>
        </section>
    </main>

    <footer class="maintenance-footer">
        &copy; 2026 SeniorCare E-Services System · Ensuring dignified service for our elders
    </footer>
</body>
</html>
