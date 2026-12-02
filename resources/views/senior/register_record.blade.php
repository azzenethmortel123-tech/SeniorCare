<!DOCTYPE html>
<html lang="fil">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>May Record sa OSCA - SeniorCare</title>
    <link rel="icon" type="image/png" href="/assets/img/osca-logo.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    @include('senior.partials.record_shell_styles')
</head>
<body>
    {{-- "May record na ako sa OSCA", step 1: find the record with the OSCA ID and the birthday. --}}
    <main class="rc-shell">
        <header class="rc-brand">
            <span class="rc-badge">Official Portal</span>
            <div class="rc-brand-header">
                <span class="rc-mark"><img src="/assets/img/osca-logo.png" alt="OSCA SeniorCare logo"></span>
                <div><div class="rc-eyebrow">OSCA Bansud</div><h1>SeniorCare</h1></div>
            </div>
        </header>
        <section class="rc-panel">
            <div class="rc-topbar">
                <a href="{{ route('senior.register', [], false) }}"><i class="bi bi-arrow-left me-1"></i>Bumalik</a>
                <a href="{{ route('senior.login.form', [], false) }}"><i class="bi bi-box-arrow-in-right me-1"></i>Sign in</a>
            </div>
            <h2>May record na ako sa OSCA</h2>
            <p class="rc-intro">Ilagay ang OSCA ID at petsa ng kapanganakan para mahanap ang iyong record.</p>

            <form method="POST" action="{{ route('senior.register.record.find', [], false) }}" class="rc-box">
                @csrf
                <div class="rc-field">
                    <label for="osca_id_no">OSCA ID No.</label>
                    <input type="text" id="osca_id_no" name="osca_id_no" class="form-control" value="{{ old('osca_id_no') }}" maxlength="30" required autocomplete="off" inputmode="numeric" pattern="[0-9]*" placeholder="Hal. 20240123"
                        oninput="this.value = this.value.replace(/[^0-9]/g, '')">
                    @error('osca_id_no')<div class="rc-error">{{ $message }}</div>@enderror
                    @if(session('has_account'))
                        <a href="{{ route('senior.login.form', [], false) }}" class="rc-btn mt-2" style="min-height:38px;"><i class="bi bi-box-arrow-in-right"></i> Mag-sign in</a>
                    @endif
                </div>
                <div class="rc-field">
                    <label for="birthdate">Petsa ng kapanganakan</label>
                    <input type="date" id="birthdate" name="birthdate" class="form-control" value="{{ old('birthdate') }}" max="{{ now()->toDateString() }}" required>
                    @error('birthdate')<div class="rc-error">{{ $message }}</div>@enderror
                </div>
                <button type="submit" class="rc-btn"><i class="bi bi-search"></i> Hanapin ang record</button>
            </form>
            <p class="rc-note">Kung wala pa sa listahan ang OSCA ID mo, ilalagay mo ang buong impormasyon sa susunod na page.</p>
        </section>
    </main>
    @includeWhen(view()->exists('partials.help_widget'), 'partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
