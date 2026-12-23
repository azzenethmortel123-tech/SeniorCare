{{--
    The senior's digital OSCA ID: a "Tingnan ang aking ID" button plus a pop-up that shows only the card.
    The card copies the OSCA Bansud ID template (front and back); tapping it flips to the other side.
    Positions are in template units: 1u = 1/733 of the card width (the template card is 733 x 491).
    Params: $senior (row), optional $buttonClass.
--}}
@php
    $digitalId = \App\Services\SeniorDigitalId::for($senior);
@endphp

<button type="button" class="{{ $buttonClass ?? 'sc-btn small' }}" data-sid-open aria-haspopup="dialog" aria-controls="sidModal">
    <i class="bi bi-person-vcard" aria-hidden="true"></i> {{ __('Tingnan ang aking ID') }}
</button>

@once
<div class="sid-modal" id="sidModal" role="dialog" aria-modal="true" aria-label="{{ __('Aking OSCA ID') }}" hidden>
    <div class="sid-backdrop" data-sid-close></div>
    <div class="sid-stage">
        <button type="button" class="sid-x" data-sid-close aria-label="{{ __('Isara') }}"><i class="bi bi-x-lg" aria-hidden="true"></i></button>

        @if($digitalId)
            <button type="button" class="sid-flip" data-sid-flip aria-pressed="false"
                    aria-label="{{ __('OSCA ID. Pindutin para makita ang kabilang side.') }}">
                <span class="sid-flip-in">
                    {{-- FRONT --}}
                    <span class="sid-face sid-front" aria-hidden="false">
                        <img class="sid-a sid-logo" src="{{ asset('assets/img/id-senior-logo.png') }}" alt="">
                        <span class="sid-a sid-gov">Republic of the Philippines<br>Office of the Senior Citizens Affairs<br>MUNICIPALITY OF BANSUD</span>
                        <img class="sid-a sid-seal" src="{{ $digitalId['seal'] ?? asset('assets/img/bansud-seal.png') }}" alt="">
                        <span class="sid-a sid-photo">
                            @if($digitalId['photo'])<img src="{{ $digitalId['photo'] }}" alt="">@endif
                        </span>

                        <span class="sid-a sid-line sid-ctrl"><span class="sid-v">{{ $digitalId['controlNo'] }}</span></span>
                        <span class="sid-a sid-lbl sid-ctrl-l">Control No.</span>
                        <span class="sid-a sid-line sid-date"><span class="sid-v">{{ $digitalId['dateIssued'] }}</span></span>
                        <span class="sid-a sid-lbl sid-date-l">Date Issued</span>

                        <span class="sid-a sid-txt sid-name-l">Name:</span>
                        <span class="sid-a sid-line sid-name"><span class="sid-v">{{ $digitalId['name'] }}</span></span>

                        <span class="sid-a sid-txt sid-addr-l">Address:</span>
                        <span class="sid-a sid-line sid-addr"><span class="sid-v">{{ $digitalId['address'] }}</span></span>
                        <span class="sid-a sid-txt sid-addr-town">, BANSUD, ORIENTAL MINDORO</span>

                        <span class="sid-a sid-line sid-dob"><span class="sid-v">{{ $digitalId['birth'] }}</span></span>
                        <span class="sid-a sid-lbl sid-dob-l">Date of Birth/Age</span>
                        <span class="sid-a sid-line sid-sex"><span class="sid-v">{{ $digitalId['sex'] }}</span></span>
                        <span class="sid-a sid-txt sid-sex-l">Sex:</span>

                        <span class="sid-a sid-note"><span>THIS CARD IS NON-</span><span>TRANSFERABLE AND</span><span>VALID ANYWHERE</span><span class="is-last">IN THE COUNTRY.</span></span>

                        <span class="sid-a sid-line sid-sig"></span>
                        <span class="sid-a sid-lbl sid-sig-l">Signature/Thumbmark</span>
                    </span>

                    {{-- BACK --}}
                    <span class="sid-face sid-back" aria-hidden="true">
                        <span class="sid-a sid-back-title">BENEFITS AND PRIVILEGES UNDER RA 9994</span>
                        <span class="sid-a sid-benefits">
                            @foreach(\App\Services\SeniorDigitalId::BENEFITS as $benefit)
                                <span class="sid-b">{{ $benefit }}</span>
                            @endforeach
                        </span>
                        <span class="sid-a sid-warn">Persons and Corporation violating RA 9994 shall be penalized.<br>Only for the exclusive use of senior citizens; abuse of privileges is punishable by law.</span>
                        @foreach($digitalId['officials'] as $i => $official)
                            <span class="sid-a sid-off sid-off-{{ $i }}">
                                <span class="sid-off-name">{{ $official['name'] }}</span>
                                <span>{{ $official['position'] }}</span>
                            </span>
                        @endforeach
                    </span>
                </span>
            </button>
            @php $idQr = \App\Services\SeniorIdQr::svg($senior); @endphp
            @if($idQr)
                <div class="sid-qr">
                    <span class="sid-qr-code" role="img" aria-label="{{ __('QR code ng iyong OSCA ID') }}">{!! $idQr !!}</span>
                    <span class="sid-qr-text">
                        <strong>{{ __('QR ng iyong ID') }}</strong>
                        {{ __('Ipa-scan ito sa OSCA, sa Barangay sa araw ng payout, o sa tindahan para makita nilang valid ang iyong ID.') }}
                    </span>
                </div>
            @endif
            @if(!$digitalId['dateIssued'])
                @php $hasOscaCopy = \App\Http\Controllers\SeniorPortalController::hasOscaIdCopy((int) $senior->id); @endphp
                {{-- A copy already saved (e.g. at registration): only the date is asked, not another upload. --}}
                <a class="sid-missing" href="{{ route('senior.profile', ['add' => $hasOscaCopy ? 'osca_date' : 'osca_id']) }}">
                    <i class="bi bi-calendar-plus" aria-hidden="true"></i>
                    <span>{{ $hasOscaCopy ? __('No Date Issued yet. Type the date written on your OSCA ID.') : __('Walang Date Issued pa. I-upload ang kopya ng iyong OSCA ID at ilagay ang petsa.') }}</span>
                </a>
            @elseif(!empty($senior->osca_id_issued_on_to_check))
                <div class="sid-missing" role="note">
                    <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                    <span>{{ __('Itutugma pa ng OSCA o ng Barangay ang Date Issued sa kopya ng iyong OSCA ID.') }}</span>
                </div>
            @endif
        @else
            <div class="sid-empty">
                <span class="sid-empty-icon"><i class="bi bi-hourglass-split" aria-hidden="true"></i></span>
                <strong>{{ __('Wala pa po kayong OSCA ID') }}</strong>
                <p>{{ __('Lalabas dito ang inyong digital ID kapag aprubado na ang inyong registration at may OSCA ID number na kayo.') }}</p>
            </div>
        @endif
    </div>
</div>

<style>
    .sid-modal { position: fixed; inset: 0; z-index: 10010; display: grid; place-items: center; padding: 16px; overflow-y: auto; }
    .sid-modal[hidden] { display: none; }
    .sid-backdrop { position: absolute; inset: 0; background: rgba(10, 30, 21, .78); backdrop-filter: blur(3px); }
    .sid-stage { position: relative; width: min(760px, 100%, calc((100dvh - 80px) * 733 / 491)); }
    .sid-x { position: absolute; top: -40px; right: 0; width: 32px; height: 32px; border-radius: 50%; border: 0; background: rgba(255, 255, 255, .92); color: #1d1d1d; display: grid; place-items: center; font-size: .95rem; box-shadow: 0 2px 8px rgba(0, 0, 0, .3); }
    .sid-x:hover { background: #fff; }
    .sid-missing { display: flex; gap: 10px; align-items: center; margin-top: 12px; padding: 10px 14px; border-radius: 12px; background: #fff; color: var(--os-forest, #18371b); font-size: .92rem; font-weight: 700; line-height: 1.35; text-decoration: none; box-shadow: 0 8px 24px rgba(0, 0, 0, .25); }
    .sid-qr { display: flex; gap: 12px; align-items: center; margin-top: 12px; padding: 10px 14px; border-radius: 12px; background: #fff; color: var(--os-forest, #18371b); font-size: .9rem; line-height: 1.35; box-shadow: 0 8px 24px rgba(0, 0, 0, .25); }
    .sid-qr-code { flex: none; width: 96px; height: 96px; display: block; }
    .sid-qr-code svg { width: 100%; height: 100%; display: block; }
    .sid-qr-code svg .qr-dark, .sid-qr-code svg path { fill: #000; }
    .sid-qr-text strong { display: block; font-size: 1rem; }
    @media (max-height: 520px) { .sid-qr-code { width: 72px; height: 72px; } }
    .sid-missing i { color: var(--os-amber, #D49A3A); font-size: 1.3rem; }
    .sid-missing:hover { color: var(--os-forest, #18371b); background: #fffbea; }
    .sid-x:focus-visible, .sid-flip:focus-visible { outline: 3px solid var(--os-amber, #D49A3A); outline-offset: 3px; }
    body.sid-open { overflow: hidden; }

    /* Flip card */
    .sid-flip { display: block; width: 100%; padding: 0; border: 0; background: none; perspective: 1600px; cursor: pointer; border-radius: 4px; }
    .sid-flip-in { position: relative; display: block; width: 100%; aspect-ratio: 733 / 491; transition: transform .7s cubic-bezier(.4, .2, .2, 1); transform-style: preserve-3d; container-type: inline-size; }
    .sid-flip.is-back .sid-flip-in { transform: rotateY(180deg); }
    @media (prefers-reduced-motion: reduce) { .sid-flip-in { transition: none; } }

    /* The card itself: white, thin dark frame, Calibri like the printed template. */
    .sid-face { position: absolute; inset: 0; display: block; overflow: hidden; background: #fff; color: #000;
        border: calc(100cqw / 733 * 2.5) solid #333; box-shadow: 0 18px 50px rgba(0, 0, 0, .45);
        font-family: Calibri, Carlito, 'Segoe UI', Arial, sans-serif; text-align: left; line-height: 1.15;
        -webkit-backface-visibility: hidden; backface-visibility: hidden; }
    .sid-face { --u: calc(100cqw / 733); }
    .sid-back { transform: rotateY(180deg); }
    .sid-a { position: absolute; display: block; }

    /* FRONT */
    .sid-logo { left: calc(var(--u) * 4); top: calc(var(--u) * 5); width: calc(var(--u) * 90); height: calc(var(--u) * 90); object-fit: contain; }
    .sid-gov { left: calc(var(--u) * 86); top: calc(var(--u) * 20); width: calc(var(--u) * 350); text-align: center; font-weight: 700; font-size: calc(var(--u) * 22); line-height: calc(var(--u) * 30); }
    .sid-seal { left: calc(var(--u) * 424); top: calc(var(--u) * 5); width: calc(var(--u) * 95); height: calc(var(--u) * 90); object-fit: contain; }
    .sid-photo { left: calc(var(--u) * 523); top: calc(var(--u) * 10); width: calc(var(--u) * 197); height: calc(var(--u) * 194); border: calc(var(--u) * 2.5) solid #8c8c8c; overflow: hidden; }
    .sid-photo img { width: 100%; height: 100%; object-fit: cover; display: block; }

    .sid-line { height: calc(var(--u) * 26); border-bottom: calc(var(--u) * 2) solid #000; display: flex; align-items: flex-end; justify-content: center; }
    .sid-v { display: block; max-width: 100%; overflow: hidden; white-space: nowrap; text-overflow: ellipsis; font-size: calc(var(--u) * 17); font-weight: 700; padding-bottom: calc(var(--u) * 2); }
    .sid-lbl { font-size: calc(var(--u) * 19.5); text-align: center; }
    .sid-txt { font-size: calc(var(--u) * 22); white-space: nowrap; }

    .sid-ctrl { left: calc(var(--u) * 20); width: calc(var(--u) * 156); top: calc(var(--u) * 141); }
    .sid-ctrl-l { left: calc(var(--u) * 20); width: calc(var(--u) * 156); top: calc(var(--u) * 175); }
    .sid-date { left: calc(var(--u) * 232); width: calc(var(--u) * 274); top: calc(var(--u) * 141); }
    .sid-date-l { left: calc(var(--u) * 232); width: calc(var(--u) * 274); top: calc(var(--u) * 175); }

    .sid-name-l { left: calc(var(--u) * 20); top: calc(var(--u) * 230); }
    .sid-name { left: calc(var(--u) * 84); width: calc(var(--u) * 622); top: calc(var(--u) * 227); justify-content: flex-start; padding-left: calc(var(--u) * 8); }

    .sid-addr-l { left: calc(var(--u) * 20); top: calc(var(--u) * 278); }
    .sid-addr { left: calc(var(--u) * 100); width: calc(var(--u) * 320); top: calc(var(--u) * 275); justify-content: flex-start; padding-left: calc(var(--u) * 6); }
    .sid-addr .sid-v { font-size: calc(var(--u) * 15); }
    .sid-addr-town { left: calc(var(--u) * 417); top: calc(var(--u) * 276); font-weight: 700; text-decoration: underline; text-decoration-thickness: calc(var(--u) * 2); text-underline-offset: calc(var(--u) * 3); }

    .sid-dob { left: calc(var(--u) * 20); width: calc(var(--u) * 331); top: calc(var(--u) * 323); }
    .sid-dob-l { left: calc(var(--u) * 20); width: calc(var(--u) * 331); top: calc(var(--u) * 356); }
    .sid-sex { left: calc(var(--u) * 407); width: calc(var(--u) * 109); top: calc(var(--u) * 323); }
    .sid-sex-l { left: calc(var(--u) * 447); top: calc(var(--u) * 355); font-size: calc(var(--u) * 19.5); }

    .sid-note { left: calc(var(--u) * 542); width: calc(var(--u) * 166); top: calc(var(--u) * 354); font-size: calc(var(--u) * 17.5); line-height: calc(var(--u) * 26.5); font-weight: 700; }
    .sid-note > span { display: block; white-space: nowrap; text-align: justify; text-align-last: justify; }
    .sid-note > .is-last { text-align-last: left; }

    .sid-sig { left: calc(var(--u) * 20); width: calc(var(--u) * 482); top: calc(var(--u) * 424); }
    .sid-sig-l { left: calc(var(--u) * 20); width: calc(var(--u) * 482); top: calc(var(--u) * 455); font-size: calc(var(--u) * 22); }

    /* BACK */
    .sid-back-title { left: 0; right: 0; top: calc(var(--u) * 14); text-align: center; font-weight: 700; font-size: calc(var(--u) * 22); text-decoration: underline; text-decoration-thickness: calc(var(--u) * 2); text-underline-offset: calc(var(--u) * 3); }
    .sid-benefits { left: calc(var(--u) * 6); width: calc(var(--u) * 700); top: calc(var(--u) * 41); font-size: calc(var(--u) * 18.8); line-height: calc(var(--u) * 24); }
    .sid-b { display: block; padding-left: calc(var(--u) * 12); text-indent: calc(var(--u) * -12); }
    .sid-b::before { content: '\2022'; display: inline-block; width: calc(var(--u) * 12); text-indent: 0; }
    .sid-warn { left: 0; right: 0; top: calc(var(--u) * 334); text-align: center; font-weight: 700; font-size: calc(var(--u) * 18.8); line-height: calc(var(--u) * 24); }
    .sid-off { top: calc(var(--u) * 428); width: calc(var(--u) * 320); text-align: center; font-size: calc(var(--u) * 21); line-height: calc(var(--u) * 26); }
    .sid-off-0 { left: calc(var(--u) * (111 - 160)); }
    .sid-off-1 { left: calc(var(--u) * (554 - 160)); }
    .sid-off span { display: block; }
    .sid-off-name { text-decoration: underline; text-decoration-thickness: calc(var(--u) * 1.5); text-underline-offset: calc(var(--u) * 3); min-height: calc(var(--u) * 26); }

    .sid-empty { background: #fff; border-radius: 16px; text-align: center; padding: 28px 20px; color: var(--os-text, #26372D); box-shadow: 0 18px 50px rgba(0, 0, 0, .35); }
    .sid-empty-icon { width: 64px; height: 64px; border-radius: 50%; display: inline-grid; place-items: center; background: rgba(212, 154, 58, .16); color: var(--os-amber, #D49A3A); font-size: 1.8rem; margin-bottom: 12px; }
    .sid-empty strong { display: block; font-size: 1.2rem; margin-bottom: 6px; }
    .sid-empty p { margin: 0 auto; max-width: 420px; font-size: 1rem; color: var(--os-text-2, #68756C); }
</style>

<script>
(function () {
    var modal = document.getElementById('sidModal');
    if (!modal) return;
    // Keep the pop-up at the end of <body> so it sits above every page layer.
    if (modal.parentNode !== document.body) document.body.appendChild(modal);
    var card = modal.querySelector('[data-sid-flip]');
    var closeBtn = modal.querySelector('.sid-x');
    var opener = null;

    function showSide(back) {
        if (!card) return;
        card.classList.toggle('is-back', back);
        card.setAttribute('aria-pressed', back ? 'true' : 'false');
        card.querySelector('.sid-front').setAttribute('aria-hidden', back ? 'true' : 'false');
        card.querySelector('.sid-back').setAttribute('aria-hidden', back ? 'false' : 'true');
    }
    function open(trigger) {
        opener = trigger || null;
        showSide(false);
        modal.hidden = false;
        document.body.classList.add('sid-open');
        (card || closeBtn).focus();
    }
    function close() {
        modal.hidden = true;
        document.body.classList.remove('sid-open');
        if (opener) opener.focus();
    }

    document.addEventListener('click', function (e) {
        var openBtn = e.target.closest('[data-sid-open]');
        if (openBtn) { e.preventDefault(); open(openBtn); return; }
        if (e.target.closest('[data-sid-close]')) { close(); return; }
        if (card && e.target.closest('[data-sid-flip]')) showSide(!card.classList.contains('is-back'));
    });
    document.addEventListener('keydown', function (e) {
        if (modal.hidden) return;
        if (e.key === 'Escape') { close(); return; }
        if (e.key === 'Tab') {
            var items = [closeBtn, card].filter(Boolean);
            var i = items.indexOf(document.activeElement);
            e.preventDefault();
            items[(i + (e.shiftKey ? items.length - 1 : 1)) % items.length].focus();
        }
    });
})();
</script>
@endonce
