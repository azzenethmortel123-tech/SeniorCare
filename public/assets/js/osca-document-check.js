/*
 * Requirement and ID uploads, captured with the camera or uploaded.
 * Each photo is checked in the browser before it is accepted:
 *   - big enough, not too dark or too bright, not blurred (variance of the Laplacian)
 *   - for documents and the front of IDs, the text must be readable (Tesseract finds enough clear words)
 *   - for IDs and certificates, the name and birthday on it are compared with the senior's record
 *     (osca-identity-check.js). Neither found = refused; one found = accepted, OSCA checks it.
 *   - an expired ID is refused; an ID card's number is read into [data-doc-id-number] for the senior to
 *     check (the server refuses a number already on another account)
 * A bad photo is removed and the senior is asked to retake it; a clear one is kept.
 * This does not prove an ID is genuine: the office still checks the original.
 * PDFs are not checked here.
 *
 * Markup: form[data-doc-form] (optional data-person-first / -last / -birthdate) holding
 * [data-doc-slot] elements with [data-doc-input], [data-doc-camera-btn], [data-doc-camera],
 * [data-doc-quality], [data-doc-status], [data-doc-preview]; a slot with data-doc-match="1" is compared
 * with the person, data-doc-side="back" only gets the picture checks.
 */
(function () {
    'use strict';

    const TESSERACT_URL = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
    const MIN_SIDE = 480;          // pixels, shortest side of the photo
    const MIN_SHARPNESS = 45;      // Laplacian variance at 1000 px; blurred photos are well below this
    const MIN_WORDS = 4;           // clear words OCR must find on a document
    const MIN_WORD_CONFIDENCE = 60;

    let tesseractPromise = null;
    function loadTesseract() {
        if (window.Tesseract) return Promise.resolve(window.Tesseract);
        if (!tesseractPromise) {
            tesseractPromise = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = TESSERACT_URL;
                script.onload = () => resolve(window.Tesseract);
                script.onerror = () => { tesseractPromise = null; reject(new Error('OCR did not load')); };
                document.head.appendChild(script);
            });
        }
        return tesseractPromise;
    }

    function loadImage(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => resolve({ img, url });
            img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('not an image')); };
            img.src = url;
        });
    }

    /** Sharpness and brightness on a copy scaled to 1000 px, so phones and scanners compare the same way. */
    function measure(img) {
        const scale = Math.min(1, 1000 / Math.max(img.naturalWidth, img.naturalHeight));
        const w = Math.max(1, Math.round(img.naturalWidth * scale));
        const h = Math.max(1, Math.round(img.naturalHeight * scale));
        const canvas = document.createElement('canvas');
        canvas.width = w;
        canvas.height = h;
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        ctx.drawImage(img, 0, 0, w, h);
        const data = ctx.getImageData(0, 0, w, h).data;

        const gray = new Float32Array(w * h);
        let total = 0;
        for (let i = 0, p = 0; i < data.length; i += 4, p++) {
            gray[p] = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
            total += gray[p];
        }

        let sum = 0, sumSq = 0, n = 0;
        for (let y = 1; y < h - 1; y++) {
            for (let x = 1; x < w - 1; x++) {
                const p = y * w + x;
                const lap = 4 * gray[p] - gray[p - 1] - gray[p + 1] - gray[p - w] - gray[p + w];
                sum += lap;
                sumSq += lap * lap;
                n++;
            }
        }
        const mean = n ? sum / n : 0;

        return {
            width: img.naturalWidth,
            height: img.naturalHeight,
            brightness: total / (w * h),
            sharpness: n ? sumSq / n - mean * mean : 0,
        };
    }

    async function readText(file) {
        const Tesseract = await loadTesseract();
        const { data } = await Tesseract.recognize(file, 'eng');
        const words = (data.words || []).filter(word => word.confidence >= MIN_WORD_CONFIDENCE && /[A-Za-z0-9]{2,}/.test(word.text)).length;
        return { words, text: data.text || '' };
    }

    /**
     * Returns { ok, status, match, reason }.
     * status: clear | blurred | dark | bright | small | unreadable | expired | not_checked
     * match: matched | partial | mismatch | '' (not compared)
     * Also: text (what was read), idNumber, expiry ({ iso, label } or null).
     * options: { photo, back, person, idType } — person = { firstName, lastName, birthdate } to compare with.
     */
    async function checkFile(file, options = {}) {
        const result = await checkPicture(file, options);
        return Object.assign({ text: '', idNumber: '', expiry: null }, result);
    }

    async function checkPicture(file, options) {
        if (!file.type.startsWith('image/')) {
            return { ok: true, status: 'not_checked', match: '', reason: 'PDF: hindi awtomatikong nasusuri, pero tatanggapin.' };
        }

        let loaded;
        try {
            loaded = await loadImage(file);
        } catch (error) {
            return { ok: false, status: 'unreadable', match: '', reason: 'Hindi mabuksan ang larawan. Kunan o i-upload ulit.' };
        }
        const m = measure(loaded.img);
        URL.revokeObjectURL(loaded.url);

        if (Math.min(m.width, m.height) < MIN_SIDE) {
            return { ok: false, status: 'small', match: '', reason: 'Masyadong maliit ang larawan. Kunan nang mas malapit o gumamit ng mas malinaw na kopya.' };
        }
        if (m.brightness < 45) {
            return { ok: false, status: 'dark', match: '', reason: 'Masyadong madilim. Kunan ulit sa maliwanag na lugar.' };
        }
        if (m.brightness > 240) {
            return { ok: false, status: 'bright', match: '', reason: 'Masyadong maliwanag o may silaw. Kunan ulit nang walang flash o reflection.' };
        }
        if (m.sharpness < MIN_SHARPNESS) {
            return { ok: false, status: 'blurred', match: '', reason: 'Malabo ang larawan. Hawakan nang steady ang phone at kunan ulit.' };
        }
        if (options.photo || options.back) {
            return { ok: true, status: 'clear', match: '', reason: options.back ? 'Malinaw ang likod ng ID.' : 'Malinaw ang larawan.' };
        }

        let read;
        try {
            read = await readText(file);
        } catch (error) {
            // Without OCR (no internet for the library), the picture checks above are enough.
            return { ok: true, status: 'not_checked', match: '', reason: 'Malinaw ang larawan. Hindi nasuri ang mga sulat.' };
        }
        if (read.words < MIN_WORDS) {
            return { ok: false, status: 'unreadable', match: '', reason: 'Hindi mabasa ang mga sulat. Kunan ulit nang buo, diretso at malapit.' };
        }

        const person = options.person;
        const identity = window.OscaIdentity || {};
        const extra = {
            text: read.text,
            idNumber: identity.idNumberOnId ? identity.idNumberOnId(read.text, options.idType || '') : '',
            expiry: identity.expiryOnId ? identity.expiryOnId(read.text, person ? person.birthdate : '') : null,
        };
        if (extra.expiry && extra.expiry.expired) {
            return { ...extra, ok: false, status: 'expired', match: '', reason: 'Expired na ang ID na ito (' + extra.expiry.label + '). Gumamit ng ID na hindi pa expired.' };
        }
        const compare = identity.compareIdText;
        if (!person || !compare || !person.lastName) {
            return { ...extra, ok: true, status: 'clear', match: '', reason: 'Malinaw at nababasa ang dokumento.' };
        }
        const result = compare(read.text, person);
        if (result.nameMatch && result.birthdateMatch) {
            return { ...extra, ok: true, status: 'clear', match: 'matched', reason: 'Malinaw, at tugma ang pangalan at birthday sa iyong record.' };
        }
        if (result.nameMatch || result.birthdateMatch) {
            return { ...extra, ok: true, status: 'clear', match: 'partial', reason: (result.nameMatch ? 'Tugma ang pangalan' : 'Tugma ang birthday') + ', pero hindi nabasa ang isa pa. Susuriin ito ng OSCA.' };
        }
        return { ...extra, ok: false, status: 'clear', match: 'mismatch', reason: 'Hindi makita ang iyong pangalan at birthday sa ID na ito. Siguraduhing sa iyo ang ID at kunan ulit nang malinaw at buo.' };
    }

    /** The kind of ID a slot holds: its own select, the fixed kind of the requirement, or the form's select. */
    function idTypeOf(slot, form) {
        if (slot.dataset.docSide === 'back') return '';
        const own = slot.querySelector('[data-doc-id-type], [data-doc-second-type]');
        if (own) return own.value;
        if (slot.dataset.docIdKind) return slot.dataset.docIdKind;
        const formSelect = form.querySelector('[data-doc-form-id-type]');
        return formSelect ? formSelect.value : '';
    }

    /** Puts the number read from the ID in the slot's field, unless the senior typed their own. */
    function fillIdNumber(slot, form) {
        const field = slot.querySelector('[data-doc-id-number]');
        if (!field) return;
        const number = slot.ocrText && window.OscaIdentity && window.OscaIdentity.idNumberOnId
            ? window.OscaIdentity.idNumberOnId(slot.ocrText, idTypeOf(slot, form)) : '';
        if (!field.value || field.value === field.dataset.read) {
            field.value = number;
            field.dataset.read = number;
        }
    }

    // ── Camera (in the page, so it works on computers and phones) ──────
    let cameraDialog = null;
    let cameraStream = null;

    function stopCamera() {
        if (cameraStream) cameraStream.getTracks().forEach(track => track.stop());
        cameraStream = null;
    }

    function buildCameraDialog() {
        const dialog = document.createElement('dialog');
        dialog.className = 'sc-dialog sc-doc-camera';
        dialog.setAttribute('aria-label', 'Camera');
        dialog.innerHTML = `
            <div class="sc-dialog-box">
                <div class="sc-dialog-head"><h2><i class="bi bi-camera"></i> <span data-cam-title>Kunan ng litrato</span></h2>
                    <button type="button" class="sc-icon-btn" data-cam-close aria-label="Isara"><i class="bi bi-x-lg"></i></button></div>
                <div class="sc-dialog-body">
                    <div class="sc-doc-camera-frame"><video autoplay playsinline muted></video><div class="sc-doc-camera-guide"></div></div>
                    <p class="sc-help mt-2 mb-0" data-cam-hint>Ilagay ang buong ID o dokumento sa loob ng kahon. Maliwanag na lugar, walang flash.</p>
                </div>
                <div class="sc-dialog-foot">
                    <button type="button" class="sc-btn outline small" data-cam-switch><i class="bi bi-arrow-repeat"></i> Palitan ang camera</button>
                    <button type="button" class="sc-btn small" data-cam-shoot><i class="bi bi-camera-fill"></i> Kunan</button>
                </div>
            </div>`;
        document.body.appendChild(dialog);
        dialog.addEventListener('close', stopCamera);
        dialog.querySelector('[data-cam-close]').addEventListener('click', () => dialog.close());
        return dialog;
    }

    async function startStream(video, facing) {
        stopCamera();
        cameraStream = await navigator.mediaDevices.getUserMedia({
            video: { facingMode: { ideal: facing }, width: { ideal: 1920 }, height: { ideal: 1080 } },
            audio: false,
        });
        video.srcObject = cameraStream;
        await video.play().catch(() => {});
    }

    /** Opens the camera and gives back the photo as a File; null when the camera cannot be used. */
    async function capture(title) {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || !window.isSecureContext) return null;
        cameraDialog = cameraDialog || buildCameraDialog();
        const dialog = cameraDialog;
        const video = dialog.querySelector('video');
        dialog.querySelector('[data-cam-title]').textContent = title || 'Kunan ng litrato';
        let facing = 'environment';
        try {
            await startStream(video, facing);
        } catch (error) {
            console.warn('Camera unavailable', error);
            return null;
        }
        dialog.showModal();

        return new Promise(resolve => {
            const shoot = dialog.querySelector('[data-cam-shoot]');
            const switcher = dialog.querySelector('[data-cam-switch]');
            const finish = file => {
                shoot.onclick = null;
                switcher.onclick = null;
                dialog.removeEventListener('close', onClose);
                if (dialog.open) dialog.close();
                resolve(file);
            };
            const onClose = () => finish(null);
            dialog.addEventListener('close', onClose);
            switcher.onclick = async () => {
                facing = facing === 'environment' ? 'user' : 'environment';
                try { await startStream(video, facing); } catch (error) { console.warn(error); }
            };
            shoot.onclick = () => {
                if (!video.videoWidth) return;
                const canvas = document.createElement('canvas');
                canvas.width = video.videoWidth;
                canvas.height = video.videoHeight;
                canvas.getContext('2d').drawImage(video, 0, 0);
                canvas.toBlob(blob => {
                    finish(blob ? new File([blob], 'kuha-' + Date.now() + '.jpg', { type: 'image/jpeg' }) : null);
                }, 'image/jpeg', 0.92);
            };
        });
    }

    // ── Slots ──────────────────────────────────────────────────────────
    function setState(slot, tone, text) {
        const box = slot.querySelector('[data-doc-status]');
        if (!box) return;
        box.className = 'sc-doc-status is-' + tone;
        box.innerHTML = '';
        const icon = document.createElement('i');
        icon.className = 'bi ' + ({ ok: 'bi-check-circle-fill', warn: 'bi-info-circle-fill', bad: 'bi-exclamation-triangle-fill', busy: 'bi-hourglass-split', idle: 'bi-dot' })[tone];
        box.appendChild(icon);
        box.appendChild(document.createTextNode(' ' + text));
    }

    const idleText = slot => slot.dataset.docRequired === '1' ? 'Kailangan' : 'Kung mayroon';

    function personOf(form) {
        return form.dataset.personLast
            ? { firstName: form.dataset.personFirst || '', lastName: form.dataset.personLast, birthdate: form.dataset.personBirthdate || '' }
            : null;
    }

    function attachSlot(slot, form) {
        const input = slot.querySelector('[data-doc-input]');
        const fallbackCamera = slot.querySelector('[data-doc-camera]');
        const cameraButton = slot.querySelector('[data-doc-camera-btn]');
        const quality = slot.querySelector('[data-doc-quality]');
        const preview = slot.querySelector('[data-doc-preview]');
        let run = 0;

        async function handle(file) {
            const mine = ++run;
            slot.dataset.docState = 'busy';
            if (quality) quality.value = '';
            if (preview) preview.hidden = true;
            setState(slot, 'busy', 'Sinusuri kung malinaw' + (slot.dataset.docMatch === '1' ? ' at tugma sa iyong record...' : '...'));
            const expiryField = slot.querySelector('[data-doc-id-expiry]');
            if (expiryField) expiryField.value = '';
            const result = await checkFile(file, {
                photo: slot.dataset.docPhoto === '1',
                back: slot.dataset.docSide === 'back',
                person: slot.dataset.docMatch === '1' ? personOf(form) : null,
                idType: idTypeOf(slot, form),
            });
            if (mine !== run) return;
            slot.ocrText = result.text || '';
            if (expiryField && result.expiry) expiryField.value = result.expiry.iso;
            if (result.ok) fillIdNumber(slot, form);

            if (!result.ok) {
                input.value = '';
                slot.dataset.docState = 'bad';
                setState(slot, 'bad', result.reason);
                return;
            }
            slot.dataset.docState = 'ok';
            if (quality) quality.value = result.status + (result.match ? ':' + result.match : '');
            setState(slot, result.match === 'partial' ? 'warn' : 'ok', result.reason + ' (' + file.name + ')');
            if (preview && file.type.startsWith('image/')) {
                preview.src = URL.createObjectURL(file);
                preview.hidden = false;
            }
        }

        function useFile(file) {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            input.files = transfer.files;
            input.dispatchEvent(new Event('change'));
        }

        input.addEventListener('change', () => {
            if (input.files && input.files[0]) {
                handle(input.files[0]);
            } else {
                slot.dataset.docState = '';
                if (quality) quality.value = '';
                if (preview) preview.hidden = true;
                setState(slot, 'idle', idleText(slot));
            }
        });
        slot.addEventListener('doc:recheck', () => { if (input.files && input.files[0]) handle(input.files[0]); });

        if (cameraButton) {
            cameraButton.addEventListener('click', async () => {
                const file = await capture(slot.dataset.docLabel);
                if (file) {
                    useFile(file);
                } else if (fallbackCamera) {
                    // No camera access in the page (old browser or not HTTPS): let the phone open its camera.
                    fallbackCamera.click();
                }
            });
        }
        if (fallbackCamera) {
            fallbackCamera.addEventListener('change', () => {
                if (!fallbackCamera.files || !fallbackCamera.files[0]) return;
                useFile(fallbackCamera.files[0]);
                fallbackCamera.value = '';
            });
        }

        // A saved library copy is used unless the senior replaces it.
        const replace = slot.querySelector('[data-doc-replace]');
        if (replace) {
            replace.addEventListener('click', () => {
                const saved = slot.querySelector('[data-doc-saved]');
                const useLibrary = slot.querySelector('[data-doc-use-library]');
                if (useLibrary) useLibrary.remove();
                // The saved document is no longer sent with this application.
                slot.querySelectorAll('[data-doc-library]').forEach(radio => { radio.checked = false; radio.disabled = true; });
                if (saved) saved.hidden = true;
                slot.querySelector('[data-doc-pick]').hidden = false;
                const status = slot.querySelector('[data-doc-status]');
                if (status) status.hidden = false;
                slot.dataset.docState = '';
                setState(slot, 'idle', idleText(slot));
                // A new front needs its back too.
                const back = form.querySelector('[data-doc-back-of="' + slot.dataset.docIndex + '"]');
                if (back) back.hidden = false;
                // A requirement this saved document stood in for is needed again.
                form.querySelectorAll('[data-doc-covered-by="' + slot.dataset.docIndex + '"]').forEach(other => {
                    other.dataset.docRequired = other.dataset.docOrigRequired || '0';
                    const note = other.querySelector('[data-doc-saved]');
                    if (note) note.hidden = true;
                    other.querySelector('[data-doc-pick]').hidden = false;
                    const otherStatus = other.querySelector('[data-doc-status]');
                    if (otherStatus) otherStatus.hidden = false;
                    const otherBack = form.querySelector('[data-doc-back-of="' + other.dataset.docIndex + '"]');
                    if (otherBack) otherBack.hidden = false;
                    setState(other, 'idle', idleText(other));
                });
            });
        }

        if (slot.dataset.docState === 'ok') {
            setState(slot, 'ok', 'Gagamitin ang nasa iyong documents.');
        } else {
            setState(slot, 'idle', idleText(slot));
        }
    }

    function attachForm(form) {
        const slots = Array.from(form.querySelectorAll('[data-doc-slot]'));
        slots.forEach(slot => attachSlot(slot, form));

        // "Any valid ID": a secondary ID needs a second secondary ID, shown only then.
        // A changed kind of ID reads the number again from the text already read.
        form.addEventListener('change', event => {
            if (!event.target.matches('[data-doc-id-type], [data-doc-second-type], [data-doc-form-id-type]')) return;
            slots.forEach(slot => { if (slot.ocrText) fillIdNumber(slot, form); });
        });

        form.querySelectorAll('[data-doc-id-type]').forEach(select => {
            const slot = select.closest('[data-doc-slot]');
            const second = form.querySelector('[data-doc-second-of="' + slot.dataset.docIndex + '"]');
            const secondary = JSON.parse(select.dataset.docSecondary || '[]');
            const sync = () => {
                if (!second) return;
                second.hidden = !secondary.includes(select.value);
                const secondType = second.querySelector('[data-doc-second-type]');
                if (secondType) Array.from(secondType.options).forEach(option => { option.disabled = option.value !== '' && option.value === select.value; });
            };
            select.addEventListener('change', sync);
            sync();
        });

        form.addEventListener('submit', event => {
            const active = slots.filter(slot => !slot.closest('[hidden]'));
            // The back of a card is required once its front is a new upload.
            active.filter(slot => slot.dataset.docBackRequired === '1').forEach(back => {
                const front = active.find(slot => slot.dataset.docIndex === back.dataset.docBackOf && slot.dataset.docSide !== 'back');
                const frontInput = front && front.querySelector('[data-doc-input]');
                const frontFile = frontInput && frontInput.files && frontInput.files[0];
                // A PDF front usually holds both sides already.
                back.dataset.docRequired = frontFile && frontFile.type !== 'application/pdf' ? '1' : '0';
            });
            // A "Kung walang ..." slot covers the slot it stands in for.
            const covered = slot => slot.dataset.docState === 'ok'
                || active.some(other => other.dataset.docAlt === slot.dataset.docIndex && other.dataset.docState === 'ok');
            const busy = active.find(slot => slot.dataset.docState === 'busy');
            const bad = active.find(slot => slot.dataset.docState === 'bad');
            const missing = active.find(slot => slot.dataset.docRequired === '1' && !covered(slot));
            const any = active.some(slot => slot.dataset.docState === 'ok');
            // A new ID upload must say which ID it is; the second ID too.
            const untyped = active.find(slot => {
                const input = slot.querySelector('[data-doc-input]');
                const hasFile = input && input.files && input.files[0];
                const type = slot.querySelector('[data-doc-id-type]:not([data-doc-id-optional]), [data-doc-second-type]');
                return hasFile && type && !type.closest('[hidden]') && !type.value;
            });
            // Nothing to upload is fine when every required document is an original for the office.
            const needsUpload = active.some(slot => slot.dataset.docRequired === '1');
            const problem = busy || bad || untyped || missing || (!any && needsUpload ? active[0] : null);
            if (!problem) return;

            event.preventDefault();
            const text = busy ? 'Hintayin munang matapos ang pagsusuri ng dokumento.'
                : bad ? 'May dokumentong kailangang kunan ulit: ' + bad.dataset.docLabel
                : untyped ? 'Piliin kung anong ID ang in-upload: ' + untyped.dataset.docLabel
                    : 'Kulang pa ang: ' + problem.dataset.docLabel;
            if (window.oscaMessage) {
                window.oscaMessage(text);
            } else {
                setState(problem, 'bad', text);
            }
            problem.scrollIntoView({ behavior: 'smooth', block: 'center' });
        });
    }

    window.OscaDocumentCheck = { checkFile, capture, attachForm };
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form[data-doc-form]').forEach(attachForm);
    });
})();
