// Vietnamese messages for the browser's own form checks (phase 37), whatever the browser language.
// On "invalid" (capture) the field gets a Vietnamese setCustomValidity message built from its validity and the
// name in its <label>; typing again clears it so the browser checks anew. A field may give its own wording in
// data-error-pattern (or a Vietnamese title) for patternMismatch. The server remains the final check.
// File inputs marked data-file-input show "Chọn tệp" / "Chưa chọn tệp" / the file name in Vietnamese.
(root => {
    'use strict';
    const number = value => new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 6}).format(Number(value));
    // Field name: its <label>, else aria-label, else placeholder; without "*" or ":" and starting lower-case
    // inside a sentence ("Vui lòng nhập họ và tên.").
    function fieldName(field) {
        const label = (field.labels && field.labels[0]) || field.closest('label');
        let text = label ? label.textContent : (field.getAttribute('aria-label') || field.getAttribute('placeholder') || '');
        text = text.replace(/\(bắt buộc\)/g, '').replace(/[*:]/g, '').replace(/\s+/g, ' ').trim();
        return text || 'trường này';
    }
    const lower = text => text.charAt(0).toLocaleLowerCase('vi-VN') + text.slice(1);
    const upper = text => text.charAt(0).toLocaleUpperCase('vi-VN') + text.slice(1);
    function message(field) {
        const v = field.validity, name = fieldName(field), type = (field.type || '').toLowerCase();
        if (v.valueMissing) {
            if (type === 'checkbox') return 'Vui lòng đánh dấu ô này.';
            if (type === 'radio') return 'Vui lòng chọn một mục.';
            if (type === 'file') return 'Vui lòng chọn tệp.';
            if (field.tagName === 'SELECT') return `Vui lòng chọn ${lower(name)}.`;
            return `Vui lòng nhập ${lower(name)}.`;
        }
        if (v.badInput) return 'Vui lòng nhập số.';
        if (v.typeMismatch) {
            if (type === 'email') return 'Email không hợp lệ, ví dụ: ten@email.com.';
            if (type === 'url') return 'Đường dẫn không hợp lệ.';
            return `${upper(name)} không đúng định dạng.`;
        }
        if (v.rangeUnderflow) return `${upper(name)} phải lớn hơn hoặc bằng ${number(field.min)}.`;
        if (v.rangeOverflow) return `${upper(name)} phải nhỏ hơn hoặc bằng ${number(field.max)}.`;
        if (v.stepMismatch) {
            const step = Number(field.step || 1);
            return Number.isInteger(step) && step === 1 ? `${upper(name)} phải là số nguyên.` : `${upper(name)} phải là bội số của ${number(step)}.`;
        }
        // Phase 39: a field may give one wording for both length limits (data-error-length).
        if ((v.tooShort || v.tooLong) && field.dataset.errorLength) return field.dataset.errorLength;
        if (v.tooShort) return `${upper(name)} phải có ít nhất ${number(field.minLength)} ký tự.`;
        if (v.tooLong) return `${upper(name)} chỉ được tối đa ${number(field.maxLength)} ký tự.`;
        if (v.patternMismatch) return field.dataset.errorPattern || field.title || `${upper(name)} không đúng định dạng.`;
        return `${upper(name)} không hợp lệ.`;
    }
    // Phone number as it will be saved (phase 39, same rule as Core\Phone::normalize): spaces, dots and dashes
    // dropped, "+84" / "84" at the start becomes "0"; a lone "+" or "+8" is kept while the user types "+84".
    function phone(text) {
        let value = String(text).replace(/[\s.\-]/g, '');
        if (value.startsWith('+84')) value = '0' + value.slice(3);
        else if (value.startsWith('84')) value = '0' + value.slice(2);
        return /^\+8?$/.test(value) ? value : value.replace(/\D/g, '');
    }
    root.MotoPartsFormMessages = Object.freeze({message, fieldName, phone});
    if (typeof document === 'undefined') return;
    // AdminLTE (vendor, not edited) adds English screen-reader text at DOMContentLoaded unless it finds its
    // own markers: a hidden "(required)" in required labels, "Navigation n" on unlabeled navs and spoken
    // "Error in …" on invalid fields. This deferred script runs earlier and puts Vietnamese markers in place.
    document.querySelectorAll('input[required], select[required], textarea[required]').forEach(field => {
        const label = field.labels && field.labels[0];
        if (label && !label.querySelector('.required-indicator')) {
            const mark = document.createElement('span');
            mark.className = 'required-indicator visually-hidden';
            mark.textContent = ' (bắt buộc)';
            label.append(mark);
        }
    });
    document.querySelectorAll('input, select, textarea').forEach(field => field.classList.add('disable-adminlte-validations'));
    document.querySelectorAll('.navbar-nav, .nav').forEach(nav => {
        if (nav.tagName !== 'UL' && nav.tagName !== 'OL' && !nav.hasAttribute('aria-label')) nav.setAttribute('aria-label', 'Điều hướng');
    });
    const isField = el => el instanceof HTMLInputElement || el instanceof HTMLSelectElement || el instanceof HTMLTextAreaElement;
    // "Nhập lại mật khẩu" (data-match="<id of the first field>"): different values are an error of its own.
    const matchMessage = field => {
        const other = field.dataset.match ? document.getElementById(field.dataset.match) : null;
        return other && field.value !== '' && field.value !== other.value ? (field.dataset.errorMatch || `${upper(fieldName(field))} không khớp.`) : '';
    };
    const syncMatches = () => document.querySelectorAll('[data-match]').forEach(field => {
        field.setCustomValidity('');
        if (field.validity.valid) field.setCustomValidity(matchMessage(field));
    });
    document.addEventListener('invalid', event => {
        const field = event.target;
        if (!isField(field)) return;
        field.setCustomValidity('');
        if (!field.validity.valid) field.setCustomValidity(message(field));
        else if (matchMessage(field)) field.setCustomValidity(matchMessage(field));
    }, true);
    const clear = event => { if (isField(event.target)) { event.target.setCustomValidity(''); syncMatches(); } };
    document.addEventListener('input', clear, true);
    document.addEventListener('change', clear, true);
    // Phone fields (data-phone, maxlength 10): typed or pasted text is reduced to the saved form at once, so
    // "0912 345 678" or "+84912345678" pasted into the box becomes "0912345678" instead of being cut at 10 characters.
    document.querySelectorAll('input[data-phone]').forEach(input => {
        const max = input.maxLength > 0 ? input.maxLength : 10;
        const apply = value => {
            const next = phone(value).slice(0, max);
            if (next !== input.value) { input.value = next; input.setSelectionRange(next.length, next.length); }
        };
        input.addEventListener('paste', event => {
            const pasted = event.clipboardData ? event.clipboardData.getData('text') : '';
            event.preventDefault();
            const start = input.selectionStart ?? input.value.length, end = input.selectionEnd ?? input.value.length;
            apply(input.value.slice(0, start) + pasted + input.value.slice(end));
            input.dispatchEvent(new Event('input', {bubbles: true}));
        });
        input.addEventListener('input', () => apply(input.value));
    });
    // File inputs: Vietnamese button and file name instead of the browser's own (language-dependent) texts.
    document.querySelectorAll('[data-file-input]').forEach(box => {
        const input = box.querySelector('input[type="file"]'), name = box.querySelector('[data-file-name]');
        if (!input || !name) return;
        input.addEventListener('change', () => {
            name.textContent = input.files && input.files.length ? [...input.files].map(file => file.name).join(', ') : 'Chưa chọn tệp';
        });
    });
})(globalThis);
