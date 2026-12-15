{{-- One "Pensions & Allowances" module for the Barangay: releases and claims, then the no-show follow-up. Needs $active. --}}
<style>
    .bp-tabs { display: flex; flex-wrap: wrap; gap: 6px; margin-bottom: 14px; }
    .bp-tab { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border: 1px solid var(--os-border-strong, #cbd5e1); border-radius: 999px; background: #fff; color: var(--os-text-soft, #334155); font-weight: 700; font-size: .85rem; text-decoration: none; }
    .bp-tab:hover { border-color: var(--os-forest-2, #225026); color: var(--os-forest-2, #225026); }
    .bp-tab.active { border-color: var(--os-forest-2, #225026); background: var(--os-forest-2, #225026); color: #fff; }
    @media (max-width: 575px) { .bp-tab { flex: 1 1 auto; justify-content: center; } }
</style>
<nav class="bp-tabs" aria-label="Pensions and allowances">
    <a href="{{ route('barangay.allowances') }}" class="bp-tab {{ $active === 'releases' ? 'active' : '' }}"><i class="bi bi-cash-stack"></i> Releases &amp; Claims</a>
    <a href="{{ route('barangay.pension_no_show_schedules') }}" class="bp-tab {{ $active === 'noshow' ? 'active' : '' }}"><i class="bi bi-calendar2-check"></i> No-Show Follow-up</a>
</nav>
