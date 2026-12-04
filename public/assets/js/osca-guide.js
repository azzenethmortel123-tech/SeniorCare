/*
 * OSCA chatbot guided flows, using the system's own data (no outside AI).
 *   Requirements: pick a service -> its requirements.
 *   Status: pick one of your requests -> its status (signed-in senior only).
 *   Archived account: file or track a ticket.
 *
 * Usage: const guide = OscaGuide({ log, bubble, urls, labels });
 *   log    - the element that holds the conversation
 *   bubble - function(who) returning { el, body }; who is 'bot' or 'user'. The guide appends el to log and fills body.
 *   urls   - { services, service, requests, request, login, myApplications, servicesPage }
 *            (service and request end with "__ID__", replaced by the slug or id)
 */
(function () {
    const T = {
        askService: 'Anong service ang kailangan mo? Piliin sa ibaba.',
        askGroup: 'Anong uri ng tulong ang kailangan mo?',
        noServices: 'Wala pang service na bukas ngayon. Subukan muli mamaya o pumunta sa OSCA Office.',
        requirements: 'Mga kailangang dalhin o i-upload:',
        noRequirements: 'Walang nakalistang requirement para dito. Magtanong sa opisina para sigurado.',
        office: 'Saan: ',
        age: 'Para sa edad: ',
        form: 'May form na kailangang sagutan: ',
        otherService: 'Ibang service',
        menu: 'Bumalik sa menu',
        askRequest: 'Aling request ang gusto mong tingnan?',
        noRequests: 'Wala ka pang service request.',
        needLogin: 'Para makita ang status ng iyong request, mag-sign in muna sa Senior Portal.',
        otherRequest: 'Ibang request',
        registration: 'Registration: ',
        archived: 'Kung na-archive ang iyong account nang hindi tama (halimbawa, buhay ka pa o hindi ka lumipat), mag-file ng ticket. Susuriin ito ng OSCA at sasagutin ka sa email o makikita mo sa "I-track ang ticket".',
        fileTicket: 'Mag-file ng ticket',
        trackTicket: 'I-track ang ticket',
        error: 'Hindi makuha ang sagot ngayon. Subukan muli.',
        steps: ['Natanggap', 'Sinusuri', 'Inaaprubahan', 'Handa na'],
        openServices: 'Buksan ang Services',
        openApplications: 'Buksan ang My Applications',
        signIn: 'Mag-sign in',
    };

    window.OscaGuide = function (options) {
        const log = options.log;
        const urls = options.urls || {};
        let menuHandler = options.onMenu || null;

        function scroll() { log.scrollTop = log.scrollHeight; }

        function say(build, who = 'bot') {
            const { el, body } = options.bubble(who);
            if (typeof build === 'string') body.textContent = build; else build(body);
            log.appendChild(el);
            scroll();
            return el;
        }

        function user(text) { say(text, 'user'); }

        function typing() {
            return say(body => { body.classList.add('og-typing'); body.textContent = '…'; });
        }

        function links(body, list) {
            const wrap = document.createElement('div');
            wrap.className = 'og-links';
            list.filter(link => link && link.url).forEach(link => {
                const a = document.createElement('a');
                a.href = link.url;
                a.textContent = link.label;
                wrap.appendChild(a);
            });
            if (wrap.children.length) body.appendChild(wrap);
        }

        /** Choice buttons under the last message; picking one disables the set. */
        function choices(list) {
            const wrap = document.createElement('div');
            wrap.className = 'og-choices';
            list.forEach(item => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'og-choice' + (item.quiet ? ' is-quiet' : '');
                button.textContent = item.label;
                button.addEventListener('click', () => {
                    // A "keep" choice (like opening the ticket form) can be pressed again.
                    if (!item.keep) {
                        wrap.querySelectorAll('button').forEach(b => { b.disabled = true; });
                        button.classList.add('is-picked');
                    }
                    if (!item.silent) user(item.label);
                    item.run();
                });
                wrap.appendChild(button);
            });
            log.appendChild(wrap);
            scroll();
        }

        function line(body, text, className) {
            const p = document.createElement('p');
            p.className = 'og-line' + (className ? ' ' + className : '');
            p.textContent = text;
            body.appendChild(p);
            return p;
        }

        async function getJson(url) {
            const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const data = await response.json().catch(() => ({}));
            return { ok: response.ok, status: response.status, data };
        }

        function backToMenu(extra = []) {
            choices(extra.concat(menuHandler ? [{ label: T.menu, quiet: true, run: menuHandler }] : []));
        }

        // ── Requirements ───────────────────────────────────────────
        async function requirements() {
            const wait = typing();
            const result = await getJson(urls.services).catch(() => ({ ok: false }));
            wait.remove();
            if (!result.ok) { say(T.error); return backToMenu(); }
            const groups = result.data.groups || [];
            if (!groups.length) { say(T.noServices); return backToMenu(); }
            if (groups.length === 1) return pickService(groups[0].services);
            say(T.askGroup);
            choices(groups.map(group => ({ label: group.name, run: () => pickService(group.services) })));
        }

        function pickService(services) {
            say(T.askService);
            choices(services.map(service => ({ label: service.title, run: () => showService(service.slug) })));
        }

        async function showService(slug) {
            const wait = typing();
            const result = await getJson(urls.service.replace('__ID__', encodeURIComponent(slug))).catch(() => ({ ok: false }));
            wait.remove();
            if (!result.ok) { say(T.error); return backToMenu([{ label: T.otherService, run: requirements }]); }
            const s = result.data;
            say(body => {
                line(body, s.title, 'og-title');
                if (s.description) line(body, s.description);
                if (s.requirements && s.requirements.length) {
                    line(body, T.requirements, 'og-label');
                    const list = document.createElement('ul');
                    list.className = 'og-list';
                    s.requirements.forEach(item => { const li = document.createElement('li'); li.textContent = item; list.appendChild(li); });
                    body.appendChild(list);
                } else {
                    line(body, T.noRequirements);
                }
                if (s.form) line(body, T.form + s.form, 'og-muted');
                if (s.age && s.age !== 'All ages') line(body, T.age + s.age, 'og-muted');
                line(body, T.office + s.office + (s.location ? ', ' + s.location : ''), 'og-muted');
                links(body, [{ label: T.openServices, url: urls.servicesPage }]);
            });
            backToMenu([{ label: T.otherService, run: requirements }]);
        }

        // ── Status of my requests ──────────────────────────────────
        async function status() {
            const wait = typing();
            const result = await getJson(urls.requests).catch(() => ({ ok: false }));
            wait.remove();
            if (result.status === 401) {
                say(body => { line(body, T.needLogin); links(body, [{ label: T.signIn, url: urls.login }]); });
                return backToMenu();
            }
            if (!result.ok) { say(T.error); return backToMenu(); }
            const { registration, items } = result.data;
            if (!items || !items.length) {
                say(body => {
                    if (registration) line(body, T.registration + registration.status + '. ' + registration.text);
                    line(body, T.noRequests);
                    links(body, [{ label: T.openServices, url: urls.servicesPage }]);
                });
                return backToMenu([{ label: 'Requirements ng service', run: requirements }]);
            }
            say(T.askRequest);
            choices(items.map(item => ({ label: item.service + (item.date ? ' · ' + item.date : ''), run: () => showRequest(item.id) })));
        }

        async function showRequest(id) {
            const wait = typing();
            const result = await getJson(urls.request.replace('__ID__', id)).catch(() => ({ ok: false }));
            wait.remove();
            if (!result.ok) { say(T.error); return backToMenu([{ label: T.otherRequest, run: status }]); }
            const r = result.data;
            say(body => {
                line(body, r.service, 'og-title');
                const badge = line(body, r.step, 'og-badge');
                if (r.step === 'Rejected' || r.step === 'Cancelled') badge.classList.add('is-red');
                if (r.step === 'Ready for Pickup' || r.step === 'Claimed' || r.step === 'Completed') badge.classList.add('is-green');
                line(body, r.text);
                if (r.progress) {
                    const bar = document.createElement('div');
                    bar.className = 'og-steps';
                    T.steps.forEach((label, index) => {
                        const step = document.createElement('span');
                        step.className = index < r.progress ? 'is-done' : '';
                        step.textContent = label;
                        bar.appendChild(step);
                    });
                    body.appendChild(bar);
                }
                (r.notes || []).forEach(note => line(body, note, 'og-note'));
                if (r.applied) line(body, 'Petsa ng request: ' + r.applied + (r.updated ? ' · huling update ' + r.updated : ''), 'og-muted');
                links(body, [{ label: T.openApplications, url: urls.myApplications }]);
            });
            backToMenu([{ label: T.otherRequest, run: status }]);
        }

        // ── Mistakenly archived account: ticket ────────────────────
        function archived() {
            say(T.archived);
            const open = tab => () => {
                if (window.OscaHelp) window.OscaHelp.open({ category: 'archived', source: 'archived', tab });
            };
            backToMenu([
                { label: T.fileTicket, silent: true, keep: true, run: open('send') },
                { label: T.trackTicket, silent: true, keep: true, run: open('track') },
            ]);
        }

        return { say, user, choices, line, links, requirements, status, archived, setMenu: fn => { menuHandler = fn; } };
    };
})();
