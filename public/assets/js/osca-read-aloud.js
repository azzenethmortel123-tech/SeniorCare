/*
 * "Basahin nang malakas" for the senior portal.
 * Adds a speaker button to every [data-sc-read] block; it reads the block's text aloud with a voice
 * installed on the phone or computer itself (localService). Online voices are never used, so the
 * text does not leave the device. With no such voice, no button is shown.
 *
 *   data-sc-read            the block to read
 *   data-sc-read-slot       (inside it) where the button goes; default: end of the block
 *   data-sc-read-skip       (inside it) parts that are not read (buttons and forms are never read)
 */
(() => {
    const synth = window.speechSynthesis;
    if (!synth || typeof window.SpeechSynthesisUtterance !== 'function') return;

    const root = document.documentElement;
    const lang = (root.lang || 'tl').toLowerCase();
    const labels = lang.startsWith('en')
        ? { read: 'Read aloud', stop: 'Stop' }
        : { read: 'Basahin', stop: 'Ihinto' };

    function pickVoice() {
        const local = synth.getVoices().filter((v) => v.localService);
        const by = (prefixes) => local.find((v) => prefixes.some((p) => v.lang.toLowerCase().replace('_', '-').startsWith(p)));
        return lang.startsWith('en') ? (by(['en-ph']) || by(['en'])) : (by(['fil', 'tl']) || by(['en-ph']) || by(['en']));
    }

    function textOf(block) {
        const copy = block.cloneNode(true);
        copy.querySelectorAll('button, form, dialog, script, style, select, input, textarea, [data-sc-read-skip], [aria-hidden="true"], .sc-read-btn').forEach((el) => el.remove());
        copy.querySelectorAll('br, li, p, div, h1, h2, h3, h4, strong, small, span').forEach((el) => el.append(' '));
        return copy.textContent.replace(/₱/g, ' piso ').replace(/\s+/g, ' ').trim();
    }

    // Long text is read in pieces: some browsers stop a single long utterance after a few seconds.
    function pieces(text) {
        const parts = text.match(/[^.!?;]+[.!?;]*/g) || [text];
        const out = [];
        let current = '';
        parts.forEach((part) => {
            if ((current + part).length > 180 && current) { out.push(current); current = ''; }
            current += part;
        });
        if (current.trim()) out.push(current);
        return out;
    }

    let playing = null;
    function stop() {
        synth.cancel();
        if (playing) setState(playing, false);
        playing = null;
    }
    function setState(btn, on) {
        btn.setAttribute('aria-pressed', String(on));
        btn.innerHTML = '<i class="bi ' + (on ? 'bi-stop-circle' : 'bi-volume-up') + '" aria-hidden="true"></i> ' + (on ? labels.stop : labels.read);
    }

    function speak(btn, block, voice) {
        const wasMine = playing === btn;
        stop();
        if (wasMine) return;
        const text = textOf(block);
        if (!text) return;
        playing = btn;
        setState(btn, true);
        const queue = pieces(text);
        queue.forEach((piece, i) => {
            const u = new SpeechSynthesisUtterance(piece);
            u.voice = voice;
            u.lang = voice.lang;
            u.rate = 0.9;
            if (i === queue.length - 1) u.onend = () => { if (playing === btn) { setState(btn, false); playing = null; } };
            u.onerror = () => { if (playing === btn) { setState(btn, false); playing = null; } };
            synth.speak(u);
        });
    }

    function setup() {
        const voice = pickVoice();
        if (!voice) return false;
        document.querySelectorAll('[data-sc-read]').forEach((block) => {
            if (block.querySelector(':scope .sc-read-btn')) return;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'sc-read-btn';
            setState(btn, false);
            btn.addEventListener('click', () => speak(btn, block, voice));
            (block.querySelector('[data-sc-read-slot]') || block).appendChild(btn);
        });
        window.addEventListener('pagehide', stop);
        return true;
    }

    // Voices load late on some browsers.
    if (!setup()) {
        let done = false;
        const retry = () => { if (!done && setup()) done = true; };
        synth.addEventListener?.('voiceschanged', retry);
        setTimeout(retry, 1200);
    }
})();
