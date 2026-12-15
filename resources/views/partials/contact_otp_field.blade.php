{{--
    Registration: confirms the mobile number (or the email when SMS is off) with a code before the account
    is made. Reads the phone, email and first name fields of the same form.
--}}
@php($otpRequired = \App\Http\Controllers\RegistrationContactController::required())
@if($otpRequired)
    <div class="contact-otp" data-contact-otp data-url="{{ route('senior.register.contact_code', [], false) }}">
        <label for="contact_otp" class="d-block fw-semibold mb-1">
            Verification code <span class="required-mark">*</span>
        </label>
        <small class="text-muted d-block mb-2">
            {{ \App\Services\Otp::smsAvailable()
                ? 'Para matiyak na tama ang numero, magpapadala kami ng 6-digit na code sa cellphone number na inilagay mo.'
                : 'Para matiyak na tama ang email, magpapadala kami ng 6-digit na code sa email na inilagay mo.' }}
        </small>
        <div class="contact-otp-row">
            <input type="text" id="contact_otp" name="contact_otp" inputmode="numeric" pattern="\d{6}" maxlength="6"
                   autocomplete="one-time-code" placeholder="••••••" required class="form-control contact-otp-input">
            <button type="button" class="btn btn-outline-success contact-otp-send" data-contact-otp-send>
                <i class="bi bi-send"></i> <span>Ipadala ang code</span>
            </button>
        </div>
        <div class="small mt-1" data-contact-otp-status role="status" aria-live="polite"></div>
        @error('contact_otp')<div class="field-error mt-1" role="alert">{{ $message }}</div>@enderror
    </div>
    @once
        <style>
            .contact-otp { margin: .5rem 0 1rem; }
            .contact-otp-row { display: flex; gap: .5rem; flex-wrap: wrap; }
            .contact-otp-input { max-width: 11rem; font-size: 1.25rem; font-weight: 700; letter-spacing: .35em; text-align: center; }
            .contact-otp [data-contact-otp-status].is-ok { color: var(--os-success, #1f6b35); }
            .contact-otp [data-contact-otp-status].is-bad { color: var(--os-danger, #b42318); }
        </style>
        <script>
            document.addEventListener('click', async (event) => {
                const button = event.target.closest('[data-contact-otp-send]');
                if (!button) return;
                const box = button.closest('[data-contact-otp]');
                const form = button.closest('form');
                const status = box.querySelector('[data-contact-otp-status]');
                const value = (name) => (form.querySelector('[name="' + name + '"]') || {}).value || '';
                const body = new FormData();
                body.append('_token', value('_token'));
                body.append('phone', value('phone'));
                body.append('email', value('email'));
                body.append('first_name', value('first_name'));
                button.disabled = true;
                status.className = 'small mt-1';
                status.textContent = 'Ipinapadala…';
                let wait = 0;
                try {
                    const response = await fetch(box.dataset.url, { method: 'POST', body, headers: { 'Accept': 'application/json' } });
                    const data = await response.json();
                    const message = data.message || (data.errors ? Object.values(data.errors)[0][0] : 'Hindi naipadala ang code.');
                    status.textContent = message;
                    status.classList.add(data.ok ? 'is-ok' : 'is-bad');
                    wait = Number(data.wait || 0);
                    if (data.ok) box.querySelector('[name="contact_otp"]').focus();
                } catch (error) {
                    status.textContent = 'Hindi naipadala ang code. Suriin ang internet at subukan muli.';
                    status.classList.add('is-bad');
                }
                // Another code only after the countdown.
                const label = button.querySelector('span');
                const tick = () => {
                    if (wait > 0) {
                        label.textContent = 'Ipadala ulit (' + wait-- + 's)';
                        setTimeout(tick, 1000);
                    } else {
                        label.textContent = 'Ipadala ulit ang code';
                        button.disabled = false;
                    }
                };
                tick();
            });
            document.addEventListener('input', (event) => {
                if (event.target.matches('[name="contact_otp"]')) {
                    event.target.value = event.target.value.replace(/\D+/g, '').slice(0, 6);
                }
            });
        </script>
    @endonce
@endif
