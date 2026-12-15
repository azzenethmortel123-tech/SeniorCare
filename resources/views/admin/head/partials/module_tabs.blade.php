{{-- Tab strip for the combined Announcements/Events/Allowances module.
     Include above the dashboard-container, after the session alert.
     Needs the $activeModuleTab variable: 'announcements' | 'events' | 'allowances' --}}
<ul class="nav nav-tabs mb-3" style="border-bottom: 2px solid var(--card-border);">
    <li class="nav-item">
        <a class="nav-link {{ ($activeModuleTab ?? '') === 'announcements' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.head.announcements') }}"
           style="{{ ($activeModuleTab ?? '') === 'announcements' ? 'color: var(--primary-green); border-bottom: 3px solid var(--primary-green);' : 'color: var(--os-text-2, #64748b);' }} border-top:none; border-left:none; border-right:none; font-weight:600;">
            <i class="bi bi-megaphone-fill me-1"></i> Announcements
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($activeModuleTab ?? '') === 'events' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.head.events') }}"
           style="{{ ($activeModuleTab ?? '') === 'events' ? 'color: var(--primary-green); border-bottom: 3px solid var(--primary-green);' : 'color: var(--os-text-2, #64748b);' }} border-top:none; border-left:none; border-right:none; font-weight:600;">
            <i class="bi bi-calendar-event-fill me-1"></i> Events
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ ($activeModuleTab ?? '') === 'allowances' ? 'active fw-bold' : '' }}"
           href="{{ route('admin.head.allowances') }}"
           style="{{ ($activeModuleTab ?? '') === 'allowances' ? 'color: var(--primary-green); border-bottom: 3px solid var(--primary-green);' : 'color: var(--os-text-2, #64748b);' }} border-top:none; border-left:none; border-right:none; font-weight:600;">
            <i class="bi bi-cash-stack me-1"></i> Allowances
        </a>
    </li>
</ul>
