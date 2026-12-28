@extends('layouts.senior')

@section('title', __('Account Settings'))
@section('page_title', __('Account Settings'))
@section('page_subtitle', __('Security, devices, notifications and your data'))

@section('content')
    @if($errors->any())
        <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><div>{{ $errors->first() }}</div></div>
    @endif

    <div class="sc-settings">
        <div class="sc-settings-col">
            {{-- Where you're signed in: sign out a lost or borrowed phone. --}}
            <section class="sc-card" id="devices">
                <div class="sc-card-head">
                    <h2><i class="bi bi-phone"></i> {{ __('Where you are signed in') }}</h2>
                    <p>{{ __('If you see a phone or computer you do not know, sign it out and change your password.') }}</p>
                </div>
                @if(empty($devices))
                    <p class="sc-help mb-0">{{ __('Your devices will show here the next time you sign in.') }}</p>
                @else
                    <ul class="sc-list sc-devices">
                        @foreach($devices as $device)
                            <li>
                                <span class="sc-list-icon"><i class="bi {{ str_contains($device->name, 'Android') || str_contains($device->name, 'iOS') ? 'bi-phone' : 'bi-laptop' }}" aria-hidden="true"></i></span>
                                <div class="sc-list-body">
                                    <strong>{{ $device->name }}</strong>
                                    @if($device->current)
                                        <span class="sc-device-now"><i class="bi bi-circle-fill" aria-hidden="true"></i> {{ __('This device') }}</span>
                                    @else
                                        <span>{{ __('Last used :time', ['time' => $device->last_activity->diffForHumans()]) }}</span>
                                    @endif
                                    <small>{{ __('Signed in :date', ['date' => $device->signed_in->translatedFormat('M j, Y g:i A')]) }}</small>
                                </div>
                                @unless($device->current)
                                    <form method="POST" action="{{ route('senior.account.devices.sign_out', $device->id) }}">
                                        @csrf
                                        <button type="submit" class="sc-btn outline small"><i class="bi bi-box-arrow-right"></i> {{ __('Sign out') }}</button>
                                    </form>
                                @endunless
                            </li>
                        @endforeach
                    </ul>
                    @if(count($devices) > 1)
                        <form method="POST" action="{{ route('senior.account.devices.sign_out_others') }}" class="mt-2">
                            @csrf
                            <button type="submit" class="sc-btn outline small w-100"><i class="bi bi-shield-x"></i> {{ __('Sign out all other devices') }}</button>
                        </form>
                    @endif
                @endif
            </section>

            <section class="sc-card" id="password">
                <div class="sc-card-head">
                    <h2><i class="bi bi-shield-lock"></i> {{ __('Password and Security') }}</h2>
                    <p>{{ __('Change the temporary or current password of your account.') }}</p>
                </div>
                <div class="sc-app-note mb-3"><i class="bi bi-info-circle me-1"></i>{{ __('Use a password with at least 8 characters. Do not share it with anyone. Changing it also signs out your other devices.') }}</div>
                <form method="POST" action="{{ route('senior.account.settings.password') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="current_password" class="form-label">{{ __('Current Password') }}</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">{{ __('New Password') }}</label>
                        <input type="password" id="new_password" name="new_password" class="form-control" required minlength="8" autocomplete="new-password" data-password-rules>
                        <script src="/assets/js/osca-password-rules.js"></script>
                    </div>
                    <div class="mb-3">
                        <label for="new_password_confirmation" class="form-label">{{ __('Confirm New Password') }}</label>
                        <input type="password" id="new_password_confirmation" name="new_password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <button type="submit" class="sc-btn"><i class="bi bi-check2-circle"></i> {{ __('Save New Password') }}</button>
                </form>
            </section>
        </div>

        <div class="sc-settings-col">
            <section class="sc-card" id="contact">
                <div class="sc-card-head">
                    <h2><i class="bi bi-person-lines-fill"></i> {{ __('Email and mobile number') }}</h2>
                    <p>{{ __('Codes and notices are sent here. A new one is confirmed with a code first.') }}</p>
                </div>
                <dl class="sc-mini-dl mb-3">
                    <div><dt>{{ __('Email') }}</dt><dd>{{ $senior->email ?: '—' }}</dd></div>
                    <div><dt>{{ __('Mobile number') }}</dt><dd>{{ $senior->phone ?: '—' }}</dd></div>
                </dl>
                <a href="{{ route('senior.profile.edit') }}" class="sc-btn outline small"><i class="bi bi-pencil-square"></i> {{ __('Change email or mobile number') }}</a>
            </section>

            {{-- Family access: the one family member who can sign in for the senior (approved by the Barangay). --}}
            @if(\App\Services\SeniorFamilyAccess::ready())
                <section class="sc-card" id="family">
                    <div class="sc-card-head">
                        <h2><i class="bi bi-people"></i> {{ __('Family access') }}</h2>
                        <p>{{ __('One family member can sign in for you to see your services and apply for you, after your barangay approves.') }}</p>
                    </div>
                    @if($family)
                        <ul class="sc-list">
                            <li>
                                <span class="sc-list-icon"><i class="bi bi-person-heart" aria-hidden="true"></i></span>
                                <div class="sc-list-body">
                                    <strong>{{ $family->full_name }}</strong>
                                    <span>{{ __($family->relation) }} · {{ $family->status === 'approved' ? __('Can sign in for you') : __('Waiting for the barangay') }}</span>
                                    @if($family->status === 'approved' && $family->last_login_at)
                                        <small>{{ __('Last signed in :time', ['time' => \Illuminate\Support\Carbon::parse($family->last_login_at)->diffForHumans()]) }}</small>
                                    @endif
                                </div>
                            </li>
                        </ul>
                        <button type="button" class="sc-btn outline small w-100 mt-2" data-sc-open="removeFamilyDialog"><i class="bi bi-person-x"></i> {{ $family->status === 'approved' ? __('Remove access') : __('I do not know this person: cancel the request') }}</button>
                        <dialog class="sc-dialog" id="removeFamilyDialog" aria-labelledby="removeFamilyTitle">
                            <form method="POST" action="{{ route('senior.account.family.revoke') }}" class="sc-dialog-box">
                                @csrf
                                <div class="sc-dialog-head">
                                    <h2 id="removeFamilyTitle"><i class="bi bi-person-x text-danger me-1"></i>{{ $family->status === 'approved' ? __('Remove family access?') : __('Cancel the request?') }}</h2>
                                    <button type="button" class="sc-icon-btn" data-sc-dismiss aria-label="{{ __('Close') }}"><i class="bi bi-x-lg"></i></button>
                                </div>
                                <div class="sc-dialog-body"><p class="mb-0">{{ $family->status === 'approved' ? __(':name will be signed out and can no longer sign in for you.', ['name' => $family->full_name]) : __(':name will not be able to sign in for you.', ['name' => $family->full_name]) }}</p></div>
                                <div class="sc-dialog-foot">
                                    <button type="button" class="sc-btn outline small" data-sc-dismiss>{{ __('Cancel') }}</button>
                                    <button type="submit" class="sc-btn small"><i class="bi bi-person-x"></i> {{ __('Remove') }}</button>
                                </div>
                            </form>
                        </dialog>
                    @else
                        <p class="sc-help mb-0">{{ __('No family member is linked yet. Your family member can ask for access on the sign-in page ("Mag-sign in bilang kapamilya") using your OSCA ID and birthdate.') }}</p>
                    @endif
                </section>
            @endif

            @if($noticesReady)
                <section class="sc-card" id="notifications">
                    <div class="sc-card-head">
                        <h2><i class="bi bi-bell"></i> {{ __('Notifications') }}</h2>
                        <p>{{ __('Every notice always shows in SeniorCare. Choose if announcements and other notices also come by:') }}</p>
                    </div>
                    <form method="POST" action="{{ route('senior.account.notifications') }}">
                        @csrf
                        <div class="sc-checklist mb-2">
                            <label class="sc-check-row sc-switch-row">
                                <span><strong>{{ __('Email') }}</strong><small>{{ $senior->email ?: __('No email yet') }}</small></span>
                                <span class="form-check form-switch m-0"><input type="checkbox" class="form-check-input" role="switch" name="notify_email" value="1" @checked($notices['email'])></span>
                            </label>
                            <label class="sc-check-row sc-switch-row">
                                <span><strong>{{ __('Text message (SMS)') }}</strong><small>{{ $smsOn ? ($senior->phone ?: __('No mobile number yet')) : __('OSCA is not sending SMS right now.') }}</small></span>
                                <span class="form-check form-switch m-0"><input type="checkbox" class="form-check-input" role="switch" name="notify_sms" value="1" @checked($notices['sms'])></span>
                            </label>
                        </div>
                        <p class="sc-help">{{ __('Sign-in codes, pension releases and updates on your applications are always sent.') }}</p>
                        <button type="submit" class="sc-btn small"><i class="bi bi-check2"></i> {{ __('Save') }}</button>
                    </form>
                </section>
            @endif

            <section class="sc-card" id="display">
                <div class="sc-card-head">
                    <h2><i class="bi bi-fonts"></i> {{ __('Text size and language') }}</h2>
                    <p>{{ __('Text size is kept on this phone or computer.') }}</p>
                </div>
                <span class="sc-label d-block mb-1" id="setTextLabel">{{ __('Text size') }}</span>
                <div class="sc-seg sc-seg-3 mb-3" role="group" aria-labelledby="setTextLabel">
                    <button type="button" data-sc-text="" aria-pressed="true">A <small>{{ __('Normal') }}</small></button>
                    <button type="button" data-sc-text="lg" aria-pressed="false">A+ <small>{{ __('Large') }}</small></button>
                    <button type="button" data-sc-text="xl" aria-pressed="false">A++ <small>{{ __('Larger') }}</small></button>
                </div>
                <form method="POST" action="{{ route('portal.language') }}">
                    @csrf
                    <span class="sc-label d-block mb-1" id="setLangLabel">{{ __('Language') }}</span>
                    <div class="sc-seg" role="group" aria-labelledby="setLangLabel">
                        <button type="submit" name="locale" value="tl" aria-pressed="{{ app()->getLocale() === 'tl' ? 'true' : 'false' }}">Tagalog</button>
                        <button type="submit" name="locale" value="en" aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}">English</button>
                    </div>
                </form>
            </section>

            <section class="sc-card" id="my-data">
                <div class="sc-card-head">
                    <h2><i class="bi bi-download"></i> {{ __('Download my data') }}</h2>
                    <p>{{ __('A copy of the records OSCA keeps about you: profile, health, applications and pension. It opens in any browser and can be printed.') }}</p>
                </div>
                <a href="{{ route('senior.account.my_data') }}" class="sc-btn outline small"><i class="bi bi-file-earmark-arrow-down"></i> {{ __('Download a copy') }}</a>
            </section>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    // Same text size choice as the menu (kept on this device).
    (() => {
        const root = document.documentElement;
        const sync = () => document.querySelectorAll('[data-sc-text]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.scText === (root.dataset.scText || ''))));
        document.querySelectorAll('.sc-settings [data-sc-text]').forEach((b) => b.addEventListener('click', () => {
            if (b.dataset.scText) { root.dataset.scText = b.dataset.scText; } else { delete root.dataset.scText; }
            try { localStorage.setItem('sc_text', b.dataset.scText); } catch (e) {}
            sync();
        }));
        sync();
    })();
</script>
@endpush
