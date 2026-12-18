<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('My SeniorCare data') }} · {{ $name }}</title>
<style>
    body { font-family: Arial, Helvetica, sans-serif; color: #1f2a24; background: #f6f3ea; margin: 0; padding: 24px 14px; line-height: 1.5; }
    main { max-width: 860px; margin: 0 auto; background: #fff; border: 1px solid #e3ddcc; border-radius: 12px; padding: 24px; }
    h1 { color: #1d4a36; font-size: 1.5rem; margin: 0 0 4px; }
    h2 { color: #1d4a36; font-size: 1.1rem; margin: 26px 0 8px; padding-bottom: 6px; border-bottom: 2px solid #c9a227; }
    .meta { color: #5b6660; font-size: .9rem; margin: 0 0 6px; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: .92rem; }
    th, td { text-align: left; vertical-align: top; padding: 6px 8px; border-bottom: 1px solid #ece7da; word-break: break-word; }
    th { width: 34%; color: #4a5650; font-weight: 600; background: #faf8f2; }
    .record { color: #8a6d12; font-size: .8rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; margin: 12px 0 4px; }
    .none { color: #7b847f; font-style: italic; margin: 0; }
    .note { background: #fff8e1; border-left: 4px solid #c9a227; padding: 10px 12px; font-size: .88rem; border-radius: 6px; }
    @media print { body { background: #fff; padding: 0; } main { border: 0; padding: 0; } }
</style>
</head>
<body>
<main>
    <h1>{{ __('My SeniorCare data') }}</h1>
    <p class="meta">{{ $name }} · {{ __('Downloaded on :date', ['date' => $generatedAt->translatedFormat('F j, Y g:i A')]) }}</p>
    <p class="note">{{ __('This is a copy of the records OSCA keeps about you in SeniorCare. Keep it private. To correct something, edit your profile or ask the OSCA office.') }}</p>

    <h2>{{ __('Profile') }}</h2>
    <table>
        @foreach($profile as $label => $value)
            <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
        @endforeach
    </table>

    @foreach($sections as $section)
        <h2>{{ __($section['title']) }}</h2>
        @forelse($section['rows'] as $i => $row)
            @if(count($section['rows']) > 1)<div class="record">#{{ $i + 1 }}</div>@endif
            <table>
                @foreach($row as $label => $value)
                    <tr><th>{{ $label }}</th><td>{{ $value }}</td></tr>
                @endforeach
            </table>
        @empty
            <p class="none">{{ __('None recorded.') }}</p>
        @endforelse
    @endforeach
</main>
</body>
</html>
