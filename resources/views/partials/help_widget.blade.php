{{--
    "Need help?" on the landing page, the login pages and the senior portal.
    File a concern (it becomes a ticket with a random number) or track a ticket.
    Any element with data-help-open opens it; data-help-category picks the concern type.
    Optional: $helpSource (landing|login|portal|archived).
--}}
@php
    $helpSeniorId = (int) session('senior_id');
    $helpSenior = $helpSeniorId ? \Illuminate\Support\Facades\DB::table('seniors')->where('id', $helpSeniorId)->first() : null;
    $helpApplications = $helpSeniorId && \Illuminate\Support\Facades\Schema::hasTable('service_applications')
        ? \Illuminate\Support\Facades\DB::table('service_applications')->where('senior_id', $helpSeniorId)->orderByDesc('created_at')->limit(10)->get(['id', 'service_name', 'step_status'])
        : collect();
@endphp
<style>
    .sc-help-fab { position: fixed; left: 16px; bottom: calc(var(--sc-bottom, 0px) + 16px); z-index: 1040; display: inline-flex; gap: 6px; align-items: center; padding: 10px 14px; border: 2px solid #f4d03f; border-radius: 999px; background: #225026; color: #fff; font: 700 .9rem/1.1 Arial, sans-serif; box-shadow: 0 6px 18px rgba(15, 23, 42, .25); cursor: pointer; }
    .sc-help-fab:hover { background: #17381a; }
    .sc-help-dialog { width: min(560px, calc(100vw - 24px)); max-height: calc(100vh - 32px); padding: 0; border: 0; border-radius: 6px; background: transparent; }
    .sc-help-dialog::backdrop { background: rgba(13, 36, 15, .55); }
    .sc-help-box { display: flex; flex-direction: column; max-height: calc(100vh - 32px); border-top: 6px solid #225026; border-radius: 6px; background: #fff; color: #1e293b; font-family: Arial, sans-serif; }
    .sc-help-head { display: flex; justify-content: space-between; align-items: center; padding: 14px 16px 8px; }
    .sc-help-head h2 { margin: 0; color: #17381a; font-size: 1.15rem; }
    .sc-help-close { border: 0; background: transparent; font-size: 1.3rem; line-height: 1; cursor: pointer; }
    .sc-help-tabs { display: flex; gap: 6px; padding: 0 16px; }
    .sc-help-tab { flex: 1; padding: 8px; border: 1px solid #cbd5e1; border-radius: 4px; background: #fff; font-weight: 700; cursor: pointer; }
    .sc-help-tab[aria-selected="true"] { border-color: #225026; background: #225026; color: #fff; }
    .sc-help-body { padding: 12px 16px 16px; overflow-y: auto; }
    .sc-help-body label { display: block; margin: 8px 0 4px; font-size: .88rem; font-weight: 700; }
    .sc-help-body input, .sc-help-body select, .sc-help-body textarea { width: 100%; padding: 9px 10px; border: 1px solid #cbd5e1; border-radius: 4px; font-size: .95rem; }
    .sc-help-body input[readonly] { background: #f1f5f9; }
    .sc-help-submit { width: 100%; margin-top: 12px; padding: 11px; border: 0; border-radius: 4px; background: #225026; color: #fff; font-weight: 700; font-size: 1rem; cursor: pointer; }
    .sc-help-submit:disabled { opacity: .6; }
    .sc-help-note { margin: 8px 0 0; color: #64748b; font-size: .82rem; }
    .sc-help-error { margin-top: 8px; color: #b42318; font-weight: 700; font-size: .88rem; }
    .sc-help-done { padding: 12px; border: 1px solid #b9d8bd; border-radius: 4px; background: #eef7ef; }
    .sc-help-ticket { display: block; margin: 6px 0; color: #17381a; font-size: 1.6rem; font-weight: 800; letter-spacing: .06em; }
    @media (max-width: 575px) { .sc-help-fab span { display: none; } .sc-help-fab { padding: 12px; } }
</style>

<button type="button" class="sc-help-fab" data-help-open aria-haspopup="dialog"><i class="bi bi-question-circle-fill" aria-hidden="true"></i><span>Kailangan ng tulong?</span></button>

<dialog class="sc-help-dialog" id="scHelpDialog" aria-labelledby="scHelpTitle">
    <div class="sc-help-box">
        <div class="sc-help-head">
            <h2 id="scHelpTitle">Kailangan ng tulong?</h2>
            <button type="button" class="sc-help-close" data-help-close aria-label="Isara">&times;</button>
        </div>
        <div class="sc-help-tabs" role="tablist">
            <button type="button" class="sc-help-tab" role="tab" aria-selected="true" data-help-tab="send">Magpadala ng concern</button>
            <button type="button" class="sc-help-tab" role="tab" aria-selected="false" data-help-tab="track">I-track ang ticket</button>
        </div>
        <div class="sc-help-body">
            <div data-help-pane="send">
                <form id="scHelpForm" novalidate>
                    <input type="hidden" name="source" value="{{ $helpSource ?? ($helpSeniorId ? 'portal' : 'landing') }}">
                    <label for="scHelpName">Pangalan</label>
                    <input id="scHelpName" name="name" maxlength="150" required value="{{ $helpSenior ? trim(($helpSenior->first_name ?? '') . ' ' . ($helpSenior->middle_name ?? '') . ' ' . ($helpSenior->last_name ?? '')) : '' }}" @if($helpSenior) readonly @endif>
                    <label for="scHelpOsca">OSCA ID</label>
                    <input id="scHelpOsca" name="osca_id_no" maxlength="80" @unless($helpSenior) required @endunless value="{{ $helpSenior->osca_id_no ?? '' }}" @if($helpSenior) readonly @endif placeholder="Hal. BAN-0123">
                    <label for="scHelpPhone">Numero ng telepono</label>
                    <input id="scHelpPhone" name="phone" type="tel" maxlength="30" @unless($helpSenior) required @endunless value="{{ $helpSenior->phone ?? '' }}" placeholder="09XXXXXXXXX">
                    <label for="scHelpCategory">Tungkol saan?</label>
                    <select id="scHelpCategory" name="category" required>
                        @foreach(\App\Services\SupportDesk::CATEGORIES as $key => $label)
                            {{-- A signed-in senior is not archived; start them at a general question. --}}
                            @continue($helpSenior && $key === 'archived')
                            <option value="{{ $key }}" @selected($key === 'inquiry')>{{ $label }}</option>
                        @endforeach
                    </select>
                    @if($helpApplications->isNotEmpty())
                        <label for="scHelpApplication">Aling application? <span style="font-weight:400;color:#64748b;">(kung tungkol sa service)</span></label>
                        <select id="scHelpApplication" name="application_id">
                            <option value="">Wala / hindi tungkol sa application</option>
                            @foreach($helpApplications as $application)
                                <option value="{{ $application->id }}">{{ $application->service_name }} ({{ $application->step_status }})</option>
                            @endforeach
                        </select>
                    @endif
                    <label for="scHelpMessage">Ang iyong concern</label>
                    <textarea id="scHelpMessage" name="message" rows="4" maxlength="2000" required placeholder="Isulat kung ano ang nangyari o ang tanong mo."></textarea>
                    <div class="sc-help-error" id="scHelpError" role="alert" hidden></div>
                    <button type="submit" class="sc-help-submit" id="scHelpSubmit">Ipadala</button>
                    <p class="sc-help-note">Bibigyan ka ng ticket number. Ang sagot ay ipapadala sa email na nakatala sa iyong OSCA record, at makikita mo rin dito sa "I-track ang ticket".</p>
                </form>
                <div class="sc-help-done" id="scHelpDone" hidden>
                    <strong>Natanggap ang iyong concern.</strong>
                    <span class="sc-help-ticket" id="scHelpTicketNo"></span>
                    <span id="scHelpDoneText">Itago ang ticket number na ito para ma-track ang update.</span>
                    <a href="#" id="scHelpTrackLink" class="sc-help-submit" style="display:block;text-align:center;text-decoration:none;">Tingnan ang status</a>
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

    document.addEventListener('click', event => {
        const opener = event.target.closest('[data-help-open]');
        if (!opener) return;
        event.preventDefault();
        showTab(opener.dataset.helpTab || 'send');
        if (opener.dataset.helpCategory) document.getElementById('scHelpCategory').value = opener.dataset.helpCategory;
        if (opener.dataset.helpSource) form.querySelector('[name="source"]').value = opener.dataset.helpSource;
        dialog.showModal();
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
})();
</script>
