<style>
    .osca-flash-stack {
        width: min(100%, 720px);
        margin: 0 auto 22px;
    }
    /* No message (or all closed): no empty space above the page. */
    .osca-flash-stack:not(:has(.osca-flash)) { display: none; }

    .osca-flash {
        display: flex;
        align-items: center;
        gap: 12px;
        width: 100%;
        margin-bottom: 10px;
        padding: 12px 14px;
        border: 1px solid transparent;
        border-radius: 8px;
        box-shadow: 0 5px 14px rgba(15, 23, 42, 0.08);
        text-align: left;
    }

    .osca-flash-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 30px;
        height: 30px;
        flex: 0 0 30px;
        border-radius: 50%;
        font-size: 0.9rem;
    }

    .osca-flash-copy {
        display: flex;
        flex: 1;
        flex-direction: column;
        gap: 2px;
        min-width: 0;
        font-size: 0.88rem;
    }

    .osca-flash-copy strong {
        font-size: .78rem;
        letter-spacing: 0.5px;
    }

    .osca-flash-close {
        border: 0;
        background: transparent;
        color: currentColor;
        cursor: pointer;
        font-size: 1.25rem;
        line-height: 1;
        opacity: 0.55;
        padding: 2px 4px;
    }

    .osca-flash-close:hover { opacity: 1; }
    .osca-flash-success { background: #ecfdf3; border-color: #b7e4c7; color: #216e39; }
    .osca-flash-success .osca-flash-icon { background: #d6f5df; color: #2f855a; }
    .osca-flash-warning { background: #fff9db; border-color: #eadb8b; color: #806b16; }
    .osca-flash-warning .osca-flash-icon { background: var(--os-warning-soft, #fff0a8); color: var(--os-warning-ink, #a16207); }
    .osca-flash-error { background: #fff0f0; border-color: #e7b4b4; color: #a52a2a; }
    .osca-flash-error .osca-flash-icon { background: #f8d4d4; color: #c0392b; }
    .osca-flash-info { background: #eaf7fd; border-color: #abd9ec; color: #176487; }
    .osca-flash-info .osca-flash-icon { background: #ccecf8; color: #1681ad; }
</style>

<div class="osca-flash-stack">
@php
    $flashMessages = [
        'success' => ['icon' => 'bi-check-circle-fill', 'title' => 'SUCCESS!', 'message' => session('success')],
        'status' => ['icon' => 'bi-check-circle-fill', 'title' => 'SUCCESS!', 'message' => session('status')],
        'warning' => ['icon' => 'bi-exclamation-triangle-fill', 'title' => 'WARNING!', 'message' => session('warning')],
        'error' => ['icon' => 'bi-x-circle-fill', 'title' => 'ERROR!', 'message' => session('error')],
        'info' => ['icon' => 'bi-info-circle-fill', 'title' => 'INFO!', 'message' => session('info')],
    ];
@endphp

@if($errors->any())
    @foreach($errors->all() as $message)
        <div class="osca-flash osca-flash-error" role="alert">
            <span class="osca-flash-icon"><i class="bi bi-x-circle-fill"></i></span>
            <span class="osca-flash-copy"><strong>ERROR!</strong><span>{{ $message }}</span></span>
            <button type="button" class="osca-flash-close" data-bs-dismiss="alert" aria-label="Close">&times;</button>
        </div>
    @endforeach
@else
    @foreach($flashMessages as $type => $flash)
        @if($flash['message'])
            <div class="osca-flash osca-flash-{{ $type === 'status' ? 'success' : $type }}" role="alert">
                <span class="osca-flash-icon"><i class="bi {{ $flash['icon'] }}"></i></span>
                <span class="osca-flash-copy"><strong>{{ $flash['title'] }}</strong><span>{{ $flash['message'] }}</span></span>
                <button type="button" class="osca-flash-close" data-bs-dismiss="alert" aria-label="Close">&times;</button>
            </div>
        @endif
    @endforeach
@endif
</div>
