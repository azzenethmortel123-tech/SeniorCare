@extends('layouts.senior')

@section('title', __('Messages'))
@section('page_title', __('Messages'))
@section('page_subtitle', __('Talk with the SeniorCare admins'))
@section('page_actions')
    <a href="{{ route('senior.chat.index') }}" class="sc-btn outline"><i class="bi bi-arrow-left"></i> {{ __('Inbox') }}</a>
    <a href="{{ route('senior.chat.compose') }}" class="sc-btn"><i class="bi bi-plus-lg"></i> {{ __('New Message') }}</a>
@endsection

@section('content')
    <div class="sc-chat has-thread single">
        <section class="sc-chat-thread">
            @include('senior.chat.partials.thread', ['conversation' => $conversation, 'roleLabels' => [
                'head_admin' => 'Head Admin',
                'federation_president' => 'Federation President',
                'encoder' => 'Encoder',
                'staff' => 'Staff',
                'barangay_admin' => 'Barangay Admin',
            ]])
        </section>
    </div>
@endsection
