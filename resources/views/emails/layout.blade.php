{{-- Shared layout for every OSCA SeniorCare email, in the portal's green, gold and cream look.
     Sections: tpl (template key, for the button and link), heading, content. Email clients need inline styles. --}}
@php
    $T = \App\Services\EmailTemplates::class;
    $tplKey = trim($__env->yieldContent('tpl')) ?: null;
    $brand = $T::raw($T::FOOTER_KEY, 'brand');
    $button = $T::button($tplKey);
    $link = $T::link($tplKey);
    $linkText = $T::linkText($tplKey);
    $footer = $T::text($T::FOOTER_KEY, 'body');
@endphp
<!DOCTYPE html>
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('heading', 'OSCA SeniorCare')</title>
</head>
<body style="margin:0;padding:24px 12px;background:#f7f1e3;color:#1e2b22;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.6;">
    <div style="max-width:560px;margin:0 auto;">
        <div style="background:#183324;border-radius:14px 14px 0 0;padding:16px 26px;border-bottom:3px solid #c9a24a;">
            @if($brand !== '')
                <p style="margin:0;color:#e8d29a;font-size:11px;font-weight:700;letter-spacing:.14em;text-transform:uppercase;">{{ $brand }}</p>
            @endif
        </div>
        <div style="background:#fffdf7;border:1px solid #e8dec4;border-top:0;border-radius:0 0 14px 14px;padding:26px 26px 22px;">
            <h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:24px;font-weight:600;line-height:1.25;color:#183324;">@yield('heading')</h1>
            @yield('content')
            @if($button !== '')
                <p style="margin:22px 0 0;">
                    <a href="{{ $link }}" style="display:inline-block;padding:11px 20px;border-radius:999px;background:#183324;color:#f7f1e3;text-decoration:none;font-weight:700;font-size:14px;">{{ $button }}</a>
                </p>
            @endif
            @if($linkText !== '')
                <p style="margin:8px 0 0;font-size:12px;"><a href="{{ $link }}" style="color:#a8822f;text-decoration:none;">{{ $linkText }}</a></p>
            @endif
            @if($footer !== '')
                <p style="margin:22px 0 0;padding-top:14px;border-top:1px solid #e8dec4;color:#55604f;font-size:12px;">{{ $footer }}</p>
            @endif
        </div>
    </div>
</body>
</html>
