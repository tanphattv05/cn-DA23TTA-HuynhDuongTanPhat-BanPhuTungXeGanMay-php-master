(() => {
    'use strict';
    // Multi-level "Sản phẩm" menu. Bootstrap opens the root dropdown; this file opens the
    // nested levels: to the right on desktop (flipped left when there is no room), inline
    // below each item on mobile. Without JavaScript every toggle is a normal link.
    const root = document.getElementById('navbar-products-menu');
    const rootToggle = document.getElementById('navbar-products-toggle');
    if (!root || !rootToggle) return;
    const desktop = window.matchMedia('(min-width: 1400px)');
    const toggles = [...root.querySelectorAll('.navbar-submenu-toggle')];
    const closeTimers = new WeakMap();

    const panelOf = toggle => document.getElementById(toggle.getAttribute('aria-controls'));
    const itemsOf = panel => [...panel.children]
        .map(li => li.querySelector(':scope > .dropdown-item'))
        .filter(item => item && !item.classList.contains('disabled'));
    const depthOf = panel => 1 + Math.max(0, ...[...panel.querySelectorAll(':scope > li > .navbar-submenu-menu')].map(depthOf));

    function close(toggle) {
        const panel = panelOf(toggle);
        if (!panel) return;
        panel.querySelectorAll('.navbar-submenu-toggle[aria-expanded="true"]').forEach(close);
        toggle.setAttribute('aria-expanded', 'false');
        panel.classList.remove('show', 'navbar-submenu-start');
        panel.style.top = '';
    }
    function closeSiblings(toggle) {
        const list = toggle.closest('li').parentElement;
        [...list.children].forEach(li => {
            const other = li.querySelector(':scope > .navbar-submenu-toggle');
            if (other && other !== toggle && other.getAttribute('aria-expanded') === 'true') close(other);
        });
    }
    function place(toggle, panel) {
        panel.classList.remove('navbar-submenu-start');
        panel.style.top = '';
        if (!desktop.matches) return;
        const gap = 8;
        const width = panel.getBoundingClientRect().width;
        const anchor = toggle.closest('.navbar-submenu-menu, .navbar-products-menu').getBoundingClientRect();
        const parent = toggle.closest('.navbar-submenu-menu');
        // Keep the direction of the parent level; the first level picks the side that fits
        // all nested levels, preferring the right.
        const need = width * depthOf(panel);
        let left = parent ? parent.classList.contains('navbar-submenu-start')
            : (anchor.right + need > window.innerWidth - gap && anchor.left - need >= gap);
        if (!left && anchor.right + width > window.innerWidth - gap) left = anchor.left - width >= gap;
        if (left && anchor.left - width < gap) left = false;
        panel.classList.toggle('navbar-submenu-start', left);
        const box = panel.getBoundingClientRect();
        const overflow = box.bottom - (window.innerHeight - gap);
        if (overflow > 0) panel.style.top = (parseFloat(getComputedStyle(panel).top) - Math.min(overflow, box.top - gap)) + 'px';
    }
    function open(toggle, focusFirst) {
        const panel = panelOf(toggle);
        if (!panel) return;
        clearTimeout(closeTimers.get(toggle.closest('li')));
        closeSiblings(toggle);
        toggle.setAttribute('aria-expanded', 'true');
        panel.classList.add('show');
        place(toggle, panel);
        if (focusFirst) itemsOf(panel)[0]?.focus();
    }
    const isOpen = toggle => toggle.getAttribute('aria-expanded') === 'true';

    toggles.forEach(toggle => {
        toggle.addEventListener('click', event => {
            event.preventDefault();
            // event.detail is 0 for keyboard-activated clicks (Enter): move focus into the level.
            // On desktop a click after hovering keeps the level open; on mobile it toggles.
            const keyboard = event.detail === 0;
            if (isOpen(toggle) && !keyboard && !desktop.matches) close(toggle); else open(toggle, keyboard);
        });
        const item = toggle.closest('li');
        item.addEventListener('mouseenter', () => { if (desktop.matches) open(toggle, false); });
        item.addEventListener('mouseleave', () => {
            if (!desktop.matches) return;
            closeTimers.set(item, setTimeout(() => close(toggle), 250));
        });
    });

    // Bootstrap listens for dropdown keys on document in the capture phase, so the menu keys are
    // taken earlier, on window (capture). Keys this file does not handle still reach Bootstrap.
    window.addEventListener('keydown', event => {
        const current = document.activeElement;
        if (!root.contains(current) || !root.classList.contains('show')) return;
        const panel = current.closest('.navbar-submenu-menu, .navbar-products-menu');
        const items = itemsOf(panel);
        const index = items.indexOf(current);
        const parentToggle = panel === root ? null : document.getElementById(panel.getAttribute('aria-labelledby'));
        const own = current.classList.contains('navbar-submenu-toggle') ? current : null;
        let handled = true;
        switch (event.key) {
            case 'ArrowDown': items[(index + 1) % items.length]?.focus(); break;
            case 'ArrowUp': items[(index - 1 + items.length) % items.length]?.focus(); break;
            case 'Home': items[0]?.focus(); break;
            case 'End': items[items.length - 1]?.focus(); break;
            case 'ArrowRight': if (own) open(own, true); else handled = false; break;
            case ' ': if (own) open(own, true); else handled = false; break;
            case 'ArrowLeft':
                if (parentToggle) { close(parentToggle); parentToggle.focus(); } else handled = false;
                break;
            case 'Escape':
                // Esc in a nested level closes that level only; on the root level Bootstrap
                // closes the whole menu and returns focus to "Sản phẩm".
                if (parentToggle) { close(parentToggle); parentToggle.focus(); } else handled = false;
                break;
            default: handled = false;
        }
        if (handled) { event.preventDefault(); event.stopPropagation(); }
    }, true);

    const closeAll = () => toggles.filter(isOpen).forEach(close);
    rootToggle.addEventListener('hide.bs.dropdown', closeAll);
    desktop.addEventListener('change', closeAll);
    window.addEventListener('resize', () => toggles.filter(isOpen).forEach(toggle => place(toggle, panelOf(toggle))));
})();
