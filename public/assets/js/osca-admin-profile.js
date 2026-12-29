/*
 * Admin profile box: tap the avatar (or name) at the upper right of an admin page and a small box opens
 * under it with the admin's photo, name, position, contact number, email and address. The System Admin
 * enters the details when the account is made or edited; each admin uploads or removes their own photo.
 * The photo also becomes the avatar at the upper right. Added to admin pages by the InjectPageLoader middleware;
 * the details come in data-profile (JSON).
 */
(function () {
    'use strict';

    const script = document.currentScript;
    let profile = null;
    try { profile = JSON.parse(script && script.dataset.profile || 'null'); } catch (e) { profile = null; }
    // The sidebar bell stays hidden (osca-theme.css) until we know whether it moves to the header.
    const keepSideBells = () => document.querySelectorAll('[data-osca-bell]').forEach((b) => b.classList.add('osca-bell-keep'));
    if (!profile) {
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', keepSideBells); else keepSideBells();
        return;
    }

    const HEADER = 'header, .sa-topbar, .fed-topbar, .mswdo-topbar, .lgu-topbar, .treasurer-topbar, .top-header, .page-header, .dashboard-header';
    const AVATAR_ICON = 'i.bi-person-fill, i.bi-person-circle, i.bi-person-badge, i.bi-person, img.osca-avatar';
    const esc = (text) => String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const initials = (profile.name || '?').split(/\s+/).filter(Boolean).slice(0, 2).map((w) => w[0].toUpperCase()).join('');

    function style() {
        const css = document.createElement('style');
        css.textContent = `
            .osca-bell-placed { margin-right: 4px; }
            /* Straight inside the header: the bell takes the free space, so it stays beside the avatar. */
            .osca-bell-beside { margin-left: auto !important; margin-right: 12px; }
            .osca-profile-trigger { cursor: pointer; border-radius: 12px; outline: none; }
            .osca-profile-trigger:focus-visible { box-shadow: 0 0 0 3px rgba(212, 154, 58, .55); }
            .osca-profile-chip { display: inline-grid; width: 42px; height: 42px; place-items: center; border: 0; border-radius: 50%; background: var(--os-forest, #225026); color: #fff; font-weight: 800; cursor: pointer; box-shadow: 0 0 0 2px var(--os-amber, #f4d03f); }
            .osca-profile-box { position: fixed; z-index: 2100; width: 290px; max-width: calc(100vw - 24px); padding: 14px; border: 1px solid var(--os-beige, #d6e4d8); border-radius: 12px;
                background: #fff; color: var(--os-text, #17381a); box-shadow: 0 14px 34px rgba(18, 48, 21, .2); font-family: inherit; text-align: left; }
            .osca-profile-box[hidden] { display: none; }
            .osca-profile-head { display: flex; gap: 10px; align-items: center; padding-bottom: 10px; margin-bottom: 8px; border-bottom: 1px solid var(--os-beige, #e6eee7); }
            .osca-profile-head span { display: grid; flex: 0 0 44px; width: 44px; height: 44px; place-items: center; border-radius: 50%; background: var(--os-forest, #225026); color: #fff; font-weight: 800; box-shadow: 0 0 0 2px var(--os-amber, #f4d03f); }
            .osca-profile-head strong { display: block; font-size: .98rem; line-height: 1.2; }
            .osca-profile-head small { display: block; color: var(--os-text-2, #5c6f60); font-size: .8rem; }
            .osca-profile-row { display: flex; gap: 9px; align-items: flex-start; padding: 5px 0; font-size: .86rem; line-height: 1.35; word-break: break-word; }
            .osca-profile-row i { color: var(--os-forest-2, #2d6a33); margin-top: 1px; }
            .osca-profile-row.is-empty { color: var(--os-text-2, #8a968c); font-style: italic; }
            .osca-profile-head span img, .osca-profile-chip img, .osca-profile-photo { width: 100%; height: 100%; border-radius: 50%; object-fit: cover; }
            .osca-profile-has-photo { overflow: hidden; padding: 0 !important; }
            .osca-profile-photo-actions { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
            .osca-profile-photo-actions button { display: inline-flex; gap: 5px; align-items: center; padding: 5px 10px; border: 1px solid var(--os-forest, #225026); border-radius: 7px; background: #fff; color: var(--os-forest, #225026); font-size: .78rem; font-weight: 700; cursor: pointer; }
            .osca-profile-photo-actions button.solid { background: var(--os-forest, #225026); color: #fff; }
            .osca-profile-photo-actions button:disabled { opacity: .6; cursor: wait; }
            .osca-profile-pin { display: inline-flex; gap: 5px; align-items: center; padding: 5px 10px; border: 1px solid var(--os-forest, #225026); border-radius: 7px; background: #fff; color: var(--os-forest, #225026); font-size: .78rem; font-weight: 700; text-decoration: none; }
            .osca-profile-msg { margin-top: 6px; font-size: .76rem; }
            .osca-profile-msg.is-error { color: var(--os-danger, #b91c1c); }
            .osca-profile-row .osca-profile-link { margin-left: auto; padding: 0 4px; border: 0; background: none; color: var(--os-forest, #225026); font-size: .78rem; font-weight: 700; text-decoration: underline; cursor: pointer; }
            .osca-profile-bday { display: flex; gap: 6px; margin: 2px 0 4px 25px; }
            .osca-profile-bday[hidden] { display: none; }
            .osca-profile-bday input { flex: 1; min-width: 0; padding: 4px 6px; border: 1px solid var(--os-beige, #d6e4d8); border-radius: 6px; font: inherit; font-size: .82rem; }
            .osca-profile-bday button { padding: 4px 10px; border: 0; border-radius: 6px; background: var(--os-forest, #225026); color: #fff; font-size: .78rem; font-weight: 700; cursor: pointer; }
            .osca-profile-senior { margin-top: 8px; padding: 10px; border: 1px solid #e7d48f; border-left: 4px solid var(--os-amber, #c9a227); border-radius: 8px; background: #fdf8e6; font-size: .8rem; line-height: 1.4; }
            .osca-profile-senior strong { display: block; margin-bottom: 3px; color: #5c4500; font-size: .86rem; }
            .osca-profile-senior code { display: block; margin: 6px 0 4px; padding: 4px 6px; border-radius: 5px; background: #fff; color: var(--os-forest, #225026); font-size: .74rem; word-break: break-all; }
            .osca-profile-senior button { padding: 4px 10px; border: 1px solid var(--os-forest, #225026); border-radius: 6px; background: #fff; color: var(--os-forest, #225026); font-size: .76rem; font-weight: 700; cursor: pointer; }
            .osca-profile-note { margin-top: 8px; padding-top: 8px; border-top: 1px solid var(--os-beige, #e6eee7); color: var(--os-text-2, #6b7a6e); font-size: .74rem; }
        `;
        document.head.appendChild(css);
    }

    function boxHtml() {
        const row = (icon, value, empty) => `<div class="osca-profile-row ${value ? '' : 'is-empty'}"><i class="bi ${icon}"></i><span>${value ? esc(value) : empty}</span></div>`;
        const face = profile.photo ? `<img src="${esc(profile.photo)}" alt="">` : esc(initials);
        return `<div class="osca-profile-head"><span data-profile-face>${face}</span><div><strong>${esc(profile.name)}</strong><small>${esc(profile.position || '')}</small></div></div>`
            + row('bi-telephone', profile.contact, 'No contact number yet')
            + row('bi-envelope', profile.email, 'No email yet')
            + row('bi-geo-alt', profile.address, 'No address yet')
            + row('bi-person', profile.username ? '@' + profile.username : '', '')
            + (profile.birthday_url ? `<div class="osca-profile-row ${profile.birthday_text ? '' : 'is-empty'}" data-bday-row><i class="bi bi-cake2"></i><span data-bday-text>${profile.birthday_text ? esc(profile.birthday_text) : 'No birthday yet'}</span><button type="button" class="osca-profile-link" data-bday-edit>${profile.birthday_text ? 'Edit' : 'Add'}</button></div>
                <form class="osca-profile-bday" data-bday-form hidden><input type="date" name="birthdate" value="${esc(profile.birthdate || '')}" aria-label="Your birthday" required><button type="submit">Save</button></form>
                <div data-senior-slot>${seniorHtml(profile.senior)}</div>` : '')
            + (profile.upload ? `<div class="osca-profile-photo-actions">
                    <button type="button" class="solid" data-photo-pick><i class="bi bi-camera"></i> ${profile.photo ? 'Change photo' : 'Upload photo'}</button>
                    <button type="button" data-photo-remove ${profile.photo ? '' : 'hidden'}><i class="bi bi-trash"></i> Remove</button>
                    <input type="file" accept="image/jpeg,image/png,image/webp" data-photo-input hidden>
                </div><div class="osca-profile-msg" data-photo-msg role="status" aria-live="polite"></div>` : '')
            + (profile.pin || profile.switch ? `<div class="osca-profile-photo-actions">`
                + (profile.pin ? `<a href="${esc(profile.pin)}" class="osca-profile-pin"><i class="bi bi-key"></i> Change PIN</a>` : '')
                + (profile.switch ? `<a href="${esc(profile.switch.url)}" class="osca-profile-pin"><i class="bi bi-arrow-left-right"></i> ${esc(profile.switch.label)}</a>` : '')
                + `</div>` : '')
            + `<div class="osca-profile-note"><i class="bi bi-info-circle me-1"></i>Your details are kept by the System Admin. Your photo and birthday are yours to change.</div>`;
    }

    /** From 60: where the admin stands as a senior citizen. The senior portal has its own sign-in. */
    function seniorHtml(senior) {
        if (!senior) return '';
        const osca = senior.osca_id ? ` (OSCA ID ${esc(senior.osca_id)})` : '';
        const text = {
            account: `Your senior record${osca} has an online account. Sign in to the Senior Portal on your phone or in another browser: it has its own sign-in, apart from this work account.`,
            no_account: `We found your senior record${osca}, but it has no online account yet. Open it on your phone or in another browser with your OSCA ID and birthday:`,
            pending: `Your senior registration${osca} is still being checked (${esc(senior.status || 'Pending')}). You can follow it in the Senior Portal:`,
            none: 'No senior record has your name and birthday yet. Register as a senior on your phone or in another browser, or ask the Encoder to register you:',
        }[senior.state] || '';
        return `<div class="osca-profile-senior"><strong><i class="bi bi-person-heart me-1"></i>You are a senior citizen too</strong>${text}`
            + `<code>${esc(senior.link)}</code><button type="button" data-copy-link="${esc(senior.link)}"><i class="bi bi-clipboard"></i> Copy link</button></div>`;
    }

    /** The avatar at the upper right of the page, and the name next to it. Makes one when there is none. */
    function findTrigger() {
        const headers = Array.from(document.querySelectorAll(HEADER)).filter((el) => {
            const box = el.getBoundingClientRect();
            return box.width > 200 && box.top < 160 && !el.closest('aside, nav, .modal, .sidebar, [class*="sidebar"]');
        });
        for (const header of headers) {
            const icons = Array.from(header.querySelectorAll(AVATAR_ICON)).filter((icon) => !icon.closest('button[class*="bell"], .osca-bell-btn, [id*="Bell"]'));
            const icon = icons[icons.length - 1];
            if (icon) {
                const avatar = icon.tagName === 'IMG' ? icon : (icon.parentElement.children.length === 1 ? icon.parentElement : icon);
                avatar.dataset.profileAvatar = '1';
                const name = avatar.previousElementSibling && /online|admin|president|encoder|staff|treasurer/i.test(avatar.previousElementSibling.textContent || '')
                    ? avatar.previousElementSibling : null;
                return { header, targets: [avatar, name].filter(Boolean), anchor: avatar };
            }
        }
        // No avatar in the header: add a small one at its right end.
        const header = headers[0];
        if (!header) return null;
        const chip = document.createElement('button');
        chip.type = 'button';
        chip.className = 'osca-profile-chip';
        chip.textContent = initials;
        chip.dataset.profileAvatar = '1';
        // The header has its own bell: keep the two side by side at the right end.
        const ownBell = header.querySelector('[data-osca-bell]');
        if (ownBell) {
            if (ownBell.parentElement !== header) Object.assign(ownBell.parentElement.style, { display: 'flex', alignItems: 'center', gap: '10px', marginLeft: 'auto' });
            ownBell.insertAdjacentElement('afterend', chip);
            return { header, targets: [chip], anchor: chip };
        }
        const slot = header.querySelector('[data-profile-slot]');
        const holder = Array.from(header.children).filter((el) => getComputedStyle(el).display !== 'none').pop();
        (slot || (holder && holder !== header.firstElementChild && /flex/.test(getComputedStyle(holder).display) ? holder : header)).appendChild(chip);
        return { header, targets: [chip], anchor: chip };
    }

    /** Puts the photo (or the old icon / initials) in the avatar at the upper right and in the box. */
    function showPhoto(url, found, box) {
        const avatar = found.anchor;
        if (!avatar.dataset.profileOriginal) avatar.dataset.profileOriginal = avatar.innerHTML;
        if (url) {
            avatar.innerHTML = `<img class="osca-profile-photo" src="${esc(url)}" alt="${esc(profile.name)}">`;
            avatar.classList.add('osca-profile-has-photo');
        } else {
            avatar.innerHTML = avatar.dataset.profileOriginal;
            avatar.classList.remove('osca-profile-has-photo');
        }
        box.querySelector('[data-profile-face]').innerHTML = url ? `<img src="${esc(url)}" alt="">` : esc(initials);
        const pick = box.querySelector('[data-photo-pick]');
        if (pick) pick.innerHTML = `<i class="bi bi-camera"></i> ${url ? 'Change photo' : 'Upload photo'}`;
        const remove = box.querySelector('[data-photo-remove]');
        if (remove) remove.hidden = !url;
    }

    function send(url, file) {
        const data = new FormData();
        data.append('_token', profile.token);
        if (file) data.append('photo', file);
        return fetch(url, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(async (response) => {
                const body = await response.json().catch(() => ({}));
                if (!response.ok) throw new Error((body.errors && Object.values(body.errors)[0][0]) || body.message || 'The photo could not be saved.');
                return body;
            });
    }

    /** A bell added to a page that had none: next to the avatar (before the name), like on the other pages. */
    function placeBell(found) {
        const holder = document.querySelector('[data-bell-float]');
        if (!holder) {
            // Every role keeps its bell at the upper right, next to the avatar. Pages whose bell sits
            // in the sidebar (encoder, barangay) get it moved there when the header has none of its own.
            const sideBell = document.querySelector('aside [data-osca-bell], [class*="sidebar"] [data-osca-bell]');
            if (!sideBell || (found && found.header.querySelector('[data-osca-bell]'))) return;
            if (!found) { sideBell.classList.add('osca-bell-keep'); return; }
            sideBell.classList.remove('ms-auto');
            sideBell.classList.add('osca-bell-placed');
            const first = found.targets.length > 1 ? found.targets[0] : found.anchor;
            first.insertAdjacentElement('beforebegin', sideBell);
            sideBell.classList.toggle('osca-bell-beside', sideBell.parentElement === found.header);
            return;
        }
        const bell = holder.querySelector('[data-osca-bell]');
        if (!bell || !found) { holder.classList.add('is-floating'); return; }
        bell.classList.remove('ms-auto');
        bell.classList.add('osca-bell-placed');
        const first = found.targets[found.targets.length - 1] === found.anchor && found.targets.length > 1 ? found.targets[0] : found.anchor;
        const slot = found.header.querySelector('[data-profile-slot]');
        (slot && slot.contains(found.anchor) ? slot : first).insertAdjacentElement('beforebegin', bell);
        bell.classList.toggle('osca-bell-beside', bell.parentElement === found.header);
        // The holder stays (hidden): it keeps the bell's style and script.
        holder.dataset.bellPlaced = '1';
    }

    function init() {
        const found = findTrigger();
        placeBell(found);
        if (!found) return;
        style();
        const box = document.createElement('div');
        box.className = 'osca-profile-box';
        box.id = 'oscaProfileBox';
        box.setAttribute('role', 'dialog');
        box.setAttribute('aria-label', 'Your profile');
        box.hidden = true;
        box.innerHTML = boxHtml();
        document.body.appendChild(box);
        if (profile.photo) showPhoto(profile.photo, found, box);

        // Upload or remove the admin's own photo.
        const input = box.querySelector('[data-photo-input]');
        const msg = box.querySelector('[data-photo-msg]');
        const busy = (on) => box.querySelectorAll('.osca-profile-photo-actions button').forEach((b) => { b.disabled = on; });
        const say = (text, error) => { if (msg) { msg.textContent = text; msg.classList.toggle('is-error', !!error); } };
        box.addEventListener('click', (event) => {
            if (event.target.closest('[data-photo-pick]')) input.click();
            if (event.target.closest('[data-photo-remove]')) {
                busy(true); say('Removing...');
                send(profile.remove).then(() => { profile.photo = null; showPhoto(null, found, box); say('Photo removed.'); })
                    .catch((error) => say(error.message, true)).finally(() => busy(false));
            }
        });
        // Birthday: add or change it; from 60 the senior box appears.
        const bdayForm = box.querySelector('[data-bday-form]');
        box.addEventListener('click', (event) => {
            if (event.target.closest('[data-bday-edit]') && bdayForm) { bdayForm.hidden = !bdayForm.hidden; if (!bdayForm.hidden) bdayForm.querySelector('input').focus(); place(); }
            const copy = event.target.closest('[data-copy-link]');
            if (copy) {
                const done = () => { copy.innerHTML = '<i class="bi bi-check2"></i> Copied'; };
                if (navigator.clipboard) navigator.clipboard.writeText(copy.dataset.copyLink).then(done, () => {}); else done();
            }
        });
        if (bdayForm) bdayForm.addEventListener('submit', (event) => {
            event.preventDefault();
            const data = new FormData();
            data.append('_token', profile.token);
            data.append('birthdate', bdayForm.querySelector('input').value);
            fetch(profile.birthday_url, { method: 'POST', body: data, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                .then(async (response) => {
                    const body = await response.json().catch(() => ({}));
                    if (!response.ok) throw new Error((body.errors && Object.values(body.errors)[0][0]) || body.message || 'The birthday could not be saved.');
                    return body;
                })
                .then((body) => {
                    Object.assign(profile, body);
                    const rowEl = box.querySelector('[data-bday-row]');
                    rowEl.classList.remove('is-empty');
                    box.querySelector('[data-bday-text]').textContent = body.birthday_text;
                    box.querySelector('[data-bday-edit]').textContent = 'Edit';
                    box.querySelector('[data-senior-slot]').innerHTML = seniorHtml(body.senior);
                    bdayForm.hidden = true;
                    say('Birthday saved.');
                    place();
                })
                .catch((error) => say(error.message, true));
        });

        if (input) input.addEventListener('change', () => {
            const file = input.files && input.files[0];
            if (!file) return;
            if (file.size > 3 * 1024 * 1024) { say('The photo can be up to 3 MB.', true); input.value = ''; return; }
            busy(true); say('Uploading...');
            send(profile.upload, file).then((body) => { profile.photo = body.url; showPhoto(body.url, found, box); say('Photo saved.'); })
                .catch((error) => say(error.message, true)).finally(() => { busy(false); input.value = ''; });
        });

        const place = () => {
            const rect = found.anchor.getBoundingClientRect();
            box.style.top = Math.round(rect.bottom + 8) + 'px';
            box.style.left = Math.round(Math.max(12, Math.min(rect.right - box.offsetWidth, window.innerWidth - box.offsetWidth - 12))) + 'px';
        };
        const toggle = (open) => {
            box.hidden = !(open ?? box.hidden);
            found.targets.forEach((el) => el.setAttribute('aria-expanded', String(!box.hidden)));
            if (!box.hidden) place();
        };
        found.targets.forEach((el) => {
            el.classList.add('osca-profile-trigger');
            el.setAttribute('role', 'button');
            el.setAttribute('tabindex', '0');
            el.setAttribute('aria-controls', 'oscaProfileBox');
            el.setAttribute('aria-expanded', 'false');
            el.setAttribute('title', 'Your profile');
            el.addEventListener('click', (event) => { event.stopPropagation(); toggle(); });
            el.addEventListener('keydown', (event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); toggle(); } });
        });
        document.addEventListener('click', (event) => { if (!box.hidden && !box.contains(event.target)) toggle(false); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') toggle(false); });
        window.addEventListener('resize', () => { if (!box.hidden) place(); });
        window.addEventListener('scroll', () => { if (!box.hidden) place(); }, true);
    }

    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
