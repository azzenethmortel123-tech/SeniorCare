{{-- =====================================================================
     Support FAQ Widget — Formal + Collapsible suggestions
     @include('partials.support_faq_widget')
     ===================================================================== --}}
@if(request()->routeIs('senior.my_applications') || request()->routeIs('senior.status_history'))
<style>
    .sfw-fab {
        position: fixed;
        bottom: 24px;
        right: 24px;
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--os-forest-2, #1e4d24) 0%, var(--os-forest-hover, #143018) 100%);
        color: #fff;
        border: none;
        box-shadow: 0 8px 22px rgba(30, 77, 36, 0.26);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.45rem;
        cursor: pointer;
        z-index: 2000;
        transition: transform 0.15s ease;
    }
    .sfw-fab:hover { transform: translateY(-1px) scale(1.02); }
    .sfw-fab .sfw-badge {
        position: absolute;
        top: -2px;
        right: -2px;
        background: var(--os-amber, #c9a227);
        color: var(--os-forest-hover, #143018);
        font-size: .78rem;
        font-weight: 800;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid #fff;
    }

    .sfw-panel {
        position: fixed;
        bottom: 92px;
        right: 24px;
        width: 320px;
        max-width: calc(100vw - 32px);
        height: 430px;
        max-height: calc(100vh - 116px);
        background: #fff;
        border-radius: 12px;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.14);
        border: 1px solid var(--os-beige, #dfe7e3);
        display: none;
        flex-direction: column;
        overflow: hidden;
        z-index: 2000;
        font-family: Arial, Helvetica, sans-serif;
    }
    .sfw-panel.show { display: flex; }

    .sfw-header {
        background: linear-gradient(135deg, var(--os-forest-2, #1e4d24) 0%, var(--os-forest-hover, #143018) 100%);
        color: #fff;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-shrink: 0;
    }
    .sfw-header .sfw-title {
        font-weight: 700;
        font-size: 0.95rem;
        margin: 0;
    }
    .sfw-header .sfw-sub {
        font-size: .78rem;
        color: rgba(255,255,255,0.7);
        margin: 2px 0 0;
    }
    .sfw-close {
        background: transparent;
        border: none;
        color: #fff;
        opacity: 0.85;
        font-size: 1.25rem;
        cursor: pointer;
        line-height: 1;
        padding: 4px;
    }
    .sfw-close:hover { opacity: 1; }

    .sfw-body {
        flex: 1;
        overflow-y: auto;
        padding: 9px 10px 6px;
        background: #f5f7f5;
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .sfw-bubble {
        max-width: 88%;
        padding: 8px 10px;
        border-radius: 12px;
        font-size: 0.8rem;
        line-height: 1.45;
    }

    .sfw-support-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 6px;
        margin-top: 8px;
    }

    .sfw-support-action {
        border: 1px solid #d7e6d7;
        background: linear-gradient(135deg, #f4faf4 0%, var(--os-forest-soft, #edf5ee) 100%);
        color: var(--os-forest-2, #1e4d24);
        padding: 6px 8px;
        border-radius: 10px;
        font-size: .78rem;
        font-weight: 700;
        text-align: left;
        cursor: pointer;
    }

    .sfw-support-action:hover {
        background: #eaf3eb;
        border-color: var(--os-forest-2, #1e4d24);
    }
    .sfw-bubble.bot {
        background: #fff;
        border: 1px solid #e2e8e4;
        color: var(--os-text, #1e293b);
        align-self: flex-start;
        border-bottom-left-radius: 4px;
    }
    .sfw-bubble.user {
        background: var(--os-forest-2, #1e4d24);
        color: #fff;
        align-self: flex-end;
        border-bottom-right-radius: 4px;
    }
    .sfw-bubble-links {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }
    .sfw-bubble-link {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 5px 8px;
        border: 1px solid #cfe0d0;
        border-radius: 8px;
        background: #f4faf4;
        color: var(--os-forest-2, #1e4d24);
        font-size: .78rem;
        font-weight: 700;
        text-decoration: none;
    }
    .sfw-bubble-link:hover { background: #e4f0e5; color: var(--os-forest-hover, #143018); }

    /* ===== Collapsible suggestions ===== */
    .sfw-suggestions {
        border-top: 1px solid #e2e8e4;
        background: #fff;
        flex-shrink: 0;
    }

    .sfw-suggestions-toggle {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 8px 10px;
        background: var(--os-forest-soft, #edf4ee);
        border: none;
        border-bottom: 1px solid #e2e8e4;
        cursor: pointer;
        font-size: 0.78rem;
        font-weight: 700;
        color: var(--os-forest-2, #1e4d24);
        transition: background 0.15s;
    }
    .sfw-suggestions-toggle:hover {
        background: #e4efe5;
    }
    .sfw-suggestions-toggle i {
        transition: transform 0.2s ease;
        font-size: 0.85rem;
    }
    .sfw-suggestions-toggle.collapsed i {
        transform: rotate(-90deg);
    }

    .sfw-quick {
        padding: 6px 8px 8px;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        max-height: 96px;
        overflow-y: auto;
        transition: max-height 0.25s ease, padding 0.25s ease, opacity 0.2s ease;
    }
    .sfw-quick.hidden {
        max-height: 0;
        padding-top: 0;
        padding-bottom: 0;
        opacity: 0;
        overflow: hidden;
        pointer-events: none;
    }

    .sfw-chip {
        border: 1px solid #cfe0d0;
        background: var(--os-ivory-2, #f7faf7);
        color: #243b30;
        border-radius: 999px;
        padding: 5px 8px;
        font-size: .78rem;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: all 0.15s;
    }
    .sfw-chip:hover {
        background: var(--os-forest-soft, #edf4ee);
        border-color: var(--os-forest-2, #1e4d24);
        color: var(--os-forest-2, #1e4d24);
    }

    .sfw-input-row {
        display: flex;
        gap: 8px;
        padding: 8px 10px 9px;
        background: #fff;
        border-top: 1px solid #e2e8e4;
        flex-shrink: 0;
    }
    .sfw-input-row input {
        flex: 1;
        border: 1.5px solid #d1d9d3;
        border-radius: 10px;
        padding: 9px 12px;
        font-size: 0.86rem;
        background: #fafbfa;
    }
    .sfw-input-row input:focus {
        outline: none;
        border-color: var(--os-forest-2, #1e4d24);
        background: #fff;
        box-shadow: 0 0 0 3px rgba(30, 77, 36, 0.1);
    }
    .sfw-send {
        background: var(--os-forest-2, #1e4d24);
        color: #fff;
        border: none;
        border-radius: 10px;
        width: 40px;
        cursor: pointer;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s;
    }
    .sfw-send:hover { background: var(--os-forest-hover, #143018); }

    @media (max-width: 480px) {
        .sfw-panel {
            right: 12px;
            left: 12px;
            width: auto;
            bottom: 84px;
            height: 70vh;
        }
        .sfw-fab {
            right: 14px;
            bottom: 14px;
        }
    }
</style>

<button class="sfw-fab" id="sfwFab" onclick="sfwToggle()" aria-label="Buksan ang Tulong">
    <i class="bi bi-headset"></i>
    <span class="sfw-badge">?</span>
</button>

<div class="sfw-panel" id="sfwPanel">
    <div class="sfw-header">
        <div>
            <p class="sfw-title"><i class="bi bi-headset me-1"></i> {{ __('OSCA Help') }}</p>
            <p class="sfw-sub">{{ __('Quick answers to common questions') }}</p>
        </div>
        <button class="sfw-close" onclick="sfwToggle()" aria-label="{{ __('Close') }}">&times;</button>
    </div>

    <div class="sfw-body" id="sfwBody">
        <div class="sfw-bubble bot">
            {{ __('Hello! I am the OSCA Assistant. Choose an action or ask your question, and I will help with services, requirements and the status of your application.') }}
        </div>
        <div class="sfw-support-actions" id="sfwSupportActions"></div>
    </div>

    {{-- Unified help suggestions --}}
    <div class="sfw-suggestions">
        <button type="button" class="sfw-suggestions-toggle" id="sfwToggleSuggestions" onclick="sfwToggleSuggestions()">
            <span><i class="bi bi-lightbulb me-1"></i> {{ __('Frequently asked questions') }}</span>
            <i class="bi bi-chevron-down" id="sfwChevron"></i>
        </button>
        <div class="sfw-quick" id="sfwQuick"></div>
    </div>

    <div class="sfw-input-row">
        <input type="text" id="sfwInput" placeholder="{{ __('Type your question...') }}"
               onkeydown="if(event.key==='Enter') sfwAsk()">
        <button class="sfw-send" onclick="sfwAsk()" aria-label="Ipadala">
            <i class="bi bi-send"></i>
        </button>
    </div>
</div>

<script>
const SFW_ACTIONS = [
    { label: 'Mga Serbisyo', q: 'Ano ang mga serbisyo para sa senior citizen?' },
    { label: 'Status ko', q: 'Saan ko makita ang status ng aking application?' },
    { label: 'Requirements', q: 'Ano ang mga requirements para mag-apply?' },
    { label: 'Health Update', q: 'Paano ako mag-update ng health status?' },
    { label: 'Announcements', q: 'Anu-ano ang mga announcement para sa senior citizen?' },
    { label: 'Contact Staff', q: 'Paano ako makakausap ng staff ng OSCA?' }
];

const SFW_FAQ = [
    {
        q: "Paano ako magrerehistro bilang senior citizen?",
        keywords: ["rehistro", "register", "mag-rehistro", "paano magparehistro"],
        a: "Pumunta sa Register page, punan ang demographic profile, health status, at mga tulong na natanggap. Kakailanganin mo rin mag-upload ng 1x1 photo at valid ID. Pagkatapos mag-submit, maghintay ng approval mula sa OSCA office.",
        links: [{ label: "Buksan ang Register", url: @json(route('senior.register')) }]
    },
    {
        q: "Ano ang ibig sabihin ng Pending, Interview, Rejected, at Approved?",
        keywords: ["pending", "interview", "rejected", "approved", "status", "kahulugan ng status"],
        a: "Pending — natanggap na ang application, hinihintay pa ma-review. Interview — kailangan munang dumaan sa panayam sa OSCA office. Rejected — hindi na-approve (tingnan ang dahilan sa Status History). Approved — aktibo na ang account, pwede nang mag-claim ng services.",
        links: [{ label: "Tingnan ang Status History", url: @json(route('senior.status_history')) }]
    },
    {
        q: "Bakit na-reject ang application ko?",
        keywords: ["bakit reject", "na-reject", "dahilan ng pag-reject", "rejected"],
        a: "Tingnan ang Status History — doon nakalagay ang eksaktong dahilan. Puwede kang mag-follow up sa OSCA office o mag-reapply.",
        links: [{ label: "Buksan ang Status History", url: @json(route('senior.status_history')) }]
    },
    {
        q: "Paano ako mag-claim ng serbisyo?",
        keywords: ["claim", "serbisyo", "services", "paano kumuha ng tulong", "apply"],
        a: "Pumunta sa Services page, piliin ang serbisyo, tingnan muna ang detalye (View), tapos i-Apply. Ma-track mo ang status sa parehong page.",
        links: [{ label: "Buksan ang Services", url: @json(route('senior.services')) }, { label: "Tingnan ang Applications", url: @json(route('senior.my_applications')) }]
    },
    {
        q: "Paano mag-update ng quarterly health status?",
        keywords: ["quarterly", "health update", "kalusugan", "timbang", "presyon"],
        a: "May Health Update sa sidebar. Ilagay ang timbang, taas, at pangkalahatang kondisyon. Isang beses lang bawat quarter ang pwedeng i-submit.",
        links: [{ label: "Buksan ang Health Update", url: @json(route('senior.health_update')) }]
    },
    {
        q: "Nakalimutan ko ang password ko, ano gagawin ko?",
        keywords: ["nakalimutan", "password", "forgot password", "hindi makapasok"],
        a: "Bisitahin ang OSCA office dala ang valid ID para maka-request ng password reset. Wala pang self-service Forgot Password sa portal sa ngayon."
    },
    {
        q: "Ano ang OSCA ID?",
        keywords: ["osca id", "ano ang osca id"],
        a: "Ito ang opisyal na identification number na ibinibigay ng OSCA sa mga aprubadong senior citizen. Makikita mo ito sa profile mo kapag na-approve na."
    },
    {
        q: "Paano mag-edit ng impormasyon ko?",
        keywords: ["edit", "update", "palitan impormasyon", "baguhin"],
        a: "Pumunta sa My Profile para i-view o i-edit ang iyong personal information.",
        links: [{ label: "Buksan ang My Profile", url: @json(route('senior.profile')) }]
    },
    {
        q: "Saan makikita ang mga announcements?",
        keywords: ["announcement", "abiso", "balita", "pahayag", "anunsyo"],
        a: "May Announcements sa sidebar — doon makikita ang mga abiso, events, at aktibidad mula sa OSCA.",
        links: [{ label: "Buksan ang Announcements", url: @json(route('senior.announcements')) }]
    },
    {
        q: "Paano makipag-ugnayan sa OSCA office?",
        keywords: ["contact", "tawag", "makipag-ugnayan", "office", "address"],
        a: "Bisitahin ang Tanggapan ng OSCA Bansud, Poblacion Bansud, Oriental Mindoro, o tumawag sa 0921-123-4567 (Lunes–Biyernes, 8AM–5PM).",
        links: [{ label: "Mag-message sa OSCA", url: @json(route('senior.chat.index')) }]
    }
];

let sfwOpen = false;
let sfwSuggestionsOpen = true;

function sfwToggle() {
    sfwOpen = !sfwOpen;
    document.getElementById('sfwPanel').classList.toggle('show', sfwOpen);
    if (sfwOpen && document.getElementById('sfwQuick').children.length === 0) {
        sfwRenderQuickChips();
    }
}

function sfwToggleSuggestions() {
    sfwSuggestionsOpen = !sfwSuggestionsOpen;
    const quick = document.getElementById('sfwQuick');
    const btn = document.getElementById('sfwToggleSuggestions');
    quick.classList.toggle('hidden', !sfwSuggestionsOpen);
    btn.classList.toggle('collapsed', !sfwSuggestionsOpen);
}

function sfwRenderQuickChips() {
    const quickWrap = document.getElementById('sfwQuick');
    const actionsWrap = document.getElementById('sfwSupportActions');
    quickWrap.innerHTML = '';
    actionsWrap.innerHTML = '';

    SFW_ACTIONS.forEach((action) => {
        const actionBtn = document.createElement('button');
        actionBtn.type = 'button';
        actionBtn.className = 'sfw-support-action';
        actionBtn.textContent = action.label;
        actionBtn.onclick = () => {
            const match = sfwFindAnswer(action.q);
            sfwAnswer(action.q, match?.a || 'Maaaring makahanap kami ng tamang impormasyon sa inyong katanungan. Maaari rin po kayong makipag-ugnayan sa OSCA staff para sa karagdagang tulong.', match?.links || []);
        };
        actionsWrap.appendChild(actionBtn);
    });

    SFW_FAQ.forEach((item) => {
        const chip = document.createElement('button');
        chip.className = 'sfw-chip';
        chip.type = 'button';
        chip.textContent = item.q.length > 42 ? item.q.slice(0, 40) + '…' : item.q;
        chip.title = item.q;
        chip.onclick = () => sfwAnswer(item.q, item.a, item.links || []);
        quickWrap.appendChild(chip);
    });
}

function sfwAddBubble(text, who, links = []) {
    const body = document.getElementById('sfwBody');
    const bubble = document.createElement('div');
    bubble.className = 'sfw-bubble ' + who;
    const message = document.createElement('div');
    message.textContent = text;
    bubble.appendChild(message);

    if (who === 'bot' && links.length) {
        const linkWrap = document.createElement('div');
        linkWrap.className = 'sfw-bubble-links';
        links.forEach((link) => {
            const anchor = document.createElement('a');
            anchor.className = 'sfw-bubble-link';
            anchor.href = link.url;
            anchor.innerHTML = '<i class="bi bi-arrow-up-right-circle"></i>';
            anchor.appendChild(document.createTextNode(' ' + link.label));
            linkWrap.appendChild(anchor);
        });
        bubble.appendChild(linkWrap);
    }

    body.appendChild(bubble);
    body.scrollTop = body.scrollHeight;
}

function sfwAnswer(question, answer, links = []) {
    sfwAddBubble(question, 'user');
    sfwAddBubble(answer, 'bot', links);
}

function sfwFindAnswer(query) {
    const q = query.toLowerCase();
    let best = null;
    let bestScore = 0;
    SFW_FAQ.forEach(item => {
        let score = 0;
        item.keywords.forEach(kw => {
            if (q.includes(kw.toLowerCase())) score += kw.length;
        });
        if (score > bestScore) {
            bestScore = score;
            best = item;
        }
    });
    return best;
}

function sfwAsk() {
    const input = document.getElementById('sfwInput');
    const query = input.value.trim();
    if (!query) return;

    sfwAddBubble(query, 'user');
    input.value = '';

    const match = sfwFindAnswer(query);
    if (match) {
        sfwAddBubble(match.a, 'bot', match.links || []);
    } else {
        sfwAddBubble(
            "Pasensya na, wala akong sagot para diyan. Para sa iba pang katanungan, bisitahin ang Tanggapan ng OSCA Bansud, Poblacion Bansud, Oriental Mindoro, o tumawag sa 0921-123-4567.",
            'bot'
        );
    }
}
</script>
@endif
