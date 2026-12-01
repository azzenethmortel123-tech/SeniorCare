@extends('layouts.senior')

@section('title', __('Account Settings'))
@section('page_title', __('Account Settings'))
@section('page_subtitle', __('Security and password settings'))

@section('content')
    @if($errors->any())
        <div class="sc-notice tone-red" role="alert"><i class="bi bi-x-circle-fill" aria-hidden="true"></i><div>{{ $errors->first() }}</div></div>
    @endif

    <section class="sc-card" style="max-width: 640px;">
        <div class="sc-card-head">
            <h2><i class="bi bi-shield-lock"></i> {{ __('Password and Security') }}</h2>
            <p>{{ __('Change the temporary or current password of your account.') }}</p>
        </div>
        <div class="sc-app-note mb-3"><i class="bi bi-info-circle me-1"></i>{{ __('Use a password with at least 8 characters. Do not share it with anyone.') }}</div>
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
@endsection
