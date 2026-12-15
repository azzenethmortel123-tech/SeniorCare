{{-- OSCA Assistant floating helper on senior pages (moved from partials/senior_sidebar). --}}
<style>

    .senior-assistant-widget {
        position: fixed;
        right: 22px;
        bottom: 22px;
        z-index: 2000;
        font-family: 'Atkinson Hyperlegible', Arial, sans-serif;
    }

    .senior-assistant-toggle {
        width: 62px;
        height: 62px;
        border: none;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--os-forest-2, #225026) 0%, var(--os-forest, #18371b) 100%);
        color: #fff;
        font-size: 1.55rem;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 16px 28px rgba(34, 80, 38, 0.25);
        position: relative;
        cursor: grab;
        touch-action: none;
    }

    /* Dragged: the widget is placed with left/top, and the panel opens toward the free side. */
    .senior-assistant-widget.is-dragging .senior-assistant-toggle { cursor: grabbing; transform: scale(1.06); }
    .senior-assistant-widget.panel-left .senior-assistant-panel { right: auto; left: 0; }
    .senior-assistant-widget.panel-down .senior-assistant-panel { bottom: auto; top: 78px; }

    .senior-assistant-badge {
        position: absolute;
        top: -4px;
        right: -2px;
        min-width: 20px;
        height: 20px;
        border-radius: 50%;
        background: var(--os-amber, #f4d03f);
        color: #1b2d1b;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: .78rem;
        font-weight: 800;
        border: 2px solid #fff;
    }

    .senior-assistant-panel {
        position: absolute;
        right: 0;
        bottom: 78px;
        width: 300px;
        height: min(560px, calc(100vh - 110px));
        max-height: calc(100vh - 110px);
        background: #fff;
        border: 1px solid var(--os-beige, #dfe7e3);
        border-radius: 12px;
        box-shadow: 0 22px 42px rgba(15, 23, 42, 0.18);
        overflow: hidden;
        display: none;
        flex-direction: column;
    }

    .senior-assistant-panel.open {
        display: flex;
    }

    .senior-assistant-header {
        background: linear-gradient(135deg, var(--os-forest-2, #225026) 0%, var(--os-forest, #17381a) 100%);
        color: #fff;
        padding: 10px 12px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .assistant-name {
        font-size: 0.9rem;
        font-weight: 800;
        line-height: 1.1;
    }

    .senior-assistant-header small {
        display: block;
        color: rgba(255,255,255,0.7);
        margin-top: 2px;
    }

    .assistant-close {
        background: transparent;
        border: none;
        color: #fff;
        font-size: 1.1rem;
        cursor: pointer;
    }

    .senior-assistant-body {
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        padding: 10px 10px 0;
        background: var(--os-ivory-2, #f7faf7);
        overscroll-behavior: contain;
    }

    .assistant-message {
        margin-bottom: 8px;
    }

    .assistant-bubble {
        background: var(--os-forest-soft, #edf4ee);
        color: var(--os-forest, #17381a);
        border: 1px solid var(--os-beige, #dfe7e3);
        border-radius: 12px 12px 12px 4px;
        padding: 8px 10px;
        font-size: 0.8rem;
        line-height: 1.5;
    }

    .assistant-bubble.user {
        background: var(--os-forest-2, #225026);
        color: #fff;
        border-color: var(--os-forest-2, #225026);
        border-radius: 12px 12px 4px 12px;
        margin-left: 12%;
    }

    .assistant-links {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 8px;
    }

    .assistant-link {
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

    .assistant-link:hover { background: #e4f0e5; color: var(--os-forest-hover, #143018); }

    .assistant-choice-list {
        display: flex;
        flex-wrap: wrap;
        gap: 5px;
        margin-bottom: 8px;
    }

    .assistant-choice {
        background: #fff;
        border: 1px solid var(--os-beige, #dfe7e3);
        color: var(--os-text, #1f2937);
        padding: 5px 8px;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
        cursor: pointer;
    }

    .assistant-choice:hover {
        border-color: var(--os-forest-2, #225026);
        color: var(--os-forest-2, #225026);
        background: #eef8f0;
    }

    /* The question box and a small round send button on one line. */
    .senior-assistant-form {
        flex: 0 0 auto;
        display: flex;
        gap: 6px;
        align-items: flex-end;
        padding: 8px 10px 10px;
        background: #fff;
    }

    .senior-assistant-form textarea {
        flex: 1 1 auto;
        width: 100%;
        min-height: 36px;
        max-height: 96px;
        border: 1px solid #d5dfe6;
        border-radius: 18px;
        padding: 7px 12px;
        resize: none;
        font-size: 0.85rem;
        line-height: 1.35;
    }

    .senior-assistant-form textarea:focus {
        outline: none;
        border-color: var(--os-forest-2, #225026);
        box-shadow: 0 0 0 3px rgba(34, 80, 38, 0.12);
    }

    .assistant-send-btn {
        display: inline-flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        padding: 0;
        background: var(--os-forest-2, #225026);
        color: #fff;
        border: none;
        border-radius: 50%;
        font-size: .95rem;
        cursor: pointer;
    }

    .assistant-send-btn:hover {
        background: var(--os-forest, #17381a);
        color: #fff;
    }

    @media (max-width: 767px) {
        .senior-assistant-widget {
            right: 12px;
            bottom: calc(var(--sc-bottom, 78px) + 12px);
        }

        .senior-assistant-panel {
            width: min(292px, calc(100vw - 28px));
        }
    }
</style>
@unless(session('senior_limited_access'))
<link rel="stylesheet" href="{{ asset('assets/css/osca-guide.css') }}?v=20261216a">
<script src="{{ asset('assets/js/osca-guide.js') }}?v=1"></script>
<div class="senior-assistant-widget" id="seniorAssistantWidget">
    <button type="button" class="senior-assistant-toggle" id="seniorAssistantToggle" aria-label="{{ __('Open OSCA assistant (drag to move)') }}" title="OSCA Assistant">
        <i class="bi bi-robot"></i>
        <span class="senior-assistant-badge">1</span>
    </button>

    <div class="senior-assistant-panel" id="seniorAssistantPanel" aria-live="polite">
        <div class="senior-assistant-header">
            <div>
                <div class="assistant-name">OSCA Assistant</div>
                <small>{{ __('Quick help') }}</small>
            </div>
            <button type="button" class="assistant-close" id="seniorAssistantClose" aria-label="{{ __('Close assistant') }}">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="senior-assistant-body" id="assistantMessages">
            <div class="assistant-message">
                <div class="assistant-bubble">{{ __('Hello! Pick a topic below. I can show the requirements of a service or the status of your own request.') }}</div>
            </div>

            <div class="assistant-choice-list">
                <button type="button" class="assistant-choice" data-action="guide-status">{{ __('My request status') }}</button>
                <button type="button" class="assistant-choice" data-action="guide-requirements">{{ __('Service requirements') }}</button>
                <button type="button" class="assistant-choice" data-action="events">{{ __('Announcements / Events') }}</button>
                <button type="button" class="assistant-choice" data-action="priority">{{ __('Check my priority') }}</button>
                <button type="button" class="assistant-choice" data-action="help">{{ __('Need general help') }}</button>
            </div>
        </div>

        <form id="assistantQuestionForm" class="senior-assistant-form">
            <textarea id="assistantBodyInput" rows="1" placeholder="{{ __('Type your question to get an answer...') }}"></textarea>
            <button type="submit" class="assistant-send-btn" aria-label="{{ __('Get an Answer') }}" title="{{ __('Get an Answer') }}">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
</div>

<script>
    (function () {
        const toggle = document.getElementById('seniorAssistantToggle');
        const panel = document.getElementById('seniorAssistantPanel');
        const closeBtn = document.getElementById('seniorAssistantClose');
        const messages = document.getElementById('assistantMessages');
        const questionForm = document.getElementById('assistantQuestionForm');
        const bodyInput = document.getElementById('assistantBodyInput');

        if (!toggle || !panel) return;

        const assistantLinks = {
            status: [
                { label: {{ \Illuminate\Support\Js::from(__('My Applications')) }}, url: @json(route('senior.my_applications')) },
                { label: {{ \Illuminate\Support\Js::from(__('Status History')) }}, url: @json(route('senior.status_history')) }
            ],
            requirements: [{ label: {{ \Illuminate\Support\Js::from(__('Open Services')) }}, url: @json(route('senior.services')) }],
            documents: [{ label: {{ \Illuminate\Support\Js::from(__('Open Services')) }}, url: @json(route('senior.services')) }],
            services: [{ label: {{ \Illuminate\Support\Js::from(__('Open Services')) }}, url: @json(route('senior.services')) }],
            events: [{ label: {{ \Illuminate\Support\Js::from(__('Open Announcements')) }}, url: @json(route('senior.announcements')) }],
            health: [{ label: {{ \Illuminate\Support\Js::from(__('Open Health Update')) }}, url: @json(route('senior.health_update')) }],
            profile: [{ label: {{ \Illuminate\Support\Js::from(__('Open My Profile')) }}, url: @json(route('senior.profile')) }],
            messages: [{ label: {{ \Illuminate\Support\Js::from(__('Message OSCA')) }}, url: @json(route('senior.chat.index')) }]
            ,priority: [
                { label: {{ \Illuminate\Support\Js::from(__('Open Services')) }}, url: @json(route('senior.services')) },
                { label: {{ \Illuminate\Support\Js::from(__('Open Profile')) }}, url: @json(route('senior.profile')) }
            ]
        };

        const presetAnswers = {
            status: {{ \Illuminate\Support\Js::from(__('You can see your application status in My Applications or Status History. Pending is waiting for review, Interview needs an interview, Rejected shows the reason in the history, and Approved means your account is active.')) }},
            requirements: {{ \Illuminate\Support\Js::from(__('Requirements differ per service. Open the Services page, choose the service and check its Requirements before you apply.')) }},
            documents: {{ \Illuminate\Support\Js::from(__('You usually need a valid ID and the other documents listed in the Requirements of the chosen service. Bring the original and a photocopy if asked.')) }},
            services: {{ \Illuminate\Support\Js::from(__('The Services page lists the available services. Press View to see the description, office and complete requirements before you apply.')) }},
            events: {{ \Illuminate\Support\Js::from(__('Open the Announcements page to see notices, events, schedules, places and target participants from OSCA.')) }},
            health: {{ \Illuminate\Support\Js::from(__('Go to Health Update in the menu. Enter your weight, height, condition and illness update. You can submit once each quarter.')) }},
            profile: {{ \Illuminate\Support\Js::from(__('Go to My Profile to view or edit your personal information.')) }},
            messages: {{ \Illuminate\Support\Js::from(__('You can message OSCA for a follow-up or more help.')) }},
            priority: {{ \Illuminate\Support\Js::from(__('I can check your priority level based on your profile, health records, assistance needs and applications.')) }},
            help: {{ \Illuminate\Support\Js::from(__('I can answer questions about registration, application status, services, requirements, documents, health updates, the OSCA ID and announcements.')) }}
        };

        const faqAnswers = [
            { keywords: ['status', 'pending', 'approved', 'reject', 'interview', 'application'], answer: presetAnswers.status, links: assistantLinks.status },
            { keywords: ['service', 'services', 'serbisyo', 'benefit'], answer: presetAnswers.services, links: assistantLinks.services },
            { keywords: ['requirement', 'requirements', 'kailangan'], answer: presetAnswers.requirements, links: assistantLinks.requirements },
            { keywords: ['document', 'dokumento', 'valid id'], answer: presetAnswers.documents, links: assistantLinks.documents },
            { keywords: ['event', 'announcement', 'abiso', 'schedule'], answer: presetAnswers.events, links: assistantLinks.events },
            { keywords: ['health', 'kalusugan', 'quarterly', 'timbang'], answer: presetAnswers.health, links: assistantLinks.health },
            { keywords: ['profile', 'personal information', 'impormasyon'], answer: presetAnswers.profile, links: assistantLinks.profile },
            { keywords: ['message', 'messaging', 'staff', 'contact'], answer: presetAnswers.messages, links: assistantLinks.messages },
            { keywords: ['osca id'], answer: {{ \Illuminate\Support\Js::from(__('The OSCA ID is given after your registration is approved. You will see it in your profile once it is available.')) }}, links: assistantLinks.profile },
            { keywords: ['password', 'nakalimutan', 'login'], answer: {{ \Illuminate\Support\Js::from(__('To change your password, open Account Settings. If you forgot it, sign out and press "Forgot password?" on the Senior Login; a code is sent to your mobile number or email.')) }}, links: [] }
        ];

        function answerQuestion(question) {
            const normalized = question.toLowerCase();
            const match = faqAnswers.find(item => item.keywords.some(keyword => normalized.includes(keyword)));
            return match || {
                answer: {{ \Illuminate\Support\Js::from(__('I do not have a ready-made answer for this question yet. Try the words status, requirements, services, health, documents, OSCA ID or announcements.')) }},
                links: []
            };
        }

        function addAssistantMessage(text, type, links = []) {
            const wrapper = document.createElement('div');
            wrapper.className = 'assistant-message';
            const bubble = document.createElement('div');
            bubble.className = 'assistant-bubble' + (type === 'user' ? ' user' : '');
            const message = document.createElement('div');
            message.textContent = text;
            bubble.appendChild(message);

            if (type !== 'user' && links.length) {
                const linkWrap = document.createElement('div');
                linkWrap.className = 'assistant-links';
                links.forEach(function (link) {
                    const anchor = document.createElement('a');
                    anchor.className = 'assistant-link';
                    anchor.href = link.url;
                    anchor.innerHTML = '<i class="bi bi-arrow-up-right-circle"></i>';
                    anchor.appendChild(document.createTextNode(' ' + link.label));
                    linkWrap.appendChild(anchor);
                });
                bubble.appendChild(linkWrap);
            }

            wrapper.appendChild(bubble);
            messages.appendChild(wrapper);
            messages.scrollTop = messages.scrollHeight;
        };

        // Guided answers from the system's own data (services, requirements, my requests).
        const guide = window.OscaGuide ? window.OscaGuide({
            log: messages,
            bubble: function (who) {
                const el = document.createElement('div');
                el.className = 'assistant-message';
                const body = document.createElement('div');
                body.className = 'assistant-bubble' + (who === 'user' ? ' user' : '');
                el.appendChild(body);
                return { el: el, body: body };
            },
            urls: {
                services: @json(route('assistant.services', [], false)),
                service: @json(route('assistant.service', ['slug' => '__ID__'], false)),
                requests: @json(route('assistant.requests', [], false)),
                request: @json(route('assistant.request', ['id' => 0], false)).replace(/0$/, '__ID__'),
                login: @json(route('senior.login.form', [], false)),
                myApplications: @json(route('senior.my_applications', [], false)),
                servicesPage: @json(route('senior.services', [], false)),
            },
        }) : null;
        function showGuideMenu() {
            guide.say({{ \Illuminate\Support\Js::from(__('What else can I help you with?')) }});
            guide.choices([
                { label: {{ \Illuminate\Support\Js::from(__('My request status')) }}, run: guide.status },
                { label: {{ \Illuminate\Support\Js::from(__('Service requirements')) }}, run: guide.requirements },
                { label: {{ \Illuminate\Support\Js::from(__('Announcements / Events')) }}, run: function () { addAssistantMessage(presetAnswers.events, 'bot', assistantLinks.events); } },
                { label: {{ \Illuminate\Support\Js::from(__('Check my priority')) }}, run: function () { requestDecisionSupport('Check my priority and recommended assistance'); } },
            ]);
        }
        if (guide) guide.setMenu(showGuideMenu);

        function usesDecisionSupport(question) {
            return /priority|prioritize|beneficiary|recommend|rekomend|kwalipikado|eligible|medical assistance|gamot|tulong/.test(question.toLowerCase());
        }

        async function requestDecisionSupport(question) {
            try {
                const response = await fetch(@json(route('senior.assistant.decision_support')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': @json(csrf_token())
                    },
                    body: JSON.stringify({ body: question })
                });
                const payload = await response.json();
                if (!response.ok) throw new Error(payload.message || 'Request failed');
                addAssistantMessage(payload.answer, 'bot', payload.links || []);
            } catch (error) {
                addAssistantMessage({{ \Illuminate\Support\Js::from(__('I cannot get the priority information right now. You can message the OSCA staff for help.')) }}, 'bot', assistantLinks.messages);
            }
        }

        // Drag the round button anywhere on the screen; a short tap still opens the panel.
        const widget = document.getElementById('seniorAssistantWidget');
        const storageKey = 'oscaAssistantPosition';
        let drag = null;
        let justDragged = false;

        function placeWidget(left, top) {
            const size = toggle.offsetWidth || 62;
            const x = Math.min(Math.max(8, left), window.innerWidth - size - 8);
            const y = Math.min(Math.max(8, top), window.innerHeight - size - 8);
            widget.style.left = x + 'px';
            widget.style.top = y + 'px';
            widget.style.right = 'auto';
            widget.style.bottom = 'auto';
            widget.classList.toggle('panel-left', x + size / 2 < window.innerWidth / 2);
            widget.classList.toggle('panel-down', y + size / 2 < window.innerHeight / 2);
            return { x, y };
        }

        try {
            const saved = JSON.parse(localStorage.getItem(storageKey) || 'null');
            if (saved) placeWidget(saved.x * window.innerWidth, saved.y * window.innerHeight);
        } catch (error) {}

        toggle.addEventListener('pointerdown', function (event) {
            const rect = widget.getBoundingClientRect();
            drag = { startX: event.clientX, startY: event.clientY, offsetX: event.clientX - rect.left, offsetY: event.clientY - rect.top, moved: false };
            toggle.setPointerCapture(event.pointerId);
        });

        toggle.addEventListener('pointermove', function (event) {
            if (!drag) return;
            if (!drag.moved && Math.hypot(event.clientX - drag.startX, event.clientY - drag.startY) < 6) return;
            drag.moved = true;
            widget.classList.add('is-dragging');
            placeWidget(event.clientX - drag.offsetX, event.clientY - drag.offsetY);
        });

        function endDrag() {
            if (!drag) return;
            if (drag.moved) {
                justDragged = true;
                const rect = widget.getBoundingClientRect();
                try {
                    localStorage.setItem(storageKey, JSON.stringify({ x: rect.left / window.innerWidth, y: rect.top / window.innerHeight }));
                } catch (error) {}
            }
            widget.classList.remove('is-dragging');
            drag = null;
        }

        toggle.addEventListener('pointerup', endDrag);
        toggle.addEventListener('pointercancel', endDrag);

        window.addEventListener('resize', function () {
            if (widget.style.left) placeWidget(parseFloat(widget.style.left), parseFloat(widget.style.top));
        });

        toggle.addEventListener('click', function () {
            if (justDragged) {
                justDragged = false;
                return;
            }
            panel.classList.toggle('open');
        });

        closeBtn?.addEventListener('click', function () {
            panel.classList.remove('open');
        });

        document.querySelectorAll('.assistant-choice').forEach(function (button) {
            button.addEventListener('click', function () {
                const action = button.dataset.action;
                addAssistantMessage(button.textContent.trim(), 'user');
                if (guide && action === 'guide-status') {
                    guide.status();
                } else if (guide && action === 'guide-requirements') {
                    guide.requirements();
                } else if (action === 'priority') {
                    requestDecisionSupport('Check my priority and recommended assistance');
                } else {
                    addAssistantMessage(presetAnswers[action] || presetAnswers.help, 'bot', assistantLinks[action] || []);
                }
            });
        });

        // Enter sends; Shift+Enter starts a new line. The box grows with the question.
        bodyInput?.addEventListener('keydown', event => {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                questionForm.requestSubmit();
            }
        });
        bodyInput?.addEventListener('input', () => {
            bodyInput.style.height = 'auto';
            bodyInput.style.height = Math.min(bodyInput.scrollHeight + 2, 96) + 'px';
        });

        questionForm?.addEventListener('submit', function (event) {
            event.preventDefault();
            const question = bodyInput.value.trim();
            if (!question) return;
            bodyInput.style.height = '';
            addAssistantMessage(question, 'user');
            bodyInput.value = '';
            if (/(priority|prioritize|rekomend|recommend)/.test(question.toLowerCase())) {
                requestDecisionSupport(question);
                return;
            }
            askServer(question);
        });

        // Typed questions: the same SeniorCare Assistant answers as on the public pages (AssistantKnowledge).
        async function askServer(question) {
            try {
                const response = await fetch(@json(route('assistant.ask', [], false)), {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': @json(csrf_token()) },
                    body: JSON.stringify({ question: question }),
                });
                const result = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error('ask failed');
                if (guide && (result.guide === 'status' || result.guide === 'requirements')) { guide[result.guide](); return; }
                const links = (result.links || []).slice();
                if (result.link && !links.some(l => l.url === result.link.url)) links.push(result.link);
                addAssistantMessage(result.answer, 'bot', links);
            } catch (error) {
                // Offline or the server is busy: the quick local answers still help.
                const answer = answerQuestion(question);
                addAssistantMessage(answer.answer, 'bot', answer.links || []);
            }
        }
    })();
</script>
@endunless
