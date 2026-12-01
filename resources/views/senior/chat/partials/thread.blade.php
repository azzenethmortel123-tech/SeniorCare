{{-- One conversation: header, messages and reply box. Needs $conversation and $roleLabels. --}}
<header class="sc-chat-thread-head">
    <a href="{{ route('senior.chat.index') }}" class="sc-icon-btn sc-chat-back" aria-label="{{ __('Back to Inbox') }}"><i class="bi bi-arrow-left"></i></a>
    <span class="sc-chat-avatar"><i class="bi bi-person-fill"></i></span>
    <div>
        <small>{{ __('Talking with') }}</small>
        <strong>{{ $roleLabels[$conversation->recipient_role] ?? $conversation->recipient_role }}</strong>
    </div>
</header>

<div class="sc-chat-body" id="chatBody">
    @foreach($conversation->messages as $msg)
        @php $mine = $msg->sender_type === 'senior'; @endphp
        <div class="sc-bubble {{ $mine ? 'me' : 'them' }}">
            @unless($mine)<span class="sc-bubble-from">{{ $msg->senderLabel() }}</span>@endunless
            <div>{{ $msg->body }}</div>
            <small>{{ optional($msg->created_at)->format('M d, g:i A') }}</small>
        </div>
    @endforeach
</div>

@if(!request()->boolean('read_receipt'))
    <form id="chatReadReceiptForm" method="POST" action="{{ route('senior.chat.read', $conversation->id) }}" class="d-none">
        @csrf
        <button type="submit">{{ __('Mark messages as read') }}</button>
    </form>
@endif

<form method="POST" action="{{ route('senior.chat.reply', $conversation->id) }}" class="sc-chat-reply">
    @csrf
    <label for="chatReply" class="visually-hidden">{{ __('Message') }}</label>
    <input type="text" id="chatReply" name="body" class="form-control" placeholder="{{ __('Write your message...') }}" required autocomplete="off">
    <button type="submit" class="sc-btn"><i class="bi bi-send-fill"></i><span>{{ __('Send') }}</span></button>
</form>

@push('scripts')
<script>
    const chatBody = document.getElementById('chatBody');
    if (chatBody) chatBody.scrollTop = chatBody.scrollHeight;
    document.getElementById('chatReadReceiptForm')?.requestSubmit();
</script>
@endpush
