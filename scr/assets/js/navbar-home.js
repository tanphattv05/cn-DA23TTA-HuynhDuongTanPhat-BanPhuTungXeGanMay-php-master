(() => {
    'use strict';
    // "Trang chủ" while already on the home page (phase 38): scroll smoothly back to the top instead of
    // reloading the page; on any other page the link navigates normally. Reduced motion: jump at once.
    const link = document.querySelector('[data-nav-home]');
    if (!link || link.getAttribute('aria-current') !== 'page') return;
    link.addEventListener('click', event => {
        // Keep new tab / new window clicks (modifier keys, middle button) as ordinary links.
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({top: 0, left: 0, behavior: reduced ? 'auto' : 'smooth'});
        // In the collapsed (mobile) menu, close it after the tap.
        const menu = document.getElementById('mainNavbar');
        if (menu && menu.classList.contains('show') && window.bootstrap) window.bootstrap.Collapse.getOrCreateInstance(menu).hide();
    });
})();
