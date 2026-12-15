<!DOCTYPE html>
<html lang="tl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Ticket | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: var(--os-forest-2, #225026); --green-dark: var(--os-forest, #17381a); --gold: var(--os-amber, #f4d03f); --line: var(--os-border-strong, #cbd5e1); --muted: var(--os-text-2, #64748b); }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px 16px; background: var(--os-forest-soft, #edf5ee); color: var(--os-text, #1e293b); font-family: Arial, Helvetica, sans-serif; font-size: 16px; }
        .wrap { width: min(680px, 100%); margin: 0 auto; }
        .brand { display: flex; gap: 10px; align-items: center; margin-bottom: 14px; color: var(--green-dark); font-weight: 800; text-decoration: none; }
        .brand img { width: 40px; height: 40px; border-radius: 50%; }
        .card { margin-bottom: 14px; padding: 18px; border: 1px solid var(--line); border-top: 5px solid var(--green); border-radius: 6px; background: #fff; }
        h1 { margin: 0 0 6px; color: var(--green-dark); font-size: 1.4rem; }
        form { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 10px; }
        input { flex: 1 1 220px; padding: 11px 12px; border: 1px solid var(--line); border-radius: 4px; font-size: 1rem; text-transform: uppercase; }
        button { padding: 11px 18px; border: 0; border-radius: 4px; background: var(--green); color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
        .status { display: inline-block; padding: 4px 10px; border-radius: 4px; font-weight: 700; }
        .status.is-open { background: var(--os-warning-soft, #fdf3d0); color: var(--os-warning-ink, #7a5c00); }
        .status.is-in_progress { background: #e0ecfb; color: #1d4f91; }
        .status.is-escalated { background: var(--os-danger-soft, #fdecec); color: var(--os-danger-ink, #9b1c1c); }
        .status.is-resolved, .status.is-closed { background: var(--os-forest-soft, #e3f1e5); color: var(--os-forest-2, #1f6b2a); }
        .msg { margin-top: 10px; padding: 10px 12px; border: 1px solid var(--os-beige, #e2e8f0); border-radius: 6px; background: var(--os-ivory-2, #f8fafc); }
        .msg.is-you { background: var(--os-warning-soft, #fffbea); border-color: #f2e2a4; }
        .msg small { display: block; margin-bottom: 4px; color: var(--muted); }
        .notice { padding: 10px 12px; border-radius: 4px; background: #eef7ef; color: #1f4d25; }
        .muted { color: var(--muted); }
        a.back { color: var(--green); font-weight: 700; }
    </style>
</head>
<body>
<div class="wrap">
    <a class="brand" href="{{ url('/') }}"><img src="{{ osca_logo() }}" alt=""> OSCA SeniorCare</a>

    <section class="card">
        <h1><i class="bi bi-search"></i> Track a Ticket</h1>
        <p class="muted" style="margin:0;">Ilagay ang ticket number na natanggap mo, hal. SC-7K3P9Q.</p>
        <form method="GET" action="{{ route('help.track') }}">
            <input name="ticket" value="{{ $searched ? $ticketNo : '' }}" maxlength="20" required aria-label="Ticket number" placeholder="SC-XXXXXX">
            <button type="submit">I-track</button>
        </form>
    </section>

    @if(session('status'))<p class="notice">{{ session('status') }}</p>@endif

    @if($searched)
        @if(!$result)
            <section class="card"><strong>Walang ticket na {{ $ticketNo }}.</strong><p class="muted" style="margin-bottom:0;">Pakitingnan kung tama ang ticket number.</p></section>
        @else
            @php $ticket = $result['ticket']; @endphp
            <section class="card">
                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;gap:8px;align-items:center;">
                    <strong style="font-size:1.2rem;">{{ $ticket->ticket_no }}</strong>
                    <span class="status is-{{ $ticket->status }}">{{ \App\Services\SupportDesk::STATUSES[$ticket->status] ?? $ticket->status }}</span>
                </div>
                <p class="muted" style="margin:6px 0 0;">{{ \App\Services\SupportDesk::CATEGORIES[$ticket->category] ?? $ticket->category }} · ipinadala {{ \Carbon\Carbon::parse($ticket->created_at)->format('M d, Y g:i A') }}</p>
                @foreach($result['messages'] as $message)
                    <div class="msg {{ $message->author_type === 'requester' ? 'is-you' : '' }}">
                        <small>{{ $message->author_type === 'requester' ? 'Ikaw' : 'SeniorCare Support' }} · {{ \Carbon\Carbon::parse($message->created_at)->format('M d, Y g:i A') }}</small>
                        <div style="white-space: pre-line;">{{ $message->body }}</div>
                    </div>
                @endforeach
                @if($result['messages']->count() === 1)
                    <p class="muted" style="margin-bottom:0;">Wala pang sagot. Aabisuhan ka sa email kapag may update.</p>
                @endif
            </section>
        @endif
    @endif

    <p><a class="back" href="{{ url('/') }}"><i class="bi bi-arrow-left"></i> Bumalik sa SeniorCare</a></p>
</div>
@include('partials.help_widget', ['helpSource' => 'landing'])
</body>
</html>
