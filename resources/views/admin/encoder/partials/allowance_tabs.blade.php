{{-- Encoder "Allowance Releases": the releases, and pensions held at the office after the follow-up. Needs $active ('releases'|'held'). --}}
@php $heldCount = \App\Services\PensionHeldAtOffice::count(); @endphp
@include('partials.module_tabs', ['label' => 'Allowance releases', 'tabs' => [
    ['url' => route('admin.encoder.allowances'), 'icon' => 'bi-cash-stack', 'label' => 'Releases', 'active' => $active === 'releases', 'pills' => []],
    ['url' => route('admin.encoder.pension_held'), 'icon' => 'bi-safe2', 'label' => 'Held at Office', 'active' => $active === 'held',
        'pills' => $heldCount > 0 ? [[$heldCount . ' to claim', 'gold', 'Pensions held at the office, not yet claimed']] : []],
]])
