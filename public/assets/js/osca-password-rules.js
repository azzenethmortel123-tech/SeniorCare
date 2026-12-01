/*
 * Live password checklist for senior accounts. Put data-password-rules on the password input
 * (and data-password-confirm="<id of the confirm input>" when there is one).
 * Each rule is ticked while typing; the field stays invalid until all are met.
 * Same rules as App\Services\SeniorPassword.
 */
(function () {
    'use strict';

    const RULES = [
        { key: 'length', text: 'Hindi bababa sa 8 characters', test: v => v.length >= 8 },
        { key: 'upper', text: 'May malaking letra (A-Z)', test: v => /[A-Z]/.test(v) },
        { key: 'number', text: 'May numero (0-9)', test: v => /[0-9]/.test(v) },
        { key: 'special', text: 'May espesyal na character (hal. ! @ # -)', test: v => /[^A-Za-z0-9]/.test(v) },
    ];

    function ensureStyles() {
        if (document.getElementById('oscaPasswordRulesStyle')) return;
        const style = document.createElement('style');
        style.id = 'oscaPasswordRulesStyle';
        style.textContent = `
            .osca-pw-rules { display: grid; gap: 2px; margin: 6px 0 0; padding: 0; list-style: none; font-size: .82rem; }
            .osca-pw-rules li { display: flex; gap: 6px; align-items: center; color: #b42318; }
            .osca-pw-rules li.is-met { color: #1f6b2a; }
            .osca-pw-rules li i { font-size: .9rem; }
            .osca-pw-rules.is-idle li { color: #64748b; }`;
        document.head.appendChild(style);
    }

    function attach(input) {
        if (input.dataset.passwordRulesReady) return;
        input.dataset.passwordRulesReady = '1';
        ensureStyles();

        const list = document.createElement('ul');
        list.className = 'osca-pw-rules is-idle';
        list.setAttribute('aria-live', 'polite');
        list.id = (input.id || 'password') + 'Rules';
        RULES.forEach(rule => {
            const item = document.createElement('li');
            item.dataset.rule = rule.key;
            item.innerHTML = '<i class="bi bi-x-circle" aria-hidden="true"></i><span></span>';
            item.querySelector('span').textContent = rule.text;
            list.appendChild(item);
        });
        const anchor = input.closest('.password-input-wrap, .input-group') || input;
        anchor.insertAdjacentElement('afterend', list);
        input.setAttribute('aria-describedby', list.id);
        input.minLength = 8;

        function update() {
            const value = input.value;
            list.classList.toggle('is-idle', value === '');
            let all = true;
            RULES.forEach(rule => {
                const met = rule.test(value);
                all = all && met;
                const item = list.querySelector('[data-rule="' + rule.key + '"]');
                item.classList.toggle('is-met', met);
                item.querySelector('i').className = 'bi ' + (met ? 'bi-check-circle-fill' : 'bi-x-circle');
            });
            input.setCustomValidity(all || value === '' ? '' : 'Kulang pa ang password: tingnan ang listahan sa ilalim.');
            input.classList.toggle('is-invalid', value !== '' && !all);
            input.classList.toggle('is-valid', all);
        }

        input.addEventListener('input', update);
        update();
    }

    window.OscaPasswordRules = { attach, check: value => RULES.every(rule => rule.test(value)) };
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('input[data-password-rules]').forEach(attach);
    });
})();
