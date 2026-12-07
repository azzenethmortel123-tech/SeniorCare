{{-- New password with the reset code (the same rules as registration). --}}
<div data-otp-extra>
    <div class="au-field">
        <label for="password">Bagong password</label>
        <div class="au-input">
            <i class="bi bi-lock" aria-hidden="true"></i>
            <input type="password" id="password" name="password" required autocomplete="new-password" minlength="{{ \App\Services\SeniorPassword::MIN }}">
            <button type="button" class="au-eye password-toggle" data-password-toggle="password" aria-label="Show password"><i class="bi bi-eye"></i></button>
        </div>
        <small class="text-muted d-block mt-1">8 characters pataas, may malaking letra, numero at espesyal na character (hal. ! @ # -).</small>
    </div>
    <div class="au-field">
        <label for="password_confirmation">Ulitin ang bagong password</label>
        <div class="au-input">
            <i class="bi bi-lock" aria-hidden="true"></i>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
        </div>
    </div>
</div>
