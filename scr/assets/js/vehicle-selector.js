(() => {
    'use strict';
    const root = document.getElementById('vehicle-selector');
    if (!root) return;
    const keys = ['brand', 'model', 'year'];
    const selects = keys.map(key => document.getElementById('vehicle-' + key));
    const labels = ['hãng xe', 'dòng xe', 'đời xe'];
    const status = document.getElementById('vehicle-status');
    const search = document.getElementById('vehicle-search');
    let sequence = 0;
    function fill(index, rows, value, enabled) {
        const select = selects[index];
        select.replaceChildren(new Option('Chọn ' + labels[index], ''));
        rows.forEach(row => select.add(new Option(String(row.name), String(row.id))));
        select.value = value ? String(value) : '';
        select.disabled = !enabled;
    }
    function remember(values) {
        const url = new URL(location.href);
        keys.forEach((key, index) => {
            url.searchParams.delete('vehicle_' + key);
            if (values[index]) url.searchParams.set('vehicle_' + key, values[index]);
        });
        url.searchParams.delete('page');
        return url;
    }
    async function load(values, restoring = false) {
        const current = ++sequence;
        search.disabled = true;
        const url = new URL(root.dataset.endpoint, location.href);
        keys.forEach((key, index) => { if (values[index]) url.searchParams.set('vehicle_' + key, values[index]); });
        status.textContent = 'Đang tải danh sách xe…';
        try {
            const response = await fetch(url, {headers: {'Accept': 'application/json'}});
            const data = await response.json();
            if (current !== sequence) return;
            if (!response.ok) {
                if (restoring && response.status === 400) {
                    await load(['', '', '']);
                    status.textContent = 'Lựa chọn xe trong URL không hợp lệ. Vui lòng chọn lại.';
                    return;
                }
                throw new Error(data.error || 'Không thể tải danh sách xe.');
            }
            fill(0, data.brands, data.brand, data.brands.length > 0);
            fill(1, data.models, data.model, !!data.brand && data.models.length > 0);
            fill(2, data.years, data.year, !!data.model && data.years.length > 0);
            search.disabled = !(data.brand && data.model && data.year);
            status.textContent = !data.brands.length ? 'Chưa có dữ liệu xe.'
                : data.brand && !data.models.length ? 'Hãng xe này chưa có dòng xe.'
                : data.model && !data.years.length ? 'Dòng xe này chưa có đời xe.' : '';
        } catch (error) {
            if (current === sequence) status.textContent = 'Không thể tải danh sách xe. Vui lòng tải lại trang hoặc xóa lựa chọn để thử lại.';
        }
    }
    selects.forEach((select, index) => select.addEventListener('change', () => {
        for (let child = index + 1; child < 3; child++) fill(child, [], '', false);
        const values = selects.map(item => item.value);
        load(values);
    }));
    document.getElementById('vehicle-clear').addEventListener('click', () => {
        location.assign(remember(['', '', '']));
    });
    search.addEventListener('click', () => {
        if (!search.disabled && selects.every(select => select.value)) location.assign(remember(selects.map(select => select.value)));
    });
    const query = new URL(location.href).searchParams;
    load(keys.map(key => query.get('vehicle_' + key) || ''), true);
})();
