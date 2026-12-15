{{-- Shared mobile navigation for every admin sidebar (head, encoder, barangay, federation,
     system admin). Below 992px the sidebar slides in from the left with a backdrop, closes on
     backdrop tap, Escape, a link tap or when the screen widens. Pages keep their own menu button;
     pages without one get a floating button. Styles: assets/css/osca-mobile-nav.css, loaded here so every
     page has them (some pages do not load osca-theme.css). --}}
@once
<link rel="stylesheet" href="{{ asset('assets/css/osca-mobile-nav.css') }}?v=20261216c">
<script>
(() => {
    const SIDEBARS = '#sidebarPanel, #fedSidebar, #saSidebar, #mswdoSidebar';
    const TOGGLES = '#sidebarToggle, #fedSidebarToggle, #saSidebarToggle, #mswdoSidebarToggle, [data-osca-nav-toggle]';
    const mobile = window.matchMedia('(max-width: 991.98px)');

    const init = () => {
        const sidebar = document.querySelector(SIDEBARS);
        if (!sidebar || document.body.classList.contains('chat-embed')) return;
        sidebar.classList.add('osca-nav-sidebar');
        document.body.classList.add('osca-admin-nav');
        if (!sidebar.id) sidebar.id = 'oscaSidebar';

        const backdrop = document.createElement('div');
        backdrop.className = 'osca-nav-backdrop';
        backdrop.setAttribute('aria-hidden', 'true');
        document.body.appendChild(backdrop);

        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'osca-nav-close';
        close.setAttribute('aria-label', 'Close menu');
        close.innerHTML = '<i class="bi bi-x-lg"></i>';
        sidebar.prepend(close);

        if (!document.querySelector(TOGGLES)) {
            const fab = document.createElement('button');
            fab.type = 'button';
            fab.className = 'osca-nav-fab';
            fab.setAttribute('data-osca-nav-toggle', '');
            fab.setAttribute('aria-label', 'Open menu');
            fab.innerHTML = '<i class="bi bi-list"></i>';
            document.body.appendChild(fab);
        }

        const toggles = () => document.querySelectorAll(TOGGLES);
        toggles().forEach((btn) => {
            btn.classList.add('osca-nav-toggle');
            btn.setAttribute('aria-controls', sidebar.id);
            btn.setAttribute('aria-expanded', 'false');
            if (!btn.getAttribute('aria-label')) btn.setAttribute('aria-label', 'Open menu');
        });

        const setOpen = (open) => {
            sidebar.classList.toggle('show', open);
            sidebar.classList.remove('mobile-show');
            backdrop.classList.toggle('show', open);
            document.body.classList.toggle('osca-nav-open', open);
            toggles().forEach((btn) => btn.setAttribute('aria-expanded', String(open)));
            if (open) close.focus({ preventScroll: true });
        };
        const isOpen = () => sidebar.classList.contains('show');

        // Capture phase so the older per-page click handlers on the same buttons do not toggle twice.
        document.addEventListener('click', (event) => {
            const toggle = event.target.closest(TOGGLES);
            if (!toggle) return;
            event.preventDefault();
            event.stopPropagation();
            setOpen(!isOpen());
        }, true);

        backdrop.addEventListener('click', () => setOpen(false));
        close.addEventListener('click', () => setOpen(false));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen()) {
                setOpen(false);
                document.querySelector(TOGGLES)?.focus();
            }
        });
        sidebar.addEventListener('click', (event) => {
            if (mobile.matches && event.target.closest('a[href]')) setOpen(false);
        });
        mobile.addEventListener('change', (event) => { if (!event.matches) setOpen(false); });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
@endonce
