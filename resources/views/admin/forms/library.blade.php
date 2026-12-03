<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forms Library | OSCA SeniorCare</title>
    <link rel="icon" type="image/png" href="{{ osca_logo() }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root { --green: #225026; --green-dark: #17381a; --gold: #c9a227; --line: #dbe5dc; --muted: #64748b; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f1; color: #0f172a; font-family: Arial, Helvetica, sans-serif; font-size: 15px; }
        .bar { position: sticky; top: 0; z-index: 10; display: flex; flex-wrap: wrap; gap: 10px; align-items: center; padding: 12px 16px; border-bottom: 3px solid var(--gold); background: var(--green-dark); color: #fff; }
        .bar img { width: 36px; height: 36px; border-radius: 50%; background: #fff; }
        .bar h1 { margin: 0; font-size: 1.05rem; }
        .bar h1 small { display: block; color: #cfe3d1; font-size: .78rem; font-weight: 400; }
        .bar .spacer { flex: 1 1 auto; }
        .btn { display: inline-flex; gap: 6px; align-items: center; height: 36px; padding: 0 12px; border: 1px solid var(--green); border-radius: 8px; background: #fff; color: var(--green); font-size: .86rem; font-weight: 700; text-decoration: none; cursor: pointer; }
        .btn:hover { background: #e8f3ea; }
        .btn.solid { background: var(--green); color: #fff; }
        .btn.solid:hover { background: var(--green-dark); }
        .bar .btn { border-color: rgba(255,255,255,.4); background: transparent; color: #fff; }
        .bar .btn:hover { background: rgba(255,255,255,.12); }
        main { max-width: 1100px; margin: 0 auto; padding: 18px 16px 40px; }
        .search { display: flex; gap: 8px; margin-bottom: 16px; }
        .search input { flex: 1 1 auto; height: 42px; padding: 0 14px; border: 1px solid var(--line); border-radius: 10px; font-size: .95rem; }
        .search input:focus { outline: 2px solid rgba(201, 162, 39, .5); border-color: var(--gold); }
        h2 { margin: 18px 0 8px; color: var(--green); font-size: .8rem; letter-spacing: .06em; text-transform: uppercase; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 12px; }
        .form-card { display: flex; flex-direction: column; gap: 10px; padding: 14px; border: 1px solid var(--line); border-radius: 12px; background: #fff; box-shadow: 0 2px 8px rgba(18, 48, 21, .05); }
        .form-card .top { display: flex; gap: 12px; align-items: flex-start; }
        .form-card .icon { display: grid; flex: 0 0 44px; width: 44px; height: 44px; place-items: center; border-radius: 10px; background: #e8f3ea; color: var(--green); font-size: 1.3rem; }
        .form-card strong { display: block; color: var(--green-dark); }
        .form-card small { display: block; color: var(--muted); word-break: break-word; }
        .form-card .actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: auto; }
        .empty { padding: 36px; border: 1px dashed var(--line); border-radius: 12px; background: #fff; color: var(--muted); text-align: center; }
    </style>
</head>
<body>
    <header class="bar">
        <img src="{{ osca_logo() }}" alt="OSCA logo">
        <h1>Forms Library <small>Printable forms for seniors' applications and registration</small></h1>
        <span class="spacer"></span>
        @if($canManage)<a class="btn" href="{{ route('admin.system.forms') }}"><i class="bi bi-upload"></i> Manage forms</a>@endif
        <a class="btn" href="{{ $home }}"><i class="bi bi-arrow-left"></i> Back to dashboard</a>
    </header>
    <main>
        <form class="search" method="GET" action="{{ route('admin.forms.library') }}">
            <input type="search" name="q" value="{{ $search }}" placeholder="Search a form or service..." aria-label="Search forms" data-suggest="page">
            <button type="submit" class="btn solid"><i class="bi bi-search"></i> Search</button>
        </form>

        @forelse($groups as $group => $forms)
            <h2>{{ $group }}</h2>
            <div class="grid">
                @foreach($forms as $form)
                    <article class="form-card">
                        <div class="top">
                            <span class="icon"><i class="bi {{ str_ends_with(strtolower($form->file_name), '.pdf') ? 'bi-file-earmark-pdf' : (preg_match('/\.(docx?)$/i', $form->file_name) ? 'bi-file-earmark-word' : 'bi-file-earmark-image') }}"></i></span>
                            <div>
                                <strong data-suggest-item="{{ $form->title }}">{{ $form->title }}</strong>
                                @if($form->note)<small>{{ $form->note }}</small>@endif
                                <small>{{ $form->file_name }}</small>
                            </div>
                        </div>
                        <div class="actions">
                            @if($form->printable)
                                <a class="btn solid" href="{{ $form->open }}" target="_blank" rel="noopener" data-no-loader><i class="bi bi-printer"></i> Open &amp; print</a>
                            @endif
                            <a class="btn" href="{{ $form->download }}" data-no-loader><i class="bi bi-download"></i> Download</a>
                        </div>
                    </article>
                @endforeach
            </div>
        @empty
            <div class="empty">
                <i class="bi bi-folder2-open" style="font-size:2rem"></i>
                <p class="mb-0">{{ $search !== '' ? 'No form matches "' . $search . '".' : 'No forms yet. The System Admin uploads forms, and the forms of the services appear here.' }}</p>
            </div>
        @endforelse
    </main>
</body>
</html>
