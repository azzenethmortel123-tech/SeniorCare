<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Family Access - OSCA Bansud</title>
    @include('partials.auth_head')
    <style>
        .fa-step { margin: 22px 0 12px; color: var(--green); font-family: var(--serif); font-size: 21px; font-weight: 600; }
        .fa-hint { margin: -10px 0 18px; color: var(--muted); font-size: 14px; }
        .fa-consent { display: flex; gap: 12px; align-items: flex-start; margin: 8px 0 20px; padding: 14px 16px; border: 1px solid var(--os-border-strong, #d8cba9); border-radius: 14px; background: var(--card); font-size: 15px; line-height: 1.5; cursor: pointer; }
        .fa-consent input { flex: none; width: 22px; height: 22px; margin-top: 2px; accent-color: var(--green); }
        .fa-error { display: block; margin-top: 6px; color: #9b1c1c; font-size: 14px; }
    </style>
</head>
<body>
    <main class="lc-card">
        @include('partials.auth_top', ['backUrl' => route('family.login.form', [], false), 'backLabel' => 'Bumalik'])

        <span class="lc-kicker">FAMILY ACCESS</span>
        <h1>Humiling ng access bilang kapamilya</h1>
        <p class="lc-intro">Para matulungan mo ang senior na makita ang kanyang mga serbisyo at mag-apply para sa kanya. Susuriin ito ng barangay ng senior bago ka makapag-sign in. Isang kapamilya lamang bawat senior.</p>

        @if($errors->any())
            <div class="au-alert" role="alert"><i class="bi bi-exclamation-triangle"></i><span>{{ $errors->first('osca_id_no') ?: ($errors->first('birthdate') ?: 'Pakisuri ang mga sagot sa ibaba.') }}</span></div>
        @endif

        @php
            $relationLabels = ['Spouse' => 'Asawa', 'Son' => 'Anak na lalaki', 'Daughter' => 'Anak na babae', 'Grandchild' => 'Apo', 'Sibling' => 'Kapatid', 'Relative' => 'Kamag-anak', 'Other' => 'Iba pa'];
        @endphp
        <form method="POST" action="{{ route('family.register.store', [], false) }}" novalidate>
            @csrf
            <h2 class="fa-step">1. Ang senior</h2>
            <p class="fa-hint">Makikita ito sa OSCA ID card ng senior.</p>
            <div class="au-field">
                <label for="osca_id_no">OSCA ID number ng senior</label>
                <div class="au-input">
                    <i class="bi bi-person-vcard" aria-hidden="true"></i>
                    <input type="text" id="osca_id_no" name="osca_id_no" value="{{ old('osca_id_no') }}" required maxlength="40" autocomplete="off" placeholder="hal. 0123-2024">
                </div>
            </div>
            <div class="au-field">
                <label for="birthdate">Kaarawan ng senior</label>
                <div class="au-input">
                    <i class="bi bi-calendar3" aria-hidden="true"></i>
                    <input type="date" id="birthdate" name="birthdate" value="{{ old('birthdate') }}" required max="{{ now()->toDateString() }}">
                </div>
            </div>

            <h2 class="fa-step">2. Ikaw</h2>
            <div class="au-field">
                <label for="full_name">Buong pangalan mo</label>
                <div class="au-input">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <input type="text" id="full_name" name="full_name" value="{{ old('full_name') }}" required maxlength="150" autocomplete="name">
                </div>
                @error('full_name')<span class="fa-error">{{ $message }}</span>@enderror
            </div>
            <div class="au-field">
                <label for="relation">Kaano-ano mo ang senior?</label>
                <div class="au-input">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <select id="relation" name="relation" required>
                        <option value="">Pumili</option>
                        @foreach($relations as $relation)
                            <option value="{{ $relation }}" @selected(old('relation') === $relation)>{{ $relationLabels[$relation] ?? $relation }}</option>
                        @endforeach
                    </select>
                </div>
                @error('relation')<span class="fa-error">{{ $message }}</span>@enderror
            </div>
            <div class="au-field">
                <label for="phone">Mobile number mo</label>
                <div class="au-input">
                    <i class="bi bi-phone" aria-hidden="true"></i>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" inputmode="tel" autocomplete="tel" placeholder="09171234567">
                </div>
                @error('phone')<span class="fa-error">{{ $message }}</span>@enderror
                <span class="fa-hint" style="display:block;margin:6px 0 0;">Maaaring tawagan ka ng barangay para kumpirmahin.</span>
            </div>

            <h2 class="fa-step">3. Ang iyong sign-in</h2>
            <div class="au-field">
                <label for="username">Username</label>
                <div class="au-input">
                    <i class="bi bi-at" aria-hidden="true"></i>
                    <input type="text" id="username" name="username" value="{{ old('username') }}" required minlength="4" maxlength="60" autocomplete="username">
                </div>
                @error('username')<span class="fa-error">{{ $message }}</span>@enderror
            </div>
            <div class="au-field">
                <label for="password">Password</label>
                <div class="au-input">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                    <button type="button" class="au-eye" data-password-toggle="password" aria-label="Ipakita ang password" title="Ipakita ang password"><i class="bi bi-eye"></i></button>
                </div>
                <span class="fa-hint" style="display:block;margin:6px 0 0;">Hindi bababa sa 8 character, may letra at numero.</span>
                @error('password')<span class="fa-error">{{ $message }}</span>@enderror
            </div>
            <div class="au-field">
                <label for="password_confirmation">Ulitin ang password</label>
                <div class="au-input">
                    <i class="bi bi-lock" aria-hidden="true"></i>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
                </div>
            </div>

            <label class="fa-consent">
                <input type="checkbox" name="consent" value="1" @checked(old('consent')) required>
                <span>Ako ay kapamilya ng senior at may pahintulot niya. Gagamitin ko ang kanyang impormasyon para lamang tulungan siya, ayon sa Data Privacy Act of 2012. Makikita ng senior at ng barangay na ako ang nagpasa ng mga aplikasyon.</span>
            </label>
            @error('consent')<span class="fa-error" style="margin:-12px 0 16px;">{{ $message }}</span>@enderror

            <button type="submit" class="au-btn"><i class="bi bi-send" aria-hidden="true"></i> Ipadala ang hiling</button>
        </form>

        <div class="lc-note">
            <span><i class="bi bi-shield-check" aria-hidden="true"></i> Aaprubahan ng barangay</span>
            <span>Data Privacy Act of 2012</span>
        </div>
    </main>

@include('family.partials.password_toggle')
@include('partials.help_widget', ['helpSource' => 'login'])
</body>
</html>
