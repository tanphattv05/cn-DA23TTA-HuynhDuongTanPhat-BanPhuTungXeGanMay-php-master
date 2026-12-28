// Phase 62 / 62.1 / 62.2: cart tick boxes and self-saving quantities.
// - Nothing is ticked when the page opens (except the lines kept by the last "Xóa"). "Tổng cộng" shows the total of
//   the ticked lines only; "Chọn tất cả" ticks or clears every line and ticks itself when every line is ticked;
//   "Tiến hành thanh toán" is disabled, with the hint shown, while nothing is ticked.
// - A quantity box saves itself on change (debounced 400 ms for repeated arrow clicks): POST with the cart CSRF
//   token to cart-quantity.php, which answers with the quantity really saved (lowered to the stock if needed).
//   While a save is running "Tiến hành thanh toán" is disabled. An invalid value is not sent: the box goes back.
// - "Xóa" posts the ticked IDs (keep[]) so the server ticks them again after the reload.
// The server recomputes everything at checkout from the saved cart: the numbers here are display only.
'use strict';
(() => {
    const boxes = [...document.querySelectorAll('[data-cart-select]')];
    const all = document.querySelector('[data-cart-select-all]');
    const total = document.querySelector('[data-cart-total]');
    const button = document.querySelector('[data-cart-checkout]');
    const hint = document.querySelector('[data-cart-hint]');
    const table = document.querySelector('[data-cart-quantity-url]');
    const csrf = document.querySelector('#cart-checkout input[name="csrf_token"]');
    const badge = document.querySelector('.navbar a[href$="/pages/cart.php"] .badge');
    if (!boxes.length || !all || !total || !button || !globalThis.MotoPartsMoney) return;
    let saving = 0;
    const refresh = () => {
        const ticked = boxes.filter(box => box.checked);
        const sum = ticked.reduce((amount, box) => amount + Number(box.dataset.subtotal || 0), 0);
        total.textContent = MotoPartsMoney.format(sum);
        all.checked = ticked.length === boxes.length;
        all.indeterminate = ticked.length > 0 && ticked.length < boxes.length;
        button.disabled = ticked.length === 0 || saving > 0;
        if (hint) hint.hidden = ticked.length > 0;
    };
    all.addEventListener('change', () => { boxes.forEach(box => { box.checked = all.checked; }); refresh(); });
    boxes.forEach(box => box.addEventListener('change', refresh));
    // Never check out while a quantity is being saved.
    document.getElementById('cart-checkout')?.addEventListener('submit', event => { if (saving > 0) event.preventDefault(); });

    // Self-saving quantities.
    const integer = value => /^[1-9][0-9]{0,9}$/.test(value) ? Number(value) : null;
    const showLine = (input, quantity, subtotal, subtotalText) => {
        const id = input.dataset.id;
        input.value = String(quantity);
        input.dataset.saved = String(quantity);
        const cell = document.querySelector(`[data-cart-subtotal="${id}"]`);
        if (cell && subtotalText) cell.textContent = subtotalText;
        const box = document.getElementById(`cart-select-${id}`);
        if (box) box.dataset.subtotal = String(subtotal);
    };
    const save = async (input, error) => {
        const quantity = integer(input.value.trim());
        if (quantity === null) {
            input.value = input.dataset.saved;
            error.textContent = 'Số lượng phải là số nguyên từ 1 trở lên.';
            return;
        }
        if (String(quantity) === input.dataset.saved) { error.textContent = ''; return; }
        saving++; refresh();
        try {
            const body = new URLSearchParams({csrf_token: csrf ? csrf.value : '', id: input.dataset.id, quantity: String(quantity)});
            const response = await fetch(table.dataset.cartQuantityUrl, {method: 'POST', body, credentials: 'same-origin', headers: {Accept: 'application/json'}});
            const data = await response.json();
            if (!data.ok) {
                if (Number.isInteger(data.quantity)) showLine(input, data.quantity, data.quantity * Number(input.dataset.price), null);
                else input.value = input.dataset.saved;
                error.textContent = data.message || 'Không thể lưu số lượng.';
                return;
            }
            showLine(input, data.quantity, data.subtotal, data.subtotal_text);
            error.textContent = data.message || '';
            if (badge && Number.isInteger(data.cart_count)) badge.textContent = String(data.cart_count);
        } catch (exception) {
            input.value = input.dataset.saved;
            error.textContent = 'Không thể lưu số lượng. Vui lòng tải lại trang.';
        } finally {
            saving--; refresh();
        }
    };
    if (table) {
        document.querySelectorAll('[data-cart-quantity]').forEach(input => {
            const error = input.parentElement.querySelector('[data-cart-quantity-error]') || document.createElement('div');
            input.dataset.saved = input.value;
            let timer = null;
            const later = () => {
                // Block checkout from the first change, not only once the request starts; one count per waiting box.
                if (timer) clearTimeout(timer); else { saving++; refresh(); }
                timer = setTimeout(() => { timer = null; saving--; refresh(); save(input, error); }, 400);
            };
            input.addEventListener('change', later);
            input.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); input.blur(); } });
        });
    }

    // Keep the ticks across "Xóa" (the page reloads after it).
    document.querySelectorAll('form[action$="remove_cart.php"]').forEach(form => {
        form.addEventListener('submit', () => {
            form.querySelectorAll('input[name="keep[]"]').forEach(input => input.remove());
            boxes.filter(box => box.checked).forEach(box => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'keep[]';
                input.value = box.value;
                form.appendChild(input);
            });
        });
    });
    refresh();
})();
