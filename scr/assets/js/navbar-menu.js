(() => {
    'use strict';
    // "Sản phẩm" menu: brand tabs over a grid of models. The server renders every panel and the tab
    // shown on open; this file only switches tabs. Bootstrap opens/closes the panel (click, click
    // outside, Esc returning focus to "Sản phẩm"). Without JavaScript each tab is a brand filter link.
    const menu = document.getElementById('navbar-products-menu');
    const toggle = document.getElementById('navbar-products-toggle');
    const tabs = menu ? [...menu.querySelectorAll('[role="tab"]')] : [];
    if (!toggle || !tabs.length) return;
    const initial = tabs.find(tab => tab.getAttribute('aria-selected') === 'true') || tabs[0];

    function select(tab) {
        tabs.forEach(item => {
            const on = item === tab;
            item.setAttribute('aria-selected', on ? 'true' : 'false');
            item.tabIndex = on ? 0 : -1; // roving tabindex: Tab goes from the tab into its grid
            document.getElementById(item.getAttribute('aria-controls')).hidden = !on;
        });
    }

    tabs.forEach(tab => tab.addEventListener('click', event => {
        event.preventDefault();
        select(tab);
    }));

    // ←/→/Home/End move between tabs and show the focused one. Bootstrap handles dropdown keys on
    // document in the capture phase, so these are taken earlier, on window (capture). Esc is left to it.
    window.addEventListener('keydown', event => {
        const index = tabs.indexOf(document.activeElement);
        if (index < 0) return;
        const next = {ArrowRight: index + 1, ArrowLeft: index - 1, Home: 0, End: tabs.length - 1}[event.key];
        if (next === undefined) return;
        event.preventDefault();
        event.stopPropagation();
        const tab = tabs[(next + tabs.length) % tabs.length];
        select(tab);
        tab.focus({preventScroll: true});
        tab.scrollIntoView({block: 'nearest', inline: 'nearest'});
    }, true);

    // Reopening starts again from the tab of the current filter (or the first brand).
    toggle.addEventListener('hidden.bs.dropdown', () => select(initial));
    select(initial);
})();
