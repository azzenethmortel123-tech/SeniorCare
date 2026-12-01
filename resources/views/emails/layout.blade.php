{{-- Shared, compact layout for every OSCA SeniorCare email. Sections: heading, content. --}}
<!DOCTYPE html>
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('heading', 'OSCA SeniorCare')</title>
</head>
<body style="margin:0;background:#f4f6f9;color:#1f2937;font-family:Arial,Helvetica,sans-serif;padding:20px 12px;line-height:1.55;font-size:15px;">
    <div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #dfe7ee;border-top:4px solid #1e4d23;border-radius:10px;padding:24px 26px;">
        <p style="margin:0 0 4px;color:#225026;font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;">OSCA SeniorCare · Bansud</p>
        <h1 style="margin:0 0 14px;font-size:20px;color:#17381a;">@yield('heading')</h1>
        @yield('content')
        @php($siteUrl = \App\Services\SystemSettingsService::siteUrl())
        <p style="margin:18px 0 0;">
            <a href="{{ $siteUrl }}" style="display:inline-block;padding:9px 16px;border-radius:6px;background:#225026;color:#ffffff;text-decoration:none;font-weight:700;">Buksan ang SeniorCare</a>
            <span style="display:block;margin-top:6px;color:#64748b;font-size:12px;">{{ preg_replace('#^https?://#', '', $siteUrl) }}</span>
        </p>
        <p style="margin:20px 0 0;padding-top:12px;border-top:1px solid #edf2ee;color:#64748b;font-size:12px;">
            {{ \App\Services\EmailTemplates::text('footer', 'body') }}
        </p>
    </div>
</body>
</html>
