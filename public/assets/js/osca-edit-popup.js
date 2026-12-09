/*
 * Edit forms in a pop-up. A link marked data-edit-popup opens its page's [data-popup-content] part in a centered
 * modal instead of leaving the list. Saving is sent from the pop-up: mistakes show inside it, and when it saves the
 * current page reloads with the message. Without JavaScript (or if anything fails) the link opens the page itself.
 */
(function () {
    'use strict';
    if (!window.fetch || !window.DOMParser || !window.bootstrap) return;

    let modal = null;

    function shell() {
        if (modal) return modal;
        const box = document.createElement('div');
        box.className = 'modal fade';
        box.tabIndex = -1;
        box.setAttribute('aria-hidden', 'true');
        box.innerHTML = '<div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg"><div class="modal-content">'
            + '<div class="modal-header"><h5 class="modal-title" data-popup-title></h5>'
            + '<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>'
            + '<div class="modal-body" data-popup-body></div></div></div>';
        document.body.appendChild(box);
        modal = { box, instance: bootstrap.Modal.getOrCreateInstance(box) };
        return modal;
    }

    function showErrors(body, errors) {
        body.querySelectorAll('[data-popup-errors]').forEach((node) => node.remove());
        body.querySelectorAll('.is-invalid').forEach((node) => node.classList.remove('is-invalid'));
        const list = document.createElement('div');
        list.className = 'alert alert-danger';
        list.setAttribute('data-popup-errors', '');
        list.setAttribute('role', 'alert');
        const ul = document.createElement('ul');
        ul.className = 'mb-0';
        Object.keys(errors).forEach((field) => {
            const input = body.querySelector('[name="' + field + '"]');
            if (input) input.classList.add('is-invalid');
            [].concat(errors[field]).forEach((message) => {
                const li = document.createElement('li');
                li.textContent = message;
                ul.appendChild(li);
            });
        });
        list.appendChild(ul);
        const form = body.querySelector('form');
        (form || body).prepend(list);
        body.scrollTop = 0;
    }

    function wire(body) {
        body.querySelectorAll('[data-popup-cancel]').forEach((node) => {
            node.addEventListener('click', (event) => { event.preventDefault(); modal.instance.hide(); });
        });
        const form = body.querySelector('form');
        if (!form) return;
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const button = form.querySelector('[type="submit"]');
            if (button) button.disabled = true;
            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json' },
            })
                .then((response) => {
                    if (response.status === 422) {
                        return response.json().then((data) => showErrors(body, data.errors || { form: [data.message || 'Please check the form.'] }));
                    }
                    if (!response.ok) throw new Error('failed');
                    // Saved: reload this page so the list and the message are fresh.
                    window.location.reload();
                    return null;
                })
                .catch(() => form.submit())
                .finally(() => { if (button) button.disabled = false; });
        });
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-edit-popup]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        fetch(link.href, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html' } })
            .then((response) => {
                if (!response.ok) throw new Error('failed');
                return response.text();
            })
            .then((html) => {
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const content = doc.querySelector('[data-popup-content]');
                if (!content) throw new Error('failed');
                const box = shell();
                box.box.querySelector('[data-popup-title]').textContent = content.getAttribute('data-popup-content') || link.title || 'Edit';
                const body = box.box.querySelector('[data-popup-body]');
                body.replaceChildren(document.importNode(content, true));
                wire(body);
                box.instance.show();
                box.box.addEventListener('shown.bs.modal', () => {
                    const first = body.querySelector('input:not([readonly]):not([type="hidden"]), select, textarea');
                    if (first) first.focus();
                }, { once: true });
            })
            .catch(() => { window.location.href = link.href; });
    });
})();
