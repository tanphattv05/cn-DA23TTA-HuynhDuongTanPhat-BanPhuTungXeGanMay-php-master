// The one money format of the website, identical to MotoParts\App\Core\Money::format() in PHP:
// "350.000 ₫" — dot thousands separator, no decimals (rounded half away from zero), a no-break space
// (U+00A0), then "₫" (U+20AB). "0 ₫", "-50.000 ₫". Used by every price the browser updates.
// Phase 48: short(amount) is the shortened form for chart axes — "1,2 tr ₫", "350 nghìn ₫", "2,5 tỷ ₫" (one
// decimal at most, no-break spaces), format() below 1.000; integer(n) writes a count with dots ("1.000"), not money.
(root => {
    'use strict';
    const digits = new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 0});
    const oneDecimal = new Intl.NumberFormat('vi-VN', {maximumFractionDigits: 1});
    const number = amount => {
        const value = Number(amount);
        if (!Number.isFinite(value)) throw new TypeError('Số tiền phải là số.');
        return value;
    };
    function format(amount) {
        const value = number(amount);
        const rounded = Math.sign(value) * Math.round(Math.abs(value));
        return digits.format(rounded === 0 ? 0 : rounded) + ' ₫';
    }
    function short(amount) {
        const value = number(amount), abs = Math.abs(value);
        if (abs < 1e3) return format(value);
        const units = [[1e3, 'nghìn'], [1e6, 'tr'], [1e9, 'tỷ']];
        let i = abs >= 1e9 ? 2 : abs >= 1e6 ? 1 : 0;
        // 999.950 would show as 1.000 nghìn: use the next unit (1 tr) instead.
        if (i < 2 && Math.round(abs / units[i][0] * 10) >= 10000) i++;
        return oneDecimal.format(value / units[i][0]) + ' ' + units[i][1] + ' ₫';
    }
    function integer(count) {
        const value = Math.round(number(count));
        return digits.format(value === 0 ? 0 : value);
    }
    root.MotoPartsMoney = Object.freeze({format, short, integer});
})(globalThis);
