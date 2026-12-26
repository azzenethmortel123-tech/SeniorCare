/* OSCA loading feedback.
   - Saving a form (POST): the OSCA logo hops softly over a dimmed screen, with floating hearts and waving dots.
   - Going to another page or searching: only a thin bar runs along the top (like Facebook / YouTube),
     so the screen never darkens or blinks while the next page loads.
   Use from other scripts: OscaLoader.show('Sending...') / OscaLoader.hide() / OscaLoader.bar().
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
    /* Saving: the logo hops softly (its shadow shrinks while it is up), small hearts float up, and three dots wave. */
    '#oscaLoader .osca-loader-stage{position:relative;width:120px;height:120px;display:flex;align-items:flex-end;justify-content:center}' +
    '#oscaLoader .osca-loader-logo{position:relative;z-index:1;width:84px;height:84px;margin-bottom:14px;border-radius:50%;object-fit:cover;' +
    'background:#fff;box-shadow:0 0 0 4px #fff,0 0 0 6px #e8dfc4;transform-origin:50% 100%;animation:oscaLoaderHop 1.1s cubic-bezier(.45,0,.55,1) infinite}' +
    '#oscaLoader .osca-loader-shadow{position:absolute;bottom:4px;left:50%;width:62px;height:10px;margin-left:-31px;border-radius:50%;' +
    'background:rgba(24,60,28,.22);animation:oscaLoaderShadow 1.1s cubic-bezier(.45,0,.55,1) infinite}' +
    '#oscaLoader .osca-loader-heart{position:absolute;bottom:40px;z-index:2;color:#d49a3a;font-size:16px;line-height:1;opacity:0;' +
    'animation:oscaLoaderHeart 2.2s ease-out infinite}' +
    '#oscaLoader .osca-loader-heart.is-left{left:2px}' +
    '#oscaLoader .osca-loader-heart.is-right{right:0;font-size:12px;color:#2f7d3a;animation-delay:1.1s}' +
    '#oscaLoader .osca-loader-text{display:flex;align-items:baseline;gap:6px;font:600 15px/1.3 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#17381a;text-align:center}' +
    '#oscaLoader .osca-loader-dots{display:inline-flex;gap:4px}' +
    '#oscaLoader .osca-loader-dots i{width:7px;height:7px;border-radius:50%;background:#225026;animation:oscaLoaderDot 1.1s ease-in-out infinite}' +
    '#oscaLoader .osca-loader-dots i:nth-child(2){background:#c9a227;animation-delay:.15s}' +
    '#oscaLoader .osca-loader-dots i:nth-child(3){animation-delay:.3s}' +
    '@keyframes oscaLoaderHop{0%,100%{transform:translateY(0) scale(1.08,.92)}15%{transform:translateY(0) scale(1,1)}' +
    '50%{transform:translateY(-26px) scale(.97,1.03)}85%{transform:translateY(0) scale(1,1)}}' +
    '@keyframes oscaLoaderShadow{0%,15%,85%,100%{transform:scale(1);opacity:1}50%{transform:scale(.55);opacity:.45}}' +
    '@keyframes oscaLoaderHeart{0%{opacity:0;transform:translateY(0) scale(.6)}20%{opacity:1}100%{opacity:0;transform:translateY(-46px) scale(1.1)}}' +
    '@keyframes oscaLoaderDot{0%,60%,100%{transform:translateY(0);opacity:.55}30%{transform:translateY(-6px);opacity:1}}' +
    '@media (prefers-reduced-motion:reduce){#oscaLoader .osca-loader-logo,#oscaLoader .osca-loader-shadow{animation:none}' +
    '#oscaLoader .osca-loader-heart{display:none}#oscaLoader .osca-loader-dots i{animation-duration:2s}}' +
    '@media print{#oscaLoader,#oscaBar{display:none!important}}' +
    '#oscaBar{position:fixed;top:0;left:0;height:3px;width:0;z-index:2147483001;pointer-events:none;opacity:0;' +
    'background:linear-gradient(90deg,#c9a227,#e6c65a 40%,#2f7d3a);box-shadow:0 0 8px rgba(201,162,39,.6);' +
    'transition:width 8s cubic-bezier(.1,.7,.2,1),opacity .25s ease}' +
    '#oscaBar.is-on{opacity:1;width:85%}' +
    '#oscaBar.is-start{transition:none;width:0;opacity:1}';

  var el, textEl, timer, safety, barEl, barSafety;

  function build() {
    if (el) return;
    var style = document.createElement('style');
    style.textContent = css;
    document.head.appendChild(style);
    el = document.createElement('div');
    el.id = 'oscaLoader';
    el.setAttribute('role', 'status');
    el.setAttribute('aria-live', 'polite');
    el.innerHTML = '<div class="osca-loader-card"><div class="osca-loader-stage" aria-hidden="true">' +
      '<span class="osca-loader-heart is-left">&#9829;</span><span class="osca-loader-heart is-right">&#9829;</span>' +
      '<img class="osca-loader-logo" alt=""><span class="osca-loader-shadow"></span></div>' +
      '<div class="osca-loader-text"><span></span><span class="osca-loader-dots" aria-hidden="true"><i></i><i></i><i></i></span></div></div>';
    el.querySelector('img').src = logo;
    textEl = el.querySelector('.osca-loader-text > span');
    document.body.appendChild(el);
  }

  function show(text, delay) {
    build();
    clearTimeout(timer);
    clearTimeout(safety);
    // The waving dots replace a trailing "..." in the text.
    textEl.textContent = (text || defaultText).replace(/[.\u2026\s]+$/, '');
    timer = setTimeout(function () { el.classList.add('is-on'); }, delay || 0);
    // Never leave the screen locked, e.g. when the click only started a download.
    safety = setTimeout(hide, 20000);
  }

  // Thin progress bar at the top while the next page loads.
  function bar() {
    build();
    if (!barEl) {
      barEl = document.createElement('div');
      barEl.id = 'oscaBar';
      barEl.setAttribute('aria-hidden', 'true');
      document.body.appendChild(barEl);
    }
    clearTimeout(barSafety);
    barEl.className = 'is-start';
    void barEl.offsetWidth; // restart the animation
    barEl.className = 'is-on';
    barSafety = setTimeout(hideBar, 20000);
  }

  function hideBar() {
    clearTimeout(barSafety);
    if (barEl) barEl.className = '';
  }

  function hide() {
    clearTimeout(timer);
    clearTimeout(safety);
    if (el) el.classList.remove('is-on');
    hideBar();
  }

  window.OscaLoader = { show: show, hide: hide, bar: bar };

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
      if (method === 'get') { bar(); return; } // searching / filtering: just the top bar
      show(isTagalog ? 'Pinoproseso po...' : 'Processing...', 0);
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
    setTimeout(function () { if (!e.defaultPrevented) bar(); }, 0);
  });

  // Coming back with the browser Back button shows the old page from cache: clear the screen.
  window.addEventListener('pageshow', hide);
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') hide(); });
})();
