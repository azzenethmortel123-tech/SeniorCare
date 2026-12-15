<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Yearly Validation | OSCA Head</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body { margin:0; background:var(--os-ivory, #f4f6f9); color:var(--os-text, #0f172a); font-family:Arial,Helvetica,sans-serif; font-size:.88rem; }
        .main-workspace { margin-left:260px; min-height:100vh; padding-bottom:24px; }
        .workspace-banner { display:flex; align-items:center; justify-content:space-between; padding:14px 28px; background:#fff; border-bottom:1px solid var(--os-border-strong, #cbd5e1); }
        .dashboard-container { padding:20px 28px; display:grid; gap:16px; }
        .val-card { border:1px solid var(--os-border-strong, #cbd5e1); background:#fff; border-radius:12px; overflow:hidden; }
        .val-card-head { padding:14px 16px; border-bottom:1px solid var(--os-beige, #e2e8f0); display:flex; flex-wrap:wrap; gap:10px; align-items:center; justify-content:space-between; }
        .val-card-head h6 { margin:0; font-weight:700; }
        .val-body { padding:16px; }
        .val-stats { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); gap:10px; }
        .val-stat { border:1px solid var(--os-beige, #e2e8f0); border-radius:10px; padding:10px 12px; }
        .val-stat strong { display:block; font-size:1.4rem; line-height:1.1; font-variant-numeric:tabular-nums; }
        .val-stat span { color:var(--os-text-2, #64748b); font-size:.75rem; }
        .val-bar { height:8px; border-radius:99px; background:var(--os-beige, #ece6d6); overflow:hidden; }
        .val-bar span { display:block; height:100%; background:var(--os-success, #2f7d3a); }
        .val-table { width:100%; border-collapse:collapse; font-size:.8rem; }
        .val-table th,.val-table td { padding:9px; border-bottom:1px solid var(--os-beige, #e2e8f0); vertical-align:middle; }
        .val-table th { background:var(--os-ivory-2, #f8fafc); color:var(--os-text-soft, #334155); font-size:.78rem; text-transform:uppercase; white-space:nowrap; }
        .val-table td.num, .val-table th.num { text-align:right; font-variant-numeric:tabular-nums; }
        .val-table .bar-cell { min-width:120px; }
        .btn-osca { background:var(--os-success, #2f7d3a); border-color:var(--os-success, #2f7d3a); color:#fff; font-weight:700; }
        .btn-osca:hover { background:var(--os-forest-2, #256530); border-color:var(--os-forest-2, #256530); color:#fff; }
        .tone-ok { color:var(--os-success, #2f7d3a); } .tone-bad { color:var(--os-danger, #b42318); } .tone-warn { color:var(--os-warning, #b45309); } .tone-muted { color:var(--os-text-2, #64748b); }
        @media(max-width:991px){.main-workspace{margin-left:0}.dashboard-container{padding:15px}.workspace-banner{padding:12px 15px}}
    </style>
</head>
<body>
    @include('admin.head.partials.sidebar')
    <main class="main-workspace">
        <header class="workspace-banner">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-sm btn-light d-lg-none border" id="sidebarToggle" type="button"><i class="bi bi-list fs-5"></i></button>
                <div><h5 class="fw-bold mb-0">Yearly Validation</h5><small class="text-muted">Each Barangay confirms its seniors are living and still live there</small></div>
            </div>
            <div id="headBellWrap">@include('partials.admin_notification_bell')</div>
        </header>
        <div class="dashboard-container">
            @if(session('success'))
                <div class="alert alert-success mb-0">{{ session('success') }}</div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger mb-0">{{ session('error') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger mb-0">{{ $errors->first() }}</div>
            @endif

            @if(!$round)
                <section class="val-card">
                    <div class="val-card-head"><h6><i class="bi bi-play-circle me-1"></i> Start a validation round</h6></div>
                    <form class="val-body row g-3 align-items-end" method="POST" action="{{ route('admin.head.validation.start') }}"
                          data-confirm="Every Barangay with seniors will be notified and asked to check each senior." data-confirm-title="Start the validation round?" data-confirm-ok="Start" data-confirm-tone="success">
                        @csrf
                        <div class="col-md-6">
                            <label class="form-label fw-semibold" for="valTitle">Title</label>
                            <input class="form-control" id="valTitle" name="title" maxlength="150" required value="{{ old('title', 'Validation ' . now()->addMonth()->year) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold" for="valDeadline">Deadline</label>
                            <input class="form-control" id="valDeadline" type="date" name="deadline" required min="{{ now()->addDay()->toDateString() }}" value="{{ old('deadline', now()->addDays(30)->toDateString()) }}">
                        </div>
                        <div class="col-md-3"><button class="btn btn-osca w-100" type="submit"><i class="bi bi-play-fill"></i> Start round</button></div>
                        <p class="col-12 small text-muted mb-0">Barangays mark each approved senior as living, deceased, moved out, or not found. Deceased and moved seniors are sent to the Encoder as archive reports, the same way as on the Seniors page. A reminder goes out {{ \App\Services\SeniorValidation::REMIND_DAYS }} days before the deadline.</p>
                    </form>
                </section>
            @else
                @php
                    $sum = fn ($key) => array_sum(array_column($progress, $key));
                    $total = $sum('total'); $checked = $sum('checked');
                    $pct = $total ? round($checked / $total * 100) : 0;
                    $deadline = \Carbon\Carbon::parse($round->deadline);
                @endphp
                <section class="val-card">
                    <div class="val-card-head">
                        <div>
                            <h6>{{ $round->title }}</h6>
                            <small class="text-muted">Deadline {{ $deadline->format('M j, Y') }}
                                @php $daysLeft = (int) now()->startOfDay()->diffInDays($deadline, false); @endphp
                                @if($daysLeft < 0)
                                    <span class="tone-bad fw-semibold">(passed)</span>
                                @else
                                    <span>· {{ $daysLeft === 0 ? 'last day' : $daysLeft . ' day(s) left' }}</span>
                                @endif
                                · Started by {{ $round->started_by_name ?: 'OSCA Head' }}</small>
                        </div>
                        <form method="POST" action="{{ route('admin.head.validation.close', $round->id) }}"
                              data-confirm="{{ $total - $checked }} senior(s) are still not checked. Barangays can no longer record checks for this round." data-confirm-title="Close this round?" data-confirm-ok="Close round" data-confirm-tone="danger">
                            @csrf
                            <button class="btn btn-outline-danger btn-sm" type="submit"><i class="bi bi-lock"></i> Close round</button>
                        </form>
                    </div>
                    <div class="val-body d-grid gap-3">
                        <div>
                            <div class="d-flex justify-content-between small mb-1"><span><strong>{{ $checked }}</strong> of {{ $total }} checked</span><span>{{ $pct }}%</span></div>
                            <div class="val-bar"><span style="width: {{ $pct }}%"></span></div>
                        </div>
                        <div class="val-stats">
                            <div class="val-stat"><strong class="tone-ok">{{ $sum('living') }}</strong><span>Living, still here</span></div>
                            <div class="val-stat"><strong class="tone-bad">{{ $sum('deceased') }}</strong><span>Deceased</span></div>
                            <div class="val-stat"><strong class="tone-warn">{{ $sum('transferred') }}</strong><span>Moved out</span></div>
                            <div class="val-stat"><strong class="tone-warn">{{ $sum('not_found') }}</strong><span>Not found</span></div>
                            <div class="val-stat"><strong class="tone-muted">{{ $sum('left') }}</strong><span>Not yet checked</span></div>
                        </div>
                    </div>
                </section>

                <section class="val-card">
                    <div class="val-card-head"><h6>Progress per barangay</h6></div>
                    <div class="table-responsive">
                        <table class="val-table">
                            <thead><tr><th>Barangay</th><th class="bar-cell">Checked</th><th class="num">Living</th><th class="num">Deceased</th><th class="num">Moved out</th><th class="num">Not found</th><th class="num">Left</th></tr></thead>
                            <tbody>
                                @forelse($progress as $row)
                                    @php $rowPct = $row['total'] ? round($row['checked'] / $row['total'] * 100) : 0; @endphp
                                    <tr>
                                        <td class="fw-semibold">{{ $row['name'] }}</td>
                                        <td class="bar-cell"><div class="small mb-1">{{ $row['checked'] }} / {{ $row['total'] }}</div><div class="val-bar"><span style="width: {{ $rowPct }}%"></span></div></td>
                                        <td class="num">{{ $row['living'] }}</td>
                                        <td class="num">{{ $row['deceased'] }}</td>
                                        <td class="num">{{ $row['transferred'] }}</td>
                                        <td class="num">{{ $row['not_found'] }}</td>
                                        <td class="num {{ $row['left'] ? 'fw-bold tone-warn' : 'tone-ok' }}">{{ $row['left'] ?: 'Done' }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-muted py-4">No approved seniors yet.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="val-card">
                    <div class="val-card-head"><h6>Not found: to follow up</h6><small class="text-muted">Seniors the Barangay could not find. They stay active until a report comes in.</small></div>
                    <div class="table-responsive">
                        <table class="val-table">
                            <thead><tr><th>Senior</th><th>OSCA ID</th><th>Barangay</th><th>Note</th><th>Checked by</th></tr></thead>
                            <tbody>
                                @forelse($notFound as $item)
                                    <tr>
                                        <td class="fw-semibold"><a href="{{ route('admin.seniors.show', $item->id) }}">{{ $item->last_name }}, {{ $item->first_name }}</a></td>
                                        <td>{{ $item->osca_id_no ?: '—' }}</td>
                                        <td>{{ $item->barangay ?: '—' }}</td>
                                        <td>{{ $item->note ?: '—' }}</td>
                                        <td>{{ $item->checked_by_name ?: '—' }}<div class="small text-muted">{{ $item->checked_at ? \Carbon\Carbon::parse($item->checked_at)->format('M j, Y') : '' }}</div></td>
                                    </tr>
                                @empty
                                    <tr><td colspan="5" class="text-center text-muted py-4">None so far.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif

            @if($pastRounds->isNotEmpty())
                <section class="val-card">
                    <div class="val-card-head"><h6>Past rounds</h6></div>
                    <div class="table-responsive">
                        <table class="val-table">
                            <thead><tr><th>Round</th><th>Closed</th><th class="num">Living</th><th class="num">Deceased</th><th class="num">Moved out</th><th class="num">Not found</th></tr></thead>
                            <tbody>
                                @foreach($pastRounds as $past)
                                    <tr>
                                        <td class="fw-semibold">{{ $past->title }}</td>
                                        <td>{{ $past->closed_at ? \Carbon\Carbon::parse($past->closed_at)->format('M j, Y') : '—' }}</td>
                                        <td class="num">{{ (int) ($past->counts['living'] ?? 0) }}</td>
                                        <td class="num">{{ (int) ($past->counts['deceased'] ?? 0) }}</td>
                                        <td class="num">{{ (int) ($past->counts['transferred'] ?? 0) }}</td>
                                        <td class="num">{{ (int) ($past->counts['not_found'] ?? 0) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            @endif
        </div>
    </main>
    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', () => {
            document.getElementById('sidebarPanel')?.classList.toggle('show');
        });
    </script>
</body>
</html>
