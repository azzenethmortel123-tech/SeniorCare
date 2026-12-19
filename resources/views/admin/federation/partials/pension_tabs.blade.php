{{-- One "Pensions & Allowances" module: releases by kind, then the no-show follow-up. Needs $active. --}}
<style>
    .fp-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .fp-tab { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 999px; background: #fff; color: var(--os-text-soft, #334155); font-weight: 700; font-size: .85rem; text-decoration: none; }
    .fp-tab:hover { border-color: var(--os-forest-2, #225026); color: var(--os-forest-2, #225026); }
    .fp-tab.active { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
    .fp-tab .fp-count { padding: 0 7px; border-radius: 999px; background: rgba(15, 23, 42, .08); font-size: .78rem; }
    .fp-tab.active .fp-count { background: rgba(255, 255, 255, .2); }
    @media (max-width: 575px) { .fp-tab { flex: 1 1 auto; justify-content: center; } }
</style>
<nav class="fp-tabs" aria-label="Pensions and allowances">
    <a href="{{ route('admin.federation.pension_releases') }}" class="fp-tab {{ $active === 'pension' ? 'active' : '' }}">
        <i class="bi bi-cash-stack"></i> Social Pension @isset($counts['pension'])<span class="fp-count">{{ $counts['pension'] }}</span>@endisset
    </a>
    <a href="{{ route('admin.federation.pension_releases', ['type' => 'allowance']) }}" class="fp-tab {{ $active === 'allowance' ? 'active' : '' }}">
        <i class="bi bi-gift"></i> Allowance / Incentives @isset($counts['allowance'])<span class="fp-count">{{ $counts['allowance'] }}</span>@endisset
    </a>
    <a href="{{ route('admin.federation.pension_no_show_schedules') }}" class="fp-tab {{ $active === 'noshow' ? 'active' : '' }}">
        <i class="bi bi-calendar2-check"></i> No-Show Follow-up
    </a>
</nav>
