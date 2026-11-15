(() => {
    const input = document.getElementById('image');
    const preview = document.getElementById('image-preview');
    const original = preview.getAttribute('src');
    let objectUrl;
    input.addEventListener('change', () => {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        const file = input.files[0];
        if (file && ['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            objectUrl = URL.createObjectURL(file);
            preview.src = objectUrl;
            preview.hidden = false;
        } else {
            preview.hidden = !original;
            if (original) preview.src = original;
            else preview.removeAttribute('src');
        }
    });
})();
(() => {
    // "Chọn cả hãng": ticks every model of the brand; partial selection shows as indeterminate.
    document.querySelectorAll('.compatibility-brand').forEach(brand => {
        const all = brand.querySelector('.compatibility-all');
        const models = [...brand.querySelectorAll('.compatibility-model')];
        const count = brand.querySelector('.compatibility-count');
        if (!all || !models.length) return;
        const sync = () => {
            const checked = models.filter(model => model.checked).length;
            all.checked = checked === models.length;
            all.indeterminate = checked > 0 && checked < models.length;
            if (count) count.textContent = '(' + checked + '/' + models.length + ')';
        };
        all.addEventListener('change', () => { models.forEach(model => { model.checked = all.checked; }); sync(); });
        models.forEach(model => model.addEventListener('change', sync));
        sync();
    });
})();
