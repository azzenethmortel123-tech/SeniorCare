/* OSCA loading screen: the OSCA logo spins while a form is saved or the next page loads.
   Use from other scripts: OscaLoader.show('Sending...') / OscaLoader.hide().
   Skip it on a form or link with data-no-loader. */
(function () {
  if (window.OscaLoader) return;
  var script = document.currentScript;
  var logo = (script && script.getAttribute('data-logo')) || '/assets/img/osca-logo.png';
  var isTagalog = ((script && script.getAttribute('data-lang')) || '') === 'tl';
  var defaultText = isTagalog ? 'Sandali lang po...' : 'Please wait...';

  var css = '' +
    '#oscaLoader{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;' +
    'background:rgba(15,40,18,.45);backdrop-filter:blur(2px);-webkit-backdrop-filter:blur(2px);opacity:0;visibility:hidden;' +
    'transition:opacity .2s ease,visibility .2s ease;padding:16px}' +
    '#oscaLoader.is-on{opacity:1;visibility:visible}' +
    '#oscaLoader .osca-loader-card{display:flex;flex-direction:column;align-items:center;gap:14px;background:#fff;' +
    'border-radius:18px;padding:26px 30px 22px;box-shadow:0 18px 50px rgba(0,0,0,.25);border-top:4px solid #c9a227;max-width:100%}' +
    '#oscaLoader .osca-loader-spin{position:relative;width:96px;height:96px}' +
    '#oscaLoader .osca-loader-spin::before{content:"";position:absolute;inset:-6px;border-radius:50%;' +
    'border:4px solid #e3f1e5;border-top-color:#225026;border-right-color:#c9a227;animation:oscaLoaderRing 1s linear infinite}' +
    '#oscaLoader .osca-loader-logo{width:96px;height:96px;border-radius:50%;object-fit:cover;background:#fff;' +
    'animation:oscaLoaderSpin 1.6s linear infinite}' +
    '#oscaLoader .osca-loader-text{font:600 15px/1.3 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#17381a;text-align:center}' +
    '@keyframes oscaLoaderSpin{to{transform:rotate(360deg)}}' +
    '@keyframes oscaLoaderRing{to{transform:rotate(-360deg)}}' +
    '@media (prefers-reduced-motion:reduce){#oscaLoader .osca-loader-logo{animation:oscaLoaderPulse 1.4s ease-in-out infinite}' +
    '#oscaLoader .osca-loader-spin::before{animation-duration:2.5s}}' +
    '@keyframes oscaLoaderPulse{50%{transform:scale(.9);opacity:.7}}' +
    '@media print{#oscaLoader{display:none!important}}';

  var el, textEl, timer, safety;

  function build() {
    if (el) return;
    var style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);
    el = document.createElement('div');
    el.id = 'oscaLoader';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    el.innerHTML = '<div class="osca-loader-card"><div class="osca-loader-spin">' +
      '<img class="osca-loader-logo" alt="OSCA"></div><div class="osca-loader-text"></div></div>';
    el.querySelector('img').src = logo;
    textEl = el.querySelector('.osca-loader-text');
    document.body.appendChild(el);
  }

  function show(text, delay) {
    build();
    clearTimeout(timer);
    clearTimeout(safety);
    textEl.textContent = text || defaultText;
    timer = setTimeout(function () { el.classList.add('is-on'); }, delay || 0);
    // Never leave the screen locked, e.g. when the click only started a download.
    safety = setTimeout(hide, 20000);
  }

  function hide() {
    clearTimeout(timer);
    clearTimeout(safety);
    if (el) el.classList.remove('is-on');
  }

  window.OscaLoader = { show: show, hide: hide };

  var noLoaderUrl = /(export|download|print|pdf|csv|excel|xlsx|\/files?\/)/i;

  // Forms: wait until other handlers had their say (confirm pop-ups, client checks).
  document.addEventListener('submit', function (e) {
    var form = e.target;
    setTimeout(function () {
      if (e.defaultPrevented) return;
      if (!form || form.hasAttribute('data-no-loader') || form.closest('[data-no-loader]')) return;
      var target = (e.submitter && e.submitter.getAttribute('formtarget')) || form.getAttribute('target') || '';
      if (target && target !== '_self') return;
      if ((form.getAttribute('method') || '').toLowerCase() === 'dialog') return;
      var action = (e.submitter && e.submitter.getAttribute('formaction')) || form.getAttribute('action') || '';
      if (noLoaderUrl.test(action)) return;
      var method = (form.getAttribute('method') || 'get').toLowerCase();
      show(method === 'get' ? null : (isTagalog ? 'Pinoproseso po...' : 'Processing...'), method === 'get' ? 250 : 0);
    }, 0);
  });

  // Links to another page of the site: only show when the page takes a moment.
  document.addEventListener('click', function (e) {
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    var a = e.target.closest && e.target.closest('a[href]');
    if (!a || a.hasAttribute('download') || a.hasAttribute('data-no-loader') || a.closest('[data-no-loader]')) return;
    if (a.getAttribute('data-bs-toggle') || a.getAttribute('role') === 'button') return;
    var target = a.getAttribute('target');
    if (target && target !== '_self') return;
    var href = a.getAttribute('href') || '';
    if (!href || href.charAt(0) === '#' || /^(javascript|mailto|tel|sms):/i.test(href)) return;
    var url;
    try { url = new URL(a.href, location.href); } catch (err) { return; }
    if (url.origin !== location.origin) return;
    if (url.pathname === location.pathname && url.search === location.search && url.hash) return;
    if (noLoaderUrl.test(url.pathname + url.search)) return;
    setTimeout(function () { if (!e.defaultPrevented) show(null, 250); }, 0);
  });

  // Coming back with the browser Back button shows the old page from cache: clear the screen.
  window.addEventListener('pageshow', hide);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
})();
