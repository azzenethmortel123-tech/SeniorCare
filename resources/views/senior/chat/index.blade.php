@extends('layouts.senior')

@section('title', __('Messages'))
@section('page_title', __('Messages'))
@section('page_subtitle', __('Talk with the SeniorCare admins'))
@section('page_actions')
    <a href="{{ route('senior.chat.compose') }}" class="sc-btn"><i class="bi bi-plus-lg"></i> {{ __('New Message') }}</a>
@endsection

@php
    $roleLabels = [
        'head_admin' => 'Head Admin',
        'federation_president' => 'Federation President',
        'encoder' => 'Encoder',
        'staff' => 'Staff',
        'barangay_admin' => 'Barangay Admin',
    ];
    $conversations = $conversations ?? collect();
    $conversation  = $conversation ?? null;
@endphp

@section('content')
    <div class="sc-chat {{ $conversation ? 'has-thread' : '' }}">
        <aside class="sc-chat-inbox" aria-label="{{ __('Inbox') }}">
            <div class="sc-chat-inbox-head">
                <h2>{{ __('Inbox') }} <span class="sc-pill tone-slate">{{ $conversations->count() }}</span></h2>
            </div>
            <div class="sc-chat-list">
                @forelse($conversations as $c)
                    <a href="{{ route('senior.chat.show', $c->id) }}" class="sc-chat-item {{ $conversation && (int) $conversation->id === (int) $c->id ? 'active' : '' }}">
                        <span class="sc-chat-avatar"><i class="bi bi-person-fill"></i></span>
                        <span class="sc-chat-item-body">
                            <span class="sc-chat-item-top">
                                <strong>{{ $roleLabels[$c->recipient_role] ?? $c->recipient_role }}</strong>
                                <small>{{ optional($c->last_message_at)->format('M d') }}</small>
                            </span>
                            <span class="sc-chat-preview">{{ optional($c->latestMessage)->body ?? __('No messages yet...') }}</span>
                        </span>
                    </a>
                @empty
                    @include('senior.partials.empty', ['card' => false, 'icon' => 'bi-chat-square-text', 'title' => __('No messages found.'), 'actionUrl' => route('senior.chat.compose'), 'actionLabel' => __('New Message')])
                @endforelse
            </div>
        </aside>

        <section class="sc-chat-thread">
            @if($conversation)
                @include('senior.chat.partials.thread', ['conversation' => $conversation, 'roleLabels' => $roleLabels])
            @else
                <div class="sc-chat-placeholder">
                    <i class="bi bi-chat-square-text"></i>
                    <strong>{{ __('Choose a message on the left') }}</strong>
                    <span>{{ __('Choose a conversation in the inbox to see it.') }}</span>
                </div>
            @endif
        </section>
    </div>
@endsection
