/* OSCA loading feedback.
   - Saving a form (POST): a full-screen cover where the OSCA logo beats like a heart over a heartbeat line,
     with three jumping dots in green and gold (no words on screen).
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
    /* Saving: a full-screen cover in cream, the OSCA logo beats like a heart, a green heartbeat line
       runs under it, and three green and gold dots jump. No words on screen (screen readers get the text). */
    '#oscaLoader{position:fixed;inset:0;z-index:2147483000;display:flex;align-items:center;justify-content:center;' +
    'background:radial-gradient(circle at 50% 42%,rgba(201,162,39,.16),transparent 55%),linear-gradient(180deg,#fcfaf3,#eef6ef);' +
    'opacity:0;visibility:hidden;transition:opacity .2s ease,visibility .2s ease;padding:16px}' +
    '#oscaLoader.is-on{opacity:1;visibility:visible}' +
    '#oscaLoader .osca-loader-card{display:flex;flex-direction:column;align-items:center;gap:18px}' +
    '#oscaLoader .osca-loader-logo{width:104px;height:104px;border-radius:50%;object-fit:cover;background:#fff;' +
    'box-shadow:0 0 0 5px #fff,0 0 0 8px #e6c65a,0 10px 30px rgba(23,56,26,.18);animation:oscaLoaderBeat 1.2s ease-in-out infinite}' +
    '#oscaLoader .osca-loader-line{display:block;width:220px;max-width:70vw;height:44px;overflow:visible}' +
    '#oscaLoader .osca-loader-line path{fill:none;stroke-linecap:round;stroke-linejoin:round}' +
    '#oscaLoader .osca-loader-line .is-base{stroke:#e8dcb0;stroke-width:3}' +
    '#oscaLoader .osca-loader-line .is-trace{stroke:#2f7d3a;stroke-width:3.5;stroke-dasharray:46 154;filter:drop-shadow(0 0 3px rgba(201,162,39,.7));' +
    'animation:oscaLoaderTrace 1.2s linear infinite}' +
    '#oscaLoader .osca-loader-text{display:flex;justify-content:center}' +
    '#oscaLoader .osca-loader-sr{position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}' +
    '#oscaLoader .osca-loader-dots{display:inline-flex;gap:9px}' +
    '#oscaLoader .osca-loader-dots i{width:12px;height:12px;border-radius:50%;background:#225026;animation:oscaLoaderDot 1.2s ease-in-out infinite}' +
    '#oscaLoader .osca-loader-dots i:nth-child(2){background:#c9a227;animation-delay:.15s}' +
    '#oscaLoader .osca-loader-dots i:nth-child(3){animation-delay:.3s}' +
    '@keyframes oscaLoaderBeat{0%,40%,100%{transform:scale(1)}10%{transform:scale(1.09)}20%{transform:scale(.98)}30%{transform:scale(1.06)}}' +
    '@keyframes oscaLoaderTrace{from{stroke-dashoffset:200}to{stroke-dashoffset:0}}' +
    '@keyframes oscaLoaderDot{0%,60%,100%{transform:translateY(0);opacity:.6}30%{transform:translateY(-12px);opacity:1}}' +
    '@media (prefers-reduced-motion:reduce){#oscaLoader .osca-loader-logo{animation:none}' +
    '#oscaLoader .osca-loader-line .is-trace{animation:none;stroke-dasharray:none}#oscaLoader .osca-loader-dots i{animation-duration:2s}}' +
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
    el.innerHTML = '<div class="osca-loader-card"><img class="osca-loader-logo" alt="" aria-hidden="true">' +
      '<svg class="osca-loader-line" viewBox="0 0 200 44" aria-hidden="true">' +
      '<path class="is-base" pathLength="200" d="M2 26H62L70 26L77 12L86 40L95 4L104 34L110 26H198"/>' +
      '<path class="is-trace" pathLength="200" d="M2 26H62L70 26L77 12L86 40L95 4L104 34L110 26H198"/></svg>' +
      '<div class="osca-loader-text"><span class="osca-loader-sr"></span><span class="osca-loader-dots" aria-hidden="true"><i></i><i></i><i></i></span></div></div>';
    el.querySelector('img').src = logo;
    textEl = el.querySelector('.osca-loader-sr');
    document.body.appendChild(el);
  }

  function show(text, delay) {
    build();
    clearTimeout(timer);
    clearTimeout(safety);
    // The text is read out by screen readers only; on screen the beating logo and dots say it all.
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
