@extends('layouts.senior')

@section('title', __('Messages'))
@section('page_title', __('Messages'))
@section('page_subtitle', __('Talk with the SeniorCare admins'))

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
