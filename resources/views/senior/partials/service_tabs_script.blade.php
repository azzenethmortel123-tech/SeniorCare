{{-- Tabs of the Services and Financial Incentives pages. Needs $hashTab: the second tab, opened by its #hash. --}}
    <script>
        (function () {
            var hashTab = @json($hashTab);
            var tabs = document.querySelectorAll('.sc-svc-tab');
            function show(name) {
                document.querySelectorAll('[data-svc-pane]').forEach(function (pane) { pane.hidden = pane.dataset.svcPane !== name; });
                tabs.forEach(function (tab) {
                    var on = tab.dataset.svcTab === name;
                    tab.classList.toggle('is-active', on);
                    tab.setAttribute('aria-selected', on ? 'true' : 'false');
                });
            }
            document.querySelectorAll('[data-svc-tab]').forEach(function (button) {
                button.addEventListener('click', function () {
                    show(button.dataset.svcTab);
                    history.replaceState(null, '', button.dataset.svcTab === hashTab ? '#' + hashTab : location.pathname + location.search);
                    window.scrollTo({ top: 0 });
                });
            });
            // A link with the tab in its hash (e.g. "#my-applications", from Home) opens that tab.
            // "#application-12" (after sending feedback) opens the tab that holds that card and scrolls to it.
            function fromHash() {
                if (location.hash === '#' + hashTab) { show(hashTab); setTimeout(function () { window.scrollTo({ top: 0 }); }, 0); return; }
                var card = /^#application-\d+$/.test(location.hash) ? document.querySelector(location.hash) : null;
                var pane = card ? card.closest('[data-svc-pane]') : null;
                if (pane) { show(pane.dataset.svcPane); setTimeout(function () { card.scrollIntoView({ block: 'start' }); }, 0); }
            }
            fromHash();
            window.addEventListener('hashchange', fromHash);
        })();
    </script>
