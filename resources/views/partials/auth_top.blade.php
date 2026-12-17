{{-- Top of an auth card: logo and name on the left, a back link on the right. Optional $backUrl, $backLabel ($backUrl false: no link). --}}
<div class="lc-top">
    <a href="{{ url('/') }}" class="lc-brand">
        <span class="lc-mark"><img src="{{ osca_logo() }}" alt="OSCA SeniorCare logo"></span>
        <span><span class="lc-eyebrow">OSCA BANSUD</span><span class="lc-name">SeniorCare</span></span>
    </a>
    @if(($backUrl ?? null) !== false)
        <a href="{{ $backUrl ?? url('/') }}" class="lc-home{{ empty($backUrl) ? ' is-site-home' : '' }}">← {{ $backLabel ?? 'Home' }}</a>
    @endif
</div>
