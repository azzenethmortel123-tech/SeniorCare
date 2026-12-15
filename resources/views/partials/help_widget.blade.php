{{--
    "Kailangan ng tulong?" on the landing page, the login pages and the senior portal.
    The button opens the one SeniorCare Assistant: a menu (service requirements, status of my request, how to
    register, archived account) and a box to type any question (answered by AssistantKnowledge on the server).
    window.OscaHelp.openGuide() opens it; window.OscaHelp.ask(text) opens it and asks the question.
    A ticket is only for an account that was archived by mistake: the chatbot or any element with
    data-help-open opens the ticket form (data-help-tab="track" opens tracking instead).
    Optional: $helpSource (landing|login|portal|archived). The senior portal has its own assistant, so no button there.
--}}
@php
    $helpSeniorId = (int) session('senior_id');
    $helpSenior = $helpSeniorId ? \Illuminate\Support\Facades\DB::table('seniors')->where('id', $helpSeniorId)->first() : null;
    $helpShowButton = ($helpSource ?? null) !== 'portal';
@endphp
<link rel="stylesheet" href="{{ asset('assets/css/osca-guide.css') }}?v=20261216c">
<script src="{{ asset('assets/js/osca-guide.js') }}?v=1"></script>
<style>
    .sc-help-fab { position: fixed; left: 16px; bottom: calc(var(--sc-bottom, 0px) + 16px); z-index: 1040; display: inline-flex; gap: 8px; align-items: center; padding: 11px 16px; border: 2px solid var(--os-amber, #c9a24a); border-radius: 999px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); font: 600 .92rem/1.1 'Atkinson Hyperlegible', Arial, sans-serif; box-shadow: 0 10px 24px -10px rgba(0, 0, 0, .45); cursor: pointer; }
    .sc-help-fab i { color: var(--os-amber, #c9a24a); }
    .sc-help-fab:hover { background: var(--os-forest-hover, #12271b); }
    .sc-guide { position: fixed; left: 16px; bottom: calc(var(--sc-bottom, 0px) + 74px); z-index: 1041; display: flex; flex-direction: column; width: min(380px, calc(100vw - 32px)); height: min(540px, calc(100vh - 110px)); overflow: hidden; border: 1px solid var(--os-beige, #e8dec4); border-radius: 22px; background: var(--os-ivory, #f7f1e3); color: var(--os-text, #1e2b22); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; box-shadow: 0 30px 60px -24px rgba(0, 0, 0, .5); }
    .sc-guide[hidden] { display: none; }
    .sc-guide-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); }
    .sc-guide-head strong { display: block; font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.35rem; font-weight: 600; line-height: 1; }
    .sc-guide-head small { color: var(--os-amber, #c9a24a); font-size: .78rem; letter-spacing: .12em; text-transform: uppercase; }
    .sc-guide-close { width: 34px; height: 34px; border: 0; border-radius: 50%; background: rgba(247, 241, 227, .12); color: var(--os-ivory, #f7f1e3); font-size: 1.2rem; cursor: pointer; }
    .sc-guide-log { display: flex; flex: 1; flex-direction: column; gap: 8px; padding: 14px; overflow-y: auto; }
    .sc-guide-msg { align-self: flex-start; max-width: 90%; padding: 10px 13px; border: 1px solid var(--os-beige, #e8dec4); border-radius: 16px 16px 16px 4px; background: #fff; font-size: .9rem; line-height: 1.45; }
    .sc-guide-msg.is-user { align-self: flex-end; border-color: var(--os-forest, #183324); border-radius: 16px 16px 4px 16px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); }
    .sc-guide-form { display: flex; gap: 8px; padding: 10px 12px 12px; border-top: 1px solid var(--os-beige, #e8dec4); background: #fff; }
    .sc-guide-form input { flex: 1; min-width: 0; padding: 11px 13px; border: 1px solid var(--os-border-strong, #d8cba9); border-radius: 999px; background: #fff; color: var(--os-text, #1e2b22); font: inherit; font-size: .95rem; }
    .sc-guide-form input:focus { border-color: var(--os-amber, #c9a24a); outline: 0; box-shadow: 0 0 0 3px rgba(201, 162, 74, .25); }
    .sc-guide-form button { flex: none; width: 44px; height: 44px; border: 0; border-radius: 50%; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); font-size: 1.05rem; cursor: pointer; }
    .sc-guide-form button:hover { background: var(--os-forest-hover, #12271b); }
    .sc-guide-note { margin: 0; padding: 0 14px 10px; background: #fff; color: var(--os-text-2, #55604f); font-size: .78rem; line-height: 1.35; }
    .sc-help-dialog { width: min(520px, calc(100vw - 24px)); max-height: calc(100vh - 32px); padding: 0; border: 0; border-radius: 24px; background: transparent; }
    .sc-help-dialog::backdrop { background: rgba(18, 39, 27, .6); }
    .sc-help-box { display: flex; flex-direction: column; max-height: calc(100vh - 32px); border: 1px solid var(--os-beige, #e8dec4); border-radius: 24px; background: var(--os-ivory, #f7f1e3); color: var(--os-text, #1e2b22); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; }
    .sc-help-head { display: flex; justify-content: space-between; align-items: center; padding: 20px 22px 10px; }
    .sc-help-head h2 { margin: 0; color: var(--os-forest, #183324); font-family: 'Atkinson Hyperlegible', Arial, sans-serif; font-size: 1.7rem; font-weight: 600; }
    .sc-help-close { width: 36px; height: 36px; border: 0; border-radius: 50%; background: #efe6d0; color: var(--os-forest, #183324); font-size: 1.3rem; line-height: 1; cursor: pointer; }
    .sc-help-tabs { display: flex; gap: 6px; padding: 0 22px; }
    .sc-help-tab { flex: 1; padding: 9px; border: 1px solid var(--os-border-strong, #d8cba9); border-radius: 999px; background: #fff; color: var(--os-forest, #183324); font: inherit; font-weight: 500; cursor: pointer; }
    .sc-help-tab[aria-selected="true"] { border-color: var(--os-forest, #183324); background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); }
    .sc-help-body { padding: 12px 22px 22px; overflow-y: auto; }
    .sc-help-intro { margin: 6px 0 4px; padding: 10px 12px; border-left: 3px solid var(--os-amber, #c9a24a); border-radius: 8px; background: rgba(201, 162, 74, .12); font-size: .88rem; }
    .sc-help-body label { display: block; margin: 10px 0 5px; font-size: .9rem; font-weight: 500; }
    .sc-help-body input, .sc-help-body textarea { width: 100%; padding: 11px 12px; border: 1px solid var(--os-border-strong, #d8cba9); border-radius: 12px; background: #fff; font: inherit; font-size: .95rem; }
    .sc-help-body input:focus, .sc-help-body textarea:focus { border-color: var(--os-amber, #c9a24a); outline: 0; box-shadow: 0 0 0 3px rgba(201, 162, 74, .25); }
    .sc-help-body input[readonly] { background: #efe9dc; }
    .sc-help-submit { display: block; width: 100%; margin-top: 14px; padding: 13px; border: 0; border-radius: 999px; background: var(--os-forest, #183324); color: var(--os-ivory, #f7f1e3); font: inherit; font-weight: 600; font-size: 1rem; text-align: center; text-decoration: none; cursor: pointer; }
    .sc-help-submit:hover { background: var(--os-forest-hover, #12271b); color: var(--os-ivory, #f7f1e3); }
    .sc-help-submit:disabled { opacity: .6; }
    .sc-help-note { margin: 10px 0 0; color: var(--os-text-2, #55604f); font-size: .82rem; }
    .sc-help-error { margin-top: 8px; color: var(--os-danger-ink, #8a2c1f); font-weight: 600; font-size: .88rem; }
    .sc-help-done { padding: 14px; border: 1px solid #cfe0c8; border-radius: 14px; background: #eef5ea; }
    .sc-help-ticket { display: block; margin: 6px 0; color: var(--os-forest, #183324); font-size: 1.6rem; font-weight: 700; letter-spacing: .06em; font-variant-numeric: lining-nums; }
    @media (max-width: 575px) { .sc-help-fab span { display: none; } .sc-help-fab { padding: 13px; } }
</style>

@if($helpShowButton)
    <button type="button" class="sc-help-fab" id="scGuideToggle" aria-label="Kailangan ng tulong?" aria-controls="scGuide" aria-expanded="false"><i class="bi bi-chat-dots-fill" aria-hidden="true"></i><span>Kailangan ng tulong?</span></button>
    <section class="sc-guide" id="scGuide" aria-label="SeniorCare Assistant" hidden>
        <div class="sc-guide-head">
            <div><small>SeniorCare</small><strong>Assistant</strong></div>
            <button type="button" class="sc-guide-close" id="scGuideClose" aria-label="Isara">&times;</button>
        </div>
        <div class="sc-guide-log" id="scGuideLog" aria-live="polite"></div>
        <form class="sc-guide-form" id="scGuideForm" autocomplete="off">
            <label for="scGuideInput" class="visually-hidden">I-type ang tanong</label>
            <input id="scGuideInput" type="text" maxlength="500" placeholder="I-type ang tanong (Tagalog o English)" required>
            <button type="submit" aria-label="Ipadala"><i class="bi bi-send-fill" aria-hidden="true"></i></button>
        </form>
        <p class="sc-guide-note">Mula sa OSCA system ang mga sagot. Huwag ilagay ang password o ID number.</p>
    </section>
@endif

<dialog class="sc-help-dialog" id="scHelpDialog" aria-labelledby="scHelpTitle">
    <div class="sc-help-box">
        <div class="sc-help-head">
            <h2 id="scHelpTitle">Na-archive ang account</h2>
            <button type="button" class="sc-help-close" data-help-close aria-label="Isara">&times;</button>
        </div>
        <div class="sc-help-tabs" role="tablist">
            <button type="button" class="sc-help-tab" role="tab" aria-selected="true" data-help-tab="send">Mag-file ng ticket</button>
            <button type="button" class="sc-help-tab" role="tab" aria-selected="false" data-help-tab="track">I-track ang ticket</button>
        </div>
        <div class="sc-help-body">
            <div data-help-pane="send">
                <form id="scHelpForm" novalidate>
                    <input type="hidden" name="source" value="{{ $helpSource ?? ($helpSeniorId ? 'portal' : 'landing') }}">
                    <input type="hidden" name="category" id="scHelpCategory" value="archived">
                    <p class="sc-help-intro">Para lang ito sa account na na-archive nang hindi tama. Para sa ibang tanong, gamitin ang Assistant o pumunta sa OSCA Office.</p>
                    <label for="scHelpName">Pangalan</label>
                    <input id="scHelpName" name="name" maxlength="150" required value="{{ $helpSenior ? trim(($helpSenior->first_name ?? '') . ' ' . ($helpSenior->middle_name ?? '') . ' ' . ($helpSenior->last_name ?? '')) : '' }}" @if($helpSenior) readonly @endif>
                    <label for="scHelpOsca">OSCA ID</label>
                    <input id="scHelpOsca" name="osca_id_no" maxlength="80" @unless($helpSenior) required @endunless value="{{ $helpSenior->osca_id_no ?? '' }}" @if($helpSenior) readonly @endif placeholder="Hal. BAN-0123">
                    <label for="scHelpPhone">Numero ng telepono</label>
                    <input id="scHelpPhone" name="phone" type="tel" maxlength="30" @unless($helpSenior) required @endunless value="{{ $helpSenior->phone ?? '' }}" placeholder="09XXXXXXXXX">
                    <label for="scHelpMessage">Ano ang nangyari?</label>
                    <textarea id="scHelpMessage" name="message" rows="4" maxlength="2000" required placeholder="Hal. Buhay pa po ako at hindi lumipat, pero hindi na ako makapasok."></textarea>
                    <div class="sc-help-error" id="scHelpError" role="alert" hidden></div>
                    <button type="submit" class="sc-help-submit" id="scHelpSubmit">Ipadala</button>
                    <p class="sc-help-note">Bibigyan ka ng ticket number. Ang sagot ay ipapadala sa email na nakatala sa iyong OSCA record, at makikita mo rin sa "I-track ang ticket".</p>
                </form>
                <div class="sc-help-done" id="scHelpDone" hidden>
                    <strong>Natanggap ang iyong concern.</strong>
                    <span class="sc-help-ticket" id="scHelpTicketNo"></span>
                    <span id="scHelpDoneText">Itago ang ticket number na ito para ma-track ang update.</span>
                    <a href="#" id="scHelpTrackLink" class="sc-help-submit">Tingnan ang status</a>
                </div>
            </div>
            <div data-help-pane="track" hidden>
                <form method="GET" action="{{ route('help.track') }}">
                    <label for="scHelpTrackNo">Ticket number</label>
                    <input id="scHelpTrackNo" name="ticket" required maxlength="20" placeholder="Hal. SC-7K3P9Q" style="text-transform:uppercase;">
                    <button type="submit" class="sc-help-submit">I-track</button>
                    <p class="sc-help-note">Makikita rito ang status at ang mga sagot sa iyong concern.</p>
                </form>
            </div>
        </div>
    </div>
</dialog>

<script>
(function () {
    const dialog = document.getElementById('scHelpDialog');
    if (!dialog || dialog.dataset.ready) return;
    dialog.dataset.ready = '1';
    const form = document.getElementById('scHelpForm');
    const error = document.getElementById('scHelpError');
    const submit = document.getElementById('scHelpSubmit');

    function showTab(name) {
        dialog.querySelectorAll('[data-help-tab]').forEach(tab => tab.setAttribute('aria-selected', String(tab.dataset.helpTab === name)));
        dialog.querySelectorAll('[data-help-pane]').forEach(pane => { pane.hidden = pane.dataset.helpPane !== name; });
    }
    dialog.querySelectorAll('[data-help-tab]').forEach(tab => tab.addEventListener('click', () => showTab(tab.dataset.helpTab)));
    dialog.querySelector('[data-help-close]').addEventListener('click', () => dialog.close());

    // The ticket form: only for an account that was archived by mistake.
    function openTicket(options = {}) {
        showTab(options.tab || 'send');
        if (options.source) form.querySelector('[name="source"]').value = options.source;
        dialog.showModal();
    }
    window.OscaHelp = { open: openTicket };

    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-help-open]');
        if (!opener) return;
        event.preventDefault();
        openTicket({ tab: opener.dataset.helpTab, source: opener.dataset.helpSource });
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        error.hidden = true;
        if (!form.reportValidity()) return;
        submit.disabled = true;
        submit.textContent = 'Ipinapadala...';
        try {
            const response = await fetch(@json(route('help.store', [], false)), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: new FormData(form),
            });
            const result = await response.json().catch(() => ({}));
            if (!response.ok) {
                const first = Object.values(result.errors || {}).flat()[0];
                error.textContent = first || (response.status === 429 ? 'Masyadong maraming padala. Subukan muli mamaya.' : 'Hindi naipadala. Subukan muli.');
                error.hidden = false;
                return;
            }
            form.hidden = true;
            document.getElementById('scHelpTicketNo').textContent = result.ticket_no;
            document.getElementById('scHelpDoneText').textContent = result.message;
            document.getElementById('scHelpTrackLink').href = @json(route('help.track', [], false)) + '?ticket=' + encodeURIComponent(result.ticket_no);
            document.getElementById('scHelpDone').hidden = false;
        } catch (exception) {
            error.textContent = 'Walang koneksyon. Subukan muli.';
            error.hidden = false;
        } finally {
            submit.disabled = false;
            submit.textContent = 'Ipadala';
        }
    });

    // "Kailangan ng tulong?": a small guided chatbot.
    const toggle = document.getElementById('scGuideToggle');
    const panel = document.getElementById('scGuide');
    const log = document.getElementById('scGuideLog');
    if (!toggle || !panel || !window.OscaGuide) return;

    const guide = window.OscaGuide({
        log: log,
        bubble: who => {
            const el = document.createElement('div');
            el.className = 'sc-guide-msg' + (who === 'user' ? ' is-user' : '');
            return { el: el, body: el };
        },
        urls: {
            services: @json(route('assistant.services', [], false)),
            service: @json(route('assistant.service', ['slug' => '__ID__'], false)),
            requests: @json(route('assistant.requests', [], false)),
            request: @json(route('assistant.request', ['id' => 0], false)).replace(/0$/, '__ID__'),
            login: @json(route('senior.login.form', [], false)),
            myApplications: @json(route('senior.my_applications', [], false)),
            servicesPage: @json(url('/services')),
        },
    });
    const registerUrl = @json(route('senior.register', [], false));

    function howToRegister() {
        guide.say(body => {
            guide.line(body, 'Puwede kang magparehistro online o sa iyong Barangay. Kailangan ang valid ID (o dalawang secondary ID; kung may OSCA ID na, ang OSCA ID card), 1x1 picture o selfie, at dapat 60 taong gulang pataas.');
            guide.line(body, 'Pagkatapos, susuriin ito ng Barangay at maaaring may interview bago ma-approve.', 'og-muted');
            guide.links(body, [{ label: 'Magparehistro', url: registerUrl }]);
        });
        menu(true);
    }

    function menu(again) {
        guide.say(again ? 'Ano pa ang maitutulong ko? Pumili sa ibaba o i-type ang tanong.' : 'Magandang araw po! Ako ang SeniorCare Assistant. Pumili sa ibaba o i-type ang inyong tanong.');
        guide.choices([
            { label: 'Requirements ng service', run: guide.requirements },
            { label: 'Status ng aking request', run: guide.status },
            { label: 'Paano magparehistro', run: howToRegister },
            { label: 'Na-archive ang aking account', run: guide.archived },
        ]);
    }
    guide.setMenu(() => menu(true));

    // A typed question: answered on the server; some answers continue with a guided flow.
    const askUrl = @json(route('assistant.ask', [], false));
    const guideForm = document.getElementById('scGuideForm');
    const guideInput = document.getElementById('scGuideInput');
    async function ask(question) {
        guide.user(question);
        const wait = guide.say(body => { body.classList.add('og-typing'); body.textContent = '…'; });
        try {
            const response = await fetch(askUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                body: JSON.stringify({ question: question }),
            });
            const result = await response.json().catch(() => ({}));
            wait.remove();
            if (!response.ok) {
                guide.say(response.status === 429 ? 'Masyadong maraming tanong. Subukan muli mamaya.' : 'Hindi ko maiproseso ang tanong ngayon. Subukan muli.');
                return;
            }
            if (result.guide && guide[result.guide]) {
                // Status, requirements and archived continue as the guided flow (it says its own first line).
                if (result.guide === 'archived') { guide.archived(); return; }
                guide[result.guide]();
                return;
            }
            guide.say(body => {
                guide.line(body, result.answer);
                const links = (result.links || []).slice();
                if (result.link && !links.some(l => l.url === result.link.url)) links.push(result.link);
                guide.links(body, links);
            });
            if (result.menu) menu(true);
        } catch (exception) {
            wait.remove();
            guide.say('Walang koneksyon. Subukan muli.');
        }
    }
    guideForm.addEventListener('submit', event => {
        event.preventDefault();
        const question = guideInput.value.trim();
        if (!question) return;
        guideInput.value = '';
        ask(question);
    });

    let started = false;
    function setOpen(open) {
        panel.hidden = !open;
        toggle.setAttribute('aria-expanded', String(open));
        if (open && !started) { started = true; menu(false); }
        if (open) setTimeout(() => guideInput.focus({ preventScroll: true }), 50);
    }
    toggle.addEventListener('click', () => setOpen(panel.hidden));
    document.getElementById('scGuideClose').addEventListener('click', () => setOpen(false));
    window.OscaHelp.openGuide = () => setOpen(true);
    window.OscaHelp.ask = question => { setOpen(true); if (question) ask(question); };
    // Any element with data-assistant-ask="question" (or empty, to just open) opens the assistant.
    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-assistant-ask]');
        if (!opener) return;
        event.preventDefault();
        window.OscaHelp.ask(opener.dataset.assistantAsk || '');
    });
})();
</script>
