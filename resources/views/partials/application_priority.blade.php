{{-- DSS priority basis of one application (advisory; it never decides eligibility). Needs $app from ServiceApplicationBoard::applicants. --}}
@if(!empty($app->priority_basis))
    <div class="app-basis" aria-label="Priority basis">
        @foreach($app->priority_basis as $item)
            <span class="app-basis-chip is-{{ $item['tone'] }}">{{ $item['label'] }}</span>
        @endforeach
    </div>
@endif
@once
    <style>
        .app-basis { display: flex; flex-wrap: wrap; gap: 4px; margin-top: 4px; }
        .app-basis-chip { display: inline-block; white-space: nowrap; padding: 1px 7px; border-radius: 999px; font-size: .72rem; font-weight: 600; line-height: 1.5; border: 1px solid #d9e2d6; background: #f4f8f1; color: #2f4a37; }
        .app-basis-chip.is-ip { background: #fff4d6; border-color: #e9cf85; color: #6b4e00; }
        .app-basis-chip.is-score { background: #e7f3ea; border-color: #b6d9bf; color: #1d5a2e; }
        .app-basis-chip.is-muted { background: #f3f3f1; border-color: #e1e1dc; color: #6a6a63; font-weight: 500; }
        .app-route { margin-top: 4px; font-size: .78rem; color: #4f5b52; line-height: 1.35; }
        .app-route strong { color: #183324; }
    </style>
@endonce
