{{-- Recommends applying for PhilHealth to a senior who has none yet. Needs $senior. --}}
@if(\App\Services\PhilHealthAdvice::needs($senior ?? null))
    @php
        $phService = \App\Services\PhilHealthAdvice::service();
        $phApplication = \App\Services\PhilHealthAdvice::openApplication((int) $senior->id);
    @endphp
    <div class="sc-card sc-philhealth">
        <div class="sc-philhealth-icon"><i class="bi bi-hospital"></i></div>
        <div class="sc-philhealth-body">
            <h2>{{ __('PhilHealth') }}</h2>
            @if($phApplication)
                <p>Naka-apply ka na ng PhilHealth (<strong>{{ $phApplication->status }}</strong>). Hinihintay pa ang kumpirmasyon ng OSCA. Kapag maayos na, ia-update ng Barangay ang iyong record.</p>
                <a href="{{ route('senior.services') . '#my-applications' }}" class="sc-btn outline small"><i class="bi bi-list-check"></i> {{ __('My Applications') }}</a>
            @else
                <p>Wala ka pang PhilHealth. Inirerekomenda ng OSCA na mag-apply ka para may tulong ka sa gastos sa ospital, check-up at gamot.</p>
                @if($phService)
                    <a href="{{ route('senior.services', ['apply' => $phService['slug']]) }}" class="sc-btn small"><i class="bi bi-send"></i> {{ __('Apply for PhilHealth') }}</a>
                @else
                    <p class="mb-0 small text-muted">Magtanong sa iyong Barangay o sa OSCA Office kung paano mag-apply.</p>
                @endif
            @endif
        </div>
    </div>

    @once
    <style>
        .sc-philhealth { display: flex; gap: 14px; align-items: flex-start; border-left: 5px solid var(--os-amber, #c9a227); background: var(--os-warning-soft, #fffbea); }
        .sc-philhealth-icon { display: grid; flex: 0 0 48px; width: 48px; height: 48px; place-items: center; border-radius: 12px; background: var(--os-forest-2, #1e4d23); color: #fff; font-size: 1.4rem; }
        .sc-philhealth-body { flex: 1 1 auto; min-width: 0; }
        .sc-philhealth-body h2 { margin: 0 0 4px; font-size: 1.08rem; }
        .sc-philhealth-body p { margin: 0 0 10px; }
    </style>
    @endonce
@endif
