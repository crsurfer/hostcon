const comparison = document.querySelector('[data-comparison]');

if (comparison) {
    const nav = comparison.querySelector('[data-comparison-nav]');
    const tabs = [...nav.querySelectorAll('a')];
    const panels = tabs.map(tab => document.getElementById(tab.hash.slice(1)));

    function selectTab(index, focus = false) {
        tabs.forEach((tab, position) => {
            const selected = index === position;
            tab.setAttribute('aria-selected', String(selected));
            tab.tabIndex = selected ? 0 : -1;
            panels[position].hidden = !selected;
        });
        if (focus) tabs[index].focus();
    }

    function tabFromHash() {
        return tabs.findIndex(tab => tab.hash === location.hash);
    }

    nav.setAttribute('role', 'tablist');
    tabs.forEach((tab, index) => {
        tab.setAttribute('role', 'tab');
        tab.setAttribute('aria-controls', panels[index].id);
        panels[index].setAttribute('role', 'tabpanel');
        panels[index].setAttribute('aria-labelledby', tab.id);
        panels[index].tabIndex = 0;
        tab.addEventListener('click', event => {
            event.preventDefault();
            selectTab(index, true);
        });
        tab.addEventListener('keydown', event => {
            const next = {
                ArrowLeft: (index - 1 + tabs.length) % tabs.length,
                ArrowRight: (index + 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
                ' ': index,
            }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            selectTab(next, true);
        });
    });
    window.addEventListener('hashchange', () => {
        const target = tabFromHash();
        if (target >= 0) selectTab(target);
    });
    selectTab(Math.max(0, tabFromHash()));
}
