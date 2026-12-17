/**
 * OSCA identity checks (runs in the browser; no images leave the device for these checks).
 *
 *  - Reads the uploaded valid ID with OCR. It passes only when the name AND the birthday match the form,
 *    and an ID card must be the chosen kind of ID. An ID birthday under 60 stops the registration.
 *  - Aliveness check on the camera selfie: the person turns their head to one side, then the other,
 *    so a printed photo or a picture on a screen does not pass. The selfie is not compared with the ID.
 */
(function () {
    'use strict';

    const TESSERACT_URL = 'https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js';
    const FACE_API_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/dist/face-api.js';
    const FACE_MODEL_URL = 'https://cdn.jsdelivr.net/npm/@vladmandic/face-api@1.7.13/model/';
    const MINIMUM_AGE = 60;
    const MAX_ID_TRIES = 3;
    const PLAUSIBLE_BIRTH_AGE = 40;
    const LIVENESS_SECONDS = 20;
    // An OSCA ID was issued after OSCA already verified the birthday, so only the name is compared.
    // Old OSCA cards print the birthday and the age together ("NOV. 04, 1954/64"), and the age is from the issue year.
    const OSCA_ID_TYPE = 'Senior Citizens ID (OSCA)';
    const nameOnlyId = (idType) => idType === OSCA_ID_TYPE;

    const MONTHS = {
        JAN: 1, JANUARY: 1, ENE: 1, ENERO: 1,
        FEB: 2, FEBRUARY: 2, PEB: 2, PEBRERO: 2,
        MAR: 3, MARCH: 3, MARSO: 3,
        APR: 4, APRIL: 4, ABR: 4, ABRIL: 4,
        MAY: 5, MAYO: 5,
        JUN: 6, JUNE: 6, HUN: 6, HUNYO: 6,
        JUL: 7, JULY: 7, HUL: 7, HULYO: 7,
        AUG: 8, AUGUST: 8, AGO: 8, AGOSTO: 8,
        SEP: 9, SEPT: 9, SEPTEMBER: 9, SETYEMBRE: 9,
        OCT: 10, OCTOBER: 10, OKT: 10, OKTUBRE: 10,
        NOV: 11, NOVEMBER: 11, NOBYEMBRE: 11,
        DEC: 12, DECEMBER: 12, DIS: 12, DISYEMBRE: 12,
    };
    const MONTH_NAMES = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    const scriptPromises = {};
    function loadScript(url) {
        if (!scriptPromises[url]) {
            scriptPromises[url] = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = url;
                script.async = true;
                script.onload = resolve;
                script.onerror = () => reject(new Error('Hindi ma-load ang ' + url));
                document.head.appendChild(script);
            });
        }
        return scriptPromises[url];
    }

    let faceApiReady = null;
    function loadFaceApi() {
        if (!faceApiReady) {
            faceApiReady = loadScript(FACE_API_URL).then(async () => {
                const api = window.faceapi;
                await Promise.all([
                    api.nets.tinyFaceDetector.loadFromUri(FACE_MODEL_URL),
                    api.nets.faceLandmark68Net.loadFromUri(FACE_MODEL_URL),
                ]);
                return api;
            });
            faceApiReady.catch(() => { faceApiReady = null; });
        }
        return faceApiReady;
    }

    function fileToImage(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const image = new Image();
            image.onload = () => resolve(image);
            image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('Hindi mabasa ang larawan.')); };
            image.src = url;
        });
    }

    const isImage = (file) => Boolean(file && /^image\//.test(file.type));

    /** Whether a picked photo shows a face at all. */
    async function hasFace(file) {
        if (!isImage(file)) return false;
        const api = await loadFaceApi();
        const image = await fileToImage(file);
        try {
            return Boolean(await api.detectSingleFace(image, new api.TinyFaceDetectorOptions({ inputSize: 512, scoreThreshold: 0.4 })));
        } finally {
            URL.revokeObjectURL(image.src);
        }
    }

    // ── Aliveness check ───────────────────────────────────────────────
    /** Where the nose sits between the two sides of the jaw: about 0.5 facing the camera, lower or higher when turned. */
    function turnRatio(landmarks) {
        const points = landmarks.positions;
        const left = points[0].x;
        const right = points[16].x;
        return right === left ? 0.5 : (points[30].x - left) / (right - left);
    }

    /**
     * Watches the camera while the person turns their head both ways, then faces the camera again.
     * Resolves { status: 'live' | 'not_live' | 'no_face' | 'not_checked' }. onHint(text) shows the next step.
     */
    async function runLiveness(video, onHint = () => {}) {
        let api;
        try {
            onHint('Inihahanda ang aliveness check…');
            api = await loadFaceApi();
        } catch (error) {
            console.error(error);
            return { status: 'not_checked' };
        }

        const options = new api.TinyFaceDetectorOptions({ inputSize: 224, scoreThreshold: 0.45 });
        const until = Date.now() + LIVENESS_SECONDS * 1000;
        let turnedOne = false;
        let turnedOther = false;
        let firstSide = null;
        let sawFace = false;

        while (Date.now() < until) {
            const result = await api.detectSingleFace(video, options).withFaceLandmarks();
            if (!result) {
                onHint('Ilagay ang buong mukha sa loob ng oval.');
            } else {
                sawFace = true;
                const ratio = turnRatio(result.landmarks);
                const side = ratio < 0.38 ? 'a' : (ratio > 0.62 ? 'b' : null);
                if (side && !firstSide) { firstSide = side; turnedOne = true; }
                if (side && firstSide && side !== firstSide) turnedOther = true;

                if (!turnedOne) onHint('Dahan-dahang ilingon ang ulo sa isang gilid.');
                else if (!turnedOther) onHint('Ngayon, ilingon naman sa kabilang gilid.');
                else if (Math.abs(ratio - 0.5) < 0.09) {
                    onHint('Salamat! Kinukunan na ang larawan…');
                    return { status: 'live' };
                } else onHint('Humarap muli nang diretso sa camera.');
            }
            await new Promise((resolve) => setTimeout(resolve, 120));
        }

        return { status: sawFace ? 'not_live' : 'no_face' };
    }

    // ── Reading the valid ID ──────────────────────────────────────────
    async function readIdText(file, turn = 0) {
        if (!isImage(file)) return null;
        await loadScript(TESSERACT_URL);
        const { data } = await window.Tesseract.recognize(turn ? await turned(file, turn) : file, 'eng');
        return data && data.text ? data.text : '';
    }

    /** The picture turned a quarter (90 or 270 degrees), for an ID photographed sideways. */
    async function turned(file, degrees) {
        const image = await fileToImage(file);
        const canvas = document.createElement('canvas');
        canvas.width = image.naturalHeight;
        canvas.height = image.naturalWidth;
        const context = canvas.getContext('2d');
        context.translate(canvas.width / 2, canvas.height / 2);
        context.rotate(degrees * Math.PI / 180);
        context.drawImage(image, -image.naturalWidth / 2, -image.naturalHeight / 2);
        URL.revokeObjectURL(image.src);
        return canvas;
    }

    const normalize = (value) => String(value || '')
        .normalize('NFD').replace(/[̀-ͯ]/g, '')
        .toUpperCase().replace(/[^A-Z0-9]+/g, ' ').trim();

    function editDistance(a, b) {
        const row = Array.from({ length: b.length + 1 }, (_, i) => i);
        for (let i = 1; i <= a.length; i++) {
            let previous = row[0];
            row[0] = i;
            for (let j = 1; j <= b.length; j++) {
                const current = row[j];
                row[j] = Math.min(row[j] + 1, row[j - 1] + 1, previous + (a[i - 1] === b[j - 1] ? 0 : 1));
                previous = current;
            }
        }
        return row[b.length];
    }

    /** Each name word must appear in the ID text (one OCR typo allowed for longer words). */
    function nameAppears(text, name) {
        const words = normalize(name).split(' ').filter((word) => word.length >= 2);
        if (!words.length) return false;
        const tokens = normalize(text).split(' ');
        return words.every((word) => tokens.some((token) =>
            token === word || (word.length >= 4 && Math.abs(token.length - word.length) <= 1 && editDistance(token, word) <= 1)
        ));
    }

    /** Dates found in the text as [y, m, d]; a date read day-first (less common on Philippine IDs) is marked as a second guess. */
    function datesInText(text) {
        const upper = normalize(text);
        const found = [];
        const add = (y, m, d, secondGuess = false) => {
            y = Number(y); m = Number(m); d = Number(d);
            const date = new Date(y, m - 1, d);
            if (y >= 1900 && y <= 2100 && date.getMonth() === m - 1 && date.getDate() === d) {
                const entry = [y, m, d];
                entry.secondGuess = secondGuess;
                found.push(entry);
            }
        };
        let match;
        const numeric = /\b(\d{1,4}) (\d{1,2}) (\d{1,4})\b/g;
        while ((match = numeric.exec(upper))) {
            const [, a, b, c] = match;
            if (a.length === 4) add(a, b, c);              // YYYY MM DD
            else if (c.length === 4) { add(c, a, b); add(c, b, a, Number(a) !== Number(b)); } // MM DD YYYY first, DD MM YYYY second
        }
        // The year may run into an age printed after it ("1954/64" read as "1954164"): the first 4 digits are the year.
        const monthFirst = /\b([A-Z]{3,9}) (\d{1,2}) (\d{4})(?:\d{1,3})?\b/g;
        while ((match = monthFirst.exec(upper))) if (MONTHS[match[1]]) add(match[3], MONTHS[match[1]], match[2]);
        const dayFirst = /\b(\d{1,2}) ([A-Z]{3,9}) (\d{4})\b/g;
        while ((match = dayFirst.exec(upper))) if (MONTHS[match[2]]) add(match[3], MONTHS[match[2]], match[1]);
        const yearFirst = /\b(\d{4}) ([A-Z]{3,9}) (\d{1,2})\b/g;
        while ((match = yearFirst.exec(upper))) if (MONTHS[match[2]]) add(match[1], MONTHS[match[2]], match[3]);
        return found;
    }

    function ageOn([y, m, d], today = new Date()) {
        let age = today.getFullYear() - y;
        if (today.getMonth() + 1 < m || (today.getMonth() + 1 === m && today.getDate() < d)) age--;
        return age;
    }

    const iso = ([y, m, d]) => `${y}-${String(m).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    const longDate = ([y, m, d]) => `${MONTH_NAMES[m - 1]} ${d}, ${y}`;

    /**
     * The birthday printed on the ID: the form's birthday when the ID shows it, otherwise the earliest
     * past date (issue and expiry dates come later than a birthday).
     */
    function birthdateOnId(text, formBirthdate) {
        const today = new Date();
        const past = datesInText(text).filter((date) => new Date(date[0], date[1] - 1, date[2]) <= today);
        const same = past.find((date) => iso(date) === formBirthdate);
        if (same) return same;
        // A date that would make the person younger than 40 is an issue or expiry date, not a senior's
        // birthday; using it would wrongly stop the registration as "under 60".
        const dates = past.filter((date) => ageOn(date, today) >= PLAUSIBLE_BIRTH_AGE);
        if (!dates.length) return null;
        const likely = dates.filter((date) => !date.secondGuess);
        return (likely.length ? likely : dates).reduce((earliest, date) => (iso(date) < iso(earliest) ? date : earliest));
    }

    /**
     * Words printed on each kind of ID, to tell that the picture really is that ID
     * (a PhilHealth form is not a PhilSys card). At least one must be read.
     */
    const ID_KEYWORDS = {
        'PhilSys / National ID': ['PAMBANSANG', 'PAGKAKAKILANLAN', 'PHILIPPINE IDENTIFICATION', 'PHILSYS', 'NATIONAL ID'],
        'UMID': ['UNIFIED', 'MULTI PURPOSE', 'UMID', 'CRN'],
        'Passport': ['PASSPORT', 'PASAPORTE'],
        "Driver's License": ['DRIVER', 'LICENSE', 'LAND TRANSPORTATION', 'LTO'],
        'GSIS ID': ['GSIS', 'GOVERNMENT SERVICE INSURANCE'],
        'SSS ID': ['SOCIAL SECURITY', 'SSS'],
        'PRC ID': ['PROFESSIONAL REGULATION', 'PRC'],
        'Postal ID': ['POSTAL', 'PHLPOST', 'PHILPOST', 'PHILIPPINE POSTAL'],
        "Voter's ID": ['COMMISSION ON ELECTIONS', 'COMELEC', 'VOTER'],
        "Voter's Certification": ['COMMISSION ON ELECTIONS', 'COMELEC', 'VOTER', 'CERTIFICATION'],
        'Senior Citizens ID (OSCA)': ['SENIOR CITIZEN', 'OSCA', 'SENIOR'],
        'PhilHealth ID': ['PHILHEALTH', 'PHILIPPINE HEALTH'],
        'PhilHealth MDR': ['PHILHEALTH', 'MEMBER DATA'],
        'NBI Clearance': ['NBI', 'NATIONAL BUREAU', 'CLEARANCE'],
        'Police Clearance': ['POLICE', 'PNP', 'CLEARANCE'],
        'Certificate of Late Registration of Birth (PSA)': ['BIRTH', 'PHILIPPINE STATISTICS', 'PSA', 'CIVIL REGISTRAR'],
        'Birth Certificate ng panganay na anak': ['BIRTH', 'LIVE BIRTH', 'CIVIL REGISTRAR', 'PSA'],
        'Marriage Certificate': ['MARRIAGE', 'CIVIL REGISTRAR'],
        'Baptismal Certificate': ['BAPTISM', 'BAPTISMAL', 'PARISH'],
        'NCIP Certification': ['NCIP', 'INDIGENOUS'],
        'NCMF Certification': ['NCMF', 'MUSLIM'],
    };

    /**
     * Paper documents (PSA, certificates, clearances): only the name and birthday have to match.
     * Every other kind is an ID card: the picture must also be that very ID (its own words are read).
     */
    const DOCUMENT_TYPES = [
        'Certificate of Late Registration of Birth (PSA)', 'Birth Certificate ng panganay na anak', 'Marriage Certificate',
        'Baptismal Certificate', 'NCIP Certification', 'NCMF Certification', "Voter's Certification", 'PhilHealth MDR',
        'NBI Clearance', 'Police Clearance', 'Joint Affidavit ng 2 disinterested persons', 'School o employment records',
        'Certificate of Membership (retirement / pension)',
    ];
    const isDocument = (idType) => DOCUMENT_TYPES.includes(idType);

    /** true: the ID's own words were read; false: none of them; null: no list for this kind of ID. */
    function idTypeMatches(text, idType) {
        const words = ID_KEYWORDS[idType];
        if (!words || !text) return null;
        const upper = normalize(text);
        return words.some((word) => upper.includes(normalize(word)));
    }

    function compareIdText(text, person) {
        const idDate = birthdateOnId(text, person.birthdate);
        return {
            typeMatch: idTypeMatches(text, person.idType),
            nameMatch: nameAppears(text, person.lastName) && nameAppears(text, person.firstName),
            birthdateMatch: Boolean(idDate) && iso(idDate) === person.birthdate,
            idBirthdate: idDate ? iso(idDate) : null,
            idBirthdateLabel: idDate ? longDate(idDate) : null,
            idAge: idDate ? ageOn(idDate) : null,
        };
    }

    /**
     * Where each kind of ID prints its number (read from the raw text, so dashes stay). The senior sees the
     * number and corrects it if the reading is wrong; one ID number can be used on one account only.
     */
    const ID_NUMBER_PATTERNS = {
        'PhilSys / National ID': /\b(\d{4}[\s-]\d{4}[\s-]\d{4}[\s-]\d{4}|\d{16})\b/,
        'UMID': /\b(\d{4}[\s-]?\d{7}[\s-]?\d)\b/,
        'SSS ID': /\b(\d{2}[\s-]?\d{7}[\s-]?\d)\b/,
        'GSIS ID': /\b(\d{4}[\s-]?\d{7}[\s-]?\d|\d{11})\b/,
        'PhilHealth ID': /\b(\d{2}[\s-]?\d{9}[\s-]?\d)\b/,
        "Driver's License": /\b([A-Z]\d{2}[\s-]?\d{2}[\s-]?\d{6})\b/,
        'Passport': /\b([A-Z]{1,2}\d{6,7}[A-Z]?)\b/,
    };
    const NUMBER_LABEL = /\b(?:PCN|CRN|PIN|PRN|VIN|SS\s*NO|ID\s*(?:NO|NUMBER)|LICEN[SC]E\s*(?:NO|NUMBER)|PASSPORT\s*NO|REG(?:ISTRATION)?\s*NO|CARD\s*NO)\b\.?\s*[:#.]?\s*([A-Z0-9][A-Z0-9 -]{4,40})/;

    /**
     * The number on an OSCA ID: after "OSCA ID No." / "ID No." / "Control No.", or, on old cards where the
     * label is printed under the number ("3794  OCT. 04, 2019" over "Control No.  Date Issued"), the first
     * number on the line above that is not part of a date. Digits only.
     */
    function oscaNumberOnId(text) {
        const lines = String(text || '').toUpperCase().split(/\n+/);
        const label = /\b(?:CONTROL|OSCA\s*ID|I\.?D\.?)\s*(?:NO|NUMBER|#)\b\.?\s*[:#.]?/;
        const withoutDates = (line) => line
            .replace(/\b[A-Z]{3,9}\.?\s*\d{1,2}\s*[,.]?\s*\d{4}(?:\s*\/\s*\d{1,3})?/g, ' ')
            .replace(/\b\d{1,2}\s*[\/-]\s*\d{1,2}\s*[\/-]\s*\d{2,4}\b/g, ' ');
        for (let i = 0; i < lines.length; i++) {
            const found = lines[i].match(label);
            if (!found) continue;
            const after = lines[i].slice(found.index + found[0].length).match(/^\s*(\d[\d -]*\d)/);
            if (after && after[1].replace(/\D/g, '').length >= 2) return after[1].replace(/\D/g, '');
            for (let j = i - 1; j >= Math.max(0, i - 2); j--) {
                const above = withoutDates(lines[j]).match(/\b(\d{2,12})\b/);
                if (above) return above[1];
            }
        }
        return '';
    }

    /** The ID number printed on an ID card, or '' when it cannot be read. Paper documents have none. */
    function idNumberOnId(text, idType) {
        if (!text || !idType || isDocument(idType)) return '';
        if (nameOnlyId(idType)) {
            const osca = oscaNumberOnId(text);
            if (osca) return osca;
        }
        const upper = String(text).toUpperCase().replace(/[–—]/g, '-');
        const pattern = ID_NUMBER_PATTERNS[idType];
        const match = pattern && upper.match(pattern);
        if (match) return match[1].trim().replace(/\s+/g, '-');
        const labelled = upper.match(NUMBER_LABEL);
        if (!labelled) return '';
        // The number is the run of tokens with digits right after the label.
        const parts = [];
        for (const token of labelled[1].trim().split(/\s+/)) {
            if (!/\d/.test(token) && token !== '-') break;
            if (token !== '-') parts.push(token);
        }
        const number = parts.join('-');
        return number.replace(/\D/g, '').length >= 5 ? number : '';
    }

    const EXPIRY_LABEL = /\b(?:EXPIRATION|EXPIRY|EXPIRES|EXP|VALID UNTIL|VALID THRU|VALID THROUGH|VALID TILL|VALIDITY)\b/g;
    const todayIso = () => iso([new Date().getFullYear(), new Date().getMonth() + 1, new Date().getDate()]);

    /**
     * The expiry date printed on an ID ({ iso, label }), or null. Only a date right after an expiry label is
     * taken, never the birthday; IDs without an expiry date (PhilSys, UMID) give null.
     */
    function expiryOnId(text, birthdate) {
        if (!text) return null;
        const upper = normalize(text);
        let match;
        let best = null;
        EXPIRY_LABEL.lastIndex = 0;
        while ((match = EXPIRY_LABEL.exec(upper))) {
            const after = upper.slice(match.index + match[0].length, match.index + match[0].length + 90);
            const date = datesInText(after).find((d) => !d.secondGuess && d[0] >= 1990 && iso(d) !== birthdate);
            if (date && (!best || iso(date) > iso(best))) best = date;
        }
        return best ? { iso: iso(best), label: longDate(best), expired: iso(best) < todayIso() } : null;
    }

    const ISSUED_LABEL = /\b(?:DATE (?:OF )?ISSU[A-Z]*|ISSUED(?: ON)?)\b/;

    /**
     * The Date Issued printed on an OSCA ID ({ iso, label }), or null. Old cards print the date over its label
     * ("5608  FEB. 20, 2026" over "Control No.  Date Issued"), so the line above the label is read too.
     * A birthday is never taken: only dates from 1990 up to today count.
     */
    // Old typewritten cards: OCR reads some digits as letters ("FEB .c0,2026" for "FEB. 20, 2026").
    const DIGIT_LOOKALIKES = { O: '0', o: '0', Q: '0', D: '0', I: '1', l: '1', i: '1', '|': '1', '!': '1', Z: '2', z: '2', c: '2', S: '5', s: '5', G: '6', b: '6', T: '7', B: '8', g: '9', q: '9' };
    const FUZZY_DATE = /\b(JAN|FEB|MAR|APR|MAY|JUN|JUL|AUG|SEPT?|OCT|NOV|DEC)[A-Z]*[\s.]*([0-9OoQDIli|!ZzcSsGbTBgq]{1,2})[\s.,]*((?:19|20)\d{2})\b/i;

    /** The same, read leniently, only on the lines around a "Date Issued" label. */
    function fuzzyIssued(rawLines, today) {
        const labelAt = rawLines.findIndex((line) => ISSUED_LABEL.test(normalize(line)));
        if (labelAt < 0) return null;
        for (const i of [labelAt, labelAt - 1, labelAt + 1]) {
            const match = (rawLines[i] || '').match(FUZZY_DATE);
            if (!match) continue;
            const day = Number(match[2].split('').map((ch) => DIGIT_LOOKALIKES[ch] ?? ch).join(''));
            const month = MONTHS[match[1].toUpperCase()] || MONTHS[match[1].toUpperCase().slice(0, 3)];
            const year = Number(match[3]);
            const date = new Date(year, month - 1, day);
            const found = [year, month, day];
            if (month && day && date.getMonth() === month - 1 && date.getDate() === day && year >= 1990 && iso(found) <= today) return found;
        }
        return null;
    }

    function issuedOnId(text) {
        if (!text) return null;
        const today = todayIso();
        const ok = (d) => !d.secondGuess && d[0] >= 1990 && iso(d) <= today;
        const first = (chunk) => (chunk ? datesInText(chunk).find(ok) : null) || null;
        const lines = String(text).split(/\n+/).map(normalize).filter(Boolean);
        let found = null;
        for (let i = 0; i < lines.length && !found; i++) {
            const label = lines[i].match(ISSUED_LABEL);
            if (!label) continue;
            found = first(lines[i].slice(label.index + label[0].length)) || first(lines[i - 1]) || first(lines[i + 1]) || first(lines[i].slice(0, label.index));
        }
        if (!found) found = fuzzyIssued(String(text).split(/\n+/), today);
        if (!found) {
            // No label read: only when the card shows one such date.
            const all = datesInText(lines.join(' ')).filter(ok);
            const distinct = [...new Set(all.map(iso))];
            if (distinct.length === 1) found = all[0];
        }
        return found ? { iso: iso(found), label: longDate(found) } : null;
    }

    // ── Registration panel ─────────────────────────────────────────────
    const STATUS_TEXT = {
        ocr: {
            matched: ['success', 'Tugma ang pangalan at birthday sa valid ID.'],
            name_matched: ['success', 'Tugma ang pangalan sa OSCA ID.'],
            name_mismatch: ['danger', 'Hindi tugma ang pangalan sa OSCA ID at sa form. Isulat ang pangalan gaya ng nasa OSCA ID.'],
            partial: ['danger', 'Isa lang ang tugma sa pangalan at birthday. Dapat tugma ang PAREHONG pangalan at birthday sa ID at sa form.'],
            mismatch: ['danger', 'Hindi tugma ang pangalan at birthday sa valid ID.'],
            unreadable: ['warning', 'Hindi malinaw na mabasa ang valid ID.'],
            underage: ['danger', 'Ayon sa birthday sa valid ID, wala pang 60 taong gulang. 60 pataas lang ang puwedeng mag-register. Kung mali ang pagbasa, kunan ulit nang mas malinaw ang ID.'],
            expired: ['danger', 'Expired na ang valid ID na ito. Gumamit ng ID na hindi pa expired.'],
            wrong_type: ['danger', 'Hindi ito ang napiling ID. Kung National ID ang pinili, National ID ang dapat kunan; kung UMID, UMID, at iba pa. Kunan ang mismong ID card, buo at maliwanag.'],
            not_checked: ['secondary', 'Wala pang larawan ng valid ID. Kunan ang ID para masuri agad.'],
        },
        face: {
            live: ['success', 'Pumasa sa aliveness check ang selfie.'],
            not_live: ['danger', 'Hindi pumasa sa aliveness check — kunan ulit at sundan ang nakasulat sa camera.'],
            uploaded: ['secondary', 'In-upload na larawan: walang aliveness check. Susuriin ito ng OSCA staff.'],
            no_face: ['warning', 'Walang malinaw na mukha sa selfie — kunan ulit.'],
            not_checked: ['secondary', 'Hindi pa nasuri ang selfie.'],
        },
    };
    const ICONS = { success: 'bi-check-circle-fill', warning: 'bi-exclamation-triangle-fill', danger: 'bi-x-octagon-fill', secondary: 'bi-dash-circle', info: 'bi-hourglass-split' };

    function ensureStyles() {
        if (document.getElementById('osca-idcheck-styles')) return;
        const style = document.createElement('style');
        style.id = 'osca-idcheck-styles';
        style.textContent = `
            .osca-idcheck { padding: 12px 14px; border: 1px solid #dbe5dc; border-radius: 10px; background: #f3f8f3; }
            .osca-idcheck-head { margin-bottom: 6px; color: #123015; font-size: .86rem; font-weight: 800; }
            .osca-idcheck-head i { color: #d97706; }
            .osca-idcheck-line { display: flex; gap: 8px; align-items: flex-start; font-size: .86rem; font-weight: 600; line-height: 1.45; }
            .osca-idcheck-line + .osca-idcheck-line { margin-top: 4px; }
            .osca-idcheck-line i { margin-top: 2px; }
            .osca-idcheck-use { margin-left: 6px; padding: 2px 8px; border: 1px solid #225026; border-radius: 4px; background: #fff; color: #225026; font-size: .78rem; font-weight: 700; }
        `;
        document.head.appendChild(style);
    }

    /** requirePass: the form is not sent until the ID and camera aliveness checks pass. */
    function attachRegistrationCheck({ form, photoInput, idInput, panel, person, requirePass = false }) {
        if (!form || !photoInput || !idInput) return null;
        ensureStyles();

        const hidden = {};
        ['id_ocr_status', 'id_ocr_name_match', 'id_ocr_birthdate_match', 'id_ocr_birthdate', 'face_match_status', 'id_check_attempts']
            .forEach((name) => {
                const input = form.querySelector(`input[type="hidden"][name="${name}"]`) || Object.assign(document.createElement('input'), { type: 'hidden', name });
                form.appendChild(input);
                hidden[name] = input;
            });

        const state = { ocr: 'not_checked', face: 'not_checked', running: null, idText: null, id: null, live: null, attempts: 0 };
        const typeSelect = form.querySelector('[name="valid_id_type"]');
        const numberField = form.querySelector('[data-valid-id-number]');
        const expiryField = form.querySelector('[data-valid-id-expiry]');
        const personWithType = () => ({ ...person(), idType: typeSelect ? typeSelect.value : '' });
        const escape = (value) => String(value).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

        function render(extra) {
            if (!panel) return;
            const line = (tone, text) => `<div class="osca-idcheck-line text-${tone === 'secondary' ? 'muted' : tone}"><i class="bi ${ICONS[tone]}" aria-hidden="true"></i><span>${text}</span></div>`;
            if (extra) {
                panel.innerHTML = line('info', escape(extra));
                return;
            }
            const nameOnly = nameOnlyId(personWithType().idType);
            const ocrLine = nameOnly && state.ocr === 'matched' ? 'name_matched'
                : (nameOnly && state.ocr === 'mismatch' ? 'name_mismatch' : state.ocr);
            let html = line(...STATUS_TEXT.ocr[ocrLine]);
            if (state.id && state.id.expiry) {
                html += line(state.id.expiry.expired ? 'danger' : 'success', `Expiry ng ID: ${escape(state.id.expiry.label)}`);
            }
            if (state.id && state.id.idBirthdate && !nameOnly) {
                const differs = !state.id.birthdateMatch && state.id.idAge >= MINIMUM_AGE;
                html += line(state.id.idAge >= MINIMUM_AGE ? 'success' : 'danger',
                    `Birthday sa ID: ${escape(state.id.idBirthdateLabel)} (${state.id.idAge} taong gulang)`
                    + (differs ? ` <button type="button" class="osca-idcheck-use" data-use-id-birthdate>Gamitin ito sa form</button>` : ''));
            }
            if (state.ocr === 'matched' && needsOscaNumber()) {
                html += /\d/.test(numberField.value)
                    ? line('success', `OSCA ID number na nabasa: ${escape(numberField.value)}`)
                    : line('danger', 'Hindi nabasa ang OSCA ID number sa card. Kunan ulit nang malinaw at buo ang harap ng OSCA ID.');
            }
            html += line(...STATUS_TEXT.face[state.face]);
            panel.innerHTML = html;
        }

        function birthdateField() {
            return form.querySelector('[name="birthdate"]');
        }

        /** Compares the ID text read earlier with the form, without reading the ID again. */
        function compare() {
            if (!state.idText) return;
            state.id = compareIdText(state.idText, personWithType());
            const type = personWithType().idType;
            state.id.expiry = expiryOnId(state.idText, person().birthdate);
            if (expiryField) expiryField.value = state.id.expiry ? state.id.expiry.iso : '';
            // The number read from the ID fills the field, unless the senior typed their own.
            const number = idNumberOnId(state.idText, type);
            if (numberField && (!numberField.value || numberField.value === numberField.dataset.read)) {
                numberField.value = number;
                numberField.dataset.read = number;
            }
            // The Date Issued on an OSCA ID goes on the digital ID (OSCA or the Barangay still compares it with the card).
            const issuedField = form.querySelector('[data-valid-id-issued]');
            if (issuedField) issuedField.value = nameOnlyId(type) ? ((issuedOnId(state.idText) || {}).iso || '') : '';
            if (nameOnlyId(type)) {
                // OSCA ID: the card itself is the proof of age; the name has to match. No expiry on it.
                if (expiryField) expiryField.value = '';
                state.ocr = state.id.typeMatch === false ? 'wrong_type' : (state.id.nameMatch ? 'matched' : 'mismatch');
            } else if (state.id.idAge !== null && state.id.idAge < MINIMUM_AGE) {
                state.ocr = 'underage';
            } else if (state.id.expiry && state.id.expiry.expired) {
                state.ocr = 'expired';
            } else if (!isDocument(personWithType().idType) && state.id.typeMatch !== true) {
                // An ID card must really be the chosen ID (a National ID for "National ID", and so on).
                state.ocr = 'wrong_type';
            } else {
                state.ocr = state.id.nameMatch && state.id.birthdateMatch ? 'matched' : (state.id.nameMatch || state.id.birthdateMatch ? 'partial' : 'mismatch');
            }
            hidden.id_ocr_name_match.value = state.id.nameMatch ? '1' : '0';
            hidden.id_ocr_birthdate_match.value = state.id.birthdateMatch ? '1' : '0';
            hidden.id_ocr_birthdate.value = state.id.idBirthdate || '';
            hidden.id_ocr_status.value = state.ocr;
        }

        async function run() {
            const photo = photoInput.files && photoInput.files[0];
            const idFile = idInput.files && idInput.files[0];
            if (!photo && !idFile) return;
            render('Sinusuri ang valid ID at selfie… (maaaring tumagal nang ilang segundo)');

            try {
                state.idText = null;
                state.id = null;
                hidden.id_ocr_birthdate.value = '';
                if (expiryField) expiryField.value = '';
                if (isImage(idFile)) {
                    state.attempts++;
                    hidden.id_check_attempts.value = String(state.attempts);
                    let text = await readIdText(idFile);
                    // A sideways picture reads as noise: try it turned both ways and keep the reading that has the name.
                    const p = person();
                    const hasName = (value) => value && nameAppears(value, p.lastName) && nameAppears(value, p.firstName);
                    if (!hasName(text)) {
                        for (const degrees of [90, 270]) {
                            const other = await readIdText(idFile, degrees);
                            if (hasName(other) || normalize(other).length > normalize(text).length * 1.5) text = other;
                            if (hasName(text)) break;
                        }
                    }
                    if (!text || normalize(text).length < 20) {
                        state.ocr = 'unreadable';
                        hidden.id_ocr_name_match.value = '0';
                        hidden.id_ocr_birthdate_match.value = '0';
                    } else {
                        state.idText = text;
                        compare();
                    }
                } else {
                    state.ocr = 'not_checked';
                }
            } catch (error) {
                console.error(error);
                state.ocr = 'not_checked';
            }

            try {
                if (!photo) {
                    state.face = 'not_checked';
                } else if (state.live) {
                    state.face = state.live;          // from the camera aliveness check
                } else {
                    state.face = (await hasFace(photo)) ? 'uploaded' : 'no_face';
                }
            } catch (error) {
                console.error(error);
                state.face = state.live || 'uploaded';
            }

            hidden.id_ocr_status.value = state.ocr;
            hidden.face_match_status.value = state.face;
            render();
            form.dispatchEvent(new CustomEvent('osca:idcheck', { detail: { ocr: state.ocr, face: state.face, attempts: state.attempts, ok: identityOk() } }));
        }

        /**
         * The ID passed only when BOTH the name and the birthday match, and (for an ID card) the picture is the
         * chosen ID. There is no way around it: after several tries the senior is asked to register in person.
         */
        function idFailMessage() {
            if (state.ocr === 'not_checked' || !state.attempts) return 'Kunan muna ng larawan ang iyong valid ID gamit ang camera.';
            if (state.ocr === 'matched' && needsOscaNumber()) return 'Hindi nabasa ang OSCA ID number sa card. Kunan ulit nang malinaw at buo ang harap ng OSCA ID.';
            const key = nameOnlyId(personWithType().idType) && state.ocr === 'mismatch' ? 'name_mismatch' : state.ocr;
            const reason = STATUS_TEXT.ocr[key] ? STATUS_TEXT.ocr[key][1] : 'Hindi pa pumasa ang valid ID.';
            if (state.attempts >= MAX_ID_TRIES) {
                return reason + ' Kung hindi pa rin pumapasa, pumunta sa inyong Barangay o sa OSCA office dala ang orihinal na ID para ma-register nang personal.';
            }
            return reason + ' Kunan ulit ang ID nang malinaw, buo at maliwanag.';
        }

        // An OSCA member not in the list: the OSCA ID number has to be read from the card.
        function needsOscaNumber() { return Boolean(numberField && numberField.hasAttribute('data-osca-number')); }

        function idOk() {
            return state.ocr === 'matched' && (!needsOscaNumber() || /\d/.test(numberField.value));
        }

        function identityOk() {
            return idOk()
                && state.face === 'live'
                && state.live === 'live'
                && Boolean(photoInput.files && photoInput.files.length);
        }

        function identityFailMessage() {
            if (!idOk()) return idFailMessage();
            return 'Kailangan pumasa sa face aliveness check gamit ang camera. Sundan ang galaw na hinihingi, saka kunan muli ang selfie.';
        }

        function recheck() {
            state.running = run().finally(() => { state.running = null; });
            return state.running;
        }

        photoInput.addEventListener('change', recheck);
        idInput.addEventListener('change', recheck);
        // Edited identity fields are compared again with the ID already read.
        form.addEventListener('change', (event) => {
            if (['first_name', 'last_name', 'birthdate', 'valid_id_type'].includes(event.target.name) && state.idText) {
                compare(); render();
                form.dispatchEvent(new CustomEvent('osca:idcheck', { detail: { ocr: state.ocr, face: state.face, attempts: state.attempts, ok: identityOk() } }));
            }
        });
        if (panel) {
            panel.addEventListener('click', (event) => {
                if (!event.target.closest('[data-use-id-birthdate]') || !state.id || !birthdateField()) return;
                const field = birthdateField();
                field.value = state.id.idBirthdate;
                field.dispatchEvent(new Event('input', { bubbles: true }));
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
        }

        const showMessage = (text) => (typeof window.oscaMessage === 'function' ? window.oscaMessage(text) : window.alert(text));

        // Give a running check time to finish; an ID birthday under 60 stops the registration.
        form.addEventListener('submit', (event) => {
            if (event.submitter && event.submitter.name === 'otp_action') return;

            if (state.running && !form.dataset.identityWaited) {
                event.preventDefault();
                event.stopImmediatePropagation();
                render('Tinatapos ang pagsusuri bago i-submit…');
                const timeout = new Promise((resolve) => setTimeout(resolve, 25000));
                Promise.race([state.running, timeout]).finally(() => {
                    form.dataset.identityWaited = '1';
                    form.requestSubmit ? form.requestSubmit(event.submitter || undefined) : form.submit();
                });
                return;
            }
            delete form.dataset.identityWaited;
            if (state.ocr === 'underage' || state.ocr === 'expired') {
                event.preventDefault();
                event.stopImmediatePropagation();
                render();
                showMessage(STATUS_TEXT.ocr[state.ocr][1]);
                return;
            }
            if (requirePass && !identityOk()) {
                event.preventDefault();
                event.stopImmediatePropagation();
                render();
                showMessage(identityFailMessage());
            }
        }, true);

        hidden.id_ocr_status.value = state.ocr;
        hidden.face_match_status.value = state.face;
        render();

        return {
            recheck,
            /** Whether the valid ID and live camera aliveness check passed. */
            idOk,
            idFailMessage,
            identityOk,
            identityFailMessage,
            idStatus() { return { ocr: state.ocr, attempts: state.attempts, running: !!state.running }; },
            /** The camera aliveness result for the next photo ('live', 'not_live', ...), or null for a picked file. */
            setLive(status) { state.live = status || null; },
        };
    }

    window.OscaIdentity = {
        loadFaceApi,
        runLiveness,
        compareIdText,
        idNumberOnId,
        expiryOnId,
        issuedOnId,
        attachRegistrationCheck,
    };
})();
