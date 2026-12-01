{{-- =====================================================================
     Senior mobile toggle only
     Handles the shared sidebar opened from the main senior sidebar partial.
     ===================================================================== --}}

<button class="sidebar-toggle-btn d-lg-none" id="sidebarToggle" type="button" aria-label="Toggle menu" aria-controls="seniorSidebar" aria-expanded="false">
    <i class="bi bi-list" id="sidebarToggleIcon"></i>
</button>

<div class="sidebar-backdrop d-lg-none" id="sidebarBackdrop"></div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sidebar = document.getElementById('seniorSidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const backdrop = document.getElementById('sidebarBackdrop');
        const icon = document.getElementById('sidebarToggleIcon');

        if (!sidebar || !toggleBtn) return;

        const openSidebar = () => {
            sidebar.classList.add('show');
            backdrop?.classList.add('show');
            toggleBtn.setAttribute('aria-expanded', 'true');
            if (icon) icon.classList.replace('bi-list', 'bi-x-lg');
            document.body.style.overflow = 'hidden';
        };

        const closeSidebar = () => {
            sidebar.classList.remove('show');
            sidebar.classList.remove('mobile-show');
            backdrop?.classList.remove('show');
            toggleBtn.setAttribute('aria-expanded', 'false');
            if (icon) icon.classList.replace('bi-x-lg', 'bi-list');
            document.body.style.overflow = '';
        };

        toggleBtn.addEventListener('click', function () {
            if (sidebar.classList.contains('show')) {
                closeSidebar();
            } else {
                openSidebar();
            }
        });

        backdrop?.addEventListener('click', closeSidebar);

        window.addEventListener('resize', function () {
            if (window.innerWidth >= 992) closeSidebar();
        });

        sidebar.querySelectorAll('.nav-link').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth < 992) {
                    closeSidebar();
                }
            });
        });
    });
</script>
