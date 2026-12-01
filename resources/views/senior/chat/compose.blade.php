@extends('layouts.senior')

@section('title', __('New Message'))
@section('page_title', __('New Message'))
@section('page_subtitle', __('Contact the OSCA support team'))

@section('content')
    @if($errors->any())
        <div class="sc-notice tone-red" role="alert">
            <i class="bi bi-x-circle-fill" aria-hidden="true"></i>
            <div>{{ $errors->first() }}</div>
        </div>
    @endif

    <form method="POST" action="{{ route('senior.chat.store') }}" class="sc-card sc-narrow">
        @csrf
        <div class="sc-card-head">
            <h2><i class="bi bi-chat-dots"></i> {{ __('Write a message') }}</h2>
        </div>

        <div class="mb-3">
            <label class="form-label" for="recipient_role">{{ __('To') }}</label>
            <select name="recipient_role" id="recipient_role" class="form-select" required>
                <option value="" disabled @selected(!old('recipient_role'))>{{ __('Choose a recipient...') }}</option>
                @foreach(['head_admin' => 'Head Admin', 'federation_president' => 'Federation President', 'encoder' => 'Encoder', 'staff' => 'Staff', 'barangay_admin' => 'Barangay Admin'] as $role => $label)
                    <option value="{{ $role }}" @selected(old('recipient_role') === $role)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label" for="body">{{ __('Message') }}</label>
            <textarea name="body" id="body" class="form-control" rows="6" required placeholder="{{ __('Write your message here...') }}">{{ old('body') }}</textarea>
        </div>

        <div class="d-flex flex-wrap gap-2 justify-content-end sc-inline">
            <a href="{{ route('senior.chat.index') }}" class="sc-btn outline">{{ __('Cancel') }}</a>
            <button type="submit" class="sc-btn"><i class="bi bi-send-fill"></i> {{ __('Send') }}</button>
        </div>
    </form>
@endsection
