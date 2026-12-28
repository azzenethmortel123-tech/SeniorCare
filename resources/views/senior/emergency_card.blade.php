<!DOCTYPE html>
<html lang="{{ app()->getLocale() === 'tl' ? 'fil' : 'en' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Emergency Card - {{ $fullName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: #123b2a; --green-2: #1f5c3f; --gold: #c9a24a; --ink: #1f2a22; --muted: #5d685f; --red: #b42318; }
        * { box-sizing: border-box; }
        body { -webkit-text-size-adjust: 100%; text-size-adjust: 100%; margin: 0; padding: 18px; background: #f4efe2; color: var(--ink); font-family: "Atkinson Hyperlegible", Arial, sans-serif; }
        .ec-bar { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; max-width: 960px; margin: 0 auto 16px; }
        .ec-bar a, .ec-bar button { display: inline-flex; gap: 8px; align-items: center; min-height: 48px; padding: 10px 18px; border: 2px solid var(--green); border-radius: 12px; background: #fff; color: var(--green); font: inherit; font-size: 1rem; font-weight: 700; text-decoration: none; cursor: pointer; }
        .ec-bar button { background: var(--green); color: #fff; }
        .ec-note { max-width: 960px; margin: 0 auto 16px; padding: 12px 16px; border: 1px solid #f3d38a; border-left: 6px solid var(--gold); border-radius: 10px; background: #fffbf0; font-size: 1rem; line-height: 1.5; }
        .ec-note a { color: var(--green); font-weight: 700; }
        .ec-sheet { display: flex; flex-wrap: wrap; gap: 18px; justify-content: center; }
        .ec-card { position: relative; width: min(100%, 460px); aspect-ratio: 85.6 / 54; overflow: hidden; border: 1px solid #d8cba9; border-radius: 14px; background: #fff; box-shadow: 0 14px 30px -18px rgba(0, 0, 0, .45); font-size: clamp(9px, 2.6vw, 12.5px); line-height: 1.3; }
        .ec-head { display: flex; justify-content: space-between; align-items: center; padding: .55em 1em; background: var(--green); color: #fff; }
        .ec-head strong { color: #ffd98a; font-size: 1.05em; letter-spacing: .08em; }
        .ec-head span { font-size: .82em; opacity: .9; }
        .ec-body { display: grid; grid-template-columns: 26% 1fr; gap: .8em; padding: .8em 1em; }
        .ec-photo { width: 100%; aspect-ratio: 1; overflow: hidden; border: 2px solid var(--gold); border-radius: 8px; background: #f4efe2; display: grid; place-items: center; color: var(--green); font-size: 2em; font-weight: 700; }
        .ec-photo img { width: 100%; height: 100%; object-fit: cover; }
        .ec-name { margin: 0 0 .2em; font-size: 1.35em; font-weight: 700; line-height: 1.15; }
        .ec-line { margin: 0 0 .15em; color: var(--muted); }
        .ec-line b { color: var(--ink); }
        .ec-ice { position: absolute; left: 0; right: 0; bottom: 0; padding: .55em 1em; border-top: 3px solid var(--red); background: #fdecec; }
        .ec-ice small { display: block; color: var(--red); font-weight: 700; font-size: .72em; }
        .ec-ice strong { font-size: 1.15em; }
        .ec-ice .phone { float: right; font-size: 1.3em; font-weight: 700; color: var(--red); }
        .ec-back { padding: .7em 1em; }
        .ec-grid { display: grid; grid-template-columns: 24% 1fr; gap: .4em .9em; }
        .ec-blood { grid-row: span 3; display: grid; align-content: center; justify-items: center; border: 2px solid var(--red); border-radius: 10px; color: var(--red); text-align: center; }
        .ec-blood small { font-size: .7em; font-weight: 700; }
        .ec-blood b { font-size: 2em; line-height: 1.1; }
        .ec-field small { display: block; color: var(--muted); font-size: .72em; font-weight: 700; }
        .ec-field div { display: -webkit-box; overflow: hidden; -webkit-line-clamp: 3; -webkit-box-orient: vertical; font-size: 1.05em; font-weight: 700; overflow-wrap: anywhere; }
        .ec-field.is-wide { grid-column: 1 / -1; }
        .ec-foot { position: absolute; left: 0; right: 0; bottom: 0; padding: .45em 1em; background: var(--green); color: #fff; font-size: .82em; display: flex; justify-content: space-between; gap: 8px; }
        .ec-empty { color: #9aa39b; font-weight: 400; font-style: italic; }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { padding: 0; background: #fff; }
            .ec-bar, .ec-note { display: none !important; }
            .ec-sheet { gap: 6mm; justify-content: flex-start; }
            .ec-card { width: 85.6mm; height: 54mm; aspect-ratio: auto; border: .3mm dashed #888; border-radius: 3mm; box-shadow: none; font-size: 6.6pt; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body>
    @php
        $none = '<span class="ec-empty">' . e(__('None written')) . '</span>';
        $blood = $health?->blood_type && $health->blood_type !== 'Unknown' ? $health->blood_type : '?';
        $initials = collect(explode(' ', $fullName))->filter()->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->take(2)->implode('');
    @endphp

    <div class="ec-bar">
        @if($staff)
            <a href="{{ url()->previous() }}"><i class="bi bi-arrow-left"></i> Back</a>
        @else
            <a href="{{ route('senior.dashboard') }}"><i class="bi bi-arrow-left"></i> {{ __('Back to Home') }}</a>
            <a href="{{ route('senior.health_profile') }}"><i class="bi bi-pencil-square"></i> {{ __('Update my Health Profile') }}</a>
        @endif
        <button type="button" onclick="window.print()"><i class="bi bi-printer"></i> {{ $staff ? 'Print' : __('Print') }}</button>
    </div>

    @if($missing)
        <div class="ec-note">
            <i class="bi bi-exclamation-circle"></i>
            @php
                $labels = ['blood_type' => __('blood type'), 'contact' => __('emergency contact and number'), 'allergies' => __('allergies')];
            @endphp
            {{ $staff ? 'Not yet in the Health Profile: ' : __('Not yet in your Health Profile: ') }}<strong>{{ collect($missing)->map(fn ($key) => $labels[$key])->implode(', ') }}</strong>.
            @unless($staff)<a href="{{ route('senior.health_profile') }}">{{ __('Add them so the card is complete.') }}</a>@endunless
        </div>
    @endif
    @unless($staff)
        <div class="ec-note" style="border-left-color: var(--green-2); background: #eef5ea; border-color: #cfe0c8;">
            {{ __('Print this card, cut it out and keep it in your wallet with your OSCA ID. You can also show this page on your phone to a nurse or rescuer.') }}
        </div>
    @endunless

    <div class="ec-sheet">
        {{-- Front: who the senior is, and who to call. --}}
        <section class="ec-card" aria-label="Emergency card, front">
            <div class="ec-head"><strong>EMERGENCY CARD</strong><span>OSCA Bansud · SeniorCare</span></div>
            <div class="ec-body">
                <div class="ec-photo">@if($photoUrl)<img src="{{ $photoUrl }}" alt="">@else{{ $initials }}@endif</div>
                <div>
                    <p class="ec-name">{{ $fullName }}</p>
                    @if($senior->birthdate)<p class="ec-line">Birthdate / Kaarawan: <b>{{ \Illuminate\Support\Carbon::parse($senior->birthdate)->format('M d, Y') }}</b> ({{ $age }})</p>@endif
                    <p class="ec-line">OSCA ID: <b>{{ $senior->osca_id_no ?: '—' }}</b></p>
                    <p class="ec-line">{{ $address }}</p>
                </div>
            </div>
            <div class="ec-ice">
                <small>In case of emergency, call / Tawagan kung may emergency</small>
                @if($health?->emergency_contact_name)
                    @if($health->emergency_contact_phone)<span class="phone">{{ $health->emergency_contact_phone }}</span>@endif
                    <strong>{{ $health->emergency_contact_name }}</strong>@if($health->emergency_contact_relationship) · {{ $health->emergency_contact_relationship }}@endif
                @else
                    {!! $none !!}
                @endif
            </div>
        </section>

        {{-- Back: what a nurse or rescuer needs to know. --}}
        <section class="ec-card" aria-label="Emergency card, back">
            <div class="ec-back">
                <div class="ec-grid">
                    <div class="ec-blood"><small>Blood type</small><b>{{ $blood }}</b></div>
                    <div class="ec-field"><small>Illnesses / Mga sakit</small><div>{!! $illnesses->isNotEmpty() ? e($illnesses->implode(', ')) : $none !!}</div></div>
                    <div class="ec-field"><small>Maintenance medicines / Gamot</small><div>{!! filled($health?->maintenance_medicines) ? e(preg_replace('/\s*\R\s*/', '; ', $health->maintenance_medicines)) : $none !!}</div></div>
                    <div class="ec-field"><small>Allergies</small><div>{!! filled($health->allergies ?? null) ? e(preg_replace('/\s*\R\s*/', '; ', $health->allergies)) : $none !!}</div></div>
                    @if(!empty($senior->philhealth_no))
                        <div class="ec-field is-wide"><small>PhilHealth No.</small><div>{{ $senior->philhealth_no }}</div></div>
                    @endif
                </div>
            </div>
            <div class="ec-foot">
                <span>Senior Citizen · RA 9994</span>
                <span>OSCA Office{{ $officePhone ? ': ' . $officePhone : ', Municipal Hall' }}</span>
            </div>
        </section>
    </div>
</body>
</html>
