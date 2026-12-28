// Date boxes typed as dd/mm/yyyy (phase 36), the same text as MotoParts\App\Core\DateFormat in PHP.
// - Typing digits inserts the slashes ("21112026" → "21/11/2026"); deleting never re-inserts them, so the
//   caret does not jump.
// - The calendar button opens the browser's own picker through a hidden <input type="date"> (showPicker);
//   the chosen day is written back as dd/mm/yyyy. Without showPicker the button stays hidden.
// The server (DateFormat::parseInput) remains the final check.
(root => {
    'use strict';
    const pad = n => String(n).padStart(2, '0');
    // "2026-11-21" → "21/11/2026"; anything else → "".
    function fromIso(value) {
        const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value || '');
        return m ? `${m[3]}/${m[2]}/${m[1]}` : '';
    }
    // "21/11/2026" or "1/2/2026" → "2026-11-21" when the day exists; otherwise "".
    function toIso(value) {
        const m = /^(\d{1,2})\/(\d{1,2})\/(\d{4})$/.exec((value || '').trim());
        if (!m) return '';
        const [day, month, year] = [Number(m[1]), Number(m[2]), Number(m[3])];
        const date = new Date(Date.UTC(year, month - 1, day));
        return date.getUTCFullYear() === year && date.getUTCMonth() === month - 1 && date.getUTCDate() === day ? `${year}-${pad(month)}-${pad(day)}` : '';
    }
    // Digits (at most 8) → "dd", "dd/mm", "dd/mm/yyyy" as they are typed.
    function mask(value) {
        const digits = value.replace(/\D/g, '').slice(0, 8);
        return [digits.slice(0, 2), digits.slice(2, 4), digits.slice(4)].filter(Boolean).join('/');
    }
    root.MotoPartsDate = Object.freeze({fromIso, toIso, mask});
    if (typeof document === 'undefined') return;

    function setup(field) {
        const text = field.querySelector('[data-date-text]');
        const button = field.querySelector('[data-date-button]');
        const native = field.querySelector('[data-date-native]');
        if (!text) return;
        text.addEventListener('input', event => {
            if (!/^insert/.test(event.inputType || 'insertText')) return; // deleting: leave the text alone
            const caret = text.selectionStart ?? text.value.length;
            const digitsBefore = text.value.slice(0, caret).replace(/\D/g, '').length;
            const masked = mask(text.value);
            if (masked === text.value) return;
            text.value = masked;
            // Put the caret after the same number of digits (after the slash that follows them).
            let position = 0, seen = 0;
            while (position < masked.length && seen < digitsBefore) { if (/\d/.test(masked[position])) seen++; position++; }
            if (masked[position] === '/' && seen === digitsBefore && position === masked.length - 1) position++;
            text.setSelectionRange(position, position);
        });
        if (!button || !native || typeof native.showPicker !== 'function') return;
        button.hidden = false;
        button.addEventListener('click', () => {
            native.value = toIso(text.value);
            try { native.showPicker(); } catch (error) { text.focus(); }
        });
        native.addEventListener('change', () => {
            const value = fromIso(native.value);
            if (value) text.value = value;
            text.focus();
        });
    }
    document.querySelectorAll('[data-date-field]').forEach(setup);
})(globalThis);
