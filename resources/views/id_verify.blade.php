{{-- Opened by scanning the QR code on a digital OSCA ID. Params: $state (valid|inactive|invalid), and
     for a found ID: $oscaNo, $barangay, $shortName, $isStaff, $seesRecord (+ record fields for staff). --}}
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>OSCA ID Check · SeniorCare</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 20px; font-family: Arial, Helvetica, sans-serif; background: #f6f3ea; color: #1f2a24; }
    .box { width: 100%; max-width: 440px; background: #fff; border: 1px solid #e3ddcc; border-top: 4px solid #c9a227; border-radius: 12px; padding: 26px 22px; box-shadow: 0 8px 24px rgba(29, 74, 54, .08); }
    .head { text-align: center; }
    .icon { width: 64px; height: 64px; margin: 0 auto 10px; border-radius: 50%; display: grid; place-items: center; font-size: 34px; }
    .is-valid .icon { background: #e4f3ea; color: #1d6b45; }
    .is-inactive .icon { background: #fff4d6; color: #8a6d12; }
    .is-invalid .icon { background: #fde8e6; color: #b3261e; }
    h1 { margin: 0 0 4px; font-size: 1.3rem; color: #1d4a36; }
    .is-invalid h1 { color: #b3261e; }
    .sub { margin: 0 0 16px; color: #4a5650; line-height: 1.45; font-size: .95rem; }
    dl { margin: 0; display: grid; grid-template-columns: auto 1fr; gap: 8px 14px; font-size: .95rem; }
    dt { color: #6a7570; }
    dd { margin: 0; font-weight: 600; }
    .staff { margin-top: 18px; padding-top: 16px; border-top: 1px dashed #d9d2bd; }
    .staff h2 { font-size: .8rem; letter-spacing: .06em; text-transform: uppercase; color: #6a7570; margin: 0 0 10px; }
    .person { display: flex; gap: 14px; align-items: center; margin-bottom: 12px; }
    .person img, .person .ph { width: 72px; height: 72px; border-radius: 10px; object-fit: cover; background: #eef1ec; display: grid; place-items: center; color: #9aa49f; font-size: 28px; flex: none; }
    .item { border: 1px solid #e3ddcc; border-radius: 10px; padding: 10px 12px; margin-top: 8px; font-size: .9rem; }
    .item strong { display: block; }
    .muted { color: #6a7570; font-size: .85rem; }
    .btn { display: inline-block; margin-top: 10px; padding: 9px 16px; border-radius: 8px; background: #1d4a36; color: #fff; text-decoration: none; font-weight: 600; font-size: .9rem; }
    .btn.light { background: #fff; color: #1d4a36; border: 1px solid #1d4a36; }
    .me-1 { margin-right: .3rem; }
    .foot { margin-top: 18px; text-align: center; font-size: .78rem; color: #8a938e; }
</style>
</head>
<body>
<main class="box is-{{ $state }}">
    <div class="head">
        @if($state === 'valid')
            <div class="icon" aria-hidden="true"><i class="bi bi-patch-check-fill"></i></div>
            <h1>Valid OSCA ID</h1>
            <p class="sub">Active senior citizen of Bansud, Oriental Mindoro.<br>Aktibong senior citizen ng Bansud.</p>
        @elseif($state === 'inactive')
            <div class="icon" aria-hidden="true"><i class="bi bi-exclamation-triangle-fill"></i></div>
            <h1>ID Not Active</h1>
            <p class="sub">This OSCA ID is not active in the OSCA records. Please ask the OSCA Office.<br>Hindi aktibo ang ID na ito. Magtanong sa OSCA Office.</p>
        @else
            <div class="icon" aria-hidden="true"><i class="bi bi-x-octagon-fill"></i></div>
            <h1>Not a Valid QR Code</h1>
            <p class="sub">This code does not match any OSCA ID of Bansud. The ID may be fake, or the OSCA ID number was replaced.<br>Hindi tugma ang code na ito sa kahit anong OSCA ID.</p>
        @endif
    </div>

    @if($state !== 'invalid')
        <dl>
            <dt>Name</dt><dd>{{ $seesRecord ? $fullName : $shortName }}</dd>
            <dt>OSCA ID No.</dt><dd>{{ $oscaNo }}</dd>
            @if($barangay)<dt>Barangay</dt><dd>{{ $barangay }}</dd>@endif
        </dl>

        @if($seesRecord)
            <section class="staff" aria-label="OSCA staff details">
                <h2><i class="bi bi-shield-lock me-1"></i> For OSCA staff</h2>
                <div class="person">
                    @if($photo)<img src="{{ $photo }}" alt="Photo of {{ $fullName }}">@else<span class="ph" aria-hidden="true"><i class="bi bi-person"></i></span>@endif
                    <div>
                        @if($birth)<div><span class="muted">Born</span> {{ $birth }}</div>@endif
                        @if($reason)<div><span class="muted">Not active:</span> {{ $reason }}</div>@endif
                        <div class="muted">Match the photo with the person holding the ID.</div>
                    </div>
                </div>

                @if(count($unclaimed))
                    <div class="muted">Not yet claimed</div>
                    @foreach($unclaimed as $item)
                        <div class="item">
                            <strong>{{ $item['title'] }}</strong>
                            ₱{{ $item['amount'] }} · {{ $item['status'] }}@if($item['date']) · {{ $item['date'] }}@endif
                            @if($item['url'])<br><a class="btn" href="{{ $item['url'] }}"><i class="bi bi-cash-coin me-1"></i> Open Payout Day</a>@endif
                        </div>
                    @endforeach
                @else
                    <div class="muted">No unclaimed pension or aid.</div>
                @endif

                @if($profileUrl)<a class="btn light" href="{{ $profileUrl }}"><i class="bi bi-person-vcard me-1"></i> Open Senior Profile</a>@endif
            </section>
        @elseif($isStaff)
            <p class="muted" style="margin-top:14px">This senior is not in your barangay, so only the basic details are shown.</p>
        @endif
    @endif

    <div class="foot">OSCA SeniorCare · Bansud, Oriental Mindoro</div>
</main>
</body>
</html>
