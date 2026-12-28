(() => {
    'use strict';
    // Storefront header (phase 44): stuck to the top, slid up while scrolling down, back on scrolling up.
    // Near the top it always shows; moves under 8px are summed up, so a tiny wobble never makes it jump.
    // It stays while a menu ("Sản phẩm", "Tài khoản", ☰) is open, while the keyboard focus is in it and while
    // the search box is being typed in; Tab into a hidden header shows it at once.
    const header = document.querySelector('.storefront-header');
    if (!header) return;
    const collapse = header.querySelector('.navbar-collapse');
    const search = header.querySelector('#navbar-search-q');
    const STEP = 8;
    let lastY = window.scrollY;
    let queued = false;

    const show = () => header.classList.remove('is-hidden');
    const pinned = () => header.querySelector('.dropdown-menu.show, .navbar-collapse.show, .navbar-collapse.collapsing') !== null
        || header.querySelector(':focus-visible') !== null
        || (search !== null && document.activeElement === search);

    function update() {
        queued = false;
        const y = window.scrollY;
        if (y < header.offsetHeight) { show(); lastY = y; return; }
        const moved = y - lastY;
        if (Math.abs(moved) < STEP) return;
        if (moved < 0 || pinned()) show();
        else header.classList.add('is-hidden');
        lastY = y;
    }

    // Height for scroll-padding-top (anchors, skip link) and for the scrollable ☰ menu.
    function measure() {
        document.documentElement.style.setProperty('--mp-header-h', header.offsetHeight + 'px');
        if (collapse) header.style.setProperty('--mp-collapse-top', Math.max(0, collapse.getBoundingClientRect().top) + 'px');
    }

    window.addEventListener('scroll', () => {
        if (!queued) { queued = true; requestAnimationFrame(update); }
    }, {passive: true});
    header.addEventListener('focusin', show);
    if (collapse) collapse.addEventListener('show.bs.collapse', () => { show(); requestAnimationFrame(measure); });
    if ('ResizeObserver' in window) new ResizeObserver(measure).observe(header);
    window.addEventListener('resize', measure, {passive: true});
    measure();
})();
