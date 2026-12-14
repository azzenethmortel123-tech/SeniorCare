/*
 * Valid ID by camera (senior registration): the ID is photographed, not picked from files.
 * Each input[data-id-camera] (front / back of the ID, and of a second ID) gets a camera panel:
 *  - the back camera at a high resolution, with a card-shaped guide (portrait for paper IDs);
 *  - "Kunan" counts down 3 seconds so the hand is steady, then takes the picture, cropped to the guide;
 *  - a blurred or dark picture is refused and the senior takes it again;
 *  - the picture goes into the input, which starts the automatic ID check (osca-identity-check.js).
 * When the device has no camera (or it is blocked), the file picker is shown instead: pictures only.
 */
(function () {
    'use strict';

    const MIN_SHARPNESS = 40;   // Laplacian variance at 1000 px wide; blurred pictures are well below
    const MIN_BRIGHTNESS = 55;  // average gray 0-255
    let activeStream = null;

    function style() {
        if (document.getElementById('osca-idcam-style')) return;
        const css = document.createElement('style');
        css.id = 'osca-idcam-style';
        css.textContent = `
            .idcam { margin-top: 6px; }
            .idcam-actions { display: flex; flex-wrap: wrap; gap: 8px; }
            .idcam-btn { display: inline-flex; gap: 6px; align-items: center; padding: 9px 14px; border: 1px solid #225026; border-radius: 8px; background: #225026; color: #fff; font-weight: 700; font-size: .92rem; cursor: pointer; }
            .idcam-btn.outline { background: #fff; color: #225026; }
            .idcam-btn:disabled { opacity: .6; cursor: wait; }
            .idcam-stage { position: relative; overflow: hidden; margin-top: 8px; border-radius: 10px; background: #0f1a10; aspect-ratio: 4 / 3; }
            .idcam-stage video { width: 100%; height: 100%; object-fit: cover; display: block; }
            .idcam-guide { position: absolute; left: 50%; top: 50%; width: 86%; aspect-ratio: 1.586; transform: translate(-50%, -50%); border: 3px dashed #f4d03f; border-radius: 12px; box-shadow: 0 0 0 999px rgba(0, 0, 0, .35); }
            .idcam-guide.portrait { width: auto; height: 88%; aspect-ratio: 0.75; }
            .idcam-hint { position: absolute; left: 0; right: 0; bottom: 8px; color: #fff; font-size: .85rem; font-weight: 700; text-align: center; text-shadow: 0 1px 3px rgba(0, 0, 0, .8); }
            .idcam-count { position: absolute; inset: 0; display: grid; place-items: center; color: #fff; font-size: 4.5rem; font-weight: 800; text-shadow: 0 2px 10px rgba(0, 0, 0, .7); pointer-events: none; }
            .idcam-preview { display: flex; gap: 10px; align-items: center; margin-top: 8px; }
            .idcam-preview img { width: 150px; max-width: 45%; border: 3px solid #f4d03f; border-radius: 8px; }
            .idcam-msg { margin-top: 6px; font-size: .86rem; font-weight: 600; }
            .idcam-msg.is-error { color: #b91c1c; }
            .idcam-msg.is-ok { color: #15803d; }
        `;
        document.head.appendChild(css);
    }

    function stopStream() {
        if (activeStream) activeStream.getTracks().forEach((track) => track.stop());
        activeStream = null;
        document.querySelectorAll('.idcam-stage').forEach((stage) => { stage.hidden = true; });
        document.querySelectorAll('[data-idcam-snap]').forEach((button) => { button.hidden = true; });
        document.querySelectorAll('[data-idcam-open]').forEach((button) => { button.hidden = false; });
    }

    /** Sharpness and brightness of a picture, read on a 1000 px wide copy. */
    function quality(canvas) {
        const width = Math.min(1000, canvas.width);
        const height = Math.round(canvas.height * width / canvas.width);
        const small = document.createElement('canvas');
        small.width = width; small.height = height;
        const ctx = small.getContext('2d');
        ctx.drawImage(canvas, 0, 0, width, height);
        const data = ctx.getImageData(0, 0, width, height).data;
        const gray = new Float32Array(width * height);
        let sum = 0;
        for (let i = 0, p = 0; i < data.length; i += 4, p++) {
            gray[p] = 0.299 * data[i] + 0.587 * data[i + 1] + 0.114 * data[i + 2];
            sum += gray[p];
        }
        let mean = 0, sq = 0, n = 0;
        for (let y = 1; y < height - 1; y++) {
            for (let x = 1; x < width - 1; x++) {
                const p = y * width + x;
                const lap = 4 * gray[p] - gray[p - 1] - gray[p + 1] - gray[p - width] - gray[p + width];
                mean += lap; sq += lap * lap; n++;
            }
        }
        mean /= n;
        return { sharpness: sq / n - mean * mean, brightness: sum / gray.length };
    }

    function setup(input) {
        if (input.dataset.idcamReady) return;
        input.dataset.idcamReady = '1';
        const side = input.dataset.idCamera || 'front';
        input.setAttribute('accept', 'image/jpeg,image/png');
        input.hidden = true;

        const box = document.createElement('div');
        box.className = 'idcam';
        box.innerHTML = `
            <div class="idcam-actions">
                <button type="button" class="idcam-btn" data-idcam-open><i class="bi bi-camera-fill"></i> Kunan ang ID (${side === 'back' ? 'likod' : 'harap'})</button>
                <button type="button" class="idcam-btn" data-idcam-snap hidden><i class="bi bi-record-circle"></i> Kunan (3 segundo)</button>
            </div>
            <div class="idcam-stage" hidden>
                <video autoplay playsinline muted></video>
                <div class="idcam-guide"></div>
                <div class="idcam-hint">Ilagay ang buong ID sa loob ng kahon. Maliwanag, walang anino.</div>
                <div class="idcam-count" hidden></div>
            </div>
            <div class="idcam-preview" hidden><img alt="Kuha ng ID"><button type="button" class="idcam-btn outline" data-idcam-retake><i class="bi bi-arrow-counterclockwise"></i> Kunan ulit</button></div>
            <div class="idcam-msg" role="status" aria-live="polite"></div>`;
        input.insertAdjacentElement('afterend', box);

        const openBtn = box.querySelector('[data-idcam-open]');
        const snapBtn = box.querySelector('[data-idcam-snap]');
        const stage = box.querySelector('.idcam-stage');
        const video = stage.querySelector('video');
        const guide = stage.querySelector('.idcam-guide');
        const count = stage.querySelector('.idcam-count');
        const preview = box.querySelector('.idcam-preview');
        const msg = box.querySelector('.idcam-msg');
        const say = (text, tone) => { msg.textContent = text; msg.className = 'idcam-msg' + (tone ? ' is-' + tone : ''); };

        // Paper IDs (birth certificate, clearances…) are portrait; cards are landscape.
        const typeSelect = () => {
            const form = input.form || document;
            return form.querySelector(input.name.endsWith('_2') ? '[name="valid_id_type_2"]' : '[name="valid_id_type"]');
        };
        const isPaper = () => {
            const select = typeSelect();
            const option = select && select.options[select.selectedIndex];
            return !!option && option.getAttribute('data-one-sided') === '1' && !/passport/i.test(option.value);
        };

        // The button and hint follow the chosen kind: a card has a front and back, paper is one whole page.
        const label = () => {
            const paper = isPaper();
            openBtn.innerHTML = '<i class="bi bi-camera-fill"></i> ' + (paper ? 'Kunan ang buong pahina' : 'Kunan ang ID (' + (side === 'back' ? 'likod' : 'harap') + ')');
            stage.querySelector('.idcam-hint').textContent = paper ? 'Ilagay ang buong pahina sa loob ng kahon, nakatayo. Maliwanag, walang anino.' : 'Ilagay ang buong ID sa loob ng kahon. Maliwanag, walang anino.';
        };
        const select = typeSelect();
        if (select) select.addEventListener('change', () => { label(); guide.classList.toggle('portrait', isPaper()); });
        label();

        function fallback(reason) {
            stopStream();
            openBtn.hidden = true;
            input.hidden = false;
            say(reason + ' Pumili na lang ng malinaw na litrato ng ID (JPG o PNG).', 'error');
        }

        async function open() {
            if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
                fallback('Walang camera sa device na ito.');
                return;
            }
            stopStream();
            try {
                activeStream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: { ideal: 'environment' }, width: { ideal: 1920 }, height: { ideal: 1080 } },
                    audio: false,
                });
            } catch (error) {
                fallback('Hindi mabuksan ang camera.');
                return;
            }
            // Ask for focus on the card when the camera allows it.
            const track = activeStream.getVideoTracks()[0];
            const caps = track && track.getCapabilities ? track.getCapabilities() : {};
            if (caps.focusMode && caps.focusMode.includes('continuous')) {
                track.applyConstraints({ advanced: [{ focusMode: 'continuous' }] }).catch(() => {});
            }
            video.srcObject = activeStream;
            guide.classList.toggle('portrait', isPaper());
            stage.hidden = false;
            preview.hidden = true;
            openBtn.hidden = true;
            snapBtn.hidden = false;
            say('');
        }

        async function snap() {
            snapBtn.disabled = true;
            count.hidden = false;
            for (let n = 3; n > 0; n--) {
                count.textContent = n;
                await new Promise((resolve) => setTimeout(resolve, 1000));
            }
            count.hidden = true;
            snapBtn.disabled = false;

            // The part of the frame inside the guide, at full camera resolution.
            const vw = video.videoWidth, vh = video.videoHeight;
            const stageBox = stage.getBoundingClientRect(), guideBox = guide.getBoundingClientRect();
            const scale = Math.max(stageBox.width / vw, stageBox.height / vh);
            const offsetX = (vw * scale - stageBox.width) / 2, offsetY = (vh * scale - stageBox.height) / 2;
            const margin = 0.04;
            let sx = (guideBox.left - stageBox.left + offsetX) / scale, sy = (guideBox.top - stageBox.top + offsetY) / scale;
            let sw = guideBox.width / scale, sh = guideBox.height / scale;
            sx = Math.max(0, sx - sw * margin); sy = Math.max(0, sy - sh * margin);
            sw = Math.min(vw - sx, sw * (1 + 2 * margin)); sh = Math.min(vh - sy, sh * (1 + 2 * margin));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(sw); canvas.height = Math.round(sh);
            canvas.getContext('2d').drawImage(video, sx, sy, sw, sh, 0, 0, canvas.width, canvas.height);

            const q = quality(canvas);
            if (q.brightness < MIN_BRIGHTNESS) { say('Masyadong madilim. Lumipat sa maliwanag na lugar at kunan ulit.', 'error'); return; }
            if (q.sharpness < MIN_SHARPNESS) { say('Malabo ang kuha. Huwag gumalaw, ilapit nang kaunti, at kunan ulit.', 'error'); return; }

            canvas.toBlob((blob) => {
                const file = new File([blob], `valid_id_${side}.jpg`, { type: 'image/jpeg' });
                const transfer = new DataTransfer();
                transfer.items.add(file);
                input.files = transfer.files;
                input.dispatchEvent(new Event('change', { bubbles: true }));
                preview.querySelector('img').src = URL.createObjectURL(blob);
                preview.hidden = false;
                stopStream();
                openBtn.hidden = true;
                say(side === 'back' ? 'Nakuha ang likod ng ID.' : 'Nakuha ang ID. Sinusuri…', 'ok');
            }, 'image/jpeg', 0.92);
        }

        openBtn.addEventListener('click', open);
        snapBtn.addEventListener('click', snap);
        box.querySelector('[data-idcam-retake]').addEventListener('click', () => {
            input.value = '';
            input.dispatchEvent(new Event('change', { bubbles: true }));
            preview.hidden = true;
            open();
        });

        // The result of the automatic check (front of the first ID only).
        if (side === 'front' && !input.name.endsWith('_2') && input.form) {
            input.form.addEventListener('osca:idcheck', (event) => {
                if (!input.files || !input.files.length) return;
                const { ocr, ok } = event.detail;
                if (ok) say('Pumasa ang ID check: tugma ang pangalan at birthday.', 'ok');
                else say('Hindi pumasa ang ID. Tingnan ang dahilan sa ibaba at kunan ulit.', 'error');
            });
        }
    }

    function init() {
        const inputs = document.querySelectorAll('input[type="file"][data-id-camera]');
        if (!inputs.length) return;
        style();
        inputs.forEach(setup);
        window.addEventListener('pagehide', stopStream);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
})();
