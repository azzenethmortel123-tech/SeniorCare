{{--
    Masterlist submission history — always newest first.
    Params: $submissions (paginator), $filters, $stats, $indexRoute, $showRoute, $downloadRoute
--}}
@php
    $statusTone = fn ($status) => match ($status) {
        'acknowledged' => ['bg-success-subtle text-success-emphasis', 'bi-check-circle-fill'],
        'returned' => ['bg-danger-subtle text-danger-emphasis', 'bi-arrow-counterclockwise'],
        default => ['bg-primary-subtle text-primary-emphasis', 'bi-send-check-fill'],
    };
    $hasFilters = collect(['status', 'year', 'q'])->contains(fn ($key) => filled($filters[$key] ?? null));
@endphp

<section class="osca-panel">
    <div class="osca-panel-head">
        <div class="osca-panel-title">
            <span class="osca-panel-icon"><i class="bi bi-clock-history"></i></span>
            <div>
                <h2>Masterlist Submission History</h2>
                <p><i class="bi bi-sort-down me-1"></i> Sorted by: <strong>newest first</strong> · awtomatiko</p>
            </div>
        </div>
    </div>

    <nav class="osca-chips" aria-label="Filter by status">
        @foreach([
            '' => ['All', $stats['total'], ''],
            'submitted' => ['Submitted', $stats['submitted'], ''],
            'acknowledged' => ['Acknowledged', $stats['acknowledged'], 'tone-green'],
            'returned' => ['Returned', $stats['returned'], 'tone-red'],
        ] as $statusKey => [$statusLabel, $statusCount, $tone])
            <a href="{{ route($indexRoute, array_filter(array_merge(request()->except(['page', 'status']), ['status' => $statusKey]))) }}"
               class="osca-chip {{ $tone }} {{ ($filters['status'] ?? '') === $statusKey ? 'active' : '' }}">
                {{ $statusLabel }} <span class="count">{{ number_format($statusCount) }}</span>
            </a>
        @endforeach
    </nav>

    <form method="GET" action="{{ route($indexRoute) }}" class="osca-filterbar mt-3" role="search">
        @if(filled($filters['status'] ?? null))
            <input type="hidden" name="status" value="{{ $filters['status'] }}">
        @endif
        <div>
            <label for="mlSearch">Search</label>
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="search" id="mlSearch" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="Reference no., title, o encoder">
            </div>
        </div>
        <div>
            <label for="mlYear">Year</label>
            <select id="mlYear" name="year" class="form-select">
                <option value="">All years</option>
                @foreach($stats['years'] as $year)
                    <option value="{{ $year }}" @selected((string) ($filters['year'] ?? '') === (string) $year)>{{ $year }}</option>
                @endforeach
            </select>
        </div>
        <div class="osca-filter-actions">
            <button type="submit" class="btn btn-success"><i class="bi bi-funnel"></i> Apply</button>
            @if($hasFilters)
                <a href="{{ route($indexRoute) }}" class="btn btn-outline-secondary" title="Clear filters"><i class="bi bi-x-lg"></i></a>
            @endif
        </div>
    </form>

    <div class="osca-panel-body">
        @forelse($submissions as $submission)
            @php [$toneClass, $toneIcon] = $statusTone($submission->status); @endphp
            <article class="ml-item {{ $loop->first && $submissions->onFirstPage() && ! $hasFilters ? 'is-latest' : '' }}">
                <div class="ml-date">
                    <span class="m">{{ $submission->submitted_at->format('M') }}</span>
                    <span class="d">{{ $submission->submitted_at->format('d') }}</span>
                    <span class="y">{{ $submission->submitted_at->format('Y') }}</span>
                </div>
                <div class="ml-body">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <a href="{{ route($showRoute, $submission->id) }}" class="ml-title">{{ $submission->title }}</a>
                        @if($loop->first && $submissions->onFirstPage() && ! $hasFilters)
                            <span class="badge bg-warning-subtle text-warning-emphasis"><i class="bi bi-star-fill"></i> Pinakabago</span>
                        @endif
                    </div>
                    <div class="ml-meta">
                        <span><i class="bi bi-hash"></i>{{ $submission->reference_no }}</span>
                        <span><i class="bi bi-calendar-event"></i>{{ $submission->submitted_at->format('F d, Y · g:i A') }}</span>
                        <span><i class="bi bi-person"></i>{{ $submission->submitted_by_name }}</span>
                        <span><i class="bi bi-people"></i>{{ number_format($submission->senior_count) }} senior records</span>
                    </div>
                    @if($submission->lgu_remarks)
                        <div class="ml-remarks"><i class="bi bi-chat-left-text"></i> <strong>LGU:</strong> {{ $submission->lgu_remarks }}</div>
                    @endif
                </div>
                <div class="ml-side">
                    <span class="badge {{ $toneClass }}"><i class="bi {{ $toneIcon }}"></i> {{ $submission->statusLabel() }}</span>
                    <div class="d-flex gap-1">
                        <a href="{{ route($showRoute, $submission->id) }}" class="btn btn-sm btn-outline-secondary" title="View details"><i class="bi bi-eye"></i></a>
                        <a href="{{ route($downloadRoute, $submission->id) }}" class="btn btn-sm btn-outline-secondary" title="Download CSV"><i class="bi bi-download"></i></a>
                    </div>
                </div>
            </article>
        @empty
            <div class="text-center py-5 text-muted fw-semibold">
                <span class="osca-empty-icon"><i class="bi bi-inboxes"></i></span>
                {{ $hasFilters ? 'No submissions match the filter.' : 'No masterlist has been submitted yet.' }}
            </div>
        @endforelse

        @if($submissions->hasPages())
            <div class="mt-3 d-flex justify-content-end">{{ $submissions->links() }}</div>
        @endif
    </div>
</section>

@once
    <style>
        .ml-item { display: flex; gap: 16px; align-items: center; padding: 14px 16px; border: 1px solid var(--osca-border, #dbe5dc); border-radius: 12px; background: #fff; transition: border-color .15s ease, box-shadow .15s ease; }
        .ml-item + .ml-item { margin-top: 10px; }
        .ml-item:hover { border-color: rgba(30, 77, 35, .35); box-shadow: var(--osca-shadow, 0 4px 14px rgba(18, 48, 21, .06)); }
        .ml-item.is-latest { border-left: 4px solid var(--osca-gold, #d97706); background: linear-gradient(90deg, #fffdf6 0%, #fff 40%); }
        .ml-date { display: flex; flex: 0 0 64px; flex-direction: column; align-items: center; padding: 6px 4px; border-radius: 10px; background: var(--osca-green, #1e4d23); color: #fff; line-height: 1.05; }
        .ml-date .m { color: var(--osca-gold-bright, #f5b83d); font-size: .7rem; font-weight: 800; letter-spacing: .06em; text-transform: uppercase; }
        .ml-date .d { font-size: 1.35rem; font-weight: 800; }
        .ml-date .y { font-size: .7rem; opacity: .8; }
        .ml-body { flex: 1 1 auto; min-width: 0; }
        .ml-title { color: var(--osca-green-dark, #123015); font-size: 1rem; font-weight: 800; text-decoration: none; }
        .ml-title:hover { text-decoration: underline; }
        .ml-meta { display: flex; flex-wrap: wrap; gap: 4px 16px; margin-top: 4px; color: var(--osca-muted, #5b6b62); font-size: .8rem; }
        .ml-meta i { margin-right: 4px; color: var(--osca-gold, #d97706); }
        .ml-remarks { margin-top: 6px; padding: 6px 10px; border-radius: 8px; background: var(--osca-green-tint, #f3f8f3); color: #334155; font-size: .82rem; }
        .ml-side { display: flex; flex: 0 0 auto; flex-direction: column; gap: 8px; align-items: flex-end; }
        @media (max-width: 767.98px) {
            .ml-item { flex-wrap: wrap; }
            .ml-side { flex-direction: row; align-items: center; width: 100%; justify-content: space-between; }
        }
    </style>
@endonce
